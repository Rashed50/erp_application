<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = Permission::query()->pluck('name');
        $endsWith = fn (string $suffix): array => $permissions->filter(fn (string $name) => str_ends_with($name, ".{$suffix}"))->values()->all();

        Role::findOrCreate('Super Admin', 'web')->syncPermissions($permissions);
        Role::findOrCreate('Admin', 'web')->syncPermissions($permissions);

        $md = $permissions->filter(fn (string $name) => (str_ends_with($name, '.view') || str_ends_with($name, '.approve'))
            && ! str_starts_with($name, 'users.')
            && ! str_starts_with($name, 'roles.')
            && ! str_starts_with($name, 'permissions.'))->values()->all();
        Role::findOrCreate('MD', 'web')->syncPermissions([...$md, 'cash-withdraws.report']);

        $accountingPrefixes = [
            'account-reports.', 'cash-withdraws.', 'customer-transactions.', 'customers.', 'employee-advances.',
            'fund-transfers.', 'hr-reports.', 'income-expenses.', 'inventory-stocks.', 'ledger-accounts.',
            'payroll.', 'purchase-payments.', 'purchases.', 'salary-configs.', 'sale-payments.', 'sales.',
            'supplier-payments.', 'supplier-transactions.', 'suppliers.',
        ];
        $accountingActions = ['view', 'create', 'update', 'report', 'reconcile', 'generate', 'pay', 'recover'];
        $accounts = $permissions->filter(fn (string $name) => $this->matches($name, $accountingPrefixes, $accountingActions))->values()->all();
        Role::findOrCreate('Accounts Officer', 'web')->syncPermissions($accounts);

        $operatorPrefixes = [
            'customers.', 'customer-transactions.', 'products.', 'purchase-payments.', 'purchases.', 'quotation.',
            'sale-payments.', 'sales.', 'supplier-transactions.', 'suppliers.', 'work-orders.',
        ];
        $operatorActions = ['view', 'create', 'update'];
        $operator = $permissions->filter(fn (string $name) => $this->matches($name, $operatorPrefixes, $operatorActions))->values()->all();
        Role::findOrCreate('Operator', 'web')->syncPermissions($operator);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function matches(string $name, array $prefixes, array $actions): bool
    {
        foreach ($prefixes as $prefix) {
            if (str_starts_with($name, $prefix)) {
                return in_array(substr($name, strlen($prefix)), $actions, true);
            }
        }

        return false;
    }
}
