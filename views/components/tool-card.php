<?php
$isImageCat = ($toolItem['category_slug'] ?? '') === 'image-tools';
$slug = (string) $toolItem['slug'];
?>
<div class="tool-card-wrap" style="position:relative;">
    <a href="/<?= e($slug) ?>" class="tool-card" data-tool-slug="<?= e($slug) ?>" data-tool-name="<?= e($toolItem['name']) ?>">
        <div class="tool-card-top">
            <div class="tool-icon <?= $isImageCat ? 'image-cat' : '' ?>">
                <?= icon((string) ($toolItem['icon'] ?? 'file-text'), 'icon', 22) ?>
            </div>
            <span class="badge <?= $isImageCat ? 'badge-secondary' : 'badge-primary' ?>"><?= $isImageCat ? 'Image' : 'PDF' ?></span>
        </div>
        <h3><?= e($toolItem['name']) ?></h3>
        <p><?= e($toolItem['short_description']) ?></p>
        <div class="tool-card-meta">
            <span><?= e($toolItem['subcategory'] ?? '') ?></span>
            <span style="color:var(--primary);font-weight:600;">Open →</span>
        </div>
    </a>
    <button type="button" class="fav-toggle" data-fav-slug="<?= e($slug) ?>" data-fav-name="<?= e($toolItem['name']) ?>" aria-label="Save <?= e($toolItem['name']) ?> to favorites" title="Favorite" style="position:absolute;top:14px;right:68px;z-index:2;">
        <?= icon('star', 'icon', 16) ?>
    </button>
</div>
