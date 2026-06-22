<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->decimal('taxable_amount', 15, 2)->nullable()->after('usd_amount');
            $table->decimal('cgst_amount', 15, 2)->default(0)->after('taxable_amount');
            $table->decimal('sgst_amount', 15, 2)->default(0)->after('cgst_amount');
            $table->decimal('igst_amount', 15, 2)->default(0)->after('sgst_amount');
            $table->decimal('grand_total', 15, 2)->nullable()->after('igst_amount');
        });
    }

    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn(['taxable_amount', 'cgst_amount', 'sgst_amount', 'igst_amount', 'grand_total']);
        });
    }
};
