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
        Schema::table('concern_companies', function (Blueprint $table) {
            // Path to the sub-company's logo on the public disk, used on the
            // quotation letterhead.
            $table->string('logo')->nullable()->after('address');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('concern_companies', function (Blueprint $table) {
            $table->dropColumn('logo');
        });
    }
};
