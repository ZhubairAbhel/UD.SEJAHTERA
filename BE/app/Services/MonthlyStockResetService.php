<?php

namespace App\Services;

use App\Models\StockIn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;

class MonthlyStockResetService
{
    public function __construct(private PredictionCsvSyncService $predictionCsvSyncService) {}

    public function handleMonthlyResetIfNeeded(): bool
    {
        $statePath = storage_path('app/stock-in-reset-state.json');
        $currentPeriod = now()->format('Y-m');

        if (! File::exists($statePath)) {
            $this->writeState($statePath, $currentPeriod, false);

            return false;
        }

        $state = $this->readState($statePath);
        $lastResetPeriod = (string) ($state['last_reset_period'] ?? '');

        if ($lastResetPeriod === $currentPeriod) {
            return false;
        }

        DB::transaction(function () {
            // Persist all current stock-in rows into prediction CSV before clearing monthly stock-in table.
            $this->predictionCsvSyncService->syncFromStockIn();
            StockIn::query()->delete();
        });

        $this->writeState($statePath, $currentPeriod, true);

        Log::info('Reset bulanan StockIn selesai dijalankan.', [
            'period' => $currentPeriod,
        ]);

        return true;
    }

    private function readState(string $statePath): array
    {
        try {
            $raw = File::get($statePath);
            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        } catch (\Throwable $e) {
            return [];
        }
    }

    private function writeState(string $statePath, string $period, bool $didReset): void
    {
        $directory = dirname($statePath);
        if (! File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $payload = [
            'last_reset_period' => $period,
            'did_reset' => $didReset,
            'updated_at' => now()->toDateTimeString(),
        ];

        File::put($statePath, json_encode($payload, JSON_PRETTY_PRINT));
    }
}
