<?php

namespace App\Http\Controllers;

use App\Models\SalesOrder;
use Illuminate\Http\Request;

class SalesOrderController extends Controller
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

        // Eager load relasi ke user + total detail untuk menghindari N+1 query.
        $salesOrdersQuery = SalesOrder::with(['users'])
            ->withSum('salesOrderDetail as total_amount', 'total_price');

        if (! $this->isOwnerLike($user)) {
            $salesOrdersQuery->where('id_user', $user?->id);
        }

        $salesOrders = $salesOrdersQuery->get();

        // Format hasil
        $result = $salesOrders->map(function ($order) {
            $user = $order->users;
            $username = $user->username ?? null;

            return [
                'id' => $order->id,
                'id_user' => $order->id_user,
                'username' => $username,
                'date' => $order->created_at,
                'total_amount' => (float) ($order->total_amount ?? 0),
            ];
        });

        return response()->json($result);
    }

    // SalesOrderController.php
    public function latest()
    {
        $user = auth()->user();
        $latestQuery = SalesOrder::query();

        if (! $this->isOwnerLike($user)) {
            $latestQuery->where('id_user', $user?->id);
        }

        $latest = $latestQuery->orderBy('created_at', 'desc')->first();

        return response()->json($latest);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    public function complete()
    {
        $user = auth()->user();

        $salesOrder = SalesOrder::where('id_user', $user->id)
            ->where('status', 'pending')
            ->first();

        if (! $salesOrder) {
            return response()->json(['message' => 'Tidak ada pesanan pending'], 404);
        }

        if (! $salesOrder->salesOrderDetail()->exists()) {
            return response()->json(['message' => 'Tidak dapat menyelesaikan transaksi tanpa item penjualan'], 422);
        }

        $salesOrder->status = 'completed';
        $salesOrder->save();

        return response()->json(['message' => 'Transaksi berhasil diselesaikan']);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $salesOrder = SalesOrder::create([
            'id_user' => auth()->id(),
            'date' => now(),
            'status' => 'pending',
        ]);

        return response()->json($salesOrder, 201);
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        $user = auth()->user();
        $order = SalesOrder::with(['salesOrderDetail.unit.productType.product', 'users'])->findOrFail($id);

        if (! $this->isOwnerLike($user) && (int) $order->id_user !== (int) ($user?->id ?? 0)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $details = $order->salesOrderDetail->map(function ($detail) {
            return [
                'id' => $detail->id,
                'price' => $detail->price,
                'qty' => $detail->qty,
                'qty_unit' => 'kg',
                'qty_with_unit' => $detail->qty.' kg',
                'total_price' => $detail->total_price,
                'product_name_type' => $detail->jenis_kepiting ?? $detail->unit->productType->product_name_type ?? null,
                'product_name' => $detail->unit->productType->product->product_name ?? 'Kepiting',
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
    public function edit(SalesOrder $salesOrder)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, SalesOrder $salesOrder)
    {
        $user = auth()->user();
        if (! $this->isOwnerLike($user) && (int) $salesOrder->id_user !== (int) ($user?->id ?? 0)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $validated = $request->validate([
            'date' => 'sometimes|date',
            'status' => 'sometimes|in:pending,completed',
        ]);

        if (empty($validated)) {
            return response()->json(['message' => 'No data to update'], 422);
        }

        $salesOrder->update($validated);

        return response()->json([
            'message' => 'Sales order updated successfully',
            'data' => $salesOrder,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = auth()->user();
        $order = SalesOrder::with('salesOrderDetail')->findOrFail($id);

        if (! $this->isOwnerLike($user) && (int) $order->id_user !== (int) ($user?->id ?? 0)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $order->salesOrderDetail()->delete();
        $order->delete();

        return response()->json(['message' => 'Sales order deleted successfully']);
    }
}
