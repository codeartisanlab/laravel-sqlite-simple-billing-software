<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('company_name')->nullable();
            $table->string('gstin')->nullable();
            $table->text('address')->nullable();
            $table->string('branch_name')->nullable();
            $table->string('lut')->nullable();
            $table->string('lut_date')->nullable();
            $table->string('lut_fy')->nullable();
            $table->string('logo_path')->nullable();
            $table->string('signature_path')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('bank_branch')->nullable();
            $table->string('account_no')->nullable();
            $table->string('ifsc')->nullable();
            $table->string('swift')->nullable();
            $table->string('upi')->nullable();
            $table->string('beneficiary')->nullable();
            $table->string('invoice_prefix')->default('CAL/25-26/');
            $table->string('financial_year')->default('2025-26');
            $table->decimal('default_gst_rate', 5, 2)->default(18);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
