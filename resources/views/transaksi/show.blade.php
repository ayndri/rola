@php $labelJenis = ['masuk' => 'Barang masuk', 'keluar' => 'Barang keluar', 'penyesuaian' => 'Penyesuaian']; @endphp
<x-layouts.app :judul="$transaksi->kode">
    <a href="{{ route('transaksi.index') }}" class="text-sm text-stone-600 hover:underline">Semua transaksi</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="judul text-3xl">{{ $transaksi->kode }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $labelJenis[$transaksi->jenis] }} · {{ $transaksi->tanggal->translatedFormat('l, d F Y, H:i') }}</p>
        </div>
        <button type="button" class="btn-biasa print:hidden" onclick="window.print()">Cetak</button>
    </div>

    <dl class="panel mt-6 grid gap-4 p-5 text-sm sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <dt class="text-stone-500">Dicatat oleh</dt>
            <dd class="mt-0.5 font-medium">{{ $transaksi->user->nama }}</dd>
        </div>
        @if ($transaksi->jenis === 'masuk')
            <div>
                <dt class="text-stone-500">Supplier</dt>
                <dd class="mt-0.5 font-medium">{{ $transaksi->supplier?->nama ?? '-' }}</dd>
            </div>
            <div>
                <dt class="text-stone-500">No. nota</dt>
                <dd class="mt-0.5 font-medium">{{ $transaksi->no_nota ?? '-' }}</dd>
            </div>
        @endif
        <div class="{{ $transaksi->jenis === 'masuk' ? '' : 'sm:col-span-2 lg:col-span-3' }}">
            <dt class="text-stone-500">Keterangan</dt>
            <dd class="mt-0.5">{{ $transaksi->keterangan ?? '-' }}</dd>
        </div>
    </dl>

    <div class="panel mt-6 overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="text-right">Perubahan</th>
                    <th class="text-right">Stok setelah</th>
                    <th class="text-right">Harga / satuan</th>
                    <th class="text-right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($transaksi->detail as $d)
                    <tr>
                        <td>
                            <a href="{{ route('barang.show', $d->barang_id) }}" class="font-medium hover:underline">{{ $d->barang->nama }}</a>
                            <span class="block text-xs text-stone-500">{{ $d->barang->kode }}@if ($d->barang->trashed()) · sudah dihapus @endif</span>
                        </td>
                        <td class="angka text-right font-medium {{ $d->perubahan > 0 ? 'text-emerald-700' : '' }}">{{ $d->perubahan > 0 ? '+' : '' }}{{ angka($d->perubahan) }} {{ $d->barang->satuan }}</td>
                        <td class="angka text-right">{{ angka($d->stok_setelah) }}</td>
                        <td class="angka text-right">{{ rupiah($d->harga_satuan) }}</td>
                        <td class="angka text-right">{{ $d->harga_satuan === null ? '-' : rupiah(abs($d->perubahan) * $d->harga_satuan) }}</td>
                    </tr>
                @endforeach
            </tbody>
            @php $total = $transaksi->detail->whereNotNull('harga_satuan')->sum(fn ($d) => abs($d->perubahan) * $d->harga_satuan); @endphp
            @if ($total > 0)
                <tfoot>
                    <tr>
                        <td colspan="4" class="border-t border-stone-200 px-4 py-2.5 text-right font-medium">Total</td>
                        <td class="angka border-t border-stone-200 px-4 py-2.5 text-right font-semibold">{{ rupiah($total) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>

    <p class="mt-4 text-sm text-stone-500 print:hidden">
        Ada yang salah catat? Transaksi tidak bisa diubah. <a href="{{ route('transaksi.create', 'penyesuaian') }}" class="tautan">Buat penyesuaian</a> untuk mengoreksinya.
    </p>
</x-layouts.app>
