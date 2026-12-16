<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Quotation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'customer_id',
        'concern_company_id',
        'signature_by',
        'invoice_number',
        'description',
        'issue_date',
        'total_amount',
        'discount_amount',
        'vat_amount',
        'profit_percent',
        'net_total',
        'notes',
        'file_path',
        'branch_office_id',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'issue_date' => 'date',
            'total_amount' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'vat_amount' => 'decimal:2',
            'profit_percent' => 'decimal:2',
            'net_total' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * The sub-company this quotation was issued for ("Quotation For").
     */
    public function concernCompany(): BelongsTo
    {
        return $this->belongsTo(ConcernCompany::class, 'concern_company_id')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(QuotationItem::class);
    }

    /**
     * Terms & conditions selected for this quotation, printed under the items.
     */
    public function terms(): BelongsToMany
    {
        return $this->belongsToMany(QuotationTerm::class, 'quotation_term')
            ->withTrashed()
            ->withTimestamps()
            ->orderBy('quotation_terms.sort_order')
            ->orderBy('quotation_terms.id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
