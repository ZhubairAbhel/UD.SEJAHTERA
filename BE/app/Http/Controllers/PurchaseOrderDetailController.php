<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PurchaseOrderDetailController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $details = PurchaseOrderDetail::with('purchaseOrder', 'unit')->latest()->get();

        return response()->json($details->map(function ($details) {
            return [
                'id' => $details->id,
                'vendor' => $details->vendor,
                'cost_price' => $details->cost_price,
                'qty' => $details->qty,
                'created_at' => $details->created_at,
                'total_price' => $details->total_price,
                'username' => $details->purchaseOrder->users->username ?? null,
                'product_name_type' => $details->unit->productType->product_name_type ?? null,
                'product_name' => $details->unit->productType->product->product_name ?? null,
            ];
        }));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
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
            'id_unit' => 'required|exists:unit,id',
            'qty' => 'required|numeric|min:0.01',
            'vendor' => 'required|string|max:255',
            'cost_price' => 'required|numeric|min:0',
        ]);

        $unit = Unit::findOrFail($validated['id_unit']);

        // Cari transaksi aktif (pending) dari user
        $purchaseOrder = PurchaseOrder::where('id_user', $user->id)
            ->where('status', 'pending')
            ->latest()
            ->first();

        // Jika tidak ada, buat transaksi baru
        if (! $purchaseOrder) {
            $purchaseOrder = PurchaseOrder::create([
                'id_user' => $user->id,
                'date' => now(),
                'status' => 'pending',
            ]);
        }

        // Tambahkan id_purchase_order ke validated data
        $validated['id_purchase_order'] = $purchaseOrder->id;

        // Hitung total harga
        $validated['total_price'] = $validated['qty'] * $validated['cost_price'];

        $detail = DB::transaction(function () use ($validated, $unit) {
            // Tambahkan detail ke purchase_order
            $detail = PurchaseOrderDetail::create($validated);

            // Tambahkan stok unit dan perbarui cost_price
            $unit->increment('stock', $validated['qty']);
            $unit->cost_price = $validated['cost_price'];
            $unit->save();

            return $detail;
        });

        return response()->json($detail, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $detail = PurchaseOrderDetail::with(['purchaseOrder.user', 'unit'])->findOrFail($id);

        return response()->json([
            'id' => $detail->id,
            'purchase_order' => [
                'id' => $detail->purchaseOrder->id,
                'date' => $detail->purchaseOrder->date,
                'user' => $detail->purchaseOrder->users->name ?? null,
            ],
            'unit' => [
                'id' => $detail->unit->id,
                'unit_name' => $detail->unit->unit_name,
            ],
            'vendor' => $detail->vendor,
            'qty' => $detail->qty,
            'qty_unit' => 'kg',
            'qty_with_unit' => $detail->qty.' kg',
            'cost_price' => $detail->cost_price,
            'total_price' => $detail->total_price,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PurchaseOrderDetail $purchaseOrderDetail)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PurchaseOrderDetail $purchaseOrderDetail)
    {
        $validated = $request->validate([
            'vendor' => 'sometimes|string|max:255',
            'qty' => 'sometimes|numeric|min:0.01',
            'cost_price' => 'sometimes|numeric|min:0',
        ]);

        if (empty($validated)) {
            return response()->json(['message' => 'No data to update'], 422);
        }

        DB::transaction(function () use (&$validated, $purchaseOrderDetail) {
            $unit = $purchaseOrderDetail->unit;

            if (isset($validated['qty']) && $unit) {
                $qtyDifference = $validated['qty'] - $purchaseOrderDetail->qty;
                $nextStock = $unit->stock + $qtyDifference;
                if ($nextStock < 0) {
                    abort(422, 'Stok unit tidak boleh negatif setelah pembaruan detail pembelian.');
                }
                $unit->stock = $nextStock;
                $unit->save();
            }

            if (isset($validated['qty']) || isset($validated['cost_price'])) {
                $qty = $validated['qty'] ?? $purchaseOrderDetail->qty;
                $costPrice = $validated['cost_price'] ?? $purchaseOrderDetail->cost_price;
                $validated['total_price'] = $qty * $costPrice;
            }

            $purchaseOrderDetail->update($validated);
        });

        return response()->json([
            'message' => 'Purchase order detail updated successfully',
            'data' => $purchaseOrderDetail->fresh(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        DB::transaction(function () use ($id) {
            $detail = PurchaseOrderDetail::findOrFail($id);
            $unit = Unit::findOrFail($detail->id_unit);

            if ($unit->stock < $detail->qty) {
                abort(422, 'Stok unit tidak mencukupi untuk penghapusan detail pembelian.');
            }

            $unit->decrement('stock', $detail->qty);
            $detail->delete();
        });

        return response()->json(['message' => 'Detail pembelian dihapus']);
    }
}
