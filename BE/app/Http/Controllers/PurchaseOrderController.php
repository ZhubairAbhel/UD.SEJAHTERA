<?php

namespace App\Http\Controllers;

use App\Models\PurchaseOrder;
use Illuminate\Http\Request;

class PurchaseOrderController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        // Ambil semua purchase order
        $purchaseOrders = PurchaseOrder::with(['users', 'purchaseOrderDetail'])
            ->latest()
            ->get();

        // Format hasil
        $result = $purchaseOrders->map(function ($order) {
            $user = $order->users;
            $username = $user->username ?? null;

            $firstVendor = $order->purchaseOrderDetail->first()->vendor ?? null;

            $total = $order->purchaseOrderDetail->sum('total_price');

            return [
                'id' => $order->id,
                'id_user' => $order->id_user,
                'username' => $username,
                'vendor' => $firstVendor,
                'date' => $order->created_at,
                'total_amount' => $total,
            ];
        });

        return response()->json($result);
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
        $order = PurchaseOrder::create([
            'id_user' => auth()->id(),
            'date' => now(),
            'status' => 'pending',
        ]);

        return response()->json($order, 201);
    }

    public function complete()
    {
        $user = auth()->user();

        $purchaseOrder = PurchaseOrder::where('id_user', $user->id)
            ->where('status', 'pending')
            ->first();

        if (! $purchaseOrder) {
            return response()->json(['message' => 'Tidak ada pesanan pending'], 404);
        }

        if (! $purchaseOrder->purchaseOrderDetail()->exists()) {
            return response()->json(['message' => 'Tidak dapat menyelesaikan transaksi tanpa item pembelian'], 422);
        }

        $purchaseOrder->status = 'completed';
        $purchaseOrder->save();

        return response()->json(['message' => 'Transaksi berhasil diselesaikan']);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $order = PurchaseOrder::with(['purchaseOrderDetail.unit.productType.product', 'users'])->findOrFail($id);

        $details = $order->purchaseOrderDetail->map(function ($detail) {
            return [
                'id' => $detail->id,
                'vendor' => $detail->vendor,
                'qty' => $detail->qty,
                'qty_unit' => 'kg',
                'qty_with_unit' => $detail->qty.' kg',
                'cost_price' => $detail->cost_price,
                'total_price' => $detail->total_price,
                'username' => $detail->purchaseOrder->users->username ?? null,
                'product_name_type' => $detail->unit->productType->product_name_type ?? null,
                'product_name' => $detail->unit->productType->product->product_name ?? null,
            ];
        });

        return response()->json([
            'id' => $order->id,
            'id_user' => $order->id_user,
            'username' => $order->users->username ?? null,
            'date' => $order->created_at,
            'details' => $details,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PurchaseOrder $purchaseOrder)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PurchaseOrder $purchaseOrder)
    {
        $validated = $request->validate([
            'date' => 'sometimes|date',
            'status' => 'sometimes|in:pending,completed',
        ]);

        if (empty($validated)) {
            return response()->json(['message' => 'No data to update'], 422);
        }

        $purchaseOrder->update($validated);

        return response()->json([
            'message' => 'Purchase order updated successfully',
            'data' => $purchaseOrder,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->purchaseOrderDetail()->delete();
        $purchaseOrder->delete();

        return response()->json(['message' => 'Purchase order deleted successfully']);
    }
}
