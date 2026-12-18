import { useEffect, useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ambilJson, rupiah } from '../api.js';

export default function DetailKonser() {
    const { id } = useParams();
    const [konser, setKonser] = useState(null);
    const [memuat, setMemuat] = useState(true);
    const [galat, setGalat] = useState(null);

    const [form, setForm] = useState({ ticket_type_id: '', nama_pemesan: '', email: '', jumlah: 1 });
    const [mengirim, setMengirim] = useState(false);
    const [pesanSukses, setPesanSukses] = useState(null);
    const [pesanGalat, setPesanGalat] = useState(null);

    useEffect(() => {
        let batal = false;

        ambilJson(`/konser/${id}`)
            .then((hasil) => {
                if (!batal) {
                    setKonser(hasil.data);
                    const tersedia = (hasil.data.ticket_types || []).find((tipe) => tipe.sisa > 0);
                    setForm({ ticket_type_id: tersedia?.id ?? '', nama_pemesan: '', email: '', jumlah: 1 });
                }
            })
            .catch((e) => {
                if (!batal) setGalat(e.message);
            })
            .finally(() => {
                if (!batal) setMemuat(false);
            });

        return () => {
            batal = true;
        };
    }, [id]);

    function ubah(perubahan) {
        setForm((lama) => ({ ...lama, ...perubahan }));
    }

    async function kirim(e) {
        e.preventDefault();
        setMengirim(true);
        setPesanSukses(null);
        setPesanGalat(null);

        try {
            const hasil = await ambilJson(`/konser/${id}/pesanan`, {
                method: 'POST',
                body: JSON.stringify({ ...form, ticket_type_id: Number(form.ticket_type_id), jumlah: Number(form.jumlah) }),
            });
            setPesanSukses(hasil.data);
            setKonser((lama) => {
                const categories = lama.ticket_types.map((tipe) => String(tipe.id) === String(form.ticket_type_id)
                    ? { ...tipe, sisa: tipe.sisa - hasil.data.jumlah } : tipe);
                const available = categories.filter((tipe) => tipe.sisa > 0);
                const prices = (available.length ? available : categories).map((tipe) => tipe.harga);
                return { ...lama, ticket_types: categories, sisa: categories.reduce((sum, tipe) => sum + tipe.sisa, 0),
                    harga: prices.length ? Math.min(...prices) : null };
            });
            setForm({ ticket_type_id: '', nama_pemesan: '', email: '', jumlah: 1 });
        } catch (err) {
            setPesanGalat(err.message);
        } finally {
            setMengirim(false);
        }
    }

    if (memuat) return <p className="state">Memuat detail konser…</p>;
    if (galat) return <p className="state state-error">Konser tidak ditemukan atau gagal dimuat: {galat}</p>;

    const kategori = (konser.ticket_types || []).find((tipe) => String(tipe.id) === String(form.ticket_type_id));
    const stokKategori = kategori?.sisa ?? 0;

    return (
        <>
            <Link to="/" className="tautan-kembali">
                ← Kembali ke daftar
            </Link>

            <article className="detail">
                <h1>{konser.nama}</h1>
                <p className="meta">
                    {konser.kota} · {konser.tanggal}
                    {konser.promotor ? ` · ${konser.promotor}` : ''}
                </p>
                <p className="harga">{rupiah(konser.harga)} / tiket</p>
                <p className={konser.sisa > 0 ? 'stok' : 'stok stok-habis'}>
                    {konser.sisa > 0 ? `Sisa ${konser.sisa} tiket` : 'Tiket habis'}
                </p>
            </article>

            <section className="form-pesanan">
                <h2>Pesan Tiket</h2>

                {konser.sisa === 0 && (
                    <p className="state state-error">Tiket konser ini sudah habis.</p>
                )}

                {pesanSukses && (
                    <p className="state state-sukses">
                        Pesanan {pesanSukses.kode_pesanan} berhasil dibuat. Status: {pesanSukses.status}, total{' '}
                        {rupiah(pesanSukses.total)}. Simpan kode ini. <Link to="/cek-pesanan">Cek Pesanan</Link>
                    </p>
                )}
                {pesanGalat && <p className="state state-error">{pesanGalat}</p>}

                <form onSubmit={kirim}>
                    <label>
                        Kategori tiket
                        <select value={form.ticket_type_id} onChange={(e) => ubah({ ticket_type_id: e.target.value, jumlah: 1 })} required>
                            <option value="">Pilih kategori</option>
                            {(konser.ticket_types || []).map((tipe) => (
                                <option key={tipe.id} value={tipe.id} disabled={tipe.sisa < 1}>
                                    {tipe.nama} - {rupiah(tipe.harga)} (sisa {tipe.sisa})
                                </option>
                            ))}
                        </select>
                    </label>
                    {kategori && <p>Total: {rupiah(kategori.harga * Number(form.jumlah))}</p>}
                    <label>
                        Nama pemesan
                        <input
                            type="text"
                            value={form.nama_pemesan}
                            onChange={(e) => ubah({ nama_pemesan: e.target.value })}
                            required
                            maxLength={100}
                        />
                    </label>
                    <label>
                        Email
                        <input
                            type="email"
                            value={form.email}
                            onChange={(e) => ubah({ email: e.target.value })}
                            required
                            maxLength={100}
                        />
                    </label>
                    <label>
                        Jumlah tiket
                        <input
                            type="number"
                            min="1"
                            max={stokKategori}
                            value={form.jumlah}
                            onChange={(e) => ubah({ jumlah: e.target.value })}
                            required
                        />
                    </label>
                    <button type="submit" className="tombol" disabled={mengirim || stokKategori < 1}>
                        {mengirim ? 'Mengirim…' : 'Pesan sekarang'}
                    </button>
                </form>
            </section>
        </>
    );
}
