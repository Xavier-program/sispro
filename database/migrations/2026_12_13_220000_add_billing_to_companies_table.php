<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->date('next_payment_date')->nullable()->after('terminal_token');
            $table->date('last_payment_date')->nullable()->after('next_payment_date');
            $table->decimal('monthly_fee', 10, 2)->nullable()->after('last_payment_date');
        });

        Schema::create('company_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->cascadeOnDelete();
            $table->date('paid_for_month');
            $table->date('payment_date');
            $table->decimal('amount', 10, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'paid_for_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_payments');

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['next_payment_date', 'last_payment_date', 'monthly_fee']);
        });
    }
};
