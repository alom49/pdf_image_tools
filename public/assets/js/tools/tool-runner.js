/* FilePro Tools — Tool Workspace Dispatcher */
(function () {
    'use strict';

    const cfg = window.__TOOL_CONFIG__;
    const root = document.getElementById('tool-mount-root');
    if (!cfg || !root) return;

    const allHandlers = Object.assign(
        {},
        (window.PdfEngine && window.PdfEngine.HANDLERS) || {},
        (window.PdfAdvancedEngine && window.PdfAdvancedEngine.HANDLERS) || {},
        (window.ImageEngine && window.ImageEngine.HANDLERS) || {},
        (window.ImageAdvancedEngine && window.ImageAdvancedEngine.HANDLERS) || {}
    );

    const mount = allHandlers[cfg.handler];
    if (typeof mount !== 'function') {
        const safeName = (window.ToolUI && window.ToolUI.esc) ? window.ToolUI.esc(cfg.handler) : String(cfg.handler || '').replace(/[&<>"']/g, '');
        root.innerHTML = `<div class="alert alert-warning"><span>Tool engine "${safeName}" could not be loaded. Please refresh the page.</span></div>`;
        return;
    }

    Promise.resolve(mount(root, cfg)).catch((err) => {
        console.error(err);
        root.innerHTML = window.ToolUI.alertHtml('error', 'Failed to initialize tool: ' + (err.message || err));
    });
})();
