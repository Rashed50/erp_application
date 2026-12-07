<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Cash an employee withdraws from an account (e.g. a bank) into a petty
     * cash account. It stays pending until approved; on approval the source
     * (credit) account is credited and the petty cash (debit) account is
     * debited with the amount.
     */
    public function up(): void
    {
        Schema::create('cash_withdraws', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debit_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('credit_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('withdraw_by_emp_id')->constrained('employee_info')->restrictOnDelete();
            $table->date('withdraw_date');
            $table->decimal('amount', 15, 2);
            $table->text('purpose')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cash_withdraws');
    }
};
