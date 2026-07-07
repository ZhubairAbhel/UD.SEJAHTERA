<?php

namespace App\Services;

use App\Models\StockIn;
use Carbon\Carbon;
use Illuminate\Support\Facades\File;

class PredictionCsvSyncService
{
    public function syncFromStockIn(): void
    {
        $csvPath = $this->resolveCsvPath();
        $directory = dirname($csvPath);

        if (! File::exists($directory)) {
            File::makeDirectory($directory, 0755, true);
        }

        $rowsByKey = $this->readExistingRows($csvPath);
        $currentMonthPrefix = now()->format('Y-m').'-';

        foreach ($rowsByKey as $key => $row) {
            if (str_starts_with((string) $row['date'], $currentMonthPrefix)) {
                unset($rowsByKey[$key]);
            }
        }

        $rows = StockIn::query()
            ->selectRaw('DATE(tanggal) as tanggal, UPPER(jenis_kepiting) as tipe, SUM(jumlah) as kg')
            ->groupByRaw('DATE(tanggal), UPPER(jenis_kepiting)')
            ->orderByRaw('DATE(tanggal) ASC')
            ->orderBy('tipe')
            ->get();

        foreach ($rows as $row) {
            $date = trim((string) $row->tanggal);
            $grade = strtoupper(trim((string) $row->tipe));
            $quantity = (float) $row->kg;

            if ($date === '' || $grade === '' || $quantity <= 0) {
                continue;
            }

            $key = $date.'|'.$grade;
            $rowsByKey[$key] = [
                'date' => $date,
                'grade' => $grade,
                'quantity' => $quantity,
            ];
        }

        uasort($rowsByKey, function (array $a, array $b) {
            $dateCompare = strcmp((string) $a['date'], (string) $b['date']);
            if ($dateCompare !== 0) {
                return $dateCompare;
            }

            return strcmp((string) $a['grade'], (string) $b['grade']);
        });

        $tmpPath = $csvPath.'.tmp';
        $handle = fopen($tmpPath, 'w');

        if ($handle === false) {
            throw new \RuntimeException('Gagal membuka file sementara CSV prediksi untuk ditulis.');
        }

        fputcsv($handle, ['product_name_type', 'date', 'year', 'month', 'week', 'quantity']);

        foreach ($rowsByKey as $row) {
            $recordDate = Carbon::parse((string) $row['date']);
            fputcsv($handle, [
                'kepiting '.$row['grade'],
                $recordDate->toDateString(),
                $recordDate->year,
                $recordDate->month,
                (int) ceil($recordDate->day / 7),
                round((float) $row['quantity'], 2),
            ]);
        }

        fclose($handle);

        if (! @rename($tmpPath, $csvPath)) {
            @unlink($tmpPath);
            throw new \RuntimeException('Gagal mengganti file CSV prediksi.');
        }
    }

    private function readExistingRows(string $csvPath): array
    {
        if (! is_file($csvPath)) {
            return [];
        }

        $handle = fopen($csvPath, 'r');
        if (! $handle) {
            return [];
        }

        $headers = [];
        $rowsByKey = [];

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (empty($headers)) {
                $headers = $this->normalizeHeaders($row);
                continue;
            }

            $data = array_combine($headers, array_map(fn ($value) => trim((string) $value), $row));
            if ($data === false) {
                continue;
            }

            $date = $data['date'] ?? $data['tanggal'] ?? null;
            $type = $data['type'] ?? $data['tipe'] ?? $data['product_name_type'] ?? null;
            $qty = $data['quantity'] ?? $data['kg'] ?? $data['qty'] ?? $data['jumlah'] ?? null;

            if (! $date && isset($data['year'], $data['month'], $data['week'])) {
                try {
                    $date = Carbon::create((int) $data['year'], (int) $data['month'], 1)->addWeeks(max(0, ((int) $data['week']) - 1))->toDateString();
                } catch (\Throwable $e) {
                    $date = null;
                }
            }

            if (! $date || ! $type || $qty === null || $qty === '') {
                continue;
            }

            try {
                $normalizedDate = Carbon::parse((string) $date)->toDateString();
            } catch (\Throwable $e) {
                continue;
            }

            if (preg_match('/([ABC])$/i', (string) $type, $match) !== 1) {
                continue;
            }

            $grade = strtoupper($match[1]);
            $quantity = (float) str_replace(',', '.', (string) $qty);
            if ($quantity <= 0) {
                continue;
            }

            $key = $normalizedDate.'|'.$grade;
            $rowsByKey[$key] = [
                'date' => $normalizedDate,
                'grade' => $grade,
                'quantity' => $quantity,
            ];
        }

        fclose($handle);

        return $rowsByKey;
    }

    private function normalizeHeaders(array $headers): array
    {
        return array_map(function ($value) {
            return strtolower(trim((string) $value));
        }, $headers);
    }

    private function resolveCsvPath(): string
    {
        $configuredCsvPath = (string) config('prediction.csv_path', 'storage/app/public/dataperminggutes.csv');

        if (preg_match('/^(?:[A-Za-z]:[\\\\\\/]|\/)/', $configuredCsvPath) === 1) {
            return $configuredCsvPath;
        }

        return base_path($configuredCsvPath);
    }
}
