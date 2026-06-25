<?php

use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CreditNoteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DebitNoteController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingsController;
use Illuminate\Support\Facades\Route;

$analyticsPath = trim(config('analytics.path', 'internal/demo-stats'), '/');

Route::get($analyticsPath, [AnalyticsController::class, 'index'])->name('analytics.index');
Route::post($analyticsPath.'/auth', [AnalyticsController::class, 'authenticate'])->name('analytics.authenticate');

Route::get('/terms', [LegalController::class, 'terms'])->name('terms');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/invoices', [InvoiceController::class, 'index'])->name('invoices.index');
    Route::get('/invoices/create', [InvoiceController::class, 'create'])->name('invoices.create');
    Route::post('/invoices', [InvoiceController::class, 'store'])->name('invoices.store');
    Route::get('/invoices/{invoice}', [InvoiceController::class, 'show'])->name('invoices.show');
    Route::get('/invoices/{invoice}/edit', [InvoiceController::class, 'edit'])->name('invoices.edit');
    Route::put('/invoices/{invoice}', [InvoiceController::class, 'update'])->name('invoices.update');
    Route::post('/invoices/{invoice}/send', [InvoiceController::class, 'send'])->name('invoices.send');
    Route::post('/invoices/{invoice}/mark-paid', [InvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
    Route::post('/invoices/{invoice}/void', [InvoiceController::class, 'void'])->name('invoices.void');
    Route::post('/invoices/gst-preview', [InvoiceController::class, 'gstPreview'])->name('invoices.gst-preview');
    Route::post('/invoices/preview', [InvoiceController::class, 'preview'])->name('invoices.preview');
    Route::patch('/invoices/{invoice}/layout', [InvoiceController::class, 'applyLayout'])->name('invoices.apply-layout');
    Route::get('/invoice/pdf/{id}', [InvoiceController::class, 'downloadPDF'])->name('invoice.pdf');

    Route::get('/invoices/{invoice}/credit-notes/create', [CreditNoteController::class, 'create'])->name('credit-notes.create');
    Route::post('/invoices/{invoice}/credit-notes', [CreditNoteController::class, 'store'])->name('credit-notes.store');
    Route::get('/credit-notes/{creditNote}/pdf', [CreditNoteController::class, 'downloadPDF'])->name('credit-notes.pdf');

    Route::get('/invoices/{invoice}/debit-notes/create', [DebitNoteController::class, 'create'])->name('debit-notes.create');
    Route::post('/invoices/{invoice}/debit-notes', [DebitNoteController::class, 'store'])->name('debit-notes.store');
    Route::get('/debit-notes/{debitNote}/pdf', [DebitNoteController::class, 'downloadPDF'])->name('debit-notes.pdf');

    Route::get('/export-gst', [InvoiceController::class, 'exportGSTR1'])->name('export.gst');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::get('/settings/layout-preview', [SettingsController::class, 'layoutPreview'])->name('settings.layout-preview');
    Route::get('/settings/export', [SettingsController::class, 'export'])->name('settings.export');
    Route::post('/settings/import', [SettingsController::class, 'import'])->name('settings.import');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/party-wise', [ReportController::class, 'partyWise'])->name('reports.party-wise');
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/financial-year', [ReportController::class, 'financialYear'])->name('reports.financial-year');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
