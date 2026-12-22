<?php
declare(strict_types=1);

/**
 * Complete PDF Tools Catalog (Conversion, Editing, Compression, Security, Utility).
 * Shared by MySQL SQL generator, SQLite local bootstrapper, and Admin Seeder.
 */
function pdf_tools_catalog(): array
{
    $pdfFaq = fn(string $name, string $extraQ = '', string $extraA = ''): array => array_values(array_filter([
        ['q' => "Is {$name} completely free to use?", 'a' => "Yes. You can use {$name} directly in your web browser for free with no account signup or software installation required."],
        ['q' => "Are my files private and secure when using {$name}?", 'a' => "Yes. Processing runs locally inside your browser using modern Web APIs, meaning your PDF documents are not uploaded to external servers for storage."],
        ['q' => 'What file sizes are supported?', 'a' => 'By default you can process individual files up to 50 MB (or up to 200 MB combined for multi-file operations), configurable from the site settings.'],
        $extraQ !== '' ? ['q' => $extraQ, 'a' => $extraA] : null,
    ]));

    $defaultSteps = fn(string $action, string $settings = 'Adjust any optional settings shown in the toolbar.'): array => [
        "Upload your file(s) by dragging and dropping them onto the upload box or clicking Browse Files.",
        $settings,
        "Click \"{$action}\" to process your document directly in your browser.",
        "Preview the result and click Download to save the finished file to your device.",
    ];

    $t = static function (
        string $slug,
        string $name,
        string $subcat,
        string $icon,
        string $short,
        string $formats,
        string $accept,
        string $handler,
        array $opts = []
    ) use ($pdfFaq, $defaultSteps): array {
        $multiple = $opts['multiple'] ?? false;
        $popular = $opts['popular'] ?? false;
        $featured = $opts['featured'] ?? false;
        $mode = $opts['mode'] ?? 'client';
        $requires = $opts['requires'] ?? null;
        $related = $opts['related'] ?? ['merge-pdf', 'compress-pdf', 'split-pdf', 'pdf-to-jpg'];
        $steps = $opts['steps'] ?? $defaultSteps($opts['btn'] ?? 'Process PDF', $opts['settings_tip'] ?? 'Configure the tool options to match your preferred output.');
        $faq = $opts['faq'] ?? $pdfFaq($name, $opts['extra_q'] ?? '', $opts['extra_a'] ?? '');
        $seoBody = $opts['seo_body'] ?? "<h3>What is {$name}?</h3><p>{$short} Built for speed, accuracy, and privacy, this browser-based utility removes the need for bulky desktop PDF software or risky third-party file uploads.</p><h3>Why use this tool?</h3><ul><li><strong>Fast browser processing:</strong> Operations run directly on your device with zero server queue delays.</li><li><strong>Private by design:</strong> Sensitive contracts, reports, and personal files remain on your computer.</li><li><strong>Cross-platform compatibility:</strong> Works smoothly on Windows, macOS, Linux, iOS, and Android browsers.</li><li><strong>No watermarks or registration:</strong> Export clean files immediately without creating an account.</li></ul><h3>Supported Formats &amp; Limits</h3><p>Accepted formats: <strong>{$formats}</strong>. Default limits allow single files up to 50 MB and up to 20 files per batch.</p>";

        return [
            'slug' => $slug,
            'name' => $name,
            'category_slug' => 'pdf-tools',
            'subcategory' => $subcat,
            'icon' => $icon,
            'short_description' => $short,
            'long_description' => $seoBody,
            'supported_formats' => $formats,
            'accept_attr' => $accept,
            'multiple_files' => $multiple ? 1 : 0,
            'max_files' => $opts['max_files'] ?? ($multiple ? 20 : 1),
            'max_file_size_mb' => $opts['max_mb'] ?? 50,
            'handler_key' => $handler,
            'processing_mode' => $mode,
            'server_dependency' => $requires,
            'is_popular' => $popular ? 1 : 0,
            'is_featured' => $featured ? 1 : 0,
            'seo_title' => "{$name} Online Free — Fast & Secure | FilePro Tools",
            'meta_description' => "{$short} Free online {$name} tool with instant browser processing, privacy protection, and no registration required.",
            'focus_keyword' => strtolower($name),
            'howto_json' => json_encode($steps, JSON_UNESCAPED_UNICODE),
            'faq_json' => json_encode($faq, JSON_UNESCAPED_UNICODE),
            'related_slugs' => json_encode($related, JSON_UNESCAPED_UNICODE),
            'aliases' => $opts['aliases'] ?? [],
        ];
    };

    return [
        // A. PDF Conversion Tools (15)
        $t('jpg-to-pdf', 'JPG to PDF', 'PDF Conversion', 'file-image', 'Convert one or multiple JPG/JPEG images into a clean, print-ready PDF document with custom page sizes, orientation, and margins.', 'JPG, JPEG', '.jpg,.jpeg,image/jpeg', 'images-to-pdf', [
            'multiple' => true, 'popular' => true, 'featured' => true, 'btn' => 'Convert to PDF',
            'settings_tip' => 'Drag thumbnails to reorder pages, then choose page size (A4, A3, Letter, Legal, or Original), orientation, margin, and image fit.',
            'related' => ['png-to-pdf', 'image-to-pdf', 'pdf-to-jpg', 'merge-pdf'],
            'extra_q' => 'Can I reorder images before creating the PDF?', 'extra_a' => 'Yes. Drag and drop the thumbnail cards into any order and remove unwanted images before converting.',
        ]),
        $t('png-to-pdf', 'PNG to PDF', 'PDF Conversion', 'file-image', 'Turn PNG screenshots, diagrams, and transparent graphics into high-resolution PDF pages with exact margin and layout control.', 'PNG', '.png,image/png', 'images-to-pdf', [
            'multiple' => true, 'btn' => 'Convert to PDF',
            'related' => ['jpg-to-pdf', 'webp-to-pdf', 'image-to-pdf', 'pdf-to-png'],
        ]),
        $t('webp-to-pdf', 'WebP to PDF', 'PDF Conversion', 'file-image', 'Convert modern WebP web images into universally shareable PDF documents without quality loss or extra software.', 'WebP', '.webp,image/webp', 'images-to-pdf', [
            'multiple' => true, 'btn' => 'Convert to PDF',
            'related' => ['jpg-to-pdf', 'png-to-pdf', 'webp-to-jpg', 'pdf-to-webp'],
        ]),
        $t('bmp-to-pdf', 'BMP to PDF', 'PDF Conversion', 'file-image', 'Package uncompressed BMP bitmap images into compact, portable PDF files right inside your browser.', 'BMP', '.bmp,image/bmp', 'images-to-pdf', [
            'multiple' => true, 'btn' => 'Convert to PDF',
            'related' => ['jpg-to-pdf', 'png-to-pdf', 'jpg-to-bmp', 'compress-pdf'],
        ]),
        $t('heic-to-pdf', 'HEIC to PDF', 'PDF Conversion', 'camera', 'Convert iPhone and iPad HEIC/HEIF photos straight into organized multi-page PDF documents.', 'HEIC, HEIF', '.heic,.heif,image/heic,image/heif', 'heic-to-pdf', [
            'multiple' => true, 'btn' => 'Convert HEIC to PDF',
            'related' => ['heic-to-jpg', 'heic-to-png', 'jpg-to-pdf', 'image-to-pdf'],
        ]),
        $t('word-to-pdf', 'Word to PDF', 'PDF Conversion', 'file-text', 'Convert .docx Word documents into clean, shareable PDF files directly in your browser with formatting preservation for text, headings, lists, and tables.', 'DOCX', '.docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'word-to-pdf', [
            'popular' => true, 'mode' => 'hybrid', 'requires' => 'libreoffice (optional for complex layouts)', 'btn' => 'Convert to PDF',
            'related' => ['excel-to-pdf', 'powerpoint-to-pdf', 'text-to-pdf', 'merge-pdf'],
            'extra_q' => 'Does this preserve complex Word macros or custom fonts?', 'extra_a' => 'Browser-based DOCX conversion preserves paragraphs, headings, bold/italic styles, lists, and tables. For pixel-exact proprietary fonts, server LibreOffice mode can be enabled on supported VPS hosting.',
        ]),
        $t('excel-to-pdf', 'Excel to PDF', 'PDF Conversion', 'file-spreadsheet', 'Transform Excel spreadsheets (.xlsx, .xls, .csv) into formatted PDF tables ready for printing and sharing.', 'XLSX, XLS, CSV', '.xlsx,.xls,.csv', 'excel-to-pdf', [
            'mode' => 'hybrid', 'requires' => 'libreoffice (optional for charts/macros)', 'btn' => 'Convert to PDF',
            'related' => ['word-to-pdf', 'powerpoint-to-pdf', 'html-to-pdf', 'compress-pdf'],
        ]),
        $t('powerpoint-to-pdf', 'PowerPoint to PDF', 'PDF Conversion', 'presentation', 'Extract and convert .pptx presentation slides into printable PDF slide decks directly in your browser.', 'PPTX', '.pptx,application/vnd.openxmlformats-officedocument.presentationml.presentation', 'powerpoint-to-pdf', [
            'mode' => 'hybrid', 'requires' => 'libreoffice (optional for complex slide themes)', 'btn' => 'Convert to PDF',
            'related' => ['word-to-pdf', 'excel-to-pdf', 'pdf-to-jpg', 'merge-pdf'],
        ]),
        $t('html-to-pdf', 'HTML to PDF', 'PDF Conversion', 'file-code', 'Convert HTML markup or uploaded .html files into crisp, styled PDF documents with custom page sizes and margins.', 'HTML, HTM', '.html,.htm,text/html', 'html-to-pdf', [
            'btn' => 'Generate PDF',
            'related' => ['text-to-pdf', 'pdf-to-html', 'word-to-pdf', 'compress-pdf'],
        ]),
        $t('text-to-pdf', 'Text to PDF', 'PDF Conversion', 'type', 'Turn plain text or .txt files into cleanly formatted PDF documents with adjustable fonts, line height, margins, and page sizes.', 'TXT or pasted text', '.txt,text/plain', 'text-to-pdf', [
            'btn' => 'Create PDF',
            'related' => ['html-to-pdf', 'pdf-to-text', 'word-to-pdf', 'add-page-numbers'],
        ]),
        $t('pdf-to-jpg', 'PDF to JPG', 'PDF Conversion', 'file-image', 'Convert every PDF page into high-quality JPG images at selectable DPI resolution and download individually or as a single ZIP archive.', 'PDF', '.pdf,application/pdf', 'pdf-to-image', [
            'popular' => true, 'featured' => true, 'btn' => 'Convert to JPG',
            'related' => ['pdf-to-png', 'pdf-to-webp', 'jpg-to-pdf', 'compress-jpg'],
        ]),
        $t('pdf-to-png', 'PDF to PNG', 'PDF Conversion', 'file-image', 'Render PDF pages into crisp, lossless PNG images ideal for slides, documents, and web publishing.', 'PDF', '.pdf,application/pdf', 'pdf-to-image', [
            'btn' => 'Convert to PNG',
            'related' => ['pdf-to-jpg', 'pdf-to-webp', 'png-to-pdf', 'compress-png'],
        ]),
        $t('pdf-to-webp', 'PDF to WebP', 'PDF Conversion', 'file-image', 'Export PDF pages as lightweight, modern WebP images optimized for fast websites and blogs.', 'PDF', '.pdf,application/pdf', 'pdf-to-image', [
            'btn' => 'Convert to WebP',
            'related' => ['pdf-to-jpg', 'pdf-to-png', 'webp-to-pdf', 'compress-webp'],
        ]),
        $t('pdf-to-text', 'PDF to Text', 'PDF Conversion', 'file-text', 'Extract clean, readable plain text from any text-based PDF document with page breaks, instant preview, copy, and .txt download.', 'PDF', '.pdf,application/pdf', 'pdf-to-text', [
            'btn' => 'Extract Text',
            'related' => ['pdf-to-html', 'pdf-ocr', 'text-to-pdf', 'pdf-to-searchable-pdf'],
        ]),
        $t('pdf-to-html', 'PDF to HTML', 'PDF Conversion', 'file-code', 'Convert PDF text and page structure into clean, semantic HTML markup ready to preview or download.', 'PDF', '.pdf,application/pdf', 'pdf-to-html', [
            'btn' => 'Convert to HTML',
            'related' => ['html-to-pdf', 'pdf-to-text', 'pdf-viewer', 'pdf-metadata-viewer'],
        ]),

        // B. PDF Editing Tools (16)
        $t('merge-pdf', 'Merge PDF', 'PDF Editing', 'merge', 'Combine multiple PDF documents into a single file in seconds. Drag and drop files to arrange the exact order before merging.', 'PDF', '.pdf,application/pdf', 'merge-pdf', [
            'multiple' => true, 'popular' => true, 'featured' => true, 'btn' => 'Merge PDF Files',
            'settings_tip' => 'Drag uploaded PDF cards to set the final document order. You can also remove any file before merging.',
            'related' => ['split-pdf', 'organize-pdf', 'compress-pdf', 'rotate-pdf'],
        ]),
        $t('split-pdf', 'Split PDF', 'PDF Editing', 'split', 'Split a multi-page PDF into separate files by custom page ranges, every N pages, or individual single-page PDFs bundled in a ZIP.', 'PDF', '.pdf,application/pdf', 'split-pdf', [
            'popular' => true, 'featured' => true, 'btn' => 'Split PDF',
            'related' => ['merge-pdf', 'extract-pdf-pages', 'delete-pdf-pages', 'organize-pdf'],
        ]),
        $t('organize-pdf', 'Organize PDF Pages', 'PDF Editing', 'layers', 'Visually reorder, rotate, and delete PDF pages using drag-and-drop page thumbnails before exporting your cleaned document.', 'PDF', '.pdf,application/pdf', 'organize-pdf', [
            'popular' => true, 'btn' => 'Save Organized PDF',
            'related' => ['rearrange-pdf', 'delete-pdf-pages', 'rotate-pdf', 'merge-pdf'],
        ]),
        $t('delete-pdf-pages', 'Delete PDF Pages', 'PDF Editing', 'trash', 'Remove unwanted or blank pages from any PDF with a simple click on each page thumbnail.', 'PDF', '.pdf,application/pdf', 'delete-pdf-pages', [
            'btn' => 'Delete Selected Pages',
            'related' => ['extract-pdf-pages', 'organize-pdf', 'split-pdf', 'compress-pdf'],
        ]),
        $t('extract-pdf-pages', 'Extract PDF Pages', 'PDF Editing', 'scissors', 'Select specific pages visually or by range and export them as a brand-new standalone PDF document.', 'PDF', '.pdf,application/pdf', 'extract-pdf-pages', [
            'btn' => 'Extract Pages',
            'related' => ['pdf-page-extractor', 'split-pdf', 'delete-pdf-pages', 'merge-pdf'],
        ]),
        $t('rotate-pdf', 'Rotate PDF', 'PDF Editing', 'rotate-cw', 'Rotate individual pages or an entire PDF document 90°, 180°, or 270° clockwise and save the corrected orientation permanently.', 'PDF', '.pdf,application/pdf', 'rotate-pdf', [
            'popular' => true, 'btn' => 'Rotate & Download',
            'related' => ['organize-pdf', 'crop-pdf', 'resize-pdf', 'merge-pdf'],
        ]),
        $t('rearrange-pdf', 'Rearrange PDF Pages', 'PDF Editing', 'move', 'Quickly change the sequence of PDF pages with intuitive drag-and-drop reordering and live thumbnail previews.', 'PDF', '.pdf,application/pdf', 'organize-pdf', [
            'btn' => 'Save New Order',
            'related' => ['organize-pdf', 'merge-pdf', 'split-pdf', 'add-page-numbers'],
        ]),
        $t('add-page-numbers', 'Add Page Numbers', 'PDF Editing', 'hash', 'Stamp customizable page numbers onto your PDF with position, format, starting number, font size, margin, and color options.', 'PDF', '.pdf,application/pdf', 'add-page-numbers', [
            'btn' => 'Add Page Numbers',
            'related' => ['add-watermark', 'add-text-to-pdf', 'merge-pdf', 'organize-pdf'],
        ]),
        $t('add-watermark', 'Add Watermark to PDF', 'PDF Editing', 'stamp', 'Protect documents with diagonal text or image logo watermarks featuring adjustable opacity, size, angle, color, and page selection.', 'PDF', '.pdf,application/pdf', 'add-watermark', [
            'popular' => true, 'btn' => 'Apply Watermark',
            'aliases' => ['add-watermark-pdf'],
            'related' => ['protect-pdf', 'add-page-numbers', 'add-image-to-pdf', 'flatten-pdf'],
        ]),
        $t('add-text-to-pdf', 'Add Text to PDF', 'PDF Editing', 'type', 'Overlay custom text annotations, labels, dates, or notes onto any PDF page with live visual placement preview.', 'PDF', '.pdf,application/pdf', 'add-text-to-pdf', [
            'btn' => 'Save PDF with Text',
            'related' => ['add-image-to-pdf', 'add-watermark', 'add-page-numbers', 'flatten-pdf'],
        ]),
        $t('add-image-to-pdf', 'Add Image to PDF', 'PDF Editing', 'image', 'Place logos, stamps, signatures, or photos onto any page of your PDF with exact size, opacity, and drag placement.', 'PDF', '.pdf,application/pdf', 'add-image-to-pdf', [
            'btn' => 'Insert Image & Save',
            'related' => ['add-text-to-pdf', 'add-watermark', 'jpg-to-pdf', 'flatten-pdf'],
        ]),
        $t('crop-pdf', 'Crop PDF', 'PDF Editing', 'crop', 'Trim excess white margins or crop PDF pages to custom dimensions with instant live margin preview.', 'PDF', '.pdf,application/pdf', 'crop-pdf', [
            'btn' => 'Crop PDF Pages',
            'related' => ['resize-pdf', 'rotate-pdf', 'compress-pdf', 'organize-pdf'],
        ]),
        $t('resize-pdf', 'Resize PDF Pages', 'PDF Editing', 'maximize', 'Standardize PDF page sizes to A4, A3, A5, Letter, Legal, or custom millimeter dimensions while scaling content cleanly.', 'PDF', '.pdf,application/pdf', 'resize-pdf', [
            'btn' => 'Resize PDF',
            'related' => ['crop-pdf', 'rotate-pdf', 'compress-pdf', 'jpg-to-pdf'],
        ]),
        $t('unlock-pdf', 'Unlock PDF', 'PDF Editing', 'unlock', 'Remove password restrictions from an authorized PDF document when you supply the valid password.', 'PDF', '.pdf,application/pdf', 'unlock-pdf', [
            'btn' => 'Unlock PDF',
            'related' => ['remove-pdf-password', 'protect-pdf', 'verify-pdf-metadata', 'flatten-pdf'],
            'extra_q' => 'Can this unlock a PDF without the password?', 'extra_a' => 'No. For legal and security compliance, unlocking requires the valid password provided by an authorized user.',
        ]),
        $t('protect-pdf', 'Protect PDF', 'PDF Security', 'lock', 'Encrypt and lock your PDF document with a password directly in your browser using standard PDF security (or server qpdf when available).', 'PDF', '.pdf,application/pdf', 'protect-pdf', [
            'popular' => true, 'btn' => 'Protect PDF',
            'aliases' => ['add-password-to-pdf', 'protect-pdf-with-password'],
            'related' => ['unlock-pdf', 'remove-pdf-password', 'add-watermark', 'redact-pdf'],
        ]),
        $t('remove-pdf-password', 'Remove PDF Password', 'PDF Security', 'unlock', 'Save an unlocked copy of a password-protected PDF you are authorized to access by entering its current password.', 'PDF', '.pdf,application/pdf', 'unlock-pdf', [
            'btn' => 'Remove Password',
            'related' => ['unlock-pdf', 'protect-pdf', 'pdf-metadata-viewer', 'compress-pdf'],
        ]),

        // C. PDF Compression Tools (5)
        $t('compress-pdf', 'Compress PDF', 'PDF Compression', 'minimize', 'Reduce PDF file size while keeping text and images readable. Choose Extreme, Recommended, Low, or Custom compression and compare exact savings.', 'PDF', '.pdf,application/pdf', 'compress-pdf', [
            'popular' => true, 'featured' => true, 'btn' => 'Compress PDF',
            'related' => ['extreme-pdf-compression', 'recommended-pdf-compression', 'low-pdf-compression', 'custom-pdf-compression'],
            'extra_q' => 'How does browser PDF compression work?', 'extra_a' => 'Pages are optimized by re-encoding embedded visuals at your chosen DPI and JPEG quality, allowing you to see the exact before/after size reduction immediately.',
        ]),
        $t('extreme-pdf-compression', 'Extreme PDF Compression', 'PDF Compression', 'minimize', 'Shrink heavy PDFs as much as possible for strict email attachments and web upload portals using aggressive image optimization.', 'PDF', '.pdf,application/pdf', 'compress-pdf-extreme', [
            'btn' => 'Apply Extreme Compression',
            'related' => ['compress-pdf', 'recommended-pdf-compression', 'custom-pdf-compression', 'pdf-size-checker'],
        ]),
        $t('recommended-pdf-compression', 'Recommended PDF Compression', 'PDF Compression', 'minimize', 'Balance sharp visual clarity and compact file size—ideal for everyday business reports, resumes, and invoices.', 'PDF', '.pdf,application/pdf', 'compress-pdf-recommended', [
            'btn' => 'Compress (Recommended)',
            'related' => ['compress-pdf', 'extreme-pdf-compression', 'low-pdf-compression', 'merge-pdf'],
        ]),
        $t('low-pdf-compression', 'Low PDF Compression', 'PDF Compression', 'minimize', 'Lightly optimize PDFs to trim unnecessary bytes while preserving near-original visual sharpness for printing.', 'PDF', '.pdf,application/pdf', 'compress-pdf-low', [
            'btn' => 'Apply Low Compression',
            'related' => ['compress-pdf', 'recommended-pdf-compression', 'custom-pdf-compression', 'pdf-metadata-viewer'],
        ]),
        $t('custom-pdf-compression', 'Custom PDF Compression', 'PDF Compression', 'sliders', 'Fine-tune PDF compression with exact DPI scale, JPEG quality percentage, and optional grayscale conversion.', 'PDF', '.pdf,application/pdf', 'compress-pdf-custom', [
            'btn' => 'Compress with Custom Settings',
            'related' => ['compress-pdf', 'extreme-pdf-compression', 'recommended-pdf-compression', 'pdf-size-checker'],
        ]),

        // D. PDF Security Tools (3 additional; Protect, Remove Password, Watermark above)
        $t('redact-pdf', 'Redact PDF', 'PDF Security', 'eye-off', 'Permanently black out sensitive text, numbers, or images by drawing redaction boxes and flattening pages so hidden content cannot be copied.', 'PDF', '.pdf,application/pdf', 'redact-pdf', [
            'btn' => 'Apply Permanent Redaction',
            'related' => ['flatten-pdf', 'protect-pdf', 'add-watermark', 'verify-pdf-metadata'],
            'extra_q' => 'Does this truly remove underlying text?', 'extra_a' => 'Yes. Redacted pages are burned into flat raster images before rebuilding the PDF, ensuring covered text cannot be highlighted or extracted.',
        ]),
        $t('flatten-pdf', 'Flatten PDF', 'PDF Security', 'layers', 'Flatten interactive PDF form fields, checkboxes, and annotations into permanent non-editable document content.', 'PDF', '.pdf,application/pdf', 'flatten-pdf', [
            'btn' => 'Flatten PDF',
            'related' => ['redact-pdf', 'protect-pdf', 'add-watermark', 'compress-pdf'],
        ]),
        $t('verify-pdf-metadata', 'Verify PDF Metadata', 'PDF Security', 'shield-check', 'Audit PDF document metadata, encryption status, creator/producer tags, embedded JavaScript flags, and form indicators for security reviews.', 'PDF', '.pdf,application/pdf', 'pdf-metadata', [
            'btn' => 'Inspect Security Metadata',
            'related' => ['pdf-metadata-viewer', 'protect-pdf', 'flatten-pdf', 'pdf-size-checker'],
        ]),

        // E. PDF Utility Tools (10)
        $t('pdf-page-counter', 'PDF Page Counter', 'PDF Utilities', 'hash', 'Instantly count total pages across one or multiple PDF files with per-file breakdowns and page dimension summaries.', 'PDF', '.pdf,application/pdf', 'pdf-page-counter', [
            'multiple' => true, 'btn' => 'Count Pages',
            'related' => ['pdf-size-checker', 'pdf-metadata-viewer', 'split-pdf', 'merge-pdf'],
        ]),
        $t('pdf-metadata-viewer', 'PDF Metadata Viewer', 'PDF Utilities', 'info', 'View, edit, or completely strip PDF title, author, subject, keywords, creator, producer, and creation date metadata.', 'PDF', '.pdf,application/pdf', 'pdf-metadata', [
            'btn' => 'Inspect Metadata',
            'related' => ['verify-pdf-metadata', 'pdf-size-checker', 'pdf-page-counter', 'exif-data-remover'],
        ]),
        $t('pdf-size-checker', 'PDF Size Checker', 'PDF Utilities', 'gauge', 'Analyze PDF file size, average KB per page, page dimensions, aspect ratios, and compression potential.', 'PDF', '.pdf,application/pdf', 'pdf-size-checker', [
            'multiple' => true, 'btn' => 'Analyze Size',
            'related' => ['compress-pdf', 'pdf-page-counter', 'pdf-metadata-viewer', 'image-size-checker'],
        ]),
        $t('pdf-repair', 'PDF Repair', 'PDF Utilities', 'wrench', 'Attempt best-effort recovery of corrupted or poorly formatted PDF files by rebuilding the page tree and cross-reference table.', 'PDF', '.pdf,application/pdf', 'pdf-repair', [
            'btn' => 'Attempt PDF Repair',
            'related' => ['compress-pdf', 'flatten-pdf', 'pdf-viewer', 'pdf-metadata-viewer'],
            'extra_q' => 'Can every damaged PDF be repaired?', 'extra_a' => 'Browser-based rebuilding recovers broken cross-reference tables and minor structural issues. Severely truncated or encrypted corrupt files may not be recoverable.',
        ]),
        $t('pdf-viewer', 'PDF Viewer', 'PDF Utilities', 'eye', 'Open and read PDF files right in your browser with page navigation, zoom, thumbnail sidebar, rotation, text search, and printing.', 'PDF', '.pdf,application/pdf', 'pdf-viewer', [
            'btn' => 'Open PDF',
            'related' => ['pdf-compare', 'pdf-to-text', 'pdf-metadata-viewer', 'rotate-pdf'],
        ]),
        $t('pdf-compare', 'PDF Compare', 'PDF Utilities', 'columns', 'Compare two PDF documents side by side with synchronized page viewing and line-by-line text difference highlighting.', 'PDF', '.pdf,application/pdf', 'pdf-compare', [
            'btn' => 'Compare Documents',
            'related' => ['pdf-viewer', 'pdf-to-text', 'pdf-metadata-viewer', 'merge-pdf'],
        ]),
        $t('pdf-page-extractor', 'PDF Page Extractor', 'PDF Utilities', 'scissors', 'Extract chosen pages from a PDF by clicking visual thumbnails or typing page ranges such as 1-3, 5, 8.', 'PDF', '.pdf,application/pdf', 'extract-pdf-pages', [
            'btn' => 'Extract Selected Pages',
            'related' => ['extract-pdf-pages', 'split-pdf', 'delete-pdf-pages', 'organize-pdf'],
        ]),
        $t('pdf-scanner-enhance', 'PDF Scanner Enhancement', 'PDF Utilities', 'scan', 'Clean up photographed or scanned PDF pages with adaptive brightness, contrast, sharpening, and black-and-white document enhancement.', 'PDF', '.pdf,application/pdf', 'pdf-scanner-enhance', [
            'btn' => 'Enhance Scanned PDF',
            'related' => ['pdf-ocr', 'pdf-to-searchable-pdf', 'compress-pdf', 'grayscale-converter'],
        ]),
        $t('pdf-ocr', 'PDF OCR', 'PDF Utilities', 'scan', 'Run optical character recognition (OCR) directly in your browser using Tesseract.js to extract editable text from scanned PDFs.', 'PDF', '.pdf,application/pdf', 'pdf-ocr', [
            'btn' => 'Run OCR Extraction',
            'related' => ['pdf-to-searchable-pdf', 'pdf-to-text', 'pdf-scanner-enhance', 'pdf-viewer'],
            'extra_q' => 'Does OCR require uploading my scanned PDF?', 'extra_a' => 'No. Tesseract.js downloads language data once and executes OCR locally in your browser via WebAssembly.',
        ]),
        $t('pdf-to-searchable-pdf', 'PDF to Searchable PDF', 'PDF Utilities', 'search', 'Convert scanned, image-only PDFs into searchable documents by embedding an invisible OCR text layer over every page.', 'PDF', '.pdf,application/pdf', 'pdf-to-searchable', [
            'btn' => 'Create Searchable PDF',
            'related' => ['pdf-ocr', 'pdf-to-text', 'pdf-scanner-enhance', 'compress-pdf'],
        ]),

        // F. Advanced PDF Tools (12)
        $t('pdf-signature', 'Sign PDF', 'Advanced PDF Tools', 'edit', 'Draw, type, or upload a transparent signature and place it accurately onto any PDF page with optional date and signer label.', 'PDF', '.pdf,application/pdf', 'pdf-signature', [
            'popular' => true, 'featured' => true, 'btn' => 'Apply Signature & Save',
            'aliases' => ['sign-pdf', 'esign-pdf'],
            'related' => ['add-image-to-pdf', 'add-text-to-pdf', 'flatten-pdf', 'protect-pdf'],
        ]),
        $t('pdf-form-filler', 'Fill PDF Forms', 'Advanced PDF Tools', 'layout', 'Detect interactive AcroForm fields (text boxes, checkboxes, dropdowns, radio groups), fill them side-by-side with live page preview, and optionally flatten.', 'PDF', '.pdf,application/pdf', 'pdf-form-filler', [
            'popular' => true, 'btn' => 'Save Filled PDF',
            'aliases' => ['fill-pdf-form'],
            'related' => ['pdf-signature', 'flatten-pdf', 'add-text-to-pdf', 'protect-pdf'],
        ]),
        $t('pdf-bates-numbering', 'PDF Bates Numbering', 'Advanced PDF Tools', 'hash', 'Stamp sequential legal Bates numbers with custom prefix, suffix, starting index, zero-padding digits, font size, color, and position.', 'PDF', '.pdf,application/pdf', 'pdf-bates-numbering', [
            'btn' => 'Apply Bates Numbers',
            'related' => ['add-page-numbers', 'pdf-header-footer', 'add-watermark', 'merge-pdf'],
        ]),
        $t('pdf-header-footer', 'Add Header & Footer to PDF', 'Advanced PDF Tools', 'layout', 'Add custom left, center, and right headers and footers with dynamic {page}, {total}, {date}, and {filename} tokens plus optional divider lines.', 'PDF', '.pdf,application/pdf', 'pdf-header-footer', [
            'btn' => 'Add Header & Footer',
            'related' => ['add-page-numbers', 'pdf-bates-numbering', 'add-watermark', 'resize-pdf'],
        ]),
        $t('pdf-nup-layout', 'PDF N-Up (Pages per Sheet)', 'Advanced PDF Tools', 'grid', 'Combine 2, 4, 6, or 9 PDF pages onto a single A4 or Letter handout sheet with custom margins, spacing, borders, and auto-fit.', 'PDF', '.pdf,application/pdf', 'pdf-nup-layout', [
            'btn' => 'Generate N-Up PDF',
            'related' => ['pdf-booklet-maker', 'resize-pdf', 'compress-pdf', 'merge-pdf'],
        ]),
        $t('pdf-booklet-maker', 'PDF Booklet Maker', 'Advanced PDF Tools', 'book', 'Impose any PDF into print-ready saddle-stitch duplex booklet spreads so you can print double-sided, fold in half, and staple.', 'PDF', '.pdf,application/pdf', 'pdf-booklet-maker', [
            'btn' => 'Create Printable Booklet',
            'related' => ['pdf-nup-layout', 'resize-pdf', 'add-page-numbers', 'split-pdf'],
        ]),
        $t('pdf-to-markdown', 'PDF to Markdown', 'Advanced PDF Tools', 'file-code', 'Convert PDFs into clean, structured Markdown (.md) using font-size heading detection, paragraphs, and page dividers.', 'PDF', '.pdf,application/pdf', 'pdf-to-markdown', [
            'btn' => 'Convert to Markdown',
            'related' => ['pdf-to-text', 'pdf-to-html', 'pdf-to-json', 'pdf-to-csv'],
        ]),
        $t('pdf-to-json', 'PDF to JSON', 'Advanced PDF Tools', 'code', 'Extract structured JSON with page dimensions, metadata, and positioned text blocks (coordinates & font sizes) for developers and automation.', 'PDF', '.pdf,application/pdf', 'pdf-to-json', [
            'btn' => 'Extract JSON',
            'related' => ['pdf-to-csv', 'pdf-to-markdown', 'pdf-to-text', 'pdf-metadata-viewer'],
        ]),
        $t('pdf-to-csv', 'PDF to CSV (Table Extractor)', 'Advanced PDF Tools', 'file-spreadsheet', 'Reconstruct rows and columns from PDF text coordinates and export clean spreadsheet-ready CSV tables directly in your browser.', 'PDF', '.pdf,application/pdf', 'pdf-to-csv', [
            'btn' => 'Extract CSV Table',
            'related' => ['excel-to-pdf', 'pdf-to-json', 'pdf-to-text', 'pdf-to-markdown'],
        ]),
        $t('pdf-image-extractor', 'Extract Images from PDF', 'Advanced PDF Tools', 'image', 'Pull embedded raster images straight out of any PDF document, preview them in a gallery, and download individually or in a single ZIP.', 'PDF', '.pdf,application/pdf', 'pdf-image-extractor', [
            'popular' => true, 'btn' => 'Extract Images',
            'aliases' => ['extract-images-from-pdf'],
            'related' => ['pdf-to-jpg', 'pdf-to-png', 'image-to-pdf', 'bulk-image-compression'],
        ]),
        $t('pdf-grayscale', 'Convert PDF to Grayscale', 'Advanced PDF Tools', 'contrast', 'Convert color PDFs into clean black-and-white grayscale documents to save printer ink and shrink file size.', 'PDF', '.pdf,application/pdf', 'pdf-grayscale', [
            'btn' => 'Convert to Grayscale',
            'related' => ['pdf-invert-colors', 'compress-pdf', 'pdf-scanner-enhance', 'grayscale-converter'],
        ]),
        $t('pdf-invert-colors', 'Invert PDF Colors (Dark Mode)', 'Advanced PDF Tools', 'moon', 'Transform bright white PDFs into comfortable dark-mode or sepia reading PDFs with pure invert, slate dark, or warm night presets.', 'PDF', '.pdf,application/pdf', 'pdf-invert-colors', [
            'btn' => 'Convert to Dark Mode PDF',
            'aliases' => ['dark-mode-pdf'],
            'related' => ['pdf-grayscale', 'pdf-viewer', 'pdf-scanner-enhance', 'compress-pdf'],
        ]),
    ];
}
