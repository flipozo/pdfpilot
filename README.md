# PDFTools

A SaaS platform with 41 PDF and image processing tools built with Laravel 13, Inertia.js, Vue 3, Tailwind CSS v4, Reka UI, and Laravel Cashier (Stripe).

## System Dependencies

Install the external binaries required by the PDF and image engines:

- `qpdf` (Merge, Split, Remove/Extract/Organize/Rotate pages, Protect, Unlock, Repair)
- `ghostscript` (`gs` — Compress PDF)
- `poppler-utils` (`pdftotext`, `pdftoppm` — PDF to Text/JPG/PNG)
- `ocrmypdf` + `tesseract-ocr` (OCR PDF)
- `libreoffice-writer`, `libreoffice-calc` (`soffice` — Word/Excel to PDF, or Gotenberg)
- `imagemagick` (`magick` — Image tools)
- `python3` with `pdf-engine/requirements.txt`:

```sh
pip install -r pdf-engine/requirements.txt
```

Verify available binaries from the project root:

```sh
php artisan pdftools:check-binaries
```

## Setup

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run build
```

## Queue & Scheduler

Run a queue worker (or Laravel Horizon in production) listening to `pdf-priority,pdf`:

```sh
php artisan queue:work --queue=pdf-priority,pdf
# or with Horizon:
php artisan horizon
```

Ensure the Laravel scheduler runs every minute via cron (runs `pdftools:cleanup` every 10 minutes):

```cron
* * * * * cd /path/to/pdfpilot && php artisan schedule:run >> /dev/null 2>&1
```

## Configuration

- **Disabling a tool:** Set `'enabled' => false` on the tool entry in `config/pdftools.php`.
- **Plan limits & tiers:** Adjust `plans` (`guest`, `free`, `pro`) and each tool's `tier` (`free` or `pro`) in `config/pdftools.php`.

## Stripe Setup

1. Create a **PDFTools Pro** product in Stripe with monthly and yearly prices and set `STRIPE_PRICE_PRO_MONTHLY` and `STRIPE_PRICE_PRO_YEARLY` in `.env`.
2. Configure the Stripe webhook endpoint to `POST /stripe/webhook` and set `STRIPE_WEBHOOK_SECRET`.
3. For local webhook testing with Stripe CLI:

```sh
stripe listen --forward-to http://localhost:8000/stripe/webhook
```

## Testing

```sh
php artisan test
```
