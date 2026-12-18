<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PesananResource;
use App\Models\Konser;
use App\Models\Pesanan;
use App\Services\PesananService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PesananController extends Controller
{
    public function __construct(private PesananService $orders) {}

    public function index()
    {
        return PesananResource::collection(Pesanan::with('konser', 'ticketType')->latest()->get());
    }

    public function bayar(Pesanan $pesanan): PesananResource|JsonResponse
    {
        if (! $this->orders->bayar($pesanan)) {
            return response()->json(['message' => 'Hanya pesanan berstatus menunggu_bayar yang bisa dibayar.'], 409);
        }

        return new PesananResource($pesanan->refresh()->load('konser', 'ticketType'));
    }

    public function batal(Pesanan $pesanan): PesananResource|JsonResponse
    {
        if (! $this->orders->batal($pesanan)) {
            return response()->json(['message' => 'Hanya pesanan berstatus menunggu_bayar yang bisa dibatalkan.'], 409);
        }

        return new PesananResource($pesanan->refresh()->load('konser', 'ticketType'));
    }

    public function store(Request $request, Konser $konser): JsonResponse
    {
        $pesanan = $this->orders->buat($konser, $request->all());

        return (new PesananResource($pesanan))
            ->response()
            ->setStatusCode(201);
    }
}
