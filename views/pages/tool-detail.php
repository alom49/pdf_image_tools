<?php
$isPdf = ($tool['category_slug'] ?? '') === 'pdf-tools';
$adTopLoc = $isPdf ? 'pdf_below_heading' : '';
$adMidLoc = $isPdf ? 'pdf_below_upload' : '';
$adBottomLoc = $isPdf ? 'pdf_below_result' : 'image_below_tool';

$toolConfig = [
    'slug' => $tool['slug'],
    'name' => $tool['name'],
    'handler' => $tool['handler_key'],
    'category' => $tool['category_slug'],
    'supportedFormats' => $tool['supported_formats'],
    'accept' => $tool['accept_attr'],
    'multiple' => (bool) $tool['multiple_files'],
    'maxFiles' => (int) $limits['maxFiles'],
    'maxSingleMb' => (int) $limits['maxSingleMb'],
    'maxTotalMb' => (int) $limits['maxTotalMb'],
    'processingMode' => $tool['processing_mode'],
    'serverDependency' => $tool['server_dependency'],
    'serverCaps' => $serverCaps,
];
$extraScripts = [
    asset('js/lib-loader.js'),
    asset('js/tool-common.js'),
    asset('js/tools/pdf-engine.js'),
    asset('js/tools/pdf-advanced.js'),
    asset('js/tools/image-engine.js'),
    asset('js/tools/image-advanced.js'),
    asset('js/tools/tool-runner.js'),
];
?>
<div class="container" style="padding-bottom:48px;">
    <?php require VIEWS_PATH . '/components/breadcrumbs.php'; ?>

    <div class="tool-page-header">
        <h1><?= e($tool['name']) ?></h1>
        <p><?= e($tool['short_description']) ?></p>
        <div class="tool-meta-bar">
            <span class="badge <?= $isPdf ? 'badge-primary' : 'badge-secondary' ?>"><?= e($tool['subcategory']) ?></span>
            <?php if (!empty($tool['supported_formats'])): ?>
            <span class="badge">Formats: <?= e($tool['supported_formats']) ?></span>
            <?php endif; ?>
            <span class="badge badge-success"><?= icon('shield-check', 'icon', 13) ?> Browser-Private</span>
            <button type="button" class="chip" id="share-tool-btn" data-url="<?= e(app_url('/' . $tool['slug'])) ?>" data-title="<?= e($tool['name']) ?>">
                <?= icon('link', 'icon', 13) ?> Copy Link
            </button>
            <button type="button" class="chip fav-toggle" data-fav-slug="<?= e($tool['slug']) ?>" data-fav-name="<?= e($tool['name']) ?>">
                <?= icon('star', 'icon', 13) ?> Save
            </button>
        </div>
    </div>

    <?php if ($adTopLoc !== ''): ?>
        <?php $adLocation = $adTopLoc; require VIEWS_PATH . '/components/ad-slot.php'; ?>
    <?php endif; ?>

    <!-- Interactive Tool Workspace (Hydrated by JS Tool Runner) -->
    <section class="tool-workspace" id="tool-workspace" aria-label="<?= e($tool['name']) ?> tool workspace">
        <div id="tool-mount-root">
            <div style="text-align:center;padding:36px;color:var(--text-subtle);">
                Loading interactive tool interface...
            </div>
        </div>
    </section>

    <script>
        window.__TOOL_CONFIG__ = <?= json_encode($toolConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?>;
    </script>

    <?php if ($adMidLoc !== ''): ?>
        <?php $adLocation = $adMidLoc; require VIEWS_PATH . '/components/ad-slot.php'; ?>
    <?php endif; ?>

    <?php $adLocation = $adBottomLoc; require VIEWS_PATH . '/components/ad-slot.php'; ?>

    <!-- Session Download History -->
    <section id="session-history-box" class="prose-card" style="display:none;padding:18px 22px;">
        <h3 style="margin:0 0 8px;font-size:1rem;">Session Download History</h3>
        <div id="session-history-list" class="history-chips"></div>
    </section>

    <div class="content-layout">
        <div>
            <!-- How to Use -->
            <?php if (!empty($steps)): ?>
            <section class="prose-card">
                <h2>How to Use <?= e($tool['name']) ?></h2>
                <ol class="steps-list">
                    <?php foreach ($steps as $step): ?>
                        <li><?= e((string) $step) ?></li>
                    <?php endforeach; ?>
                </ol>
            </section>
            <?php endif; ?>

            <!-- Original SEO Overview -->
            <?php if (!empty($tool['long_description'])): ?>
            <section class="prose-card">
                <h2>About <?= e($tool['name']) ?></h2>
                <?= $tool['long_description'] ?>
            </section>
            <?php endif; ?>

            <!-- FAQ -->
            <?php if (!empty($faqs)): ?>
            <section class="prose-card">
                <h2>Frequently Asked Questions</h2>
                <?php foreach ($faqs as $idx => $faq): ?>
                <details class="faq-item" <?= $idx === 0 ? 'open' : '' ?>>
                    <summary><?= e($faq['q']) ?> <?= icon('chevron-down', 'icon', 16) ?></summary>
                    <div class="faq-body"><?= e($faq['a']) ?></div>
                </details>
                <?php endforeach; ?>
            </section>
            <?php endif; ?>
        </div>

        <aside>
            <?php $adLocation = 'sidebar_desktop'; require VIEWS_PATH . '/components/ad-slot.php'; ?>

            <div class="prose-card" style="padding:20px;">
                <h3 style="margin-top:0;font-size:1.02rem;">Tool Details</h3>
                <ul style="list-style:none;padding:0;margin:0;font-size:0.88rem;color:var(--text-muted);display:grid;gap:8px;">
                    <li><strong>Mode:</strong> <?= $tool['processing_mode'] === 'client' ? '100% Client-Side' : 'Hybrid (Browser + Optional Server)' ?></li>
                    <li><strong>Formats:</strong> <?= e($tool['supported_formats'] ?: 'Any / Text') ?></li>
                    <li><strong>Max File Size:</strong> <?= (int) $limits['maxSingleMb'] ?> MB</li>
                    <li><strong>Batch Limit:</strong> <?= (int) $limits['maxFiles'] ?> file<?= (int) $limits['maxFiles'] === 1 ? '' : 's' ?></li>
                    <?php if (!empty($tool['server_dependency'])): ?>
                    <li><strong>Optional Server Engine:</strong> <?= e($tool['server_dependency']) ?></li>
                    <?php endif; ?>
                </ul>
            </div>
        </aside>
    </div>

    <!-- Related Tools -->
    <?php if (!empty($related)): ?>
    <section style="margin-top:20px;">
        <div class="section-header">
            <div>
                <h2>Related Tools</h2>
                <p>More free utilities you may find helpful.</p>
            </div>
            <a href="/<?= e($tool['category_slug']) ?>" class="btn btn-outline btn-sm">View All →</a>
        </div>
        <div class="tools-grid tools-grid-3">
            <?php foreach ($related as $toolItem): ?>
                <?php require VIEWS_PATH . '/components/tool-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
</div>
