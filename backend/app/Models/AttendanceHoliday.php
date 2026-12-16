<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceHoliday extends Model
{
    use HasFactory;

    protected $fillable = [
        'holiday_date',
        'name',
        'holiday_type',
        'project_id',
        'is_paid',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
            'is_paid' => 'boolean',
        ];
    }

    /**
     * Store a plain date instead of a datetime. Without this, SQLite keeps
     * "2026-02-21 00:00:00" and date lookups (including the duplicate check)
     * would not match a "2026-02-21" value; MySQL's DATE column hides the
     * difference.
     */
    protected function setHolidayDateAttribute(mixed $value): void
    {
        $this->attributes['holiday_date'] = $value
            ? Carbon::parse($value)->toDateString()
            : null;
    }

    /**
     * The work order this holiday applies to. Project holidays only; company
     * and public holidays are global and leave this null.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class, 'project_id');
    }
}
