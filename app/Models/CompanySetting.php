<?php

namespace App\Models;

use App\Enums\InvoiceLayout;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CompanySetting extends Model
{
    protected $fillable = [
        'company_name',
        'gstin',
        'address',
        'branch_name',
        'lut',
        'lut_date',
        'lut_fy',
        'logo_path',
        'signature_path',
        'bank_name',
        'bank_branch',
        'account_no',
        'ifsc',
        'swift',
        'upi',
        'beneficiary',
        'invoice_prefix',
        'credit_note_prefix',
        'debit_note_prefix',
        'financial_year',
        'default_gst_rate',
        'invoice_layout',
    ];

    protected function casts(): array
    {
        return [
            'default_gst_rate' => 'decimal:2',
        ];
    }

    public static function current(): self
    {
        $settings = static::query()->first();

        if ($settings) {
            return $settings;
        }

        return static::query()->create(static::defaultsFromEnv());
    }

    public static function defaultsFromEnv(): array
    {
        return [
            'company_name' => env('COMPANY_NAME', 'Code Artisan Lab'),
            'gstin' => env('COMPANY_GSTIN'),
            'address' => env('COMPANY_ADDRESS'),
            'branch_name' => env('COMPANY_BRANCH'),
            'lut' => env('COMPANY_LUT'),
            'lut_date' => env('COMPANY_LUT_DATE', '29/07/2025'),
            'lut_fy' => env('COMPANY_LUT_FY', '2025-26'),
            'bank_name' => 'KOTAK MAHINDRA BANK',
            'bank_branch' => 'GILL ROAD - LUDHIANA',
            'account_no' => '9250108023',
            'ifsc' => 'KKBK0003902',
            'swift' => 'KKBKINBB',
            'upi' => 'codeartisanlab@kotak',
            'beneficiary' => 'Code Artisan lab (Suraj Kumar)',
            'invoice_prefix' => 'CAL/25-26/',
            'credit_note_prefix' => 'CN-2026-',
            'debit_note_prefix' => 'DN-2026-',
            'financial_year' => '2025-26',
            'default_gst_rate' => 18,
            'invoice_layout' => 'classic',
        ];
    }

    public function invoiceLayout(): InvoiceLayout
    {
        return InvoiceLayout::tryFrom($this->invoice_layout) ?? InvoiceLayout::Classic;
    }

    public function invoiceLayoutView(string $channel): string
    {
        return 'invoices.layouts.'.$this->invoiceLayout()->value.'.'.$channel;
    }

    public function resolveInvoiceLayout(?string $override): InvoiceLayout
    {
        return InvoiceLayout::tryFromString($override) ?? $this->invoiceLayout();
    }

    public function invoiceLayoutViewFor(?string $override, string $channel): string
    {
        $layout = $this->resolveInvoiceLayout($override);

        return 'invoices.layouts.'.$layout->value.'.'.$channel;
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? Storage::disk('public')->url($this->logo_path) : null;
    }

    public function signatureUrl(): ?string
    {
        return $this->signature_path ? Storage::disk('public')->url($this->signature_path) : null;
    }

    public function signatureBase64(): ?string
    {
        if ($this->signature_path && Storage::disk('public')->exists($this->signature_path)) {
            $mime = Storage::disk('public')->mimeType($this->signature_path) ?: 'image/jpeg';

            return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($this->signature_path));
        }

        $legacyPath = public_path('signature-rotated.jpeg');

        if (file_exists($legacyPath)) {
            return 'data:image/jpeg;base64,'.base64_encode(file_get_contents($legacyPath));
        }

        return null;
    }

    public function logoBase64(): ?string
    {
        if (! $this->logo_path || ! Storage::disk('public')->exists($this->logo_path)) {
            return null;
        }

        $mime = Storage::disk('public')->mimeType($this->logo_path) ?: 'image/png';

        return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('public')->get($this->logo_path));
    }
}
