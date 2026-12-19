<?php

namespace App\Services;

use App\Models\Branch;
use App\Models\Category;
use App\Models\Counter;
use App\Models\Customer;
use App\Models\DiamondRateConfig;
use App\Models\FinancialAccount;
use App\Models\InventoryItem;
use App\Models\MetalRate;
use App\Models\Product;
use App\Models\RolePermission;
use App\Models\Subcategory;
use App\Models\Supplier;
use App\Models\Tenant;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class TenantProvisioner
{
    /**
     * Creates a brand-new private workspace (tenant) with a 3-day trial,
     * its owner account and starter data. Returns the owner user.
     *
     * @param array{name:string,email:string,password:string,business_name?:?string} $data
     */
    public function createTrialWorkspace(array $data, int $trialDays = 3): User
    {
        return DB::transaction(function () use ($data, $trialDays) {
            $trialEndsAt = now()->addDays($trialDays);
            $businessName = trim((string) ($data['business_name'] ?? '')) ?: $data['name'] . ' Jewellers';

            $tenant = Tenant::create([
                'name' => $businessName,
                'status' => 'trial',
                'trial_ends_at' => $trialEndsAt,
            ]);

            return TenantContext::runAs($tenant->id, function () use ($tenant, $data, $trialEndsAt, $businessName) {
                $owner = User::create([
                    'name' => $data['name'],
                    'email' => strtolower($data['email']),
                    'password' => $data['password'],
                    'email_verified_at' => now(),
                    'role' => 'owner',
                    'is_active' => true,
                    'trial_ends_at' => $trialEndsAt, // display only; the tenant's date is what counts
                ]);

                $this->seedStarterData($owner, $businessName);

                return $owner;
            });
        });
    }

    private function seedStarterData(User $owner, string $businessName): void
    {
        $hq = Branch::create([
            'name' => $businessName,
            'code' => 'HQ',
            'city' => 'Mumbai',
            'state' => 'Maharashtra',
            'is_head_office' => true,
        ]);

        $cGold = Counter::create(['branch_id' => $hq->id, 'name' => 'Gold Counter', 'code' => 'G1']);
        $cDia = Counter::create(['branch_id' => $hq->id, 'name' => 'Diamond Counter', 'code' => 'D1']);
        $cSilver = Counter::create(['branch_id' => $hq->id, 'name' => 'Silver & Coins', 'code' => 'S1']);

        foreach ([
            'admin' => ['*'],
            'manager' => ['pos', 'inventory', 'rates', 'approvals', 'customers', 'reports', 'staff'],
            'cashier' => ['pos', 'customers', 'schemes', 'repairs'],
            'salesperson' => ['pos', 'customers', 'custom_orders'],
            'artisan' => ['manufacturing', 'repairs'],
            'accountant' => ['accounts', 'reports', 'purchases'],
        ] as $role => $perms) {
            RolePermission::create(['role' => $role, 'permissions' => $perms]);
        }

        $baseGold24 = 7850;
        foreach ([
            ['Gold', '24K', $baseGold24],
            ['Gold', '22K', round($baseGold24 * 0.9167, 2)],
            ['Gold', '20K', round($baseGold24 * 0.8333, 2)],
            ['Gold', '18K', round($baseGold24 * 0.75, 2)],
            ['Gold', '14K', round($baseGold24 * 0.5833, 2)],
            ['Silver', '999', 95],
            ['Platinum', '950', 3150],
        ] as [$metal, $purity, $rate]) {
            MetalRate::create([
                'metal_type' => $metal,
                'purity' => $purity,
                'rate_per_gram' => $rate,
                'effective_at' => now()->setTime(9, 30),
                'status' => 'approved',
                'created_by' => $owner->id,
                'approved_by' => $owner->id,
            ]);
        }

        DiamondRateConfig::create(['shape' => 'Round', 'cut' => 'Ideal', 'color' => 'EF', 'clarity' => 'VVS1', 'rate_per_carat' => 85000]);
        DiamondRateConfig::create(['shape' => 'Princess', 'cut' => 'Excellent', 'color' => 'GH', 'clarity' => 'VS1', 'rate_per_carat' => 65000]);

        $catRing = Category::create(['name' => 'Rings', 'code' => 'RNG', 'default_making_charge_type' => 'per_gram', 'default_making_charge_value' => 650, 'default_wastage_pct' => 2.0, 'gst_rate' => 3.0]);
        $catNeck = Category::create(['name' => 'Necklaces', 'code' => 'NCK', 'default_making_charge_type' => 'percentage', 'default_making_charge_value' => 12.0, 'default_wastage_pct' => 3.0, 'gst_rate' => 3.0]);
        $catBang = Category::create(['name' => 'Bangles', 'code' => 'BNG', 'default_making_charge_type' => 'per_gram', 'default_making_charge_value' => 550, 'default_wastage_pct' => 2.5, 'gst_rate' => 3.0]);
        $catEar = Category::create(['name' => 'Earrings', 'code' => 'EAR', 'default_making_charge_type' => 'per_gram', 'default_making_charge_value' => 700, 'default_wastage_pct' => 2.0, 'gst_rate' => 3.0]);
        $catCoin = Category::create(['name' => 'Coins & Bars', 'code' => 'COIN', 'default_making_charge_type' => 'fixed', 'default_making_charge_value' => 250, 'default_wastage_pct' => 0, 'gst_rate' => 3.0]);

        Subcategory::create(['category_id' => $catRing->id, 'name' => 'Solitaire Rings']);
        Subcategory::create(['category_id' => $catNeck->id, 'name' => 'Bridal Haar']);
        Subcategory::create(['category_id' => $catBang->id, 'name' => 'Kadas']);

        $sup = Supplier::create([
            'code' => 'SUP-001',
            'name' => 'Sample Bullion & Jewels',
            'phone' => '022-40012233',
            'category' => 'gold_supplier',
            'credit_days' => 30,
            'credit_limit' => 5000000,
        ]);

        // A few sample products so the demo does not look empty
        $productsData = [
            ['SKU-RNG-001', 'Maharani Kundan Gold Ring', $catRing->id, 'Ring', 'Gold', '22K', 'per_gram', 650, 2.0, 12.450, 1.200, 0, 1500, $cGold->id],
            ['SKU-NCK-001', 'Royal Temple Bridal Necklace', $catNeck->id, 'Necklace', 'Gold', '22K', 'percentage', 12.0, 3.0, 48.800, 3.500, 0, 4500, $cGold->id],
            ['SKU-BNG-001', 'Patla Traditional Gold Bangles (Pair)', $catBang->id, 'Bangles', 'Gold', '22K', 'per_gram', 550, 2.0, 32.100, 0, 0, 0, $cGold->id],
            ['SKU-EAR-001', 'Jhumka Heritage Gold Earrings', $catEar->id, 'Earrings', 'Gold', '22K', 'per_gram', 700, 2.5, 14.600, 0.400, 0, 800, $cGold->id],
            ['SKU-COIN-001', 'Lakshmi 24K Gold Coin 10g', $catCoin->id, 'Coins', 'Gold', '24K', 'fixed', 300, 0, 10.000, 0, 0, 0, $cGold->id],
            ['SKU-SLV-001', 'Pure Silver Pooja Thali Set', $catCoin->id, 'Silverware', 'Silver', '999', 'per_gram', 35, 0, 250.000, 0, 0, 0, $cSilver->id],
        ];

        foreach ($productsData as $idx => [$sku, $name, $catId, $type, $metal, $purity, $mcType, $mcVal, $wastage, $gross, $stoneWt, $diaWt, $stoneChg, $counterId]) {
            $product = Product::create([
                'sku' => $sku,
                'name' => $name,
                'description' => "Crafted {$purity} {$metal} {$type}",
                'category_id' => $catId,
                'product_type' => $type,
                'metal_type' => $metal,
                'purity' => $purity,
                'making_charge_type' => $mcType,
                'making_charge_value' => $mcVal,
                'wastage_pct' => $wastage,
                'gst_rate' => 3.0,
                'supplier_id' => $sup->id,
            ]);

            InventoryItem::create([
                'item_code' => 'JW-' . str_pad($idx + 1, 5, '0', STR_PAD_LEFT),
                'barcode' => '8901000' . str_pad($idx + 1, 5, '0', STR_PAD_LEFT),
                'product_id' => $product->id,
                'branch_id' => $hq->id,
                'counter_id' => $counterId,
                'supplier_id' => $sup->id,
                'gross_weight' => $gross,
                'stone_weight' => $stoneWt,
                'diamond_weight' => $diaWt,
                'net_weight' => round($gross - $stoneWt, 3),
                'purity' => $purity,
                'purchase_cost' => round(($gross - $stoneWt) * 6800, 2),
                'stone_charge' => $stoneChg,
                'status' => 'available',
            ]);
        }

        Customer::create([
            'customer_code' => 'CUST-001',
            'name' => 'Priya Singhania',
            'phone' => '9820112233',
            'email' => 'priya.singhania@example.com',
            'group_tier' => 'vip',
            'credit_limit' => 500000,
            'loyalty_points' => 1450,
        ]);
        Customer::create([
            'customer_code' => 'CUST-002',
            'name' => 'Rohan Mehta',
            'phone' => '9820445566',
            'email' => 'rohan.mehta@example.com',
            'group_tier' => 'gold',
            'credit_limit' => 200000,
            'loyalty_points' => 420,
        ]);

        FinancialAccount::create(['code' => '1001', 'name' => 'Showroom Cash Counter', 'type' => 'cash', 'balance' => 0]);
        FinancialAccount::create(['code' => '1002', 'name' => 'Bank Current Account', 'type' => 'bank', 'balance' => 0]);
        FinancialAccount::create(['code' => '4001', 'name' => 'Jewellery Sales Account', 'type' => 'income', 'balance' => 0]);
        FinancialAccount::create(['code' => '5001', 'name' => 'Bullion Purchase Account', 'type' => 'expense', 'balance' => 0]);
    }
}