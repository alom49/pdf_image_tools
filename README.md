# FilePro Tools — All-in-One PDF & Image Tools Platform

A production-ready, responsive, Hostinger-compatible PHP 8.2+ & MySQL web application offering **122 functional PDF and Image tools** with browser-first processing, integrated blog CMS, SEO toolkit, Google AdSense monetization manager, and full Admin Dashboard.

---

## Key Highlights

- **122 Dedicated Tool Pages** (61 PDF tools + 61 Image tools), each with its own SEO URL, meta tags, JSON-LD (`WebApplication`, `BreadcrumbList`, `FAQPage`), how-to guide, original overview, FAQs, and related tools.
- **Privacy-First Client-Side Processing**: Files are processed inside the user's browser using dynamic on-demand libraries (`pdf-lib`, `PDF.js`, `JSZip`, `SortableJS`, `jsPDF`, `html2canvas`, `Mammoth`, `SheetJS`, `Tesseract.js`, `Cropper.js`, `Fabric.js`, `heic2any`, `qrcode-generator`, `JsBarcode`, and pure-JS HTML5 Canvas / EXIF / BMP / ICO / RC4-128 PDF encryption engines).
- **Hostinger Shared Hosting Ready**: Zero Node.js or permanently running daemons required. Works with Apache + `.htaccess` + PHP 8.2+ + MySQL/MariaDB.
- **18-Module Admin Dashboard** (`/admin`): Tool management, Categories, Blog CMS, Google AdSense (13 placements + `ads.txt`), SEO & XML Sitemap generator, General Branding Settings & Logo upload, Menus, Legal Pages, Contact Inbox, File Limits & Server Capability Detector, Analytics (GA4 + aggregated local usage), Redirects, Profile & Password, Database Backup Export, Maintenance Mode, and Activity Logs.
- **Modern Responsive UI**: Clean SaaS design with `#2563EB` primary / `#7C3AED` secondary palette, light & dark mode toggle, instant search modal (`Cmd/Ctrl+K`), homepage drag-and-drop file launcher, `localStorage` favorites & recently used tools, and cookie consent banner.

---

## Quick Start (Local Preview)

```bash
php -S 127.0.0.1:8080 -t public public/router.php
```

Open `http://127.0.0.1:8080`. With `DB_DRIVER=sqlite` (or no `.env`), FilePro Tools auto-initializes a local SQLite database with all 122 tools, sample blog posts, legal pages, and ad placements. For production MySQL on Hostinger, follow [`INSTALLATION.md`](INSTALLATION.md).

---

## Complete Tool List (122 Tools)

### PDF Conversion (15)
`jpg-to-pdf`, `png-to-pdf`, `webp-to-pdf`, `bmp-to-pdf`, `heic-to-pdf`, `word-to-pdf`, `excel-to-pdf`, `powerpoint-to-pdf`, `html-to-pdf`, `text-to-pdf`, `pdf-to-jpg`, `pdf-to-png`, `pdf-to-webp`, `pdf-to-text`, `pdf-to-html`

### PDF Editing & Security (19)
`merge-pdf`, `split-pdf`, `organize-pdf`, `delete-pdf-pages`, `extract-pdf-pages`, `rotate-pdf`, `rearrange-pdf`, `add-page-numbers`, `add-watermark`, `add-text-to-pdf`, `add-image-to-pdf`, `crop-pdf`, `resize-pdf`, `unlock-pdf`, `protect-pdf`, `remove-pdf-password`, `redact-pdf`, `flatten-pdf`, `verify-pdf-metadata`

### PDF Compression (5)
`compress-pdf`, `extreme-pdf-compression`, `recommended-pdf-compression`, `low-pdf-compression`, `custom-pdf-compression`

### PDF Utilities (10)
`pdf-page-counter`, `pdf-metadata-viewer`, `pdf-size-checker`, `pdf-repair`, `pdf-viewer`, `pdf-compare`, `pdf-page-extractor`, `pdf-scanner-enhance`, `pdf-ocr`, `pdf-to-searchable-pdf`

### Advanced PDF Tools (12)
`pdf-signature` (aliases: `/sign-pdf`, `/esign-pdf`), `pdf-form-filler`, `pdf-bates-numbering`, `pdf-header-footer`, `pdf-nup-layout`, `pdf-booklet-maker`, `pdf-to-markdown`, `pdf-to-json`, `pdf-to-csv`, `pdf-image-extractor`, `pdf-grayscale`, `pdf-invert-colors` (alias: `/dark-mode-pdf`)

