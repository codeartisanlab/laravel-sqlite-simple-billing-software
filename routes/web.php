<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InvoiceController;

Route::get('/', [InvoiceController::class, 'create'])->name('invoice.create');
Route::post('/store', [InvoiceController::class, 'store'])->name('invoice.store');
Route::get('/invoice/pdf/{id}', [InvoiceController::class, 'downloadPDF'])->name('invoice.pdf');
Route::get('/export-gst', [InvoiceController::class, 'exportGSTR1'])->name('export.gst');
