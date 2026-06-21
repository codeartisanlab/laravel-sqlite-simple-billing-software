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
    Schema::table('invoices', function (Blueprint $table) {
        // Sirf wahi columns add karein jo missing hain
        if (!Schema::hasColumn('invoices', 'invoice_date')) {
            $table->date('invoice_date')->nullable()->after('invoice_no');
        }
        if (!Schema::hasColumn('invoices', 'client_address')) {
            $table->text('client_address')->nullable()->after('client_name');
        }
        if (!Schema::hasColumn('invoices', 'usd_amount')) {
            $table->decimal('usd_amount', 15, 2)->default(0)->after('client_address');
        }
        if (!Schema::hasColumn('invoices', 'exchange_rate')) {
            $table->decimal('exchange_rate', 10, 4)->default(0)->after('usd_amount');
        }
        if (!Schema::hasColumn('invoices', 'client_state')) {
            $table->string('client_state')->default('Foreign')->after('exchange_rate');
        }
        if (!Schema::hasColumn('invoices', 'is_local')) {
            $table->boolean('is_local')->default(false)->after('client_state');
        }
        if (!Schema::hasColumn('invoices', 'tax_type')) {
            $table->string('tax_type')->default('NONE')->after('is_local');
        }
        if (!Schema::hasColumn('invoices', 'purpose_code')) {
            $table->string('purpose_code')->default('P0802')->after('tax_type');
        }
    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            //
        });
    }
};
