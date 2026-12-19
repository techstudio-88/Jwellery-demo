<?php

namespace App\Support;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Decides which tenant (client workspace) the current code is working for.
 *
 *  - Logged-in user  -> that user's tenant_id (users without a tenant see NOTHING).
 *  - Guest           -> null (no tenant filter: needed for login & the platform admin console).
 *  - runAs($id, fn)  -> forced tenant (used while provisioning a new workspace).
 */
class TenantContext
{
    /** Tables that carry a tenant_id column (same list as the Supabase migration). */
    public const TABLES = [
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

    private static bool $hasForced = false;
    private static ?int $forced = null;
    private static bool $resolving = false;

    public static function appliesTo(Model $model): bool
    {
        return in_array($model->getTable(), self::TABLES, true);
    }

    public static function id(): ?int
    {
        if (self::$hasForced) {
            return self::$forced;
        }

        // Re-entrancy guard: loading the logged-in User itself must not ask for the tenant again.
        if (self::$resolving) {
            return null;
        }

        self::$resolving = true;
        try {
            if (! Auth::check()) {
                return null;
            }

            $tenantId = Auth::user()->tenant_id;

            if ($tenantId === null) {
                // Legacy/test users without a tenant: unscoped in tests, locked out (id 0) otherwise.
                return app()->environment('testing') ? null : 0;
            }

            return (int) $tenantId;
        } finally {
            self::$resolving = false;
        }
    }

    public static function runAs(?int $tenantId, Closure $callback): mixed
    {
        $previous = [self::$hasForced, self::$forced];
        self::$hasForced = true;
        self::$forced = $tenantId;

        try {
            return $callback();
        } finally {
            [self::$hasForced, self::$forced] = $previous;
        }
    }
}