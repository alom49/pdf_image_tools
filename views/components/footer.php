<?php
$siteName = setting('site_name', 'FilePro Tools');
$tagline = setting('site_tagline', 'Everything You Need to Manage PDF & Images Online.');
$copyright = setting('copyright_text', '© 2026 FilePro Tools. All rights reserved.');
$logoUrl = setting('logo_url', '/assets/images/logo.svg');
$footerAd = \App\Models\Ad::forLocation('footer_banner');
?>
<?php if ($footerAd): ?>
<div class="container">
    <?php $adLocation = 'footer_banner'; require VIEWS_PATH . '/components/ad-slot.php'; ?>
</div>
<?php endif; ?>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col">
                <a href="/" class="brand" style="margin-bottom:12px;">
                    <img src="<?= e($logoUrl) ?>" alt="<?= e($siteName) ?> logo" width="32" height="32">
                    <span><?= e($siteName) ?></span>
                </a>
                <p style="color:var(--text-muted);font-size:0.9rem;max-width:300px;margin:10px 0 14px;"><?= e($tagline) ?></p>
                <p style="font-size:0.82rem;color:var(--text-subtle);margin:0;">Most tools run privately inside your browser with zero file storage.</p>
            </div>

            <div class="footer-col">
                <h4>PDF Tools</h4>
                <ul>
                    <li><a href="/merge-pdf">Merge PDF</a></li>
                    <li><a href="/split-pdf">Split PDF</a></li>
                    <li><a href="/compress-pdf">Compress PDF</a></li>
                    <li><a href="/jpg-to-pdf">JPG to PDF</a></li>
                    <li><a href="/pdf-to-jpg">PDF to JPG</a></li>
                    <li><a href="/pdf-tools">All PDF Tools →</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Image Tools</h4>
                <ul>
                    <li><a href="/bulk-image-compression">Image Compressor</a></li>
                    <li><a href="/image-resizer">Image Resizer</a></li>
                    <li><a href="/image-cropper">Image Cropper</a></li>
                    <li><a href="/image-background-remover">Background Remover</a></li>
                    <li><a href="/qr-code-generator">QR Code Generator</a></li>
                    <li><a href="/image-tools">All Image Tools →</a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4>Company &amp; Legal</h4>
                <ul>
                    <li><a href="/about-us">About Us</a></li>
                    <li><a href="/contact">Contact Us</a></li>
                    <li><a href="/blog">Blog &amp; Guides</a></li>
                    <li><a href="/faq">FAQ</a></li>
                    <li><a href="/privacy-policy">Privacy Policy</a></li>
                    <li><a href="/terms-and-conditions">Terms &amp; Conditions</a></li>
                    <li><a href="/disclaimer">Disclaimer</a></li>
                    <li><a href="/cookie-policy">Cookie Policy</a></li>
                    <li><a href="/sitemap">Sitemap</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <span><?= e($copyright) ?></span>
            <div style="display:flex;gap:14px;flex-wrap:wrap;">
                <a href="/sitemap.xml" style="color:var(--text-subtle);">XML Sitemap</a>
                <a href="/privacy-policy" style="color:var(--text-subtle);">Privacy</a>
                <a href="/terms-and-conditions" style="color:var(--text-subtle);">Terms</a>
                <?php if (setting('cookie_consent_enabled', '1') === '1'): ?>
                <button type="button" id="reopen-cookie-btn" style="background:none;border:none;color:var(--text-subtle);cursor:pointer;padding:0;font-size:0.86rem;">Cookie Preferences</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</footer>
