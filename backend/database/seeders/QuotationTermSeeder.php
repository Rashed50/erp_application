<?php

namespace Database\Seeders;

use App\Models\QuotationTerm;
use Illuminate\Database\Seeder;

class QuotationTermSeeder extends Seeder
{
    /**
     * The default terms & conditions offered on the quotation form. Keyed by
     * text so re-seeding only inserts the ones that are missing.
     *
     * @var array<int, string>
     */
    protected array $terms = [
        'AIT-5% is included as per govt. rule.',
        'Work time-20 days after getting work order.',
        'Payment Term 50% Advanced, 50% after completion of the work.',
        'Price is valid for 30 days from the date of this quotation.',
        'Any additional work outside this scope will be charged separately.',
        'Delivery will start after receiving the confirmed work order.',
        'Materials supplied must be checked and approved by the client.',
        'VAT/Tax as applicable will be borne by the client.',
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach ($this->terms as $index => $text) {
            QuotationTerm::query()->firstOrCreate(
                ['text' => $text],
                ['sort_order' => $index + 1, 'is_active' => true],
            );
        }
    }
}
