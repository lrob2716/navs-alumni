# Third-party licence review

Reviewed November 15, 2026 (`composer licenses --no-dev`, `package.json`, bundled assets). **Result: every component may be used, modified and hosted by the school free of charge; no licence requires the portal's own code to be published.**

## PHP packages shipped to the server (90)

| Licence | Packages | Obligations |
|---|---|---|
| MIT (79) | Laravel 12.72, barryvdh/laravel-dompdf, PhpSpreadsheet 5.11, Livewire 4.4, Guzzle 7.16, Carbon, Symfony components, Monolog, ZipStream and others | Keep the copyright notices (they stay inside `vendor/`) |
| BSD-3-Clause (6) | league/commonmark, league/config, nikic/php-parser, tijsverkoyen/css-to-inline-styles, vlucas/phpdotenv | Keep notices; don't use their authors' names to endorse the portal |
| BSD-3-Clause **or** GPL-2.0/3.0 (2) | nette/schema, nette/utils | Dual-licensed: we use them under **BSD-3-Clause** |
| Apache-2.0 (1) | phpoption/phpoption | Keep notices |
| LGPL-2.1 / 2.1+ / 3.0+ (3) | dompdf/dompdf 3.1.6, dompdf/php-font-lib, dompdf/php-svg-lib | Used unmodified as libraries through Composer, which LGPL allows. If the school ever changes DomPDF's own source, those changes must be shared under the LGPL |

## JavaScript and CSS

| Component | Licence | Where |
|---|---|---|
| Turbo (Hotwire) | MIT | `public/js/turbo.js` |
| PDF.js 3.11.174 (Mozilla) | Apache-2.0 | loaded from cdnjs on phones only |
| Font Awesome Free | Icons CC BY 4.0, fonts SIL OFL 1.1, code MIT | `public/css/fontawesome` (licence file included; attribution kept in the CSS header) |

## Fonts

| Fonts | Licence | Where |
|---|---|---|
| Yearbook fonts: 44 files in about 25 families (Great Vibes, Abril Fatface, Alex Brush, Alice, Allura, Cardo, Cinzel Decorative, Crimson Text, Fira Sans, Lato, Old Standard, PT Sans, Parisienne, Pinyon Script, Spectral, …) | SIL Open Font License 1.1 | `public/fonts/yearbook`, with their `OFL-*.txt` files. May be embedded in PDFs and printed; may not be sold on their own |
| Inter, Cinzel (interface) | SIL OFL 1.1 | `public/css/Inter`, `public/css/Cinzel`, used by `dashboard.css` |
| DejaVu (PDF reports) | Bitstream Vera / public domain style licence | bundled with DomPDF |

## Development-only tools (not deployed)

| Tool | Licence |
|---|---|
| PHPUnit, Mockery, Laravel Pint, Collision | BSD-3 / MIT |
| puppeteer-core 24, axe-core 4.10 | Apache-2.0 / MPL-2.0 (axe-core is used unmodified for testing) |
| Vite, Tailwind CSS (unused in pages) | MIT |

## External services

| Service | Terms |
|---|---|
| Google Gemini API | Google APIs Terms of Service and Gemini API Additional Terms; the free tier may use prompts to improve Google's products, which is why only minimal data is sent ([PRIVACY_COMPLIANCE.md](PRIVACY_COMPLIANCE.md)) |
| cdnjs (Cloudflare), jsDelivr | Free public CDNs, used only for PDF.js and its fonts |

Re-run the review when adding a package: `composer licenses --no-dev` and check new entries against this table.
