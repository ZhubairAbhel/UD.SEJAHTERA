<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use App\Services\PredictionService;
use Illuminate\Http\Request;

class UnitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $unitsQuery = Unit::with('productType.product');

        $units = $unitsQuery->get();

        return response()->json($units->map(function ($unit) {
            $stockPercentage = ($unit->min_stock > 0 && $unit->stock >= 0)
                ? round(($unit->stock / $unit->min_stock) * 100, 2)
                : 0;

            return [
                'id' => $unit->id,
                'unit_name' => $unit->unit_name,
                'price' => $unit->price,
                'cost_price' => $unit->cost_price,
                'stock' => $unit->stock,
                'min_stock' => $unit->min_stock,
                'stock_percentage' => $stockPercentage,
                'product_name_type' => $unit->productType->product_name_type ?? null,
                'product_name' => $unit->productType->product->product_name ?? null,
                'is_low_stock' => $unit->stock <= $unit->min_stock && $unit->min_stock > 0,
                'stock_status' => $unit->stock == 0 ? 'OUT_OF_STOCK' : ($unit->stock <= $unit->min_stock && $unit->min_stock > 0 ? 'LOW' : 'NORMAL'),
            ];
        }));
    }

    public function getLowStock()
    {
        $lowStockUnits = Unit::with('productType.product')
            ->whereRaw('stock <= min_stock')
            ->get();

        return response()->json($lowStockUnits->map(function ($unit) {
            return [
                'id' => $unit->id,
                'unit_name' => $unit->unit_name,
                'stock' => $unit->stock,
                'min_stock' => $unit->min_stock,
                'product_name_type' => $unit->productType->product_name_type ?? null,
                'product_name' => $unit->productType->product->product_name ?? null,
                'is_low_stock' => true,
            ];
        }));
    }

    /**
     * Get safety stock data with predictions
     */
    public function getSafetyStock()
    {
        \Log::info('Safety stock endpoint hit!');

        // Ambil semua unit yang stock-nya menipis
        $lowStockUnits = Unit::with('productType.product')
            ->whereRaw('stock <= min_stock')
            ->get();

        $safetyStockData = [];

        foreach ($lowStockUnits as $unit) {
            $productName = $unit->productType->product_name_type ?? null;

            if (! $productName) {
                continue;
            }

            // Panggil API prediksi
            $prediction = $this->getPrediction($productName, $unit->stock, $unit->min_stock);

            $safetyStockData[] = [
                'id' => $unit->id,
                'unit_name' => $unit->unit_name,
                'product_name' => $productName,
                'product_name_type' => $unit->productType->product_name_type ?? null,
                'current_stock' => $unit->stock,
                'min_stock' => $unit->min_stock,
                'price' => $unit->price,
                'cost_price' => $unit->cost_price,
                'prediction' => $prediction,
                'last_updated' => now()->toDateTimeString(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => $safetyStockData,
            'total_low_stock_items' => count($safetyStockData),
            'message' => 'success',
        ]);
    }

    /**
     * Get prediction using service
     */
    private function getPrediction($productName, $currentStock, $minStock)
    {
        $predictionService = app(PredictionService::class);

        return $predictionService->getPrediction($productName, $currentStock, $minStock);
    }

    /**
     * Fallback prediction when API fails
     */
    private function getDefaultPrediction($currentStock, $minStock)
    {
        $stockNeeded = max(0, $minStock * 2 - $currentStock);

        return [
            'product_name' => 'Unknown',
            'current_stock' => $currentStock,
            'min_stock' => $minStock,
            'predicted_sales' => [
                'weekly_forecast' => [$minStock * 0.5, $minStock * 0.5, $minStock * 0.5, $minStock * 0.5],
                'total_4_weeks' => $minStock * 2,
            ],
            'recommendation' => [
                'stock_to_add' => $stockNeeded,
                'suggested_order' => $stockNeeded * 1.2,
                'priority' => $currentStock <= $minStock ? 'HIGH' : 'MEDIUM',
            ],
            'forecast_accuracy' => [
                'model_aic' => null,
                'model_bic' => null,
            ],
            'note' => 'Prediction unavailable - using default calculation',
        ];
    }

    /**
     * Get batch predictions for multiple products
     */
    public function getBatchPredictions()
    {
        $lowStockUnits = Unit::with('productType.product')
            ->whereRaw('stock <= min_stock')
            ->get();

        $products = $lowStockUnits->map(function ($unit) {
            return [
                'product_name_type' => $unit->productType->product_name_type ?? 'Unknown',
                'current_stock' => $unit->stock,
                'min_stock' => $unit->min_stock,
            ];
        })->filter(function ($product) {
            return $product['product_name_type'] !== 'Unknown';
        })->values()->toArray();

        $predictionService = app(PredictionService::class);
        $predictions = $predictionService->getBatchPredictions($products);

        return response()->json([
            'success' => true,
            'data' => $predictions,
        ]);
    }

    /**
     * Get dashboard prediction summary with ARIMA forecast
     */
    public function getDashboardPredictions(Request $request)
    {
        $validated = $request->validate([
            'month' => ['nullable', 'integer', 'between:1,12'],
            'year' => ['nullable', 'integer', 'digits:4'],
        ]);

        try {
            $units = Unit::with('productType')->get();
            $currentStocks = $units->reduce(function ($carry, $unit) {
                $pname = $unit->productType?->product_name_type;
                if ($pname) {
                    $carry[strtoupper(trim($pname))] = $unit->stock;
                }

                return $carry;
            }, []);
        } catch (\Throwable $e) {
            // Eloquent/db not available in this runtime; fallback to PDO reading using .env
            $currentStocks = [];
            try {
                $env = [];
                $envFile = base_path('.env');
                if (file_exists($envFile)) {
                    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                    foreach ($lines as $ln) {
                        if (strpos(trim($ln), '#') === 0) continue;
                        if (! str_contains($ln, '=')) continue;
                        [$k,$v] = explode('=', $ln, 2);
                        $v = trim($v, " \"'");
                        $env[trim($k)] = $v;
                    }
                }

                if (! empty($env['DB_HOST'])) {
                    $dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $env['DB_HOST'], $env['DB_PORT'] ?? '3306', $env['DB_DATABASE'] ?? '');
                    $pdo = new \PDO($dsn, $env['DB_USERNAME'] ?? 'root', $env['DB_PASSWORD'] ?? null, [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION]);
                    $stmt = $pdo->query("SELECT u.stock, pt.product_name_type FROM unit u LEFT JOIN product_type pt ON u.id_product_type = pt.id");
                    while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                        $name = strtoupper(trim($row['product_name_type'] ?? ''));
                        if ($name !== '') $currentStocks[$name] = floatval($row['stock'] ?? 0);
                    }
                }
            } catch (\Throwable $ex) {
                // fallback to empty
                $currentStocks = [];
            }
        }

        $predictionService = app(PredictionService::class);
        $predictions = $predictionService->getDashboardPredictions(
            $validated['month'] ?? null,
            $validated['year'] ?? null,
            $currentStocks,
        );

        // If service returned no data (e.g. CSV unreadable), fallback to per-unit predictions
        if (empty($predictions['data'])) {
            try {
                $unitsFull = Unit::with('productType')->get();
                $products = $unitsFull->map(function ($unit) {
                    return [
                        'product_name_type' => $unit->productType->product_name_type ?? 'Unknown',
                        'current_stock' => $unit->stock,
                        'min_stock' => $unit->min_stock,
                    ];
                })->filter(fn($p) => $p['product_name_type'] !== 'Unknown')->values()->toArray();

                if (!empty($products)) {
                    $predictions = ['data' => $predictionService->getBatchPredictions($products), 'meta' => $predictions['meta'] ?? null];
                }
            } catch (\Throwable $e) {
                // ignore and keep empty
            }
        }

        return response()->json([
            'success' => true,
            ...$predictions,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_product_type' => 'required|exists:product_type,id',
            'unit_name' => 'required|string',
            'price' => 'required|numeric',
            'cost_price' => 'required|numeric',
            'stock' => 'required|numeric',
            'min_stock' => 'required|numeric',
        ]);

        $unit = Unit::create($validated);

        return response()->json($unit, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $unit = Unit::with('productType.product')->findOrFail($id);

        return response()->json([
            'id' => $unit->id,
            'unit_name' => $unit->unit_name,
            'price' => $unit->price,
            'cost_price' => $unit->cost_price,
            'stock' => $unit->stock,
            'min_stock' => $unit->min_stock,
            'product_name_type' => $unit->productType->product_name_type ?? null,
            'name_product' => $unit->productType->product->product_name ?? null,
            'is_low_stock' => $unit->stock <= $unit->min_stock,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $unit = Unit::findOrFail($id);

        $validated = $request->validate([
            'id_product_type' => 'sometimes|exists:product_type,id',
            'unit_name' => 'sometimes|string',
            'price' => 'sometimes|numeric',
            'cost_price' => 'sometimes|numeric',
            'stock' => 'sometimes|numeric',
            'min_stock' => 'sometimes|numeric',
        ]);

        $unit->update($validated);

        return response()->json($unit);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $unit = Unit::findOrFail($id);
        $unit->delete();

        return response()->json(['message' => 'Unit deleted']);
    }
}
