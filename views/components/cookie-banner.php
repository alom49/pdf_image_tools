<?php if (setting('cookie_consent_enabled', '1') === '1'): ?>
<div id="cookie-banner" class="cookie-banner" role="region" aria-label="Cookie consent">
    <p><?= e(setting('cookie_consent_text')) ?> <a href="/cookie-policy">Learn more</a></p>
    <div style="display:flex;gap:8px;flex-shrink:0;">
        <button type="button" class="btn btn-outline btn-sm" id="cookie-essential-btn">Essential Only</button>
        <button type="button" class="btn btn-primary btn-sm" id="cookie-accept-btn">Accept All</button>
    </div>
</div>
<?php endif; ?>
