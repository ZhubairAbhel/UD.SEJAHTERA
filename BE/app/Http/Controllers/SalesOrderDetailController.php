<?php

namespace App\Http\Controllers;

use App\Models\SalesOrder;
use App\Models\SalesOrderDetail;
use App\Models\StockIn;
use App\Models\StockOut;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SalesOrderDetailController extends Controller
{
    private function isOwnerLike($user): bool
    {
        $roleName = strtolower((string) ($user?->role?->name_role ?? ''));

        return in_array($roleName, ['owner', 'owner master'], true);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $user = auth()->user();
        $sdetailsQuery = SalesOrderDetail::with('salesOrder.users');

        if (! $this->isOwnerLike($user)) {
            $sdetailsQuery->whereHas('salesOrder', function ($query) use ($user) {
                $query->where('id_user', $user?->id);
            });
        }

        $sdetails = $sdetailsQuery->get();

        $dbRows = $sdetails->map(function ($detail) {
            $grade = $this->normalizeGrade($detail->jenis_kepiting ?? null);

            return [
                'id' => $detail->id,
                'id_sales_order' => $detail->salesOrder->id ?? null,
                'price' => $detail->price,
                'qty' => $detail->qty,
                'qty_unit' => 'kg',
                'qty_with_unit' => $detail->qty.' kg',
                'total_price' => $detail->total_price,
                'username' => $detail->salesOrder->users->username ?? null,
                'grade' => $grade,
                'product_name_type' => $detail->jenis_kepiting ?? null,
                'product_name' => 'Kepiting',
                'created_at' => $detail->created_at,
            ];
        })->values()->all();

        // Owner-level users can see complete history from both DB and CSV template data.
        if ($this->isOwnerLike($user)) {
            $combined = array_merge($dbRows, $this->loadCsvSalesDetails());

            usort($combined, function ($a, $b) {
                $timeA = isset($a['created_at']) ? strtotime((string) $a['created_at']) : 0;
                $timeB = isset($b['created_at']) ? strtotime((string) $b['created_at']) : 0;

                return $timeB <=> $timeA;
            });

            return response()->json($combined);
        }

        return response()->json($dbRows);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = auth()->user();

        if (! $user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }
        $validated = $request->validate([
            'grade' => 'required|in:A,B,C',
            'qty' => 'required|numeric|min:0.01',
            'price' => 'required|numeric|min:0',
        ]);

        $availableStock = (float) Unit::query()
            ->whereHas('productType', function ($query) use ($validated) {
                $query->where('product_name_type', $validated['grade']);
            })
            ->sum('stock');

        // Fallback for historical data when grade is tracked only via stock in/out.
        if ($availableStock <= 0) {
            $stockIn = (float) StockIn::where('jenis_kepiting', $validated['grade'])->sum('jumlah');
            $stockOut = (float) StockOut::where('jenis_kepiting', $validated['grade'])->sum('jumlah');
            $availableStock = max(0, $stockIn - $stockOut);
        }

        if ($availableStock < $validated['qty']) {
            return response()->json([
                'message' => 'Stok tidak mencukupi untuk Grade '.$validated['grade'].'. Sisa stok: '.$availableStock,
            ], 422);
        }

        // Cari transaksi aktif (pending) dari user
        $salesOrder = SalesOrder::where('id_user', auth()->id())
            ->where('status', 'pending')
            ->latest()
            ->first();

        // Jika tidak ada, buat transaksi baru
        if (! $salesOrder) {
            $salesOrder = SalesOrder::create([
                'id_user' => auth()->id(),
                'date' => now(),
                'status' => 'pending',
            ]);
        }

        // Tambahkan item ke detail
        $validated['id_sales_order'] = $salesOrder->id;
        $validated['id_unit'] = null;
        $validated['total_price'] = $validated['qty'] * $validated['price'];
        $validated['jenis_kepiting'] = $validated['grade'];
        unset($validated['grade']);

        $detail = DB::transaction(function () use ($validated) {
            $detail = SalesOrderDetail::create($validated);

            // Catat barang keluar untuk transaksi terjual dan ikat ke detail untuk rollback aman.
            StockOut::create([
                'tanggal' => now()->toDateString(),
                'jenis_kepiting' => $detail->jenis_kepiting,
                'jumlah' => $validated['qty'],
                'keterangan' => 'Terjual',
                'id_sales_order_detail' => $detail->id,
            ]);

            return $detail;
        });

        return response()->json($detail, 201);
    }

    public function show($id)
    {
        $user = auth()->user();
        $detail = SalesOrderDetail::with('salesOrder.users')->findOrFail($id);

        if (! $this->isOwnerLike($user) && (int) ($detail->salesOrder->id_user ?? 0) !== (int) ($user?->id ?? 0)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $grade = $this->normalizeGrade($detail->jenis_kepiting ?? null);

        return response()->json([
            'id' => $detail->id,
            'id_sales_order' => $detail->salesOrder->id ?? null,
            'price' => $detail->price,
            'qty' => $detail->qty,
            'qty_unit' => 'kg',
            'qty_with_unit' => $detail->qty.' kg',
            'total_price' => $detail->total_price,
            'username' => $detail->salesOrder->users->username ?? null,
            'grade' => $grade,
            'product_name_type' => $detail->jenis_kepiting ?? null,
            'product_name' => 'Kepiting',
            'created_at' => $detail->created_at,
            'updated_at' => $detail->updated_at,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = auth()->user();
        $detail = SalesOrderDetail::with('salesOrder')->findOrFail($id);

        if (! $this->isOwnerLike($user) && (int) ($detail->salesOrder->id_user ?? 0) !== (int) ($user?->id ?? 0)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        DB::transaction(function () use ($detail) {
            $stockOut = StockOut::where('id_sales_order_detail', $detail->id)->first();

            // Backward compatibility for historical rows created before id_sales_order_detail existed.
            if (! $stockOut) {
                $stockOut = StockOut::where('jenis_kepiting', $detail->jenis_kepiting)
                    ->where('jumlah', $detail->qty)
                    ->where('keterangan', 'Terjual')
                    ->whereDate('tanggal', optional($detail->created_at)->toDateString() ?? now()->toDateString())
                    ->latest()
                    ->first();
            }

            if ($stockOut) {
                $stockOut->delete();
            }

            $detail->delete();
        });

        return response()->json(['message' => 'Detail pesanan berhasil dihapus dan stok keluar disesuaikan']);
    }

    private function loadCsvSalesDetails(): array
    {
        $csvPath = $this->resolveCsvPath();

        if (! is_file($csvPath)) {
            return [];
        }

        $handle = fopen($csvPath, 'r');
        if ($handle === false) {
            return [];
        }

        $headers = [];
        $rows = [];
        $id = 1;

        while (($row = fgetcsv($handle)) !== false) {
            if (count(array_filter($row, fn ($value) => trim((string) $value) !== '')) === 0) {
                continue;
            }

            if (empty($headers)) {
                $headers = array_map(fn ($value) => strtolower(trim((string) $value)), $row);
                continue;
            }

            $data = array_combine($headers, array_map(fn ($value) => trim((string) $value), $row));
            if ($data === false) {
                continue;
            }

            $dateValue = $data['date'] ?? $data['tanggal'] ?? null;
            $productNameType = $data['product_name_type'] ?? $data['tipe'] ?? $data['type'] ?? null;
            $quantityValue = $data['quantity'] ?? $data['qty'] ?? $data['kg'] ?? $data['jumlah'] ?? null;

            if (! $dateValue || ! $productNameType || $quantityValue === null || $quantityValue === '') {
                continue;
            }

            try {
                $recordDate = Carbon::parse($dateValue)->toDateTimeString();
            } catch (\Throwable $e) {
                $recordDate = $dateValue;
            }

            $quantity = (float) str_replace(',', '.', (string) $quantityValue);
            $grade = $this->normalizeGrade($productNameType);

            $rows[] = [
                'id' => $id++,
                'id_sales_order' => null,
                'price' => 0,
                'qty' => $quantity,
                'qty_unit' => 'kg',
                'qty_with_unit' => $quantity.' kg',
                'total_price' => $quantity,
                'username' => null,
                'grade' => $grade,
                'product_name_type' => $productNameType,
                'product_name' => 'Kepiting',
                'created_at' => $recordDate,
            ];
        }

        fclose($handle);

        return $rows;
    }

    private function resolveCsvPath(): string
    {
        $configuredCsvPath = (string) config('prediction.csv_path', 'storage/app/public/dataperminggutes.csv');

        if (preg_match('/^(?:[A-Za-z]:[\\\\\/]|\/)/', $configuredCsvPath) === 1) {
            return $configuredCsvPath;
        }

        return base_path($configuredCsvPath);
    }

    private function normalizeGrade(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = strtoupper(trim($value));

        if ($normalized === '') {
            return null;
        }

        if (in_array($normalized, ['A', 'B', 'C'], true)) {
            return $normalized;
        }

        if (preg_match('/\b([ABC])\b/', $normalized, $matches) === 1) {
            return $matches[1];
        }

        return $normalized;
    }
}
