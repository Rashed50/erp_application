<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * There is no `projects` table in this application; work orders are the
     * project entity, so a project holiday points at a work order.
     */
    public function up(): void
    {
        Schema::table('attendance_holidays', function (Blueprint $table) {
            $table->foreign('project_id', 'attendance_holidays_project_fk')
                ->references('id')
                ->on('work_orders')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('attendance_holidays', function (Blueprint $table) {
            $table->dropForeign('attendance_holidays_project_fk');
        });
    }
};
