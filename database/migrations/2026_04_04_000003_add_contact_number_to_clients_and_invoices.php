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
        Schema::table('clients', function (Blueprint $table) {
            $table->string('contact_number')->nullable()->after('name');
        });

        Schema::table('invoices', function (Blueprint $table) {
            $table->string('client_contact_number')->nullable()->after('client_address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('invoices', function (Blueprint $table) {
            $table->dropColumn('client_contact_number');
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('contact_number');
        });
    }
};
