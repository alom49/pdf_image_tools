<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\Csrf;
use App\Services\Database;
use App\Services\Mailer;
use App\Services\Security;

class ContactController
{
    public function show(): void
    {
        $old = $_SESSION['_contact_old'] ?? [];
        $errors = $_SESSION['_contact_errors'] ?? [];
        unset($_SESSION['_contact_old'], $_SESSION['_contact_errors']);

        render_view('pages/contact', [
            'old' => $old,
            'errors' => $errors,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Contact Us', 'url' => ''],
            ],
            'seo' => seo_meta([
                'title' => 'Contact Us — ' . setting('site_name', 'FilePro Tools'),
                'description' => 'Contact the FilePro Tools team for support, bug reports, feature requests, or partnership inquiries.',
            ]),
        ]);
    }

    public function submit(): void
    {
        if (!Csrf::verifyRequest('contact')) {
            flash('error', 'Security token expired. Please submit the form again.');
            redirect('/contact');
        }

        // Honeypot spam check
        if (!empty($_POST['website_url'])) {
            flash('success', 'Thank you! Your message has been sent.');
            redirect('/contact');
        }

        if (!Security::checkRateLimit('contact_form', 5, 600)) {
            flash('error', 'You have sent several messages recently. Please wait a few minutes and try again.');
            redirect('/contact');
        }

        $name = trim((string) ($_POST['name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $subject = trim((string) ($_POST['subject'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));

        $errors = [];
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors['name'] = 'Please enter your name (2–100 characters).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }
        if (mb_strlen($subject) < 3 || mb_strlen($subject) > 160) {
            $errors['subject'] = 'Please enter a short subject (3–160 characters).';
        }
        if (mb_strlen($message) < 10 || mb_strlen($message) > 4000) {
            $errors['message'] = 'Please enter a message (10–4000 characters).';
        }

        if ($errors) {
            $_SESSION['_contact_old'] = compact('name', 'email', 'subject', 'message');
            $_SESSION['_contact_errors'] = $errors;
            flash('error', 'Please correct the highlighted fields below.');
            redirect('/contact');
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO contact_messages (name, email, subject, message, status, ip_hash, created_at)
             VALUES (:name, :email, :subject, :message, :status, :ip_hash, :created_at)'
        );
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'subject' => $subject,
            'message' => $message,
            'status' => 'unread',
            'ip_hash' => hash('sha256', Security::anonymizeIp(Security::clientIp())),
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        // Best-effort email notification
        $adminEmail = setting('contact_email', '');
        if ($adminEmail !== '' && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $body = "New contact form message on " . setting('site_name', 'FilePro Tools') . "\n\n"
                . "Name: {$name}\nEmail: {$email}\nSubject: {$subject}\n\nMessage:\n{$message}\n";
            Mailer::send($adminEmail, '[Contact] ' . $subject, $body, $email);
        }

        flash('success', 'Thank you, ' . $name . '! Your message has been received and saved. We will reply as soon as possible.');
        redirect('/contact');
    }
}
