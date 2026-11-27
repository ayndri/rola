<x-layouts.app judul="Laporan">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="judul text-3xl">Laporan pergerakan stok</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $dari->translatedFormat('d F Y') }} sampai {{ $sampai->translatedFormat('d F Y') }}</p>
        </div>
        <button type="button" class="btn-biasa print:hidden" onclick="window.print()">Cetak</button>
    </div>

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-3 print:hidden">
        @foreach (request()->only(['urut', 'arah']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <div>
            <label for="dari" class="label">Dari</label>
            <input id="dari" name="dari" type="date" value="{{ $dari->toDateString() }}" class="input" required>
        </div>
        <div>
            <label for="sampai" class="label">Sampai</label>
            <input id="sampai" name="sampai" type="date" value="{{ $sampai->toDateString() }}" class="input" required>
        </div>
        <button class="btn-biasa">Tampilkan</button>
    </form>

    <p class="mt-6 text-sm text-stone-700">
        <span class="font-semibold">{{ angka($rekap->count()) }}</span> barang bergerak ·
        masuk <span class="angka font-semibold">{{ angka($total['masuk']) }}</span> ·
        keluar <span class="angka font-semibold">{{ angka($total['keluar']) }}</span> ·
        nilai barang keluar <span class="angka font-semibold">{{ rupiah($total['nilai_keluar']) }}</span>
    </p>

    <div class="panel mt-3 overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr>
                    <x-th-urut kolom="barang" label="Barang" bawaan="barang" />
                    <x-th-urut kolom="masuk" label="Masuk" bawaan="barang" kanan />
                    <x-th-urut kolom="keluar" label="Keluar" bawaan="barang" kanan />
                    <x-th-urut kolom="penyesuaian" label="Penyesuaian" bawaan="barang" kanan />
                    <x-th-urut kolom="nilai" label="Nilai keluar" bawaan="barang" kanan />
                    <x-th-urut kolom="stok" label="Stok sekarang" bawaan="barang" kanan />
                </tr>
            </thead>
            <tbody>
                @forelse ($rekap as $r)
                    <tr>
                        <td>
                            <a href="{{ route('barang.show', $r->id) }}" class="font-medium hover:underline">{{ $r->nama }}</a>
                            <span class="block text-xs text-stone-500">{{ $r->kode }}</span>
                        </td>
                        <td class="angka text-right">{{ $r->masuk ? angka($r->masuk) : '-' }}</td>
                        <td class="angka text-right">{{ $r->keluar ? angka($r->keluar) : '-' }}</td>
                        <td class="angka text-right">{{ $r->penyesuaian ? ($r->penyesuaian > 0 ? '+' : '').angka($r->penyesuaian) : '-' }}</td>
                        <td class="angka text-right">{{ $r->nilai_keluar ? rupiah($r->nilai_keluar) : '-' }}</td>
                        <td class="angka text-right">{{ angka($r->stok) }} <span class="text-stone-500">{{ $r->satuan }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-stone-500">Tidak ada transaksi pada periode ini. Coba perlebar rentang tanggalnya.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <p class="mt-3 text-xs text-stone-500">Nilai keluar dihitung dari harga saat transaksi, bukan harga jual sekarang.</p>
</x-layouts.app>
