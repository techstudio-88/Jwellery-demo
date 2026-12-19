<?php

namespace App\Http\Controllers;

use App\Models\ApprovalRequest;
use App\Models\Branch;
use App\Models\Consumable;
use App\Models\CustomOrder;
use App\Models\DiamondStone;
use App\Models\InventoryItem;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\MetalRate;
use App\Models\OldGoldPurchase;
use App\Models\PurchaseInvoice;
use App\Models\RepairJob;
use App\Models\User;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $branchId = $request->get('branch_id');
        $today = today();

        $invoiceQuery = Invoice::where('status', '!=', 'cancelled')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $dayStart = $today->copy()->startOfDay();
        $dayEnd = $dayStart->copy()->addDay();
        $invoiceStats = (clone $invoiceQuery)
            ->selectRaw('COALESCE(SUM(grand_total), 0) as total_sales')
            ->selectRaw('COALESCE(SUM(balance_due), 0) as outstanding_customer')
            ->selectRaw('COALESCE(SUM(CASE WHEN billed_at >= ? AND billed_at < ? THEN grand_total ELSE 0 END), 0) as today_sales', [$dayStart, $dayEnd])
            ->selectRaw('COALESCE(SUM(CASE WHEN billed_at >= ? AND billed_at < ? THEN making_total ELSE 0 END), 0) as today_making', [$dayStart, $dayEnd])
            ->first();
        $todaySales = (float) $invoiceStats->today_sales;
        $totalSales = (float) $invoiceStats->total_sales;
        $outstandingCustomer = (float) $invoiceStats->outstanding_customer;

        // One grouped query supplies both metal and diamond sales summaries.
        $metalSales = InvoiceItem::query()
            ->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->whereColumn('invoices.tenant_id', 'invoice_items.tenant_id')
            ->where('invoices.status', '!=', 'cancelled')
            ->when($branchId, fn ($q) => $q->where('invoices.branch_id', $branchId))
            ->select('invoice_items.metal_type')
            ->selectRaw('COALESCE(SUM(invoice_items.line_total), 0) as total')
            ->selectRaw('COALESCE(SUM(invoice_items.net_weight), 0) as weight')
            ->selectRaw('COALESCE(SUM(CASE WHEN invoice_items.diamond_charge > 0 THEN invoice_items.line_total ELSE 0 END), 0) as diamond_total')
            ->groupBy('invoice_items.metal_type')
            ->get()
            ->keyBy('metal_type');
        $diamondSales = (float) $metalSales->sum('diamond_total');

        // Aggregate stock by rate key in SQL; avoid hydrating every piece and
        // issuing a separate metal-rate query for each inventory item.
        $inventoryStats = InventoryItem::query()
            ->join('products', 'products.id', '=', 'inventory_items.product_id')
            ->whereColumn('products.tenant_id', 'inventory_items.tenant_id')
            ->where('inventory_items.status', 'available')
            ->when($branchId, fn ($q) => $q->where('inventory_items.branch_id', $branchId))
            ->select('products.metal_type', 'inventory_items.purity', 'inventory_items.branch_id')
            ->selectRaw('COUNT(*) as item_count')
            ->selectRaw('COALESCE(SUM(inventory_items.net_weight), 0) as net_weight')
            ->selectRaw('COALESCE(SUM(inventory_items.stone_charge), 0) as stone_charge')
            ->selectRaw('COALESCE(SUM(inventory_items.diamond_charge), 0) as diamond_charge')
            ->groupBy('products.metal_type', 'inventory_items.purity', 'inventory_items.branch_id')
            ->get();
        $availableItemCount = (int) $inventoryStats->sum('item_count');

        $rateKeys = [
            ['metal_type' => 'Gold', 'purity' => '22K', 'branch_id' => $branchId],
            ['metal_type' => 'Gold', 'purity' => '24K', 'branch_id' => $branchId],
            ['metal_type' => 'Silver', 'purity' => '999', 'branch_id' => $branchId],
            ['metal_type' => 'Platinum', 'purity' => '950', 'branch_id' => $branchId],
        ];
        foreach ($inventoryStats as $stockGroup) {
            $rateKeys[] = [
                'metal_type' => $stockGroup->metal_type ?? 'Gold',
                'purity' => $stockGroup->purity,
                'branch_id' => $stockGroup->branch_id,
            ];
        }
        $rateMap = MetalRate::latestRatesFor($rateKeys);
        $goldRate22 = $rateMap[MetalRate::rateMapKey($branchId, 'Gold', '22K')] ?? 0.0;
        $goldRate24 = $rateMap[MetalRate::rateMapKey($branchId, 'Gold', '24K')] ?? 0.0;
        $silverRate = $rateMap[MetalRate::rateMapKey($branchId, 'Silver', '999')] ?? 0.0;
        $platinumRate = $rateMap[MetalRate::rateMapKey($branchId, 'Platinum', '950')] ?? 0.0;

        $goldWeight = 0;
        $silverWeight = 0;
        $stockValuation = 0;

        foreach ($inventoryStats as $stockGroup) {
            $metal = $stockGroup->metal_type ?? 'Gold';
            $rate = ($rateMap[MetalRate::rateMapKey($stockGroup->branch_id, $metal, $stockGroup->purity)] ?? 0.0) ?: $goldRate22;
            if ($metal === 'Gold') {
                $goldWeight += (float) $stockGroup->net_weight;
            } elseif ($metal === 'Silver') {
                $silverWeight += (float) $stockGroup->net_weight;
            }
            $stockValuation += ((float) $stockGroup->net_weight * $rate)
                + (float) $stockGroup->stone_charge
                + (float) $stockGroup->diamond_charge;
        }

        $diamondCarats = DiamondStone::where('status', 'in_stock')->sum('carat_weight');

        $purchaseStats = PurchaseInvoice::when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('COALESCE(SUM(total_amount), 0) as total_value')
            ->selectRaw('COALESCE(SUM(total_amount - paid_amount), 0) as due')
            ->first();
        $totalPurchaseValue = (float) $purchaseStats->total_value;
        $supplierOutstanding = (float) $purchaseStats->due;

        $pendingOrders = CustomOrder::whereIn('status', ['pending_approval', 'approved', 'in_production'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->count();
        $pendingRepairs = RepairJob::whereIn('status', ['received', 'in_progress', 'qc'])
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))->count();
        $oldGoldStats = OldGoldPurchase::when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->selectRaw('COUNT(*) as item_count')
            ->selectRaw('COALESCE(SUM(valuation_amount), 0) as total_value')
            ->first();
        $oldGoldCount = (int) $oldGoldStats->item_count;
        $oldGoldValue = (float) $oldGoldStats->total_value;

        $todayProfitEstimate = (float) $invoiceStats->today_making * 0.75;

        // Branch-wise & Staff-wise sales
        $branchSales = Branch::withSum(['invoices as total_sales' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'grand_total')->get();
        $staffSales = User::whereIn('role', ['salesperson', 'manager', 'admin'])
            ->withSum(['salesInvoices as total_sales' => fn ($q) => $q->where('status', '!=', 'cancelled')], 'grand_total')
            ->orderByDesc('total_sales')
            ->take(5)
            ->get();

        // Metal price movement (7 days)
        $rateHistory = MetalRate::where('metal_type', 'Gold')
            ->where('purity', '24K')
            ->where('status', 'approved')
            ->orderBy('effective_at')
            ->take(10)
            ->get();

        $pendingApprovals = ApprovalRequest::where('status', 'pending')->count();
        $lowConsumables = Consumable::whereColumn('quantity', '<=', 'reorder_level')->count();
        $recentInvoices = (clone $invoiceQuery)->with(['customer', 'branch'])->latest('billed_at')->take(6)->get();
        $branches = Branch::where('is_active', true)->get();

        return view('dashboard', compact(
            'branches', 'branchId', 'todaySales', 'totalSales', 'outstandingCustomer',
            'metalSales', 'diamondSales', 'goldWeight', 'silverWeight', 'stockValuation',
            'diamondCarats', 'totalPurchaseValue', 'supplierOutstanding', 'pendingOrders',
            'pendingRepairs', 'oldGoldCount', 'oldGoldValue', 'todayProfitEstimate',
            'goldRate24', 'goldRate22', 'silverRate', 'platinumRate',
            'branchSales', 'staffSales', 'rateHistory', 'pendingApprovals',
            'lowConsumables', 'recentInvoices', 'availableItemCount'
        ));
    }
}

