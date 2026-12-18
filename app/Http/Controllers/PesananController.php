<?php

namespace App\Http\Controllers;

use App\Models\Konser;
use App\Models\Pesanan;
use App\Services\PesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PesananController extends Controller
{
    public function __construct(private PesananService $orders) {}

    public function index(): View
    {
        $daftarPesanan = Pesanan::with('konser', 'ticketType')->latest()->get();

        return view('pesanan', compact('daftarPesanan'));
    }

    public function create(Konser $konser): View
    {
        $konser->load('ticketTypes');

        return view('pesanan-create', compact('konser'));
    }

    public function store(Request $request, Konser $konser): RedirectResponse
    {
        $pesanan = $this->orders->buat($konser, $request->all());

        $request->session()->put('last_booking_code', $pesanan->kode_pesanan);

        return redirect()->route('pesanan.konfirmasi');
    }

    public function bayar(Pesanan $pesanan): RedirectResponse
    {
        $berhasil = $this->orders->bayar($pesanan);

        if (! $berhasil) {
            return redirect()->route('pesanan.index')
                ->with('error', 'Hanya pesanan menunggu bayar yang bisa dibayar.');
        }

        return redirect()->route('pesanan.index')
            ->with('success', 'Pesanan ditandai lunas.');
    }

    public function batal(Pesanan $pesanan): RedirectResponse
    {
        $berhasil = $this->orders->batal($pesanan);

        if (! $berhasil) {
            return redirect()->route('pesanan.index')
                ->with('error', 'Hanya pesanan menunggu bayar yang bisa dibatalkan.');
        }

        return redirect()->route('pesanan.index')
            ->with('success', 'Pesanan dibatalkan dan stok dikembalikan.');
    }
}
