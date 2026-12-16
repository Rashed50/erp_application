<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('concern_company_id')->nullable()->after('work_order_id')
                ->constrained('concern_companies')->nullOnDelete();
            $table->string('subject')->nullable()->after('description');
            $table->string('signature_by')->nullable()->after('subject');
        });

        Schema::table('challans', function (Blueprint $table) {
            $table->foreignId('concern_company_id')->nullable()->after('work_order_id')
                ->constrained('concern_companies')->nullOnDelete();
            $table->string('subject')->nullable()->after('description');
            $table->text('notes')->nullable()->after('subject');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('concern_company_id');
            $table->dropColumn(['subject', 'signature_by']);
        });

        Schema::table('challans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('concern_company_id');
            $table->dropColumn(['subject', 'notes']);
        });
    }
};
