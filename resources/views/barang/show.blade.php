<x-layouts.app :judul="$barang->nama">
    <a href="{{ route('barang.index') }}" class="text-sm text-stone-600 hover:underline">Semua barang</a>

    <div class="mt-2 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="judul text-3xl">{{ $barang->nama }}</h1>
            <p class="mt-1 text-sm text-stone-600">{{ $barang->kode }} · {{ $barang->kategori->nama }}@if ($barang->merek) · {{ $barang->merek->nama }}@endif · {{ rupiah($barang->harga_jual) }} per {{ $barang->satuan }}</p>
        </div>
        @if (auth()->user()->isPemilik())
            <div class="flex gap-2" x-data>
                <a href="{{ route('barang.edit', $barang) }}" class="btn-biasa">Ubah</a>
                <form method="POST" action="{{ route('barang.destroy', $barang) }}"
                    @submit="if (!confirm('Hapus {{ addslashes($barang->nama) }} dari daftar barang? Riwayat transaksinya tetap tersimpan.')) $event.preventDefault()">
                    @csrf @method('DELETE')
                    <button class="btn-bahaya">Hapus</button>
                </form>
            </div>
        @endif
    </div>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-[1fr_2fr]">
        <div class="space-y-6">
            <section class="panel p-4">
                <p class="text-sm text-stone-600">Stok sekarang</p>
                <p class="angka-besar mt-2 text-5xl {{ $barang->stok === 0 ? 'text-red-700' : ($barang->isMenipis() ? 'text-kuning-700' : '') }}">
                    {{ angka($barang->stok) }} <span class="text-base font-normal text-stone-500">{{ $barang->satuan }}</span>
                </p>
                <p class="mt-1 text-sm {{ $barang->isMenipis() ? 'font-medium text-kuning-700' : 'text-stone-600' }}">
                    {{ $barang->isMenipis() ? 'Sudah di batas minimum' : 'Batas minimum' }} {{ angka($barang->stok_minimum) }} {{ $barang->satuan }}
                </p>
            </section>

            <section class="panel p-4">
                <h2 class="font-semibold">Sebutan untuk perangkat suara</h2>
                @if ($barang->alias->isEmpty())
                    <p class="mt-2 text-sm text-stone-500">Belum ada sebutan.</p>
                @else
                    <ul class="mt-2 flex flex-wrap gap-1.5">
                        @foreach ($barang->alias as $a)
                            <li class="rounded bg-stone-100 px-2 py-0.5 text-sm">{{ $a->alias }}</li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>

        <section class="panel" aria-labelledby="judul-kartu">
            <div class="border-b border-stone-200 px-4 py-3">
                <h2 id="judul-kartu" class="font-semibold">Kartu stok</h2>
                <p class="text-xs text-stone-500">Setiap perubahan stok barang ini, terbaru di atas.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="tabel">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Transaksi</th>
                            <th class="text-right">Perubahan</th>
                            <th class="text-right">Stok setelah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($kartu as $d)
                            <tr>
                                <td class="whitespace-nowrap text-stone-600">{{ $d->transaksi->tanggal->translatedFormat('d M Y, H:i') }}</td>
                                <td>
                                    <a href="{{ route('transaksi.show', $d->transaksi) }}" class="font-medium hover:underline">{{ $d->transaksi->kode }}</a>
                                    <span class="block text-xs text-stone-500">
                                        {{ $d->transaksi->supplier?->nama ?? $d->transaksi->keterangan ?? ucfirst($d->transaksi->jenis) }} · {{ $d->transaksi->user->nama }}
                                    </span>
                                </td>
                                <td class="angka text-right font-medium {{ $d->perubahan > 0 ? 'text-emerald-700' : 'text-stone-900' }}">{{ $d->perubahan > 0 ? '+' : '' }}{{ angka($d->perubahan) }}</td>
                                <td class="angka text-right">{{ angka($d->stok_setelah) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-stone-500">Belum ada transaksi untuk barang ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($kartu->hasPages())
                <div class="border-t border-stone-200 px-4 py-3">{{ $kartu->links() }}</div>
            @endif
        </section>
    </div>
</x-layouts.app>
