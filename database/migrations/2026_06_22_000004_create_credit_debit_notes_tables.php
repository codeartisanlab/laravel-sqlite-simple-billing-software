<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('company_settings', function (Blueprint $table) {
            $table->string('credit_note_prefix')->default('CN-2026-')->after('invoice_prefix');
            $table->string('debit_note_prefix')->default('DN-2026-')->after('credit_note_prefix');
        });

        Schema::create('credit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note_no')->unique();
            $table->date('note_date');
            $table->string('client_name');
            $table->text('client_address')->nullable();
            $table->string('client_contact_number')->nullable();
            $table->string('client_gstin')->nullable();
            $table->string('client_state');
            $table->decimal('taxable_amount', 12, 2);
            $table->decimal('cgst_amount', 12, 2)->default(0);
            $table->decimal('sgst_amount', 12, 2)->default(0);
            $table->decimal('igst_amount', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2);
            $table->boolean('is_local')->default(true);
            $table->boolean('apply_gst')->default(false);
            $table->string('tax_type')->default('NONE');
            $table->decimal('exchange_rate', 10, 4)->default(1);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('credit_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('credit_note_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('debit_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('client_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note_no')->unique();
            $table->date('note_date');
            $table->string('client_name');
            $table->text('client_address')->nullable();
            $table->string('client_contact_number')->nullable();
            $table->string('client_gstin')->nullable();
            $table->string('client_state');
            $table->decimal('taxable_amount', 12, 2);
            $table->decimal('cgst_amount', 12, 2)->default(0);
            $table->decimal('sgst_amount', 12, 2)->default(0);
            $table->decimal('igst_amount', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2);
            $table->boolean('is_local')->default(true);
            $table->boolean('apply_gst')->default(false);
            $table->string('tax_type')->default('NONE');
            $table->decimal('exchange_rate', 10, 4)->default(1);
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('active');
            $table->timestamps();
        });

        Schema::create('debit_note_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debit_note_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('debit_note_items');
        Schema::dropIfExists('debit_notes');
        Schema::dropIfExists('credit_note_items');
        Schema::dropIfExists('credit_notes');

        Schema::table('company_settings', function (Blueprint $table) {
            $table->dropColumn(['credit_note_prefix', 'debit_note_prefix']);
        });
    }
};