### Image Conversion (14)
`jpg-to-png`, `png-to-jpg`, `jpg-to-webp`, `webp-to-jpg`, `png-to-webp`, `webp-to-png`, `jpg-to-bmp`, `png-to-bmp`, `heic-to-jpg`, `heic-to-png`, `svg-to-png`, `svg-to-jpg`, `gif-to-png`, `image-to-pdf`

### Image Compression (5)
`compress-jpg`, `compress-png`, `compress-webp`, `compress-gif`, `bulk-image-compression` (alias: `/image-compressor`)

### Image Editing (16)
`image-resizer`, `image-cropper`, `rotate-image`, `flip-image`, `image-editor`, `image-background-remover`, `image-watermark`, `image-border-generator`, `rounded-corner-image`, `grayscale-converter`, `image-blur`, `image-sharpen`, `brightness-adjuster`, `contrast-adjuster`, `saturation-adjuster`, `image-colour-picker`

### Image Utilities (14)
`image-to-base64`, `base64-to-image`, `image-metadata-viewer`, `exif-data-remover`, `image-dpi-checker`, `image-resolution-checker`, `image-size-checker`, `favicon-generator`, `qr-code-generator`, `barcode-generator`, `social-media-image-resizer`, `passport-photo-resizer`, `thumbnail-generator`, `collage-maker`

### Advanced Image Tools (12)
`image-duotone`, `image-pixelate` (aliases: `/blur-face-online`, `/pixelate-image`), `image-split-grid`, `image-sprite-sheet`, `image-svg-optimizer` (alias: `/svg-minifier`), `image-ascii-art`, `image-meme-generator`, `image-color-blindness-sim`, `image-histogram`, `image-diff-checker`, `image-vignette-noise`, `image-avif-converter` (alias: `/convert-to-avif`)

---

## Optional Server Dependencies & Notes

All 98 tools run in the browser without requiring server binaries. However, for certain edge cases:
- **Word / Excel / PowerPoint to PDF** (`word-to-pdf`, `excel-to-pdf`, `powerpoint-to-pdf`): Browser conversion handles text, headings, lists, and tables locally. Pixel-exact proprietary fonts, charts, or Office macros benefit from optional `libreoffice` headless on VPS hosting.
- **Background Remover** (`image-background-remover`): Uses genuine browser-side smart chroma/color removal & connected-edge flood-fill (zero uploads, no paid API key required). Complex AI hair/portrait segmentation requires an optional external API or ML model.
- **PDF Protection** (`protect-pdf`): Uses genuine pure-JS PDF 1.4 RC4 128-bit Standard Security encryption directly in the browser. For preserving vector text inside encrypted PDFs without rasterization, install optional `qpdf`.
- **Animated GIF Compression** (`compress-gif`): Browser Canvas optimizes dimensions/palette to static PNG/WebP output. Animated multi-frame GIF re-encoding requires server `gifsicle` or `ImageMagick`.
- **Server Health Detector**: Visit `/admin/file-settings` or `/api/capabilities` to see live PHP extensions and binary availability.

---

## Third-Party Client-Side Library Licences (Loaded On-Demand)

| Library | Version | Licence |
|---|---|---|
| PDF.js | 3.11.174 | Apache-2.0 |
| pdf-lib | 1.17.1 | MIT |
| JSZip | 3.10.1 | MIT / GPL-3.0 dual |
| SortableJS | 1.15.2 | MIT |
| jsPDF | 2.5.1 | MIT |
| html2canvas | 1.4.1 | MIT |
| Mammoth.js | 1.8.0 | BSD-2-Clause |
| SheetJS (`xlsx`) | 0.18.5 | Apache-2.0 |
| Tesseract.js | 5.1.1 | Apache-2.0 |
| Cropper.js | 1.6.2 | MIT |
| Fabric.js | 5.3.1 | MIT |
| heic2any | 0.0.4 | MIT |
| qrcode-generator | 1.4.4 | MIT |
| JsBarcode | 3.11.6 | MIT |

---

## Regenerating `database/database.sql`

If you edit tools in `tools/pdf/catalog.php` or `tools/image/catalog.php`:
```bash
php database/build_mysql_sql.php
```