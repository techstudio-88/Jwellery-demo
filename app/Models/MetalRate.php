<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MetalRate extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['effective_at' => 'datetime'];
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Resolve many latest rates with one database query instead of one query per stock item.
     * Each key must contain metal_type, purity, and an optional branch_id.
     *
     * @param array<int, array{metal_type: string, purity: string, branch_id?: int|string|null}> $keys
     * @return array<string, float>
     */
    public static function latestRatesFor(array $keys): array
    {
        $keys = collect($keys)->filter(fn ($key) => isset($key['metal_type'], $key['purity']))->values();
        if ($keys->isEmpty()) {
            return [];
        }

        $rates = static::query()
            ->where('status', 'approved')
            ->where('effective_at', '<=', now())
            ->whereIn('metal_type', $keys->pluck('metal_type')->unique()->all())
            ->whereIn('purity', $keys->pluck('purity')->unique()->all())
            ->orderByDesc('effective_at')
            ->get(['metal_type', 'purity', 'branch_id', 'rate_per_gram']);

        $branchRates = [];
        $globalRates = [];
        $fallbackRates = [];

        foreach ($rates as $rate) {
            $pair = $rate->metal_type . '|' . $rate->purity;
            $fallbackRates[$pair] ??= (float) $rate->rate_per_gram;

            if ($rate->branch_id === null) {
                $globalRates[$pair] ??= (float) $rate->rate_per_gram;
            } else {
                $branchKey = $rate->branch_id . '|' . $pair;
                $branchRates[$branchKey] ??= (float) $rate->rate_per_gram;
            }
        }

        $resolved = [];
        foreach ($keys as $key) {
            $branchId = $key['branch_id'] ?? null;
            $pair = $key['metal_type'] . '|' . $key['purity'];
            $branchRate = $branchId === null ? null : ($branchRates[$branchId . '|' . $pair] ?? null);
            $resolved[self::rateMapKey($branchId, $key['metal_type'], $key['purity'])]
                = $branchRate ?? $globalRates[$pair] ?? $fallbackRates[$pair] ?? 0.0;
        }

        return $resolved;
    }

    public static function rateMapKey(int|string|null $branchId, string $metalType, string $purity): string
    {
        return ($branchId === null ? 'global' : (string) $branchId) . '|' . $metalType . '|' . $purity;
    }

    public static function latestRate(string $metalType, string $purity, ?int $branchId = null): float
    {
        $query = self::where('metal_type', $metalType)
            ->where('purity', $purity)
            ->where('status', 'approved')
            ->where('effective_at', '<=', now());

        if ($branchId) {
            $branchRate = (clone $query)->where('branch_id', $branchId)->latest('effective_at')->first();
            if ($branchRate) {
                return (float) $branchRate->rate_per_gram;
            }
        }

        $global = $query->whereNull('branch_id')->latest('effective_at')->first()
            ?? $query->latest('effective_at')->first();

        return $global ? (float) $global->rate_per_gram : 0.0;
    }
}

