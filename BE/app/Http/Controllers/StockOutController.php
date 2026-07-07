<?php

namespace App\Http\Controllers;

use App\Models\StockOut;
use Illuminate\Http\Request;

class StockOutController extends Controller
{
    public function index()
    {
        return response()->json(StockOut::all());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tanggal' => 'required|date',
            'jenis_kepiting' => 'required|in:A,B,C',
            'jumlah' => 'required|numeric|min:0.01',
            'keterangan' => 'nullable|string',
        ]);

        $stockOut = StockOut::create($validated);

        return response()->json([
            'message' => 'Data pengeluaran berhasil ditambahkan',
            'data' => $stockOut,
        ], 201);
    }

    public function show($id)
    {
        $stockOut = StockOut::find($id);

        if (! $stockOut) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        return response()->json($stockOut);
    }

    public function update(Request $request, $id)
    {
        $stockOut = StockOut::find($id);

        if (! $stockOut) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        $validated = $request->validate([
            'tanggal' => 'date',
            'jenis_kepiting' => 'nullable|in:A,B,C',
            'jumlah' => 'numeric|min:0.01',
            'keterangan' => 'nullable|string',
        ]);

        $stockOut->update($validated);

        return response()->json([
            'message' => 'Data pengeluaran berhasil diperbarui',
            'data' => $stockOut,
        ]);
    }

    public function destroy($id)
    {
        $stockOut = StockOut::find($id);

        if (! $stockOut) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        $stockOut->delete();

        return response()->json(['message' => 'Data pengeluaran berhasil dihapus']);
    }
}
