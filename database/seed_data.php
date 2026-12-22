<?php
declare(strict_types=1);

require_once BASE_PATH . '/tools/pdf/catalog.php';
require_once BASE_PATH . '/tools/image/catalog.php';

function seed_categories(): array
{
    return [
        [
            'slug' => 'pdf-tools',
            'name' => 'PDF Tools',
            'description' => 'Convert, merge, split, compress, organize, protect, and inspect PDF documents directly in your browser.',
            'icon' => 'file-text',
            'color' => '#2563EB',
            'sort_order' => 1,
        ],
        [
            'slug' => 'image-tools',
            'name' => 'Image Tools',
            'description' => 'Convert, compress, resize, crop, edit, remove backgrounds, and inspect image files fast and privately.',
            'icon' => 'image',
            'color' => '#7C3AED',
            'sort_order' => 2,
        ],
    ];
}

function seed_all_tools(): array
{
    return array_merge(pdf_tools_catalog(), image_tools_catalog());
}

function seed_settings(): array
{
    return [
        'site_name' => 'FilePro Tools',
        'site_tagline' => 'Everything You Need to Manage PDF & Images Online.',
        'primary_color' => '#2563EB',
        'secondary_color' => '#7C3AED',
        'background_color' => '#F8FAFC',
        'text_color' => '#172033',
        'success_color' => '#16A34A',
        'logo_url' => '/assets/images/logo.svg',
        'favicon_url' => '/assets/images/favicon.svg',
        'contact_email' => 'support@fileprotools.example',
        'copyright_text' => '© 2026 FilePro Tools. All rights reserved.',
        'default_meta_description' => 'Convert, compress, merge, split, edit, and manage PDF documents and images online for free. Fast, private, browser-based tools with no signup.',
        'default_og_image' => '/assets/images/og-default.svg',
        'google_analytics_id' => '',
        'google_adsense_id' => '',
        'adsense_auto_ads' => '0',
        'ads_enabled' => '0',
        'search_console_verification' => '',
        'social_twitter' => '',
        'social_facebook' => '',
        'social_linkedin' => '',
        'social_youtube' => '',
        'max_single_file_mb' => '50',
        'max_total_files_mb' => '200',
        'max_files_per_op' => '20',
        'temp_file_ttl_minutes' => '30',
        'cookie_consent_enabled' => '1',
        'cookie_consent_text' => 'We use essential cookies to keep this site working smoothly and optional analytics or advertising cookies (when configured) to support free tools.',
        'maintenance_mode' => '0',
        'maintenance_message' => 'We are performing quick scheduled maintenance to upgrade our tools. Please check back shortly.',
        'user_registration_enabled' => '0',
        'ads_txt_content' => "# Replace with your real Google AdSense Publisher ID:\n# google.com, pub-0000000000000000, DIRECT, f08c47fec0942fa0\n",
        'robots_txt_content' => "User-agent: *\nAllow: /\nDisallow: /admin\nDisallow: /admin/\nDisallow: /api/\nDisallow: /install.php\nDisallow: /uploads/\nDisallow: /storage/\n",
    ];
}

function seed_ads(): array
{
    $slots = [
        ['Homepage Top Banner', 'home_top', 'adsense'],
        ['Homepage Below Hero', 'home_below_hero', 'adsense'],
        ['Homepage Between Categories', 'home_between_categories', 'adsense'],
        ['Homepage Before Footer', 'home_before_footer', 'adsense'],
        ['PDF Tool Below Heading', 'pdf_below_heading', 'adsense'],
        ['PDF Tool Below Upload', 'pdf_below_upload', 'adsense'],
        ['PDF Tool Below Result', 'pdf_below_result', 'adsense'],
        ['Image Tool Below Interface', 'image_below_tool', 'adsense'],
        ['Blog Article Top', 'blog_top', 'adsense'],
        ['Blog Article Middle', 'blog_middle', 'adsense'],
        ['Blog Article Bottom', 'blog_bottom', 'adsense'],
        ['Desktop Sidebar', 'sidebar_desktop', 'adsense'],
        ['Global Footer Banner', 'footer_banner', 'adsense'],
    ];
    $out = [];
    foreach ($slots as $s) {
        $out[] = [
            'name' => $s[0],
            'location' => $s[1],
            'ad_type' => $s[2],
            'client_id' => '',
            'slot_id' => '',
            'custom_html' => '',
            'is_active' => 0,
        ];
    }
    return $out;
}

