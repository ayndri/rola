@php
    $judul = ['masuk' => 'Catat barang masuk', 'keluar' => 'Catat barang keluar', 'penyesuaian' => 'Stock opname / penyesuaian'][$jenis];
    $daftar = $barang->map(fn ($b) => [
        'id' => $b->id,
        'label' => "{$b->kode} · {$b->nama}",
        'satuan' => $b->satuan,
        'stok' => $b->stok,
        'harga' => $b->harga_jual,
    ]);
    $awal = collect(old('baris', [[]]))->map(fn ($r) => [
        'barang_id' => isset($r['barang_id']) ? (int) $r['barang_id'] : null,
        'cari' => optional($daftar->firstWhere('id', (int) ($r['barang_id'] ?? 0)))['label'] ?? '',
        'jumlah' => $r['jumlah'] ?? '',
        'harga_satuan' => $r['harga_satuan'] ?? '',
    ])->values();
@endphp
<x-layouts.app :judul="$judul">
    <a href="{{ route('transaksi.index') }}" class="text-sm text-stone-600 hover:underline">Semua transaksi</a>
    <h1 class="mt-2 judul text-3xl">{{ $judul }}</h1>
    <p class="mt-1 max-w-2xl text-sm text-stone-600">
        @if ($jenis === 'masuk')
            Barang datang dari supplier. Stok bertambah sesuai jumlah yang diterima.
        @elseif ($jenis === 'keluar')
            Barang terjual atau dipakai. Stok berkurang, dan transaksi ditolak kalau stoknya tidak cukup.
        @else
            Isi jumlah hasil hitung fisik di rak. Sistem mencatat selisihnya terhadap stok di sistem.
        @endif
        Transaksi yang sudah tersimpan tidak bisa diubah.
    </p>

    @if ($barang->isEmpty())
        <p class="panel mt-6 px-4 py-8 text-center text-sm text-stone-500">Belum ada barang terdaftar, jadi belum ada yang bisa dicatat.</p>
    @else
    <form method="POST" action="{{ route('transaksi.store') }}" class="mt-6 space-y-6"
        x-data="formTransaksi(@js($daftar), @js($awal), @js($jenis))">
        @csrf
        <input type="hidden" name="jenis" value="{{ $jenis }}">

        <section class="panel grid gap-5 p-5 md:grid-cols-3">
            <div>
                <label for="tanggal" class="label">Tanggal dan jam</label>
                <input id="tanggal" name="tanggal" type="datetime-local" value="{{ old('tanggal', now()->format('Y-m-d\TH:i')) }}" max="{{ now()->format('Y-m-d\TH:i') }}" class="input" required>
            </div>
            @if ($jenis === 'masuk')
                <div>
                    <label for="supplier_id" class="label">Supplier</label>
                    <select id="supplier_id" name="supplier_id" class="input">
                        <option value="">Tidak dicatat</option>
                        @foreach ($supplier as $s)
                            <option value="{{ $s->id }}" @selected(old('supplier_id') == $s->id)>{{ $s->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="no_nota" class="label">No. nota supplier</label>
                    <input id="no_nota" name="no_nota" value="{{ old('no_nota') }}" class="input" maxlength="50">
                </div>
            @endif
            <div class="{{ $jenis === 'masuk' ? 'md:col-span-3' : 'md:col-span-2' }}">
                <label for="keterangan" class="label">
                    {{ $jenis === 'penyesuaian' ? 'Alasan penyesuaian' : 'Keterangan' }}
                    @if ($jenis !== 'penyesuaian')<span class="font-normal text-stone-500">(boleh kosong)</span>@endif
                </label>
                <input id="keterangan" name="keterangan" value="{{ old('keterangan') }}" class="input" maxlength="1000"
                    placeholder="{{ $jenis === 'penyesuaian' ? 'Contoh: stock opname akhir bulan, barang rusak' : '' }}" @required($jenis === 'penyesuaian')>
            </div>
        </section>

        <section class="panel">
            <datalist id="daftar-barang">
                <template x-for="b in barang" :key="b.id"><option :value="b.label"></option></template>
            </datalist>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th class="min-w-64">Barang</th>
                            <th class="text-right">Stok sistem</th>
                            <th class="w-36">{{ $jenis === 'penyesuaian' ? 'Stok fisik' : 'Jumlah' }}</th>
                            @if ($jenis === 'masuk')<th class="w-40">Harga beli / satuan</th>@endif
                            @if ($jenis === 'penyesuaian')<th class="text-right">Selisih</th>@endif
                            <th class="w-10"><span class="sr-only">Hapus</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <template x-for="(baris, i) in daftarBaris" :key="baris.kunci">
                            <tr>
                                <td>
                                    <input class="input" list="daftar-barang" x-model="baris.cari" @change="pilih(baris)" @input="pilih(baris)"
                                        placeholder="Ketik kode atau nama barang" :aria-label="'Barang baris ' + (i + 1)" required>
                                    <input type="hidden" :name="'baris[' + i + '][barang_id]'" :value="baris.barang_id">
                                    <p class="mt-1 text-xs text-red-700" x-show="baris.cari && !baris.barang_id">Pilih barang dari daftar.</p>
                                </td>
                                <td class="angka whitespace-nowrap pt-4 text-right text-stone-600">
                                    <span x-text="info(baris) ? info(baris).stok + ' ' + info(baris).satuan : '-'"></span>
                                </td>
                                <td>
                                    <input type="number" min="{{ $jenis === 'penyesuaian' ? 0 : 1 }}" class="input angka" required
                                        :name="'baris[' + i + '][jumlah]'" x-model.number="baris.jumlah" :aria-label="'Jumlah baris ' + (i + 1)">
                                    <p class="mt-1 text-xs text-red-700" x-show="kurang(baris)">Melebihi stok.</p>
                                </td>
                                @if ($jenis === 'masuk')
                                    <td>
                                        <input type="number" min="0" class="input angka" :name="'baris[' + i + '][harga_satuan]'" x-model="baris.harga_satuan" placeholder="Rp" :aria-label="'Harga beli baris ' + (i + 1)">
                                    </td>
                                @endif
                                @if ($jenis === 'penyesuaian')
                                    <td class="angka pt-4 text-right font-medium" x-text="selisih(baris)"></td>
                                @endif
                                <td class="pt-3">
                                    <button type="button" class="rounded p-1.5 text-stone-500 hover:bg-stone-100 hover:text-red-700" @click="hapus(i)" x-show="daftarBaris.length > 1" :aria-label="'Hapus baris ' + (i + 1)">
                                        <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.3 5 10 8.6 13.7 5 15 6.3 11.4 10l3.6 3.7-1.3 1.3-3.7-3.6L6.3 15 5 13.7 8.6 10 5 6.3z"/></svg>
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
            <div class="border-t border-stone-200 px-4 py-3">
                <button type="button" class="btn-biasa" @click="tambah()">Tambah barang lain</button>
            </div>
        </section>

        <div class="flex gap-2">
            <button class="btn-utama">Simpan transaksi</button>
            <a href="{{ route('transaksi.index') }}" class="btn-biasa">Batal</a>
        </div>
    </form>
    @endif

    <script>
        function formTransaksi(barang, awal, jenis) {
            let urut = 0;
            return {
                barang,
                daftarBaris: awal.map(b => ({ ...b, kunci: urut++ })),
                info(baris) {
                    return this.barang.find(b => b.id === baris.barang_id);
                },
                pilih(baris) {
                    const cocok = this.barang.find(b => b.label === baris.cari);
                    baris.barang_id = cocok ? cocok.id : null;
                },
                tambah() {
                    this.daftarBaris.push({ barang_id: null, cari: '', jumlah: '', harga_satuan: '', kunci: urut++ });
                },
                hapus(i) {
                    this.daftarBaris.splice(i, 1);
                },
                kurang(baris) {
                    const b = this.info(baris);
                    return jenis === 'keluar' && b && Number(baris.jumlah) > b.stok;
                },
                selisih(baris) {
                    const b = this.info(baris);
                    if (!b || baris.jumlah === '') return '-';
                    const s = Number(baris.jumlah) - b.stok;
                    return (s > 0 ? '+' : '') + s;
                },
            };
        }
    </script>
</x-layouts.app>
