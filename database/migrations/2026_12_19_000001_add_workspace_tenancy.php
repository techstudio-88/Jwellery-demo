<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TENANT_TABLES = [
        'users', 'branches', 'counters', 'role_permissions', 'attendances', 'leave_requests',
        'salary_payments', 'login_histories', 'activity_logs', 'approval_requests', 'metal_rates',
        'diamond_rate_configs', 'categories', 'subcategories', 'suppliers', 'products',
        'inventory_items', 'stock_transfers', 'stock_transfer_items', 'stock_adjustments',
        'stock_movements', 'diamond_stones', 'hallmark_records', 'consumables', 'label_print_logs',
        'customers', 'customer_wishlists', 'loyalty_transactions', 'marketing_campaigns', 'invoices',
        'invoice_items', 'invoice_payments', 'invoice_modifications', 'customer_feedbacks',
        'sales_returns', 'old_gold_purchases', 'purchase_orders', 'purchase_invoices',
        'supplier_payments', 'manufacturing_orders', 'custom_orders', 'gold_schemes',
        'scheme_installments', 'repair_jobs', 'financial_accounts', 'vouchers', 'expenses', 'settings',
    ];

    private const TENANT_UNIQUES = [
        'attendances' => [['user_id', 'date']],
        'branches' => [['code']],
        'categories' => [['code']],
        'consumables' => [['sku']],
        'counters' => [['branch_id', 'code']],
        'custom_orders' => [['order_no']],
        'customers' => [['customer_code'], ['phone']],
        'diamond_stones' => [['stone_code']],
        'financial_accounts' => [['code']],
        'gold_schemes' => [['scheme_no']],
        'inventory_items' => [['barcode'], ['huid'], ['item_code']],
        'invoices' => [['invoice_no']],
        'manufacturing_orders' => [['job_no']],
        'old_gold_purchases' => [['receipt_no']],
        'products' => [['sku']],
        'purchase_invoices' => [['bill_no']],
        'purchase_orders' => [['po_no']],
        'repair_jobs' => [['job_no']],
        'role_permissions' => [['role']],
        'sales_returns' => [['return_no']],
        'settings' => [['key']],
        'stock_adjustments' => [['adjustment_no']],
        'stock_transfers' => [['transfer_no']],
        'suppliers' => [['code']],
        'vouchers' => [['voucher_no']],
    ];

    public function up(): void
    {
        if (! Schema::hasTable('tenants')) {
            Schema::create('tenants', function (Blueprint $table) {
                $table->id();
                $table->string('name', 160);
                $table->string('status', 30)->default('trial');
                $table->timestamp('trial_ends_at')->nullable();
                $table->timestamps();
            });
        }

        foreach (self::TENANT_TABLES as $tableName) {
            if (! Schema::hasTable($tableName) || Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            });
        }

        foreach (self::TENANT_UNIQUES as $tableName => $uniqueSets) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            foreach ($uniqueSets as $columns) {
                $indexName = $tableName . '_' . implode('_', $columns) . '_unique';
                Schema::table($tableName, function (Blueprint $table) use ($columns, $indexName) {
                    $table->dropUnique($indexName);
                    $table->unique(array_merge(['tenant_id'], $columns), $indexName);
                });
            }
        }

        // Users sign in globally by email; employee codes are only unique within a workspace.
        if (Schema::hasTable('users') && Schema::hasColumn('users', 'tenant_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropUnique('users_employee_code_unique');
                $table->unique(['tenant_id', 'employee_code'], 'users_employee_code_unique');
            });
        }
    }

    public function down(): void
    {
        // Intentionally irreversible: rolling back tenant isolation could expose or merge client data.
    }
};
