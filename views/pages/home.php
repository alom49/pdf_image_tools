<?php $adLocation = 'home_top'; require VIEWS_PATH . '/components/ad-slot.php'; ?>

<section class="hero">
    <div class="container">
        <div class="hero-inner">
            <h1>Your All-in-One PDF &amp; Image Toolkit</h1>
            <p class="hero-sub">Convert, compress, edit and manage your documents and images online. Fast, secure and completely free.</p>

            <div class="hero-search-wrap">
                <form action="/all-tools" method="get" class="hero-search-box" role="search">
                    <?= icon('search', 'icon', 20) ?>
                    <input type="search" id="hero-search-input" name="q" placeholder="Search for a tool... (e.g., Merge PDF, Compress JPG, QR Code)" autocomplete="off" aria-label="Search for a tool">
                    <button type="submit" class="btn btn-primary btn-sm">Search</button>
                </form>
                <div id="hero-search-dropdown" class="search-dropdown" aria-live="polite"></div>
            </div>

            <div class="quick-cats">
                <a href="/pdf-tools" class="cat-pill"><?= icon('file-text', 'icon', 16) ?> PDF Tools</a>
                <a href="/image-tools" class="cat-pill"><?= icon('image', 'icon', 16) ?> Image Tools</a>
                <a href="/merge-pdf" class="cat-pill"><?= icon('merge', 'icon', 16) ?> Merge PDF</a>
                <a href="/compress-pdf" class="cat-pill"><?= icon('minimize', 'icon', 16) ?> Compress PDF</a>
                <a href="/jpg-to-pdf" class="cat-pill"><?= icon('file-image', 'icon', 16) ?> JPG to PDF</a>
                <a href="/bulk-image-compression" class="cat-pill"><?= icon('zap', 'icon', 16) ?> Image Compressor</a>
            </div>

            <div class="hero-dropzone" id="hero-dropzone" tabindex="0" role="button" aria-label="Drop a PDF or image to find matching tools">
                <div class="hero-drop-info">
                    <div class="hero-drop-icon"><?= icon('upload-cloud', 'icon', 24) ?></div>
                    <div>
                        <strong>Drop a file to jump straight to the right tool</strong>
                        <span>Supports PDF, JPG, PNG, WebP, HEIC, SVG, DOCX, XLSX &amp; PPTX</span>
                    </div>
                </div>
                <span class="btn btn-outline btn-sm">Browse File</span>
                <input type="file" id="hero-file-input" class="sr-only" accept=".pdf,.jpg,.jpeg,.png,.webp,.bmp,.gif,.svg,.heic,.docx,.xlsx,.pptx,.txt,.html">
            </div>
            <div id="hero-quick-results" class="hero-quick-results" aria-live="polite"></div>
        </div>
    </div>
</section>

<div class="container">
    <?php $adLocation = 'home_below_hero'; require VIEWS_PATH . '/components/ad-slot.php'; ?>
</div>

<!-- Personalized localStorage section (hidden until user has recent/favorite tools) -->
<section class="section" id="personal-tools-section" style="display:none;padding-bottom:10px;">
    <div class="container">
        <div id="favorite-tools-wrap" style="display:none;margin-bottom:20px;">
            <h3 style="font-size:1rem;margin-bottom:8px;display:flex;align-items:center;gap:6px;"><?= icon('star', 'icon', 16) ?> Your Favorite Tools</h3>
            <div class="history-chips" id="favorite-tools-list"></div>
        </div>
        <div id="recent-tools-wrap" style="display:none;">
            <h3 style="font-size:1rem;margin-bottom:8px;display:flex;align-items:center;gap:6px;"><?= icon('clock', 'icon', 16) ?> Recently Used</h3>
            <div class="history-chips" id="recent-tools-list"></div>
        </div>
    </div>
</section>

<!-- Popular Tools -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Most Popular Tools</h2>
                <p>Quick access to the everyday PDF and image utilities users reach for most.</p>
            </div>
            <a href="/all-tools" class="btn btn-outline btn-sm">View All <?= (int) $totalTools ?> Tools →</a>
        </div>
        <div class="tools-grid">
            <?php foreach ($popular as $toolItem): ?>
                <?php require VIEWS_PATH . '/components/tool-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<div class="container">
    <?php $adLocation = 'home_between_categories'; require VIEWS_PATH . '/components/ad-slot.php'; ?>
</div>

