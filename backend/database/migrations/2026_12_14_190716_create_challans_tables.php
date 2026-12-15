<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A challan is a standalone delivery document. It can be created as a
     * draft from the sale form (no sale yet) or generated from an existing
     * sale, and it is never posted to the ledger.
     */
    public function up(): void
    {
        Schema::create('challans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('work_order_id')->nullable()->constrained('work_orders')->nullOnDelete();
            $table->string('challan_number')->unique();
            $table->text('description')->nullable();
            $table->date('issue_date')->index();
            $table->string('signature_by')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('challan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('challan_id')->constrained('challans')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('item_name')->nullable();
            $table->string('description')->nullable();
            $table->decimal('qty', 10, 2)->default(1);
            $table->foreignId('unit_id')->nullable()->constrained('inventory_units')->nullOnDelete();
            $table->timestamps();
        });

        // Per-month counter so CH-YYMM-#### is allocated without racing.
        Schema::create('challan_sequences', function (Blueprint $table) {
            $table->char('period', 4)->primary();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('challan_sequences');
        Schema::dropIfExists('challan_items');
        Schema::dropIfExists('challans');
    }
};
