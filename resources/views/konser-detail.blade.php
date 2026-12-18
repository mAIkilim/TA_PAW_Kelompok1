@extends('layouts.main')
@section('title', $konser->nama)
@section('content')
<a href="{{ route('konser.index') }}"
   class="btn btn-outline-secondary mb-3">&larr; Kembali ke daftar</a>
<div class="card">
    <div class="card-body">
        <h1 class="card-title h3">{{ $konser->nama }}</h1>
        <p class="text-muted mb-1">Promotor: {{ $konser->promotor->nama }}</p>
        <p class="text-muted mb-1">Kota: {{ $konser->kota }}</p>
        <p class="mb-1">Tanggal: {{ date('d-m-Y', strtotime($konser->tanggal)) }}</p>
        <p class="mb-1">Harga: Rp{{ number_format($konser->hargaKatalog() ?? 0, 0, ',', '.') }}</p>
        <p>Sisa tiket: {{ $konser->sisa }}</p>
        <table class="table"><thead><tr><th>Kategori</th><th>Harga</th><th>Stok</th></tr></thead><tbody>
        @forelse ($konser->ticketTypes as $tipe)
            <tr><td>{{ $tipe->nama }}</td><td>Rp{{ number_format($tipe->harga, 0, ',', '.') }}</td><td>{{ $tipe->sisa }}</td></tr>
        @empty
            <tr><td colspan="3">Belum ada kategori tiket.</td></tr>
        @endforelse
        </tbody></table>
        @if ($konser->deskripsi)
            <p>{!! nl2br(e($konser->deskripsi)) !!}</p>
        @endif
        @if ($konser->sisa > 0)
            <a href="{{ route('pesanan.create', $konser) }}"
               class="btn btn-primary">War Tiket Sekarang</a>
        @else
            <button class="btn btn-secondary" disabled>Sold Out</button>
        @endif
    </div>
</div>
@endsection