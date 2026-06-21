<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void {
        Schema::table('invoices', function (Blueprint $table) {
            $table->boolean('is_local')->default(false);
            $table->decimal('gst_percentage', 5, 2)->default(18.00);
            $table->string('client_gstin')->nullable(); // Local clients have GST numbers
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
