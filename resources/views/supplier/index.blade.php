<x-layouts.app judul="Supplier">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="judul text-3xl">Supplier</h1>
        <a href="{{ route('supplier.create') }}" class="btn-utama">Tambah supplier</a>
    </div>

    <div class="panel mt-4 overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr>
                    <x-th-urut kolom="nama" label="Nama" bawaan="nama" />
                    <th>Telepon</th>
                    <x-th-urut kolom="masuk" label="Barang masuk" bawaan="nama" kanan />
                    <x-th-urut kolom="terakhir" label="Terakhir kirim" bawaan="nama" />
                    <th><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($supplier as $s)
                    <tr>
                        <td>
                            <span class="font-medium">{{ $s->nama }}</span>
                            @if ($s->alamat)<span class="block text-xs text-stone-500">{{ $s->alamat }}</span>@endif
                        </td>
                        <td class="whitespace-nowrap">
                            @if ($s->telepon)
                                <a href="tel:{{ $s->telepon }}" class="hover:underline">{{ $s->telepon }}</a>
                            @else
                                <span class="text-stone-400">-</span>
                            @endif
                        </td>
                        <td class="angka text-right">{{ $s->transaksi_count }}</td>
                        <td class="whitespace-nowrap text-stone-600">{{ $s->transaksi_max_tanggal ? \Illuminate\Support\Carbon::parse($s->transaksi_max_tanggal)->translatedFormat('d M Y') : '-' }}</td>
                        <td class="text-right"><a href="{{ route('supplier.edit', $s) }}" class="text-sm text-stone-600 hover:underline">Ubah</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-stone-500">Belum ada supplier. Tambahkan supaya barang masuk bisa dicatat asalnya.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</x-layouts.app>
