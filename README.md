# Code Artisan Lab — Simple Billing Software

A lightweight invoicing and billing application built for **Code Artisan Lab**. It supports Indian GST (CGST/SGST, IGST), foreign export invoices (LUT), invoice lifecycle management, credit/debit notes, party ledger reporting, and JSON backup/restore — all backed by SQLite with zero external database setup.

---

## Demo login credentials

| Field | Value |
|-------|-------|
| **URL** | `http://127.0.0.1:8000/login` |
| **Email** | `admin@codeartisanlab.com` |
| **Password** | `password` |

After login you land on the **Dashboard**. Run the demo seeder (see below) to populate sample clients, invoices, credit notes, and reports data.

---

## Features

### Invoicing
- **4-step invoice wizard** — invoice details → client → line items → review
- **Tax invoice** and **proforma invoice** types
- **Multi-line items** with live GST breakdown in the wizard
- **Foreign export** (USD + exchange rate, 0% GST) and **local Indian** billing
- **Punjab** clients → CGST + SGST · **Other states** → IGST · **Foreign** → no GST
- **PDF download** (DomPDF) with company logo, signature, LUT declaration, and bank details

### Invoice lifecycle
| Status | Description |
|--------|-------------|
| **Draft** | Saved from wizard; editable; can be voided |
| **Sent** | Finalized; amounts locked; PDF available |
| **Paid** | Payment recorded (status flag) |
| **Voided** | Discarded draft, or fully reversed via credit note |

Finalized invoices **cannot be edited**. Adjustments use credit or debit notes to preserve the audit trail.

### Credit & debit notes
- Issued against **sent** or **paid** invoices only
- Sequential numbering (`CN-2026-0001`, `DN-2026-0001`)
- **Credit note** reduces client balance; full reversal voids the invoice
- **Debit note** adds charges to an existing invoice
- PDF download for each note

### Reports
- **Party Ledger** — per-client summary with invoice count, credits, debits, and net balance; drill into a single party for invoice list
- **Date range** — daily sales summary with From/To filters
- **Financial year** — FY totals with local vs export split
- JSON export on all report pages

### Company settings
- Company master (name, GSTIN, address, branch, LUT, bank details)
- Logo and signature upload (used on PDFs)
- Invoice / credit note / debit note prefix configuration
- **JSON backup & restore** (clients, invoices, notes, settings)

### Other
- **GSTR-1 style JSON export** for foreign invoices (invoices list page)
- Session-based admin authentication
- Glassmorphism admin UI (Tailwind CSS v4 + Vite)

---

## Tech stack

| Layer | Technology |
|-------|------------|
| Backend | Laravel 12, PHP 8.2+ |
| Database | SQLite |
| PDF | DomPDF (`barryvdh/laravel-dompdf`) |
| Frontend | Blade, Tailwind CSS v4, Vite |
| Auth | Laravel session guard |

---

## Requirements

- PHP 8.2+ with extensions: `sqlite3`, `mbstring`, `xml`, `curl`, `zip`, `gd` or `imagick` (for PDF images)
- Composer 2.x
- Node.js 18+ and npm

---

## Installation

### 1. Clone and install dependencies

```bash
git clone <repository-url>
cd laravel-sqlite-simple-billing-software

composer install
npm install
```

> **ExFAT / external drives:** If `composer install` fails with autoload errors on ExFAT volumes, use:
> ```bash
> composer install --prefer-source
> ```
> The project sets `"preferred-install": "source"` in `composer.json` for this reason.

### 2. Environment and database

```bash
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --force
php artisan storage:link
```

Ensure `.env` contains:

```env
DB_CONNECTION=sqlite
# DB_DATABASE is optional; defaults to database/database.sqlite
```

### 3. Demo data and admin user

```bash
php artisan db:seed --force
```

This creates the admin user and loads demo clients, invoices, credit/debit notes, and company settings.

### 4. Build assets and run

```bash
npm run build
php artisan serve
```

