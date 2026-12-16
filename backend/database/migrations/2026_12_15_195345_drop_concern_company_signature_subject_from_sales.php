<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * These columns were added to sales by mistake when the delivery challan
     * work started. A challan belongs to a quotation, so only `challans`
     * keeps the concern-company, subject and notes columns.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('concern_company_id');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['subject', 'signature_by']);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('concern_company_id')->nullable()->after('work_order_id')
                ->constrained('concern_companies')->nullOnDelete();
            $table->string('subject')->nullable()->after('description');
            $table->string('signature_by')->nullable()->after('subject');
        });
    }
};
