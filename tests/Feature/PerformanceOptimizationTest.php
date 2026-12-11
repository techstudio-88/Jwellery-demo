<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\MetalRate;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PerformanceOptimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_bulk_rate_lookup_uses_one_query_and_prefers_branch_then_global_rates(): void
    {
        $branch = Branch::create(['name' => 'North', 'code' => 'NORTH']);
        $otherBranch = Branch::create(['name' => 'South', 'code' => 'SOUTH']);

        MetalRate::create([
            'metal_type' => 'Gold', 'purity' => '22K', 'rate_per_gram' => 100,
            'effective_at' => now()->subMinute(), 'status' => 'approved',
        ]);
        MetalRate::create([
            'branch_id' => $branch->id, 'metal_type' => 'Gold', 'purity' => '22K',
            'rate_per_gram' => 110, 'effective_at' => now(), 'status' => 'approved',
        ]);

        DB::connection()->flushQueryLog();
        DB::connection()->enableQueryLog();

        $rates = MetalRate::latestRatesFor([
            ['metal_type' => 'Gold', 'purity' => '22K', 'branch_id' => $branch->id],
            ['metal_type' => 'Gold', 'purity' => '22K', 'branch_id' => $otherBranch->id],
        ]);

        $queries = DB::connection()->getQueryLog();
        DB::connection()->disableQueryLog();

        $this->assertCount(1, $queries);
        $this->assertSame(110.0, $rates[MetalRate::rateMapKey($branch->id, 'Gold', '22K')]);
        $this->assertSame(100.0, $rates[MetalRate::rateMapKey($otherBranch->id, 'Gold', '22K')]);
    }
}
