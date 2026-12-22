<?php
$slotLoc = $adLocation ?? '';
$adRecord = $slotLoc !== '' ? \App\Models\Ad::forLocation($slotLoc) : null;
if (!$adRecord) {
    return;
}
$clientId = trim($adRecord['client_id'] ?: setting('google_adsense_id', ''));
$slotId = trim((string) ($adRecord['slot_id'] ?? ''));
?>
<div class="ad-container ad-slot-<?= e($slotLoc) ?>" data-ad-location="<?= e($slotLoc) ?>" role="complementary" aria-label="Advertisement">
    <span class="ad-label">Advertisement</span>
    <?php if ($adRecord['ad_type'] === 'custom_html' && trim((string) $adRecord['custom_html']) !== ''): ?>
        <?= $adRecord['custom_html'] ?>
    <?php elseif ($clientId !== '' && $slotId !== '' && preg_match('/^ca-pub-\d+$/', $clientId)): ?>
        <ins class="adsbygoogle"
             style="display:block;width:100%;"
             data-ad-client="<?= e($clientId) ?>"
             data-ad-slot="<?= e($slotId) ?>"
             data-ad-format="auto"
             data-full-width-responsive="true"></ins>
        <script>(adsbygoogle = window.adsbygoogle || []).push({});</script>
    <?php endif; ?>
</div>
