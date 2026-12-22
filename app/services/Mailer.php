<?php
declare(strict_types=1);

namespace App\Services;

class Mailer
{
    public static function send(string $toEmail, string $subject, string $bodyText, string $replyTo = ''): bool
    {
        $smtp = $GLOBALS['appConfig']['smtp'] ?? [];
        $fromEmail = $smtp['from_email'] ?? 'noreply@example.com';
        $fromName = $smtp['from_name'] ?? 'FilePro Tools';

        if (!filter_var($toEmail, FILTER_VALIDATE_EMAIL)) {
            return false;
        }

        // Clean header injection characters
        $subject = str_replace(["\r", "\n"], ' ', $subject);
        $fromName = str_replace(["\r", "\n"], ' ', $fromName);
        $replyTo = filter_var($replyTo, FILTER_VALIDATE_EMAIL) ? $replyTo : '';

        if (!empty($smtp['enabled']) && !empty($smtp['host']) && !empty($smtp['username'])) {
            return self::sendSmtp($smtp, $toEmail, $subject, $bodyText, $fromEmail, $fromName, $replyTo);
        }

        $headers = [
            'From: ' . $fromName . ' <' . $fromEmail . '>',
            'Content-Type: text/plain; charset=UTF-8',
            'MIME-Version: 1.0',
        ];
        if ($replyTo !== '') {
            $headers[] = 'Reply-To: ' . $replyTo;
        }
        return @mail($toEmail, $subject, $bodyText, implode("\r\n", $headers));
    }

    private static function sendSmtp(
        array $smtp,
        string $to,
        string $subject,
        string $body,
        string $fromEmail,
        string $fromName,
        string $replyTo
    ): bool {
        $host = $smtp['host'];
        $port = (int) ($smtp['port'] ?? 465);
        $enc = strtolower((string) ($smtp['encryption'] ?? 'ssl'));
        $prefix = $enc === 'ssl' ? 'ssl://' : '';

        $fp = @fsockopen($prefix . $host, $port, $errno, $errstr, 10);
        if (!$fp) {
            error_log("SMTP connect error: {$errno} {$errstr}");
            return false;
        }
        stream_set_timeout($fp, 10);

        $read = fn(): string => self::smtpRead($fp);
        $cmd = function (string $line) use ($fp, $read): string {
            fwrite($fp, $line . "\r\n");
            return $read();
        };

        try {
            $read();
            $ehloHost = preg_replace('/[^a-zA-Z0-9.\-]/', '', explode(':', (string) ($_SERVER['HTTP_HOST'] ?? 'localhost'))[0]) ?: 'localhost';
            $cmd('EHLO ' . $ehloHost);
            if ($enc === 'tls') {
                $cmd('STARTTLS');
                stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT);
                $cmd('EHLO ' . $ehloHost);
            }
            $cmd('AUTH LOGIN');
            $cmd(base64_encode((string) $smtp['username']));
            $authRes = $cmd(base64_encode((string) $smtp['password']));
            if (!str_starts_with($authRes, '235')) {
                fclose($fp);
                return false;
            }
            $cmd("MAIL FROM:<{$fromEmail}>");
            $cmd("RCPT TO:<{$to}>");
            $cmd('DATA');

            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $headers = "From: {$fromName} <{$fromEmail}>\r\n"
                . "To: <{$to}>\r\n"
                . "Subject: {$encodedSubject}\r\n"
                . "MIME-Version: 1.0\r\n"
                . "Content-Type: text/plain; charset=UTF-8\r\n";
            if ($replyTo !== '') {
                $headers .= "Reply-To: <{$replyTo}>\r\n";
            }
            $safeBody = preg_replace('/^\./m', '..', $body) ?? $body;
            $res = $cmd($headers . "\r\n" . $safeBody . "\r\n.");
            $cmd('QUIT');
            fclose($fp);
            return str_starts_with($res, '250');
        } catch (\Throwable $e) {
            error_log('SMTP send error: ' . $e->getMessage());
            @fclose($fp);
            return false;
        }
    }

    private static function smtpRead($fp): string
    {
        $response = '';
        while (($line = fgets($fp, 512)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return $response;
    }
}
