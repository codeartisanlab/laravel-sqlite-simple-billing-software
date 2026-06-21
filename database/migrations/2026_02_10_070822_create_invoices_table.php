<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_no')->unique(); // e.g., CAL/25-26/01
            $table->date('invoice_date');
            $table->string('client_name');
            $table->text('client_address');
            $table->decimal('usd_amount', 15, 2);
            $table->decimal('exchange_rate', 10, 4); // The RBI Rate
            $table->string('sac_code')->default('998313');
            $table->string('lut_number')->default('YOUR_LUT_2025_26');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