function seed_pages(): array
{
    return [
        [
            'slug' => 'about-us',
            'title' => 'About Us',
            'meta_description' => 'Learn about FilePro Tools, our mission to make PDF and image editing fast, private, and free for everyone.',
            'content' => '<h2>Built for Fast, Private File Management</h2>
<p>FilePro Tools was created with a simple goal: everyday document and image tasks—merging contracts, compressing PDFs, resizing photos, stripping EXIF tags, or creating QR codes—should not require expensive desktop software, clunky downloads, or risky uploads to unfamiliar servers.</p>
<h3>Privacy-First Architecture</h3>
<p>Whenever technically possible, our tools run directly inside your web browser using modern standards like HTML5 Canvas, WebAssembly, PDF.js, and pdf-lib. That means your files stay on your own device and finish processing in seconds without waiting for upload queues.</p>
<h3>Our Commitment</h3>
<ul>
<li><strong>Free Core Utilities:</strong> Every essential PDF and image utility is free with no mandatory signup or hidden watermarks.</li>
<li><strong>Honest Capabilities:</strong> We clearly indicate when a feature relies on browser processing versus optional server extensions.</li>
<li><strong>Clean, Fast Experience:</strong> Optimized pages work reliably across desktop computers, tablets, and mobile phones.</li>
</ul>
<p>Have a feature request or spotted a bug? Please reach out through our <a href="/contact">Contact Us</a> page.</p>',
        ],
        [
            'slug' => 'privacy-policy',
            'title' => 'Privacy Policy',
            'meta_description' => 'Read how FilePro Tools handles file privacy, browser-side processing, cookies, analytics, and advertising.',
            'content' => '<h2>Privacy Policy</h2>
<p>Last updated: December 20, 2026</p>
<p>Your privacy matters to us. This Privacy Policy explains what information FilePro Tools collects, how files are processed, and how you can control your preferences.</p>
<h3>1. File Processing &amp; Document Privacy</h3>
<p>Most PDF and image tools on FilePro Tools operate <strong>client-side inside your web browser</strong>. Your files are read locally into browser memory and are not transmitted to or stored on our servers. If a specific optional server-assisted feature is ever enabled by the site administrator, uploaded temporary files are stored with random names, never made publicly accessible, and automatically purged after processing.</p>
<h3>2. Information We May Collect</h3>
<ul>
<li><strong>Contact Form Submissions:</strong> Name, email, subject, and message content when you contact us voluntarily.</li>
<li><strong>Aggregated Tool Usage:</strong> Non-personal usage counters (e.g., which tool slugs are visited most often) to help maintain and improve tools.</li>
<li><strong>Local Browser Storage:</strong> Preferences such as dark/light theme, favorite tools, and recently used tools are stored exclusively on your device via <code>localStorage</code>.</li>
</ul>
<h3>3. Cookies &amp; Third-Party Services</h3>
<p>We use essential cookies to maintain security (such as CSRF protection). When configured by the site administrator, third-party services such as Google Analytics or Google AdSense may place cookies or use web beacons to measure traffic or display advertisements. You can manage cookie preferences using our consent banner or your browser settings.</p>
<h3>4. Data Security</h3>
<p>We apply industry-standard security measures including HTTPS, prepared database statements, CSRF tokens, strict input validation, and access controls for administrative functions.</p>
<h3>5. Contact</h3>
<p>For privacy inquiries, please contact us via the <a href="/contact">Contact Us</a> page.</p>',
        ],
        [
            'slug' => 'terms-and-conditions',
            'title' => 'Terms and Conditions',
            'meta_description' => 'Terms and conditions governing the use of FilePro Tools online PDF and image utilities.',
            'content' => '<h2>Terms and Conditions</h2>
<p>Last updated: December 20, 2026</p>
<p>By accessing or using FilePro Tools, you agree to be bound by these Terms and Conditions.</p>
<h3>1. Acceptable Use</h3>
<p>You may use our PDF and image utilities solely for lawful purposes and only with files you own or have explicit authorization to modify, convert, compress, unlock, or redact. You must not attempt to bypass security controls, upload malicious payloads, or disrupt the service.</p>
<h3>2. Intellectual Property</h3>
<p>You retain full ownership and intellectual property rights to all files you process using our tools. The website design, original copy, code, and branding belong to FilePro Tools and may not be copied or redistributed without permission.</p>
<h3>3. Password-Protected Files</h3>
<p>Tools that remove PDF passwords or unlock documents require the valid password and are intended strictly for authorized owners of those documents.</p>
<h3>4. Disclaimer of Warranties</h3>
<p>Our tools are provided “as is” without warranties of any kind. Always keep backup copies of critical original documents before modifying, compressing, repairing, or redacting them.</p>
<h3>5. Limitation of Liability</h3>
<p>To the maximum extent permitted by law, FilePro Tools shall not be liable for any indirect, incidental, or consequential damages resulting from use of the website or processed files.</p>
<h3>6. Changes to Terms</h3>
<p>We may update these Terms from time to time. Continued use of the website after updates constitutes acceptance of the revised Terms.</p>',
        ],
        [
            'slug' => 'disclaimer',
            'title' => 'Disclaimer',
            'meta_description' => 'Important disclaimers regarding accuracy, backups, legal compliance, and external links on FilePro Tools.',
            'content' => '<h2>Disclaimer</h2>
<p>The utilities and guides published on FilePro Tools are provided for general productivity and informational purposes.</p>
<h3>File Backups &amp; Accuracy</h3>
<p>While we test every converter, compressor, and editor carefully, PDF and image formats vary widely across software vendors. Always verify output files—especially legal contracts, tax filings, medical forms, and print-ready artwork—and retain untouched copies of original files.</p>
<h3>PDF Redaction &amp; Repair</h3>
<p>Redaction burns selected areas into flattened page images to eliminate selectable text underneath; however, you should always inspect the final PDF before distributing sensitive documents. PDF repair operates on a best-effort basis and cannot recover severely truncated files.</p>
<h3>OCR &amp; Office Conversion Accuracy</h3>
<p>In-browser OCR (Tesseract.js) and client-side Office conversions depend on source document clarity, fonts, and layout complexity. Always proofread extracted text and formatted exports before official submission.</p>
<h3>Advertising &amp; External Links</h3>
<p>Pages may display third-party advertisements (such as Google AdSense) and links to external documentation or resources. We do not endorse third-party products or control external website content.</p>',
        ],
        [
            'slug' => 'cookie-policy',
            'title' => 'Cookie Policy',
            'meta_description' => 'Understand what cookies FilePro Tools uses and how to manage your browser cookie preferences.',
            'content' => '<h2>Cookie Policy</h2>
<p>Last updated: December 20, 2026</p>
<p>This Cookie Policy explains how FilePro Tools uses cookies and local storage technologies.</p>
<h3>Essential Cookies</h3>
<p>Essential cookies protect forms against cross-site request forgery (CSRF), manage secure admin sessions, and remember your cookie consent choice. These cannot be disabled because the website depends on them to function securely.</p>
<h3>Local Storage Preferences</h3>
<p>Your browser’s <code>localStorage</code> stores non-sensitive preferences including your theme choice (light/dark mode), favorite tools, and recently used tools. This data never leaves your browser.</p>
<h3>Analytics &amp; Advertising Cookies</h3>
<p>When enabled by the administrator, Google Analytics may use cookies to collect aggregated traffic statistics, and Google AdSense may use cookies to serve contextual or personalized advertisements. Users in applicable regions may opt out through the consent banner or visit Google’s Ad Settings.</p>
<h3>Managing Cookies</h3>
<p>You can inspect, block, or delete cookies at any time through your web browser’s privacy settings.</p>',
        ],
    ];
}

