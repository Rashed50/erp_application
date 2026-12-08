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
        '01. AIT-5% is included as per govt. rule.',
        '02. Work time-20 days after getting work order.',
        '03. Payment Term 50% Advanced, 50% after completion of the work.',
        '04. Price is valid for 30 days from the date of this quotation.',
        '05. Any additional work outside this scope will be charged separately.',
        '06. Delivery will start after receiving the confirmed work order.',
        '07. Materials supplied must be checked and approved by the client.',
        '08. VAT/Tax as applicable will be borne by the client.',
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
