<?php

namespace App\Services;

use App\Models\Konser;
use App\Models\Pesanan;
use App\Models\TicketType;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PesananService
{
    public function buat(Konser $konser, array $data): Pesanan
    {
        $data = validator($data, [
            'ticket_type_id' => ['required', 'integer'],
            'nama_pemesan' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100'],
            'jumlah' => ['required', 'integer', 'min:1'],
        ])->validate();

        return DB::transaction(function () use ($konser, $data) {
            $parent = Konser::lockForUpdate()->findOrFail($konser->id);
            $category = TicketType::where('konser_id', $parent->id)
                ->whereKey($data['ticket_type_id'])->lockForUpdate()->first();
            if (! $category) {
                throw ValidationException::withMessages([
                    'ticket_type_id' => $parent->ticketTypes()->exists()
                        ? 'Jenis tiket ini tidak tersedia pada konser tersebut.'
                        : 'Konser ini belum memiliki jenis tiket.',
                ]);
            }
            if ($data['jumlah'] > $category->sisa) {
                throw ValidationException::withMessages(['jumlah' => "Sisa tiket {$category->nama} hanya {$category->sisa}."]);
            }
            $order = Pesanan::create([
                'konser_id' => $parent->id, 'ticket_type_id' => $category->id,
                'nama_pemesan' => $data['nama_pemesan'], 'email' => $data['email'],
                'jumlah' => $data['jumlah'], 'harga_satuan' => $category->harga,
                'total' => $category->harga * $data['jumlah'], 'status' => Pesanan::MENUNGGU_BAYAR,
            ]);
            $category->decrement('sisa', $data['jumlah']);

            return $order->load('konser', 'ticketType');
        }, 5);
    }

    public function bayar(Pesanan $pesanan): bool
    {
        return DB::transaction(function () use ($pesanan) {
            Konser::lockForUpdate()->findOrFail($pesanan->konser_id);
            $order = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
            if ($order->status !== Pesanan::MENUNGGU_BAYAR) {
                return false;
            }
            $order->update(['status' => Pesanan::LUNAS]);

            return true;
        }, 5);
    }

    public function batal(Pesanan $pesanan): bool
    {
        return DB::transaction(function () use ($pesanan) {
            Konser::lockForUpdate()->findOrFail($pesanan->konser_id);
            $category = $pesanan->ticket_type_id
                ? TicketType::lockForUpdate()->find($pesanan->ticket_type_id) : null;
            $order = Pesanan::lockForUpdate()->findOrFail($pesanan->id);
            if ($order->status !== Pesanan::MENUNGGU_BAYAR) {
                return false;
            }
            if (! $category || (int) $category->konser_id !== (int) $order->konser_id) {
                throw ValidationException::withMessages(['ticket_type_id' => 'Kategori pesanan historis tidak valid. Periksa referensinya sebelum membatalkan.']);
            }
            $category->increment('sisa', $order->jumlah);
            $order->update(['status' => Pesanan::BATAL]);

            return true;
        }, 5);
    }
}
