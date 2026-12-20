<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('purchases')
            ->where('purchase_type', 'product')
            ->update(['purchase_type' => 'asset_item']);
    }

    public function down(): void
    {
        DB::table('purchases')
            ->where('purchase_type', 'asset_item')
            ->update(['purchase_type' => 'product']);
    }
};