Open [http://127.0.0.1:8000/login](http://127.0.0.1:8000/login) and sign in with the credentials above.

### One-command setup (fresh machine)

```bash
composer run setup
php artisan db:seed --force
php artisan storage:link
php artisan serve
```

### Development mode (hot reload)

```bash
composer run dev
```

Runs the PHP server, queue worker, log tail, and Vite dev server concurrently.

---

## Application guide

### Dashboard (`/`)
Revenue summary and recent invoices. Counts include **sent** and **paid** invoices only (drafts and voided are excluded).

### Invoices (`/invoices`)
- Filter by **month** and **status** (Draft / Sent / Paid / Voided)
- **New Invoice** opens the wizard; saving creates a **draft**
- Click an invoice number to open the **detail page**:
  - **Draft** → Edit, Send, Void
  - **Sent** → Mark Paid, Issue Credit Note, Issue Debit Note, PDF
  - **Paid** → Credit Note, Debit Note, PDF

### Party Ledger (`/reports/party-wise`)
1. Select a **client** from the dropdown (or click a name in the table)
2. Set **From / To** dates and click **Apply**
3. View **total invoices**, **sent/paid** counts, **period net**, and **overall balance**
4. Scroll down for the per-invoice list and any credit/debit adjustments in the period

### Reports (`/reports`)
| Report | Path | Purpose |
|--------|------|---------|
| Party Ledger | `/reports/party-wise` | Per-client balance and invoice history |
| Date range | `/reports/sales` | Daily sales totals |
| Financial year | `/reports/financial-year` | FY summary (local + export) |

### Settings (`/settings`)
Company profile, GST rate, prefixes, logo/signature, and JSON **Export** / **Import** backup.

---

## Demo data overview

After `php artisan db:seed`, you get approximately:

| Item | Count |
|------|-------|
| Clients | 12 |
| Invoices | 43 |
| Credit notes | 5 |
| Debit notes | 3 |

**Suggested demo clients:**

| Client | Type | Use for |
|--------|------|---------|
| Punjab Retail Mart Pvt Ltd | Punjab GST | Party ledger with 7 invoices, mixed paid/sent |
| ALDALLAL ALJADEED FOR IT HOLDING | Foreign export | USD invoices, no GST |
| Delhi Digital Services | IGST | Interstate billing + partial credit note |
| Mumbai Infotech Pvt Ltd | IGST | Partial credit note example |

**Status examples:** filter invoices by Draft (`CAL/25-26/019`), Sent, Paid (`CAL/25-26/005`), or Voided (`CAL/25-26/007`).

Re-run `php artisan db:seed --force` anytime to refresh demo records.

---

## GST calculation rules

| Client state | GST applied? | Tax type |
|--------------|--------------|----------|
| Foreign | No | None (export under LUT) |
| Punjab | Optional | CGST + SGST (9% + 9% at 18% rate) |
| Other | Optional | IGST (18%) |

Default GST rate is configurable in **Settings** (default 18%).

**Customer balance formula:**

```
Balance = Sum(active invoices) − Sum(credit notes) + Sum(debit notes)
```

Active invoices = status `sent` or `paid`.

---

## Testing

```bash
composer test
# or
php artisan test
```

Feature tests cover GST calculation, invoice line items, lifecycle (draft/send/paid/void), credit/debit notes, customer balance, reports, and JSON import/export.

---

## Project structure

```
app/
├── Enums/              InvoiceStatus, AdjustmentNoteStatus
├── Http/Controllers/   Auth, Dashboard, Invoice, CreditNote, DebitNote, Report, Settings
├── Models/             Invoice, Client, CreditNote, DebitNote, CompanySetting, …
└── Services/           GstCalculator, CreditNoteService, DebitNoteService,
                        CustomerBalanceService, ReportService, DataExport/Import

database/
├── migrations/
└── seeders/            DatabaseSeeder, DemoDataSeeder

resources/
├── views/              Blade templates (admin layout, invoices, reports, PDFs)
├── js/                 invoice-wizard.js, app.js
└── css/                app.css (Tailwind v4)

routes/web.php          All application routes
```

---

## Troubleshooting

| Problem | Solution |
|---------|----------|
| `composer install` fails on external SSD | `composer install --prefer-source` |
| PDF logo/signature missing | `php artisan storage:link` |
| Draft save shows error | Run `npm run build` to refresh wizard JS |
| Empty reports on first visit | Party Ledger defaults to current month; widen the date range |
| No demo data | `php artisan db:seed --force` |
| Fresh start | `php artisan migrate:fresh --seed --force` |

---

## License

MIT — built on the [Laravel](https://laravel.com) framework.
