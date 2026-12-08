<?php

namespace Database\Seeders;

use App\Models\ConcernCompany;
use App\Models\Customer;
use App\Models\InventoryUnit;
use App\Models\Quotation;
use App\Models\QuotationTerm;
use App\Models\User;
use App\Services\LineItemTotalCalculator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class QuotationSampleSeeder extends Seeder
{
    /**
     * Add three richer sample quotations (multiple line items, a "Quotation For"
     * sub-company and attached terms) so the list and the printed sheet have
     * realistic data to show. Idempotent: keyed by invoice number.
     */
    public function run(): void
    {
        DB::transaction(function () {
            $author = User::query()->oldest('id')->first();

            $samples = [
                [
                    'invoice_number' => 'GEW-DEMO-2612-101',
                    'concern_company' => 'Gulf Engineering Works',
                    'customer' => 'Gulf Star Builders',
                    'signature_by' => 'MD. Sohel Rana',
                    'description' => 'Supply & installation of workshop ducting and exhaust systems',
                    'issue_date' => today()->subDays(6)->toDateString(),
                    'vat_percent' => 10,
                    'terms' => [1, 2, 3],
                    'items' => [
                        ['item_name' => 'Gang auto polish dust collector machine', 'description' => 'Supply & installation with suction hose pipe', 'unit' => 'LS', 'qty' => 1, 'unit_price' => 558600],
                        ['item_name' => 'TIG machine line ducting hood', 'description' => '7-set new ducting hood making & installation with axial blower fan', 'unit' => 'LS', 'qty' => 1, 'unit_price' => 220500],
                        ['item_name' => 'Axial blower fan supply & installation', 'description' => 'Heavy duty exhaust suction blower', 'unit' => 'PCS', 'qty' => 4, 'unit_price' => 18500],
                    ],
                ],
                [
                    'invoice_number' => 'SBS-DEMO-2612-102',
                    'concern_company' => 'Saudi Build Solutions LLC',
                    'customer' => 'Desert Rose Construction',
                    'signature_by' => 'MD. Ehsanul Haque Dewan',
                    'description' => 'Structural steel supply for warehouse extension',
                    'issue_date' => today()->subDays(4)->toDateString(),
                    'vat_percent' => 15,
                    'terms' => [1, 3, 4],
                    'items' => [
                        ['item_name' => 'MS I-beam 200x100', 'description' => 'Structural steel, hot rolled', 'unit' => 'SQM', 'qty' => 120, 'unit_price' => 4650],
                        ['item_name' => 'Purlin C-section 150', 'description' => 'Galvanised cold-formed section', 'unit' => 'SQM', 'qty' => 240, 'unit_price' => 1250],
                        ['item_name' => 'Anchor bolts & base plates', 'description' => 'Complete fastening set', 'unit' => 'PCS', 'qty' => 80, 'unit_price' => 640],
                    ],
                ],
                [
                    'invoice_number' => 'ANT-DEMO-2612-103',
                    'concern_company' => 'Al Noor Trading Co.',
                    'customer' => 'Crescent Engineering',
                    'signature_by' => 'MD. Sohel Rana',
                    'description' => 'Supply of personal protective safety equipment',
                    'issue_date' => today()->subDays(2)->toDateString(),
                    'vat_percent' => 5,
                    'terms' => [2, 5, 7],
                    'items' => [
                        ['item_name' => 'Safety helmet', 'description' => 'ANSI-approved industrial helmet', 'unit' => 'PCS', 'qty' => 150, 'unit_price' => 480],
                        ['item_name' => 'Safety goggles', 'description' => 'Anti-fog clear lens', 'unit' => 'PCS', 'qty' => 150, 'unit_price' => 220],
                        ['item_name' => 'Cut-resistant gloves', 'description' => 'Level 5 cut resistance, pair', 'unit' => 'PCS', 'qty' => 200, 'unit_price' => 310],
                    ],
                ],
            ];

            foreach ($samples as $sample) {
                $customer = Customer::query()->where('name', $sample['customer'])->first();
                $concernCompany = ConcernCompany::query()->where('name', $sample['concern_company'])->first();

                if (! $customer || ! $concernCompany) {
                    $this->command?->warn("Skipping {$sample['invoice_number']}: missing customer or sub-company.");

                    continue;
                }

                $units = InventoryUnit::query()->pluck('id', 'short_name');

                $items = collect($sample['items'])->map(fn (array $item) => [
                    'item_name' => $item['item_name'],
                    'description' => $item['description'],
                    'unit_id' => $units[$item['unit']] ?? null,
                    'qty' => $item['qty'],
                    'unit_price' => $item['unit_price'],
                    'discount' => 0,
                    'vat' => 0,
                ])->all();

                $gross = (float) array_sum(array_map(fn ($i) => $i['qty'] * $i['unit_price'], $items));
                $vat = round($gross * ($sample['vat_percent'] / 100), 2);
                $totals = LineItemTotalCalculator::calculate($items, 0, $vat);

                $quotation = Quotation::query()->firstOrCreate(
                    ['invoice_number' => $sample['invoice_number']],
                    [
                        'customer_id' => $customer->id,
                        'concern_company_id' => $concernCompany->id,
                        'signature_by' => $sample['signature_by'],
                        'description' => $sample['description'],
                        'issue_date' => $sample['issue_date'],
                        'total_amount' => $totals['total_amount'],
                        'discount_amount' => $totals['discount_amount'],
                        'vat_amount' => $totals['vat_amount'],
                        'profit_percent' => 0,
                        'net_total' => $totals['net_total'],
                        'notes' => 'Sample quotation with multiple line items, sub-company and terms.',
                        'created_by' => $author?->id,
                        'updated_by' => $author?->id,
                    ],
                );

                if ($quotation->wasRecentlyCreated) {
                    $quotation->items()->createMany(collect($totals['items'])->map(function (array $line) {
                        return [
                            'item_name' => $line['item_name'],
                            'description' => $line['description'],
                            'unit_id' => $line['unit_id'],
                            'count' => 1,
                            'weight' => 1,
                            'qty' => $line['qty'],
                            'unit_price' => $line['unit_price'],
                            'discount' => $line['discount'],
                            'vat' => $line['vat'],
                            'total_amount' => round($line['qty'] * $line['unit_price'] - $line['discount'] + $line['vat'], 2),
                        ];
                    })->all());

                    $termIds = QuotationTerm::query()->whereIn('id', $sample['terms'])->pluck('id')->all();
                    $quotation->terms()->sync($termIds);
                }
            }
        });

        $this->command?->info('Quotation sample data seeded (3 quotations with items, sub-company and terms).');
    }
}
