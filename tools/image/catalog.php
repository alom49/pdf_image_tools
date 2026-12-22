<?php
declare(strict_types=1);

/**
 * Complete Image Tools Catalog (Conversion, Compression, Editing, Utility).
 */
function image_tools_catalog(): array
{
    $imgFaq = fn(string $name, string $extraQ = '', string $extraA = ''): array => array_values(array_filter([
        ['q' => "Is {$name} free to use?", 'a' => "Yes. {$name} is 100% free with unlimited browser-based conversions and no watermarks or signups."],
        ['q' => 'Are my photos uploaded to a server?', 'a' => 'No. All processing uses your browser’s HTML5 Canvas and Web APIs so your images never leave your device.'],
        ['q' => 'Does this work on mobile phones?', 'a' => 'Yes. You can upload photos directly from your camera roll on iOS and Android devices and save outputs instantly.'],
        $extraQ !== '' ? ['q' => $extraQ, 'a' => $extraA] : null,
    ]));

    $defaultSteps = fn(string $action, string $settings = 'Customize the tool settings as needed.'): array => [
        'Drop your image(s) into the upload zone or click Browse Files.',
        $settings,
        "Click \"{$action}\" to generate the processed image immediately.",
        'Inspect the preview and click Download to save your result.',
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
    ) use ($imgFaq, $defaultSteps): array {
        $multiple = $opts['multiple'] ?? false;
        $popular = $opts['popular'] ?? false;
        $featured = $opts['featured'] ?? false;
        $related = $opts['related'] ?? ['bulk-image-compression', 'image-resizer', 'image-cropper', 'jpg-to-png'];
        $steps = $opts['steps'] ?? $defaultSteps($opts['btn'] ?? 'Process Image', $opts['settings_tip'] ?? 'Adjust quality, dimensions, or visual controls using the toolbar.');
        $faq = $opts['faq'] ?? $imgFaq($name, $opts['extra_q'] ?? '', $opts['extra_a'] ?? '');
        $seoBody = $opts['seo_body'] ?? "<h3>What is {$name}?</h3><p>{$short} Process graphics in seconds with full browser privacy, accurate colors, and zero software installation.</p><h3>Key Advantages</h3><ul><li><strong>Instant local processing:</strong> Powered by HTML5 Canvas without waiting for uploads.</li><li><strong>High visual quality:</strong> Fine-grained settings keep images crisp while hitting exact dimensions or sizes.</li><li><strong>Works everywhere:</strong> Designed for desktop, tablet, and smartphone workflows.</li><li><strong>Clean downloads:</strong> Export results with zero watermarks or mandatory accounts.</li></ul><h3>Supported Formats</h3><p>Supports: <strong>{$formats}</strong>. Default batch limit supports up to 20 files (50 MB per image).</p>";

        return [
            'slug' => $slug,
            'name' => $name,
            'category_slug' => 'image-tools',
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
            'processing_mode' => 'client',
            'server_dependency' => $opts['requires'] ?? null,
            'is_popular' => $popular ? 1 : 0,
            'is_featured' => $featured ? 1 : 0,
            'seo_title' => "{$name} Online Free — Instant & Private | FilePro Tools",
            'meta_description' => "{$short} Use our free {$name} tool directly in your browser with fast local processing and no watermarks.",
            'focus_keyword' => strtolower($name),
            'howto_json' => json_encode($steps, JSON_UNESCAPED_UNICODE),
            'faq_json' => json_encode($faq, JSON_UNESCAPED_UNICODE),
            'related_slugs' => json_encode($related, JSON_UNESCAPED_UNICODE),
            'aliases' => $opts['aliases'] ?? [],
        ];
    };

    return [
        // A. Image Conversion (14)
        $t('jpg-to-png', 'JPG to PNG', 'Image Conversion', 'image', 'Convert JPG/JPEG photos to lossless PNG images individually or in bulk with ZIP download.', 'JPG, JPEG', '.jpg,.jpeg,image/jpeg', 'image-convert-png', [
            'multiple' => true, 'popular' => true, 'btn' => 'Convert to PNG',
            'related' => ['png-to-jpg', 'jpg-to-webp', 'compress-png', 'image-resizer'],
        ]),
        $t('png-to-jpg', 'PNG to JPG', 'Image Conversion', 'image', 'Convert PNG images to smaller JPG files with custom background fill color for transparency and adjustable quality.', 'PNG', '.png,image/png', 'image-convert-jpg', [
            'multiple' => true, 'popular' => true, 'btn' => 'Convert to JPG',
            'related' => ['jpg-to-png', 'png-to-webp', 'compress-jpg', 'image-resizer'],
        ]),
        $t('jpg-to-webp', 'JPG to WebP', 'Image Conversion', 'image', 'Convert JPG photos into modern lightweight WebP images for faster websites and improved Core Web Vitals.', 'JPG, JPEG', '.jpg,.jpeg,image/jpeg', 'image-convert-webp', [
            'multiple' => true, 'btn' => 'Convert to WebP',
            'related' => ['webp-to-jpg', 'png-to-webp', 'compress-webp', 'bulk-image-compression'],
        ]),
        $t('webp-to-jpg', 'WebP to JPG', 'Image Conversion', 'image', 'Convert WebP graphics into universally supported JPG images with custom quality and background fill.', 'WebP', '.webp,image/webp', 'image-convert-jpg', [
            'multiple' => true, 'btn' => 'Convert to JPG',
            'related' => ['jpg-to-webp', 'webp-to-png', 'png-to-jpg', 'compress-jpg'],
        ]),
        $t('png-to-webp', 'PNG to WebP', 'Image Conversion', 'image', 'Convert transparent or sharp PNG assets to compact WebP files while preserving alpha transparency.', 'PNG', '.png,image/png', 'image-convert-webp', [
            'multiple' => true, 'btn' => 'Convert to WebP',
            'related' => ['webp-to-png', 'jpg-to-webp', 'compress-webp', 'compress-png'],
        ]),
        $t('webp-to-png', 'WebP to PNG', 'Image Conversion', 'image', 'Transform WebP images into lossless, transparent PNG files compatible with every editor and browser.', 'WebP', '.webp,image/webp', 'image-convert-png', [
            'multiple' => true, 'btn' => 'Convert to PNG',
            'related' => ['png-to-webp', 'webp-to-jpg', 'jpg-to-png', 'image-editor'],
        ]),
        $t('jpg-to-bmp', 'JPG to BMP', 'Image Conversion', 'image', 'Convert JPG images into standard 24-bit uncompressed BMP bitmap files directly in your browser.', 'JPG, JPEG', '.jpg,.jpeg,image/jpeg', 'image-convert-bmp', [
            'multiple' => true, 'btn' => 'Convert to BMP',
            'related' => ['png-to-bmp', 'bmp-to-pdf', 'jpg-to-png', 'image-resizer'],
        ]),
        $t('png-to-bmp', 'PNG to BMP', 'Image Conversion', 'image', 'Convert PNG graphics into clean 24-bit Windows BMP bitmap files with optional background color.', 'PNG', '.png,image/png', 'image-convert-bmp', [
            'multiple' => true, 'btn' => 'Convert to BMP',
            'related' => ['jpg-to-bmp', 'bmp-to-pdf', 'png-to-jpg', 'image-resizer'],
        ]),
        $t('heic-to-jpg', 'HEIC to JPG', 'Image Conversion', 'camera', 'Convert Apple iPhone/iPad HEIC photos into compatible JPG images in seconds with batch ZIP support.', 'HEIC, HEIF', '.heic,.heif,image/heic,image/heif', 'heic-convert-jpg', [
            'multiple' => true, 'popular' => true, 'btn' => 'Convert to JPG',
            'related' => ['heic-to-png', 'heic-to-pdf', 'compress-jpg', 'image-resizer'],
        ]),
        $t('heic-to-png', 'HEIC to PNG', 'Image Conversion', 'camera', 'Convert HEIC/HEIF photos from iOS devices into crisp lossless PNG images right in your browser.', 'HEIC, HEIF', '.heic,.heif,image/heic,image/heif', 'heic-convert-png', [
            'multiple' => true, 'btn' => 'Convert to PNG',
            'related' => ['heic-to-jpg', 'heic-to-pdf', 'png-to-webp', 'compress-png'],
        ]),
        $t('svg-to-png', 'SVG to PNG', 'Image Conversion', 'code', 'Rasterize SVG vector files into sharp transparent PNG images at 1x, 2x, 4x, or custom pixel dimensions.', 'SVG', '.svg,image/svg+xml', 'svg-convert-png', [
            'btn' => 'Export PNG',
            'related' => ['svg-to-jpg', 'favicon-generator', 'image-resizer', 'compress-png'],
        ]),
        $t('svg-to-jpg', 'SVG to JPG', 'Image Conversion', 'code', 'Convert scalable SVG artwork into high-resolution JPG images with selectable background color and DPI scale.', 'SVG', '.svg,image/svg+xml', 'svg-convert-jpg', [
            'btn' => 'Export JPG',
            'related' => ['svg-to-png', 'jpg-to-webp', 'thumbnail-generator', 'compress-jpg'],
        ]),
        $t('gif-to-png', 'GIF to PNG', 'Image Conversion', 'image', 'Convert GIF graphics into clean lossless PNG images preserving full frame dimensions and transparency.', 'GIF', '.gif,image/gif', 'image-convert-png', [
            'multiple' => true, 'btn' => 'Convert to PNG',
            'related' => ['compress-gif', 'png-to-webp', 'image-resizer', 'jpg-to-png'],
        ]),
        $t('image-to-pdf', 'Image to PDF', 'Image Conversion', 'file-image', 'Combine JPG, PNG, WebP, BMP, and GIF images into a single professionally formatted PDF with drag-and-drop ordering.', 'JPG, PNG, WebP, BMP, GIF', '.jpg,.jpeg,.png,.webp,.bmp,.gif,image/*', 'images-to-pdf', [
            'multiple' => true, 'popular' => true, 'btn' => 'Convert Images to PDF',
            'related' => ['jpg-to-pdf', 'png-to-pdf', 'webp-to-pdf', 'merge-pdf'],
        ]),

        // B. Image Compression (5)
        $t('compress-jpg', 'Compress JPG', 'Image Compression', 'minimize', 'Shrink JPG/JPEG photos dramatically with Low, Medium, High, or Custom quality control and side-by-side size comparison.', 'JPG, JPEG', '.jpg,.jpeg,image/jpeg', 'image-compress-jpg', [
            'multiple' => true, 'popular' => true, 'btn' => 'Compress JPG',
            'related' => ['bulk-image-compression', 'compress-png', 'compress-webp', 'jpg-to-webp'],
        ]),
        $t('compress-png', 'Compress PNG', 'Image Compression', 'minimize', 'Optimize PNG file sizes using smart color palette reduction and optional max-width scaling while keeping crisp edges.', 'PNG', '.png,image/png', 'image-compress-png', [
            'multiple' => true, 'btn' => 'Compress PNG',
            'related' => ['bulk-image-compression', 'png-to-webp', 'compress-jpg', 'image-resizer'],
        ]),
        $t('compress-webp', 'Compress WebP', 'Image Compression', 'minimize', 'Reduce WebP image sizes even further with fine-tuned quality presets for lightning-fast website performance.', 'WebP', '.webp,image/webp', 'image-compress-webp', [
            'multiple' => true, 'btn' => 'Compress WebP',
            'related' => ['bulk-image-compression', 'jpg-to-webp', 'png-to-webp', 'compress-jpg'],
        ]),
        $t('compress-gif', 'Compress GIF', 'Image Compression', 'minimize', 'Optimize GIF dimensions and export compact static PNG/WebP or resized reduced-palette GIF previews with exact size comparison.', 'GIF', '.gif,image/gif', 'image-compress-gif', [
            'btn' => 'Optimize GIF',
            'related' => ['gif-to-png', 'bulk-image-compression', 'image-resizer', 'compress-webp'],
        ]),
        $t('bulk-image-compression', 'Bulk Image Compression', 'Image Compression', 'minimize', 'Compress up to 20 JPG, PNG, and WebP images simultaneously, inspect exact per-file savings, and download everything as one ZIP.', 'JPG, PNG, WebP', '.jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp', 'image-compress-bulk', [
            'multiple' => true, 'popular' => true, 'featured' => true, 'btn' => 'Compress All Images',
            'aliases' => ['image-compressor'],
            'related' => ['compress-jpg', 'compress-png', 'compress-webp', 'image-resizer'],
        ]),

        // C. Image Editing (16)
        $t('image-resizer', 'Image Resizer', 'Image Editing', 'maximize', 'Resize images by exact pixels or percentage while preserving aspect ratio, with instant format conversion and dimension preview.', 'JPG, PNG, WebP, GIF, BMP', 'image/*', 'image-resize', [
            'popular' => true, 'featured' => true, 'btn' => 'Resize Image',
            'related' => ['image-cropper', 'social-media-image-resizer', 'passport-photo-resizer', 'bulk-image-compression'],
        ]),
        $t('image-cropper', 'Image Cropper', 'Image Editing', 'crop', 'Crop photos visually with drag-and-resize handles, freeform or locked aspect ratios (1:1, 16:9, 4:3, 9:16), zoom, and rotate.', 'JPG, PNG, WebP, BMP', 'image/*', 'image-crop', [
            'popular' => true, 'featured' => true, 'btn' => 'Crop & Download',
            'related' => ['image-resizer', 'rounded-corner-image', 'passport-photo-resizer', 'image-editor'],
        ]),
        $t('rotate-image', 'Rotate Image', 'Image Editing', 'rotate-cw', 'Rotate photos 90°, 180°, 270°, or any custom angle with live preview and transparent or solid background fill.', 'JPG, PNG, WebP, BMP', 'image/*', 'image-rotate', [
            'btn' => 'Save Rotated Image',
            'related' => ['flip-image', 'image-cropper', 'image-resizer', 'image-editor'],
        ]),
        $t('flip-image', 'Flip Image', 'Image Editing', 'flip-horizontal', 'Mirror images horizontally or vertically with one click and export in your preferred format.', 'JPG, PNG, WebP, BMP', 'image/*', 'image-flip', [
            'btn' => 'Save Flipped Image',
            'related' => ['rotate-image', 'image-cropper', 'image-editor', 'image-resizer'],
        ]),
        $t('image-editor', 'Image Editor', 'Image Editing', 'edit', 'Full-featured browser image studio: add text, shapes, freehand drawings, filters, brightness, contrast, rotation, and undo/redo.', 'JPG, PNG, WebP, SVG', 'image/*', 'image-editor', [
            'popular' => true, 'btn' => 'Export Edited Image',
            'related' => ['image-cropper', 'image-watermark', 'image-resizer', 'collage-maker'],
        ]),
        $t('image-background-remover', 'Image Background Remover', 'Image Editing', 'eraser', 'Remove solid, studio, or uniform image backgrounds interactively using smart color tolerance, edge flood-fill, feathering, and manual erase/restore brush.', 'JPG, PNG, WebP', 'image/*', 'image-bg-remover', [
            'popular' => true, 'btn' => 'Download Transparent PNG',
            'related' => ['image-editor', 'rounded-corner-image', 'passport-photo-resizer', 'image-watermark'],
            'extra_q' => 'Does this use AI portrait cutout?', 'extra_a' => 'This tool runs 100% locally in your browser using smart flood-fill, chroma tolerance, and manual erase/restore brushing—no photos leave your device and no paid API key is required.',
        ]),
        $t('image-watermark', 'Image Watermark', 'Image Editing', 'stamp', 'Protect your photography with custom text or logo image watermarks featuring opacity, rotation, corner positioning, and repeat tiling.', 'JPG, PNG, WebP', 'image/*', 'image-watermark', [
            'btn' => 'Apply Watermark',
            'related' => ['add-watermark', 'image-editor', 'image-border-generator', 'bulk-image-compression'],
        ]),
        $t('image-border-generator', 'Image Border Generator', 'Image Editing', 'square', 'Add clean solid or double borders and padding frames around photos with custom width, color, and corner radius.', 'JPG, PNG, WebP', 'image/*', 'image-border', [
            'btn' => 'Generate Framed Image',
            'related' => ['rounded-corner-image', 'image-watermark', 'collage-maker', 'thumbnail-generator'],
        ]),
        $t('rounded-corner-image', 'Rounded Corner Image', 'Image Editing', 'square', 'Round image corners smoothly or create circular avatar crops with crisp transparent PNG export.', 'JPG, PNG, WebP', 'image/*', 'image-rounded', [
            'btn' => 'Apply Rounded Corners',
            'related' => ['image-border-generator', 'image-cropper', 'favicon-generator', 'image-editor'],
        ]),
        $t('grayscale-converter', 'Grayscale Converter', 'Image Editing', 'contrast', 'Convert color photos to classic black-and-white grayscale with adjustable contrast and instant preview.', 'JPG, PNG, WebP', 'image/*', 'image-filter-grayscale', [
            'btn' => 'Convert to Grayscale',
            'related' => ['contrast-adjuster', 'brightness-adjuster', 'image-blur', 'image-sharpen'],
        ]),
        $t('image-blur', 'Image Blur', 'Image Editing', 'droplet', 'Soften photos, hide sensitive details, or create smooth blurred backdrops with adjustable blur radius.', 'JPG, PNG, WebP', 'image/*', 'image-filter-blur', [
            'btn' => 'Apply Blur',
            'related' => ['image-sharpen', 'grayscale-converter', 'brightness-adjuster', 'image-editor'],
        ]),
        $t('image-sharpen', 'Image Sharpen', 'Image Editing', 'sparkles', 'Enhance fine image details and edge crispness using real convolution sharpening with adjustable strength.', 'JPG, PNG, WebP', 'image/*', 'image-filter-sharpen', [
            'btn' => 'Sharpen Image',
            'related' => ['image-blur', 'contrast-adjuster', 'brightness-adjuster', 'pdf-scanner-enhance'],
        ]),
        $t('brightness-adjuster', 'Brightness Adjuster', 'Image Editing', 'sun', 'Brighten dark photos or tone down overexposed highlights with live real-time slider preview.', 'JPG, PNG, WebP', 'image/*', 'image-filter-brightness', [
            'btn' => 'Save Adjusted Image',
            'related' => ['contrast-adjuster', 'saturation-adjuster', 'grayscale-converter', 'image-editor'],
        ]),
        $t('contrast-adjuster', 'Contrast Adjuster', 'Image Editing', 'contrast', 'Boost punch and dynamic range or soften harsh lighting using precision real-time contrast controls.', 'JPG, PNG, WebP', 'image/*', 'image-filter-contrast', [
            'btn' => 'Save Adjusted Image',
            'related' => ['brightness-adjuster', 'saturation-adjuster', 'image-sharpen', 'grayscale-converter'],
        ]),
        $t('saturation-adjuster', 'Saturation Adjuster', 'Image Editing', 'palette', 'Adjust color vibrancy from subtle muted tones to vivid, saturated photography with instant preview.', 'JPG, PNG, WebP', 'image/*', 'image-filter-saturation', [
            'btn' => 'Save Adjusted Image',
            'related' => ['brightness-adjuster', 'contrast-adjuster', 'grayscale-converter', 'image-colour-picker'],
        ]),
        $t('image-colour-picker', 'Image Colour Picker', 'Image Editing', 'pipette', 'Click any pixel on an uploaded image to sample its exact HEX, RGB, and HSL values and extract dominant color palettes automatically.', 'JPG, PNG, WebP, GIF, SVG', 'image/*', 'image-color-picker', [
            'btn' => 'Extract Palette',
            'related' => ['image-editor', 'saturation-adjuster', 'qr-code-generator', 'thumbnail-generator'],
        ]),

        // D. Image Utility Tools (14)
        $t('image-to-base64', 'Image to Base64', 'Image Utilities', 'code', 'Convert any image file into a ready-to-paste Base64 Data URI, HTML img tag, or CSS background-image snippet.', 'JPG, PNG, WebP, GIF, SVG', 'image/*', 'image-to-base64', [
            'btn' => 'Encode to Base64',
            'related' => ['base64-to-image', 'svg-to-png', 'image-size-checker', 'compress-jpg'],
        ]),
        $t('base64-to-image', 'Base64 to Image', 'Image Utilities', 'image', 'Decode Base64 strings or Data URIs back into downloadable PNG, JPG, or WebP images with instant preview.', 'Base64 text / Data URI', '.txt,text/plain', 'base64-to-image', [
            'btn' => 'Decode Image',
            'related' => ['image-to-base64', 'image-resolution-checker', 'image-size-checker', 'png-to-jpg'],
        ]),
        $t('image-metadata-viewer', 'Image Metadata Viewer', 'Image Utilities', 'info', 'Read embedded EXIF metadata including camera make/model, exposure, ISO, aperture, date taken, orientation, and GPS coordinates.', 'JPG, JPEG, PNG, WebP', 'image/*', 'image-metadata-viewer', [
            'btn' => 'Inspect Metadata',
            'related' => ['exif-data-remover', 'image-dpi-checker', 'image-resolution-checker', 'pdf-metadata-viewer'],
        ]),
        $t('exif-data-remover', 'EXIF Data Remover', 'Image Utilities', 'shield-check', 'Strip hidden camera info, software tags, timestamps, and GPS location data from photos before sharing them online.', 'JPG, JPEG, PNG, WebP', 'image/*', 'exif-remover', [
            'btn' => 'Remove EXIF & Download',
            'related' => ['image-metadata-viewer', 'compress-jpg', 'verify-pdf-metadata', 'image-resizer'],
        ]),
        $t('image-dpi-checker', 'Image DPI Checker', 'Image Utilities', 'ruler', 'Check embedded DPI/PPI print metadata in JPEG and PNG files and update DPI headers (e.g., 72, 150, 300 DPI) for printing.', 'JPG, JPEG, PNG', '.jpg,.jpeg,.png,image/jpeg,image/png', 'image-dpi-checker', [
            'btn' => 'Check / Update DPI',
            'related' => ['image-resolution-checker', 'image-size-checker', 'passport-photo-resizer', 'image-metadata-viewer'],
        ]),
        $t('image-resolution-checker', 'Image Resolution Checker', 'Image Utilities', 'maximize', 'Inspect exact pixel width, height, aspect ratio, megapixels, and recommended print sizes at 72, 150, and 300 DPI.', 'JPG, PNG, WebP, GIF, BMP, SVG', 'image/*', 'image-resolution-checker', [
            'btn' => 'Check Resolution',
            'related' => ['image-dpi-checker', 'image-size-checker', 'image-resizer', 'social-media-image-resizer'],
        ]),
        $t('image-size-checker', 'Image Size Checker', 'Image Utilities', 'gauge', 'Check exact file size in bytes/KB/MB, image dimensions, MIME type, bytes per pixel, and compression efficiency for multiple images.', 'All image formats', 'image/*', 'image-size-checker', [
            'multiple' => true, 'btn' => 'Check Sizes',
            'related' => ['bulk-image-compression', 'image-resolution-checker', 'image-dpi-checker', 'pdf-size-checker'],
        ]),
        $t('favicon-generator', 'Favicon Generator', 'Image Utilities', 'globe', 'Generate complete favicon packages (16, 32, 48, 64, 180, 192, 512 PNGs, real .ico file, manifest.json, and HTML tags) in one ZIP.', 'JPG, PNG, WebP, SVG', 'image/*', 'favicon-generator', [
            'btn' => 'Generate Favicon Kit',
            'related' => ['svg-to-png', 'rounded-corner-image', 'image-resizer', 'thumbnail-generator'],
        ]),
        $t('qr-code-generator', 'QR Code Generator', 'Image Utilities', 'qr-code', 'Create custom QR codes for URLs, plain text, Wi-Fi networks, email, phone numbers, and vCards with custom colors and PNG/SVG export.', 'Text / URL / WiFi', '', 'qr-code-generator', [
            'popular' => true, 'btn' => 'Download PNG',
            'steps' => [
                'Enter your URL, text, Wi-Fi credentials, email, or phone number in the input box.',
                'Choose your foreground color, background color, and export resolution (128–2048 px).',
                'Preview the live QR code generated instantly in your browser.',
                'Click Download PNG or Download SVG to save your high-resolution QR code.',
            ],
            'seo_body' => '<h3>What is QR Code Generator?</h3><p>Generate crisp, scannable QR codes for websites, menus, Wi-Fi networks, business cards, and contact links right in your browser with instant live preview.</p><h3>Key Advantages</h3><ul><li><strong>Instant local generation:</strong> No data leaves your browser and zero watermarks are added.</li><li><strong>Vector &amp; Raster export:</strong> Download scalable SVG for printing or high-res PNG for web and social sharing.</li><li><strong>Custom styling:</strong> Tailor foreground color, background color, and pixel dimensions to match your brand.</li></ul>',
            'related' => ['barcode-generator', 'favicon-generator', 'image-watermark', 'thumbnail-generator'],
        ]),
        $t('barcode-generator', 'Barcode Generator', 'Image Utilities', 'barcode', 'Generate crisp printable barcodes (CODE128, EAN13, UPC, CODE39, ITF14) with adjustable sizing, labels, and PNG/SVG download.', 'Text / Numbers', '', 'barcode-generator', [
            'btn' => 'Download PNG',
            'steps' => [
                'Type your product number, SKU, or text value into the Barcode Value field.',
                'Select the symbology format (CODE128, EAN13, UPC, CODE39, or ITF14).',
                'Pick your preferred bar line color and inspect the live preview.',
                'Click Download PNG or Download SVG to export your printable barcode.',
            ],
            'seo_body' => '<h3>What is Barcode Generator?</h3><p>Create standard retail and inventory barcodes directly in your browser using JsBarcode with live validation and crisp SVG/PNG downloads.</p><h3>Supported Symbologies</h3><p>Supports CODE128, EAN-13, UPC-A, CODE39, and ITF-14 with zero uploads or account registration.</p>',
            'related' => ['qr-code-generator', 'image-resizer', 'pdf-to-jpg', 'thumbnail-generator'],
        ]),
        $t('social-media-image-resizer', 'Social Media Image Resizer', 'Image Utilities', 'layout', 'Resize and crop images to exact presets for Instagram, YouTube, X (Twitter), Facebook, LinkedIn, Pinterest, and TikTok.', 'JPG, PNG, WebP', 'image/*', 'social-resizer', [
            'btn' => 'Resize for Social Media',
            'related' => ['image-resizer', 'image-cropper', 'thumbnail-generator', 'collage-maker'],
        ]),
        $t('passport-photo-resizer', 'Passport Photo Resizer', 'Image Utilities', 'user', 'Crop photos to exact passport/visa specs (US, UK, EU/Schengen, India, Canada, Australia) and optionally generate a printable 4×6 photo sheet.', 'JPG, PNG, WebP', 'image/*', 'passport-resizer', [
            'btn' => 'Create Passport Photo',
            'related' => ['image-background-remover', 'image-cropper', 'image-dpi-checker', 'image-resizer'],
        ]),
        $t('thumbnail-generator', 'Thumbnail Generator', 'Image Utilities', 'layout', 'Design clean YouTube thumbnails, blog headers, and Open Graph banners with background images, gradients, and bold custom text overlays.', 'JPG, PNG, WebP (optional)', 'image/*', 'thumbnail-generator', [
            'btn' => 'Download Thumbnail',
            'steps' => [
                'Enter your headline text and optional subtitle.',
                'Pick a gradient color and optionally upload a background image.',
                'Preview the 1280×720 HD thumbnail updating in real time.',
                'Click Download Thumbnail to save a ready-to-upload JPG.',
            ],
            'seo_body' => '<h3>What is Thumbnail Generator?</h3><p>Quickly design crisp 1280×720 YouTube thumbnails, blog headers, and social cards directly inside your browser without needing Photoshop or Canva.</p>',
            'related' => ['social-media-image-resizer', 'image-editor', 'collage-maker', 'compress-jpg'],
        ]),
        $t('collage-maker', 'Collage Maker', 'Image Utilities', 'grid', 'Combine multiple photos into balanced 2, 3, 4, 6, or 9-photo grid collages with custom spacing, rounded corners, and background color.', 'JPG, PNG, WebP', 'image/*', 'collage-maker', [
            'multiple' => true, 'btn' => 'Export Collage',
            'related' => ['image-border-generator', 'social-media-image-resizer', 'thumbnail-generator', 'image-editor'],
        ]),

        // E. Advanced Image Tools (12)
        $t('image-duotone', 'Duotone Photo Effect', 'Advanced Image Tools', 'palette', 'Transform any photo into striking two-tone editorial artwork with curated presets (Indigo/Cyan, Sunset, Emerald/Gold, Noir) or custom gradient colors.', 'JPG, PNG, WebP', 'image/*', 'image-duotone', [
            'btn' => 'Download Duotone PNG',
            'related' => ['grayscale-converter', 'image-vignette-noise', 'saturation-adjuster', 'thumbnail-generator'],
        ]),
        $t('image-pixelate', 'Image Pixelate & Blur Region', 'Advanced Image Tools', 'eye-off', 'Click and drag boxes over faces, plates, emails, or confidential numbers to apply permanent mosaic pixelation or region blur before sharing.', 'JPG, PNG, WebP', 'image/*', 'image-pixelate', [
            'popular' => true, 'btn' => 'Save Masked Image',
            'aliases' => ['blur-face-online', 'pixelate-image'],
            'related' => ['redact-pdf', 'image-blur', 'exif-data-remover', 'image-cropper'],
        ]),
        $t('image-split-grid', 'Image Grid Splitter', 'Advanced Image Tools', 'grid', 'Slice any photo into exact M × N tiles for Instagram 3×3 puzzle grids, seamless carousel panoramas, or poster prints and download as a ZIP.', 'JPG, PNG, WebP', 'image/*', 'image-split-grid', [
            'btn' => 'Split & Download ZIP',
            'aliases' => ['instagram-grid-splitter'],
            'related' => ['social-media-image-resizer', 'collage-maker', 'image-cropper', 'image-resizer'],
        ]),
        $t('image-sprite-sheet', 'CSS Sprite Sheet Generator', 'Advanced Image Tools', 'layers', 'Combine multiple icons or small graphics into one optimized PNG sprite sheet and generate ready-to-copy CSS class coordinates automatically.', 'PNG, JPG, WebP, SVG', 'image/*', 'image-sprite-sheet', [
            'multiple' => true, 'btn' => 'Generate Sprite Sheet',
            'related' => ['image-svg-optimizer', 'bulk-image-compression', 'favicon-generator', 'image-to-base64'],
        ]),
        $t('image-svg-optimizer', 'SVG Optimizer & Minifier', 'Advanced Image Tools', 'code', 'Strip comments, metadata, editor bloat, empty groups, extra decimal precision, and whitespace from SVG files with exact byte-savings reporting.', 'SVG (file or pasted code)', '.svg,image/svg+xml', 'image-svg-optimizer', [
            'popular' => true, 'btn' => 'Optimize SVG',
            'aliases' => ['svg-minifier'],
            'related' => ['svg-to-png', 'svg-to-jpg', 'image-sprite-sheet', 'image-to-base64'],
        ]),
        $t('image-ascii-art', 'Image to ASCII Art', 'Advanced Image Tools', 'type', 'Convert photos and logos into detailed monochrome or full-color HTML ASCII art with adjustable character width, ramps, and invert toggle.', 'JPG, PNG, WebP, GIF', 'image/*', 'image-ascii-art', [
            'btn' => 'Generate ASCII Art',
            'related' => ['grayscale-converter', 'image-pixelate', 'image-to-base64', 'image-duotone'],
        ]),
        $t('image-meme-generator', 'Meme Generator', 'Advanced Image Tools', 'type', 'Create classic and modern memes locally with Impact-style outlined top & bottom captions, custom font sizing, colors, and instant PNG/JPG export.', 'JPG, PNG, WebP', 'image/*', 'image-meme-generator', [
            'btn' => 'Download Meme',
            'aliases' => ['meme-maker'],
            'related' => ['thumbnail-generator', 'image-editor', 'image-watermark', 'social-media-image-resizer'],
        ]),
        $t('image-color-blindness-sim', 'Color Blindness Simulator', 'Advanced Image Tools', 'eye', 'Preview how images, charts, and UI designs look under Protanopia, Deuteranopia, Tritanopia, and Achromatopsia with side-by-side comparison.', 'JPG, PNG, WebP', 'image/*', 'image-color-blindness-sim', [
            'btn' => 'Download Simulated View',
            'related' => ['image-colour-picker', 'image-histogram', 'contrast-adjuster', 'grayscale-converter'],
        ]),
        $t('image-histogram', 'Image Histogram Analyzer', 'Advanced Image Tools', 'bar-chart', 'Compute live RGB and luminance 256-bin histograms, average brightness, contrast spread, and clipped shadow/highlight percentages.', 'JPG, PNG, WebP', 'image/*', 'image-histogram', [
            'btn' => 'Analyze Histogram',
            'related' => ['brightness-adjuster', 'contrast-adjuster', 'image-resolution-checker', 'image-size-checker'],
        ]),
        $t('image-diff-checker', 'Image Diff Checker', 'Advanced Image Tools', 'columns', 'Compare two images side-by-side with an interactive before/after split slider, pixel-diff heatmap, and exact similarity percentage.', 'JPG, PNG, WebP', 'image/*', 'image-diff-checker', [
            'btn' => 'Compare Images',
            'related' => ['pdf-compare', 'image-histogram', 'bulk-image-compression', 'image-resolution-checker'],
        ]),
        $t('image-vignette-noise', 'Vignette, Grain & Sepia Studio', 'Advanced Image Tools', 'sparkles', 'Apply vintage film aesthetics with live vignette intensity, analog grain, sepia tone, hue shift, and warm/cool temperature controls.', 'JPG, PNG, WebP', 'image/*', 'image-vignette-noise', [
            'btn' => 'Download Styled Photo',
            'related' => ['image-duotone', 'grayscale-converter', 'saturation-adjuster', 'image-editor'],
        ]),
        $t('image-avif-converter', 'AVIF / Next-Gen Image Optimizer', 'Advanced Image Tools', 'zap', 'Compare JPG, WebP, and AVIF file sizes side-by-side right in your browser (with automatic WebP fallback where AVIF encoding is unsupported).', 'JPG, PNG, WebP, BMP', 'image/*', 'image-avif-converter', [
            'popular' => true, 'btn' => 'Compare & Optimize',
            'aliases' => ['convert-to-avif'],
            'related' => ['jpg-to-webp', 'png-to-webp', 'bulk-image-compression', 'compress-webp'],
        ]),
    ];
}
