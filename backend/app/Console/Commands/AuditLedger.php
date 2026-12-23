<?php

namespace App\Console\Commands;

use App\Models\ChartOfAccount;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Read-only checks over the journal. It deliberately does not use the
 * posting service or report calculations: rows written outside the
 * application are exactly what this command is meant to find.
 */
class AuditLedger extends Command
{
    protected $signature = 'ledger:audit {--json : Print the findings as JSON}';

    protected $description = 'Report ledger rows that cannot be explained by balanced double-entry postings';

    public function handle(): int
    {
        $findings = [
            'unbalanced_entries' => DB::table('account_transactions as t')
                ->join('account_transaction_details as d', 'd.account_transaction_id', '=', 't.id')
                ->groupBy('t.id')
                ->havingRaw('ROUND(SUM(d.debit), 2) <> ROUND(SUM(d.credit), 2)')
                ->get(['t.id', 't.tr_no', DB::raw('ROUND(SUM(d.debit), 2) as debit'), DB::raw('ROUND(SUM(d.credit), 2) as credit')])
                ->all(),
            'invalid_lines' => DB::table('account_transaction_details')
                ->where(fn ($query) => $query->where('debit', '<', 0)->orWhere('credit', '<', 0)
                    ->orWhere(fn ($query) => $query->where('debit', '>', 0)->where('credit', '>', 0)))
                ->get(['id', 'account_transaction_id', 'debit', 'credit'])
                ->all(),
            'duplicate_active_postings' => DB::table('account_transactions')
                ->whereNull('reversal_of_id')
                ->whereNotNull('source_type')
                ->whereNotNull('source_id')
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('account_transactions as r')
                    ->whereColumn('r.reversal_of_id', 'account_transactions.id'))
                ->groupBy('source_type', 'source_id')
                ->havingRaw('COUNT(*) > 1')
                ->get(['source_type', 'source_id', DB::raw('COUNT(*) as entries')])
                ->all(),
            'duplicate_reversals' => DB::table('account_transactions')
                ->whereNotNull('reversal_of_id')
                ->groupBy('reversal_of_id')
                ->havingRaw('COUNT(*) > 1')
                ->get(['reversal_of_id', DB::raw('COUNT(*) as reversals')])
                ->all(),
        ];

        $findings['unposted_opening_balances'] = ChartOfAccount::query()
            ->where('opening_balance', '<>', 0)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from('account_transactions as t')
                ->join('account_transaction_details as d', 'd.account_transaction_id', '=', 't.id')
                ->whereColumn('d.chart_of_account_id', 'chart_of_accounts.id')
                ->where('t.source_type', ChartOfAccount::class))
            ->get(['id', 'account_number', 'opening_balance'])
            ->all();

        if ($this->option('json')) {
            $this->line(json_encode($findings, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            foreach ($findings as $name => $rows) {
                $this->line("{$name}: ".count($rows));
                foreach ($rows as $row) {
                    $this->line('  '.json_encode($row));
                }
            }
        }

        return collect($findings)->contains(fn (array $rows) => $rows !== []) ? self::FAILURE : self::SUCCESS;
    }
}
