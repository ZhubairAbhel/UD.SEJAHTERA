<?php

namespace App\Http\Controllers;

use App\Models\StockIn;
use App\Services\MonthlyStockResetService;
use App\Services\PredictionCsvSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockInController extends Controller
{
    public function __construct(
        private PredictionCsvSyncService $predictionCsvSyncService,
        private MonthlyStockResetService $monthlyStockResetService,
    ) {}

    public function index()
    {
        $this->monthlyStockResetService->handleMonthlyResetIfNeeded();

        return response()->json(StockIn::all());
    }

    public function store(Request $request)
    {
        $this->monthlyStockResetService->handleMonthlyResetIfNeeded();

        $validated = $request->validate([
            'tanggal' => 'required|date',
            'jenis_kepiting' => 'required|in:A,B,C',
            'jumlah' => 'required|numeric|min:0.01',
        ]);

        $stockIn = DB::transaction(function () use ($validated) {
            $stockIn = StockIn::create($validated);
            $this->predictionCsvSyncService->syncFromStockIn();

            return $stockIn;
        });

        return response()->json([
            'message' => 'Data pemasukkan berhasil ditambahkan',
            'data' => $stockIn,
        ], 201);
    }

    public function show($id)
    {
        $stockIn = StockIn::find($id);

        if (! $stockIn) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        return response()->json($stockIn);
    }

    public function update(Request $request, $id)
    {
        $this->monthlyStockResetService->handleMonthlyResetIfNeeded();

        $stockIn = StockIn::find($id);

        if (! $stockIn) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        $validated = $request->validate([
            'tanggal' => 'date',
            'jenis_kepiting' => 'in:A,B,C',
            'jumlah' => 'numeric|min:0.01',
        ]);

        $stockIn = DB::transaction(function () use ($stockIn, $validated) {
            $stockIn->update($validated);
            $this->predictionCsvSyncService->syncFromStockIn();

            return $stockIn;
        });

        return response()->json([
            'message' => 'Data pemasukkan berhasil diperbarui',
            'data' => $stockIn,
        ]);
    }

    public function destroy($id)
    {
        $this->monthlyStockResetService->handleMonthlyResetIfNeeded();

        $stockIn = StockIn::find($id);

        if (! $stockIn) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        DB::transaction(function () use ($stockIn) {
            $stockIn->delete();
            $this->predictionCsvSyncService->syncFromStockIn();
        });

        return response()->json(['message' => 'Data pemasukkan berhasil dihapus']);
    }
}