function seed_blog_categories(): array
{
    return [
        ['slug' => 'pdf-tips', 'name' => 'PDF Tips', 'description' => 'Practical tips for managing, editing, and organizing PDF documents.'],
        ['slug' => 'image-editing', 'name' => 'Image Editing', 'description' => 'Guides for cropping, resizing, retouching, and optimizing photos.'],
        ['slug' => 'file-conversion', 'name' => 'File Conversion', 'description' => 'Best practices for converting between PDF, JPG, PNG, WebP, HEIC, and Office formats.'],
        ['slug' => 'productivity', 'name' => 'Productivity', 'description' => 'Speed up document workflows for work, study, and business.'],
        ['slug' => 'document-management', 'name' => 'Document Management', 'description' => 'Keep digital archives clean, secure, and searchable.'],
        ['slug' => 'technology-guides', 'name' => 'Technology Guides', 'description' => 'Deep dives into compression, metadata, DPI, and modern web formats.'],
        ['slug' => 'tutorials', 'name' => 'Tutorials', 'description' => 'Step-by-step walkthroughs using FilePro Tools.'],
    ];
}

function seed_blog_posts(): array
{
    return [
        [
            'slug' => 'how-to-compress-pdf-without-losing-quality',
            'title' => 'How to Compress a PDF Without Losing Readability',
            'category_slug' => 'pdf-tips',
            'excerpt' => 'Learn why PDF files grow large and how to pick the right compression preset for emails, portals, and print-ready reports.',
            'focus_keyword' => 'compress pdf without losing quality',
            'author_name' => 'FilePro Editorial Team',
            'tags' => ['PDF', 'Compression', 'Productivity'],
            'content' => '<p>Few things are more frustrating than finishing a polished report or job application only to hit an upload limit. Fortunately, understanding what inflates a PDF makes shrinking it straightforward.</p>
<h2>Why Are Some PDFs So Large?</h2>
<p>Most oversized PDFs contain high-resolution embedded photos (often 300–600 DPI from scanners or smartphone cameras) that far exceed what screens need. Exporting scanned documents with uncompressed bitmaps also multiplies file size quickly.</p>
<h2>Choosing the Right Compression Level</h2>
<ul>
<li><strong>Low Compression (180 DPI / 88% quality):</strong> Best for presentations, portfolios, and documents destined for desktop printers.</li>
<li><strong>Recommended Compression (130 DPI / 72% quality):</strong> The sweet spot for resumes, invoices, and email attachments.</li>
<li><strong>Extreme Compression (96 DPI / 50% quality):</strong> Designed for strict government or university upload portals requiring tiny files.</li>
</ul>
<h2>Step-by-Step: Compress Your PDF in Seconds</h2>
<ol>
<li>Open our free <a href="/compress-pdf">Compress PDF</a> tool.</li>
<li>Drag your document into the upload box—processing happens locally in your browser.</li>
<li>Pick a preset or fine-tune DPI and JPEG quality with <a href="/custom-pdf-compression">Custom PDF Compression</a>.</li>
<li>Compare original versus compressed size and download the optimized file.</li>
</ol>
<p>Need to check exact page counts and average KB per page first? Try our <a href="/pdf-size-checker">PDF Size Checker</a>.</p>',
        ],
        [
            'slug' => 'webp-vs-jpg-vs-png-which-image-format-to-use',
            'title' => 'WebP vs JPG vs PNG: Which Image Format Should You Choose?',
            'category_slug' => 'file-conversion',
            'excerpt' => 'A practical comparison of WebP, JPG, and PNG for websites, photography, screenshots, and transparent graphics.',
            'focus_keyword' => 'webp vs jpg vs png',
            'author_name' => 'FilePro Editorial Team',
            'tags' => ['WebP', 'JPG', 'PNG', 'Images'],
            'content' => '<p>Picking the right image format improves both visual sharpness and page loading speed. Here is a practical breakdown of the three formats powering the modern web.</p>
<h2>JPG (JPEG) — Best for Photographs</h2>
<p>JPG uses lossy compression tuned specifically for continuous-tone photos. It does not support transparency, so logos and sharp UI text can look fuzzy if over-compressed. Use our <a href="/compress-jpg">Compress JPG</a> tool to keep photos lightweight.</p>
<h2>PNG — Best for Screenshots, Logos &amp; Transparency</h2>
<p>PNG is lossless and supports full alpha transparency, making it ideal for crisp interfaces, icons, and diagrams. However, photographic PNGs can be 5–10× larger than JPG or WebP equivalents. Convert heavy PNG photos using <a href="/png-to-jpg">PNG to JPG</a> or <a href="/png-to-webp">PNG to WebP</a>.</p>
<h2>WebP — Best All-Rounder for Fast Websites</h2>
<p>Modern WebP supports both lossy and lossless compression as well as transparency, typically delivering 25–35% smaller files than JPG at comparable visual quality. Batch-convert assets effortlessly with <a href="/jpg-to-webp">JPG to WebP</a>.</p>',
        ],
        [
            'slug' => 'how-to-remove-exif-gps-data-from-photos',
            'title' => 'How to Remove Hidden EXIF & GPS Data from Photos Before Sharing',
            'category_slug' => 'document-management',
            'excerpt' => 'Smartphone photos quietly store GPS coordinates, camera serial details, and timestamps. Here is how to inspect and strip them safely.',
            'focus_keyword' => 'remove exif data from photos',
            'author_name' => 'FilePro Editorial Team',
            'tags' => ['Privacy', 'EXIF', 'Images', 'Security'],
            'content' => '<p>Every time you snap a photo on a phone or DSLR, hidden metadata called EXIF is embedded inside the image file. While useful for organizing photo libraries, it can inadvertently leak sensitive information online.</p>
<h2>What Is Stored Inside EXIF Metadata?</h2>
<ul>
<li>Exact GPS latitude and longitude coordinates where the photo was taken.</li>
<li>Camera manufacturer, model, lens, and software version.</li>
<li>Date, time, shutter speed, ISO, and focal length.</li>
<li>Embedded thumbnail previews that sometimes retain pre-crop details.</li>
</ul>
<h2>Inspect and Clean Your Images Locally</h2>
<p>Before uploading product shots, classified listings, or personal photos publicly, inspect them with our <a href="/image-metadata-viewer">Image Metadata Viewer</a>, then create a clean metadata-free copy using the <a href="/exif-data-remover">EXIF Data Remover</a>. Working with PDFs instead? Run <a href="/verify-pdf-metadata">Verify PDF Metadata</a> to audit document tags as well.</p>',
        ],
        [
            'slug' => 'best-practices-for-combining-and-organizing-pdfs',
            'title' => '7 Smart Tips for Merging, Splitting, and Organizing PDF Files',
            'category_slug' => 'productivity',
            'excerpt' => 'Turn messy scanned receipts, multi-author decks, and contract packets into clean, numbered, shareable PDF documents.',
            'focus_keyword' => 'merge and organize pdf files',
            'author_name' => 'FilePro Editorial Team',
            'tags' => ['PDF', 'Merge', 'Split', 'Tutorials'],
            'content' => '<p>Whether you are preparing a visa packet, compiling monthly invoices, or turning in a thesis, neat PDF organization saves everyone time.</p>
<ol>
<li><strong>Combine images and PDFs cleanly:</strong> Convert receipts using <a href="/jpg-to-pdf">JPG to PDF</a> first, then unify everything in <a href="/merge-pdf">Merge PDF</a>.</li>
<li><strong>Fix sideways scans:</strong> Open <a href="/rotate-pdf">Rotate PDF</a> to straighten landscape pages permanently.</li>
<li><strong>Delete cover junk or blank scans:</strong> Click unwanted thumbnails away with <a href="/delete-pdf-pages">Delete PDF Pages</a>.</li>
<li><strong>Standardize page sizes:</strong> Mix of Letter and A4? Align every page cleanly with <a href="/resize-pdf">Resize PDF Pages</a>.</li>
<li><strong>Stamp clear page numbers:</strong> Make long packets easy to reference with <a href="/add-page-numbers">Add Page Numbers</a>.</li>
<li><strong>Apply a protective watermark:</strong> Label drafts or confidential copies using <a href="/add-watermark">Add Watermark to PDF</a>.</li>
<li><strong>Keep file sizes reasonable:</strong> Finish with <a href="/recommended-pdf-compression">Recommended PDF Compression</a> so emails send effortlessly.</li>
</ol>',
        ],
    ];
}