<!-- PDF Tools Preview -->
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>PDF Tools Suite</h2>
                <p>Convert, merge, split, compress, edit, protect, OCR, and inspect PDF documents effortlessly.</p>
            </div>
            <a href="/pdf-tools" class="btn btn-primary btn-sm">Explore All PDF Tools →</a>
        </div>
        <div class="tools-grid">
            <?php foreach ($pdfTools as $toolItem): ?>
                <?php require VIEWS_PATH . '/components/tool-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Image Tools Preview -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Image Tools Suite</h2>
                <p>Convert formats, compress in bulk, resize, crop, edit, remove backgrounds, and generate codes.</p>
            </div>
            <a href="/image-tools" class="btn btn-outline btn-sm">Explore All Image Tools →</a>
        </div>
        <div class="tools-grid">
            <?php foreach ($imgTools as $toolItem): ?>
                <?php require VIEWS_PATH . '/components/tool-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Advanced Power Tools Showcase -->
<?php if (!empty($advancedTools)): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Advanced Power Tools</h2>
                <p>Pro-grade utilities for signing contracts, filling forms, legal Bates numbering, booklet imposition, SVG minification, visual diffing, and more—all locally in your browser.</p>
            </div>
            <a href="/all-tools" class="btn btn-primary btn-sm">Browse All <?= (int) $totalTools ?> Tools →</a>
        </div>
        <div class="tools-grid">
            <?php foreach ($advancedTools as $toolItem): ?>
                <?php require VIEWS_PATH . '/components/tool-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Why FilePro Tools -->
<section class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Why Choose <?= e(setting('site_name', 'FilePro Tools')) ?>?</h2>
                <p>Engineered for speed, privacy, and reliability across desktop and mobile browsers.</p>
            </div>
        </div>
        <div class="features-grid">
            <div class="feature-card">
                <div class="f-icon"><?= icon('shield-check', 'icon', 22) ?></div>
                <h3>Private by Design</h3>
                <p>Files are processed locally inside your browser whenever possible—no unnecessary uploads or permanent document storage.</p>
            </div>
            <div class="feature-card">
                <div class="f-icon"><?= icon('zap', 'icon', 22) ?></div>
                <h3>Fast Local Processing</h3>
                <p>Zero server queues. Only the exact libraries required by your selected tool are loaded for snappy page speed.</p>
            </div>
            <div class="feature-card">
                <div class="f-icon"><?= icon('globe', 'icon', 22) ?></div>
                <h3>Works on Every Device</h3>
                <p>Fully responsive experience on Windows, macOS, Linux, iOS, and Android with no software installation needed.</p>
            </div>
            <div class="feature-card">
                <div class="f-icon"><?= icon('check-circle', 'icon', 22) ?></div>
                <h3>Clean &amp; Free Utilities</h3>
                <p>No mandatory signup walls, no fake buttons, and no surprise watermarks stamped onto your finished files.</p>
            </div>
        </div>
    </div>
</section>

<!-- Latest Blog Guides -->
<?php if (!empty($latestPosts)): ?>
<section class="section section-alt">
    <div class="container">
        <div class="section-header">
            <div>
                <h2>Guides &amp; Productivity Tips</h2>
                <p>Learn how to optimize PDFs, pick the right image formats, and protect your digital privacy.</p>
            </div>
            <a href="/blog" class="btn btn-outline btn-sm">Visit Blog →</a>
        </div>
        <div class="blog-grid">
            <?php foreach ($latestPosts as $post): ?>
            <article class="blog-card">
                <a href="/blog/<?= e($post['slug']) ?>" class="blog-card-thumb">
                    <?= e($post['category_name'] ?: 'Guide') ?>
                </a>
                <div class="blog-card-body">
                    <span class="badge badge-primary" style="align-self:flex-start;"><?= e($post['category_name'] ?: 'Article') ?></span>
                    <h3><a href="/blog/<?= e($post['slug']) ?>"><?= e($post['title']) ?></a></h3>
                    <p><?= e($post['excerpt']) ?></p>
                    <div class="blog-card-meta">
                        <span><?= e(date('M j, Y', strtotime($post['published_at'] ?: $post['created_at']))) ?></span>
                        <span><?= reading_time((string) $post['content']) ?> min read</span>
                    </div>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<div class="container">
    <?php $adLocation = 'home_before_footer'; require VIEWS_PATH . '/components/ad-slot.php'; ?>
</div>
