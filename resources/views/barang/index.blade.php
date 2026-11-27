<x-layouts.app judul="Barang">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="judul text-3xl">Barang</h1>
        @if (auth()->user()->isPemilik())
            <a href="{{ route('barang.create') }}" class="btn-utama">Tambah barang</a>
        @endif
    </div>

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-3">
        @foreach (request()->only(['urut', 'arah']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <div class="min-w-56 flex-1">
            <label for="q" class="label">Cari</label>
            <input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="Nama, kode, atau sebutan barang">
        </div>
        <div>
            <label for="kategori" class="label">Kategori</label>
            <select id="kategori" name="kategori" class="input">
                <option value="">Semua</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k->id }}" @selected(request('kategori') == $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 pb-2 text-sm">
            <input type="checkbox" name="menipis" value="1" @checked(request()->boolean('menipis')) class="rounded border-stone-300">
            Hanya yang perlu dipesan ulang
        </label>
        <button class="btn-biasa">Terapkan</button>
    </form>

    <div class="panel mt-4 overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr>
                    <x-th-urut kolom="nama" label="Barang" bawaan="nama" />
                    <x-th-urut kolom="kategori" label="Kategori" bawaan="nama" />
                    <x-th-urut kolom="stok" label="Stok" bawaan="nama" kanan />
                    <x-th-urut kolom="harga" label="Harga jual" bawaan="nama" kanan />
                </tr>
            </thead>
            <tbody>
                @forelse ($barang as $b)
                    <tr>
                        <td>
                            <a href="{{ route('barang.show', $b) }}" class="font-medium hover:underline">{{ $b->nama }}</a>
                            <span class="block text-xs text-stone-500">{{ $b->kode }}@if ($b->merek) · {{ $b->merek->nama }}@endif @unless ($b->tampil_katalog) · tidak tampil di katalog @endunless</span>
                        </td>
                        <td class="text-stone-600">{{ $b->kategori->nama }}</td>
                        <td class="angka whitespace-nowrap text-right">
                            @if ($b->stok === 0)
                                <span class="tanda-habis">HABIS</span>
                            @else
                                <span @class(['angka-besar text-xl', 'rounded-sm bg-kuning px-1' => $b->isMenipis()])>{{ angka($b->stok) }}</span>
                                <span class="text-stone-500">{{ $b->satuan }}</span>
                            @endif
                            @if ($b->isMenipis())
                                <span class="block text-xs text-stone-500">min. {{ angka($b->stok_minimum) }}</span>
                            @endif
                        </td>
                        <td class="angka whitespace-nowrap text-right">{{ rupiah($b->harga_jual) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="py-8 text-center text-stone-500">
                            @if (request()->hasAny(['q', 'kategori', 'menipis']))
                                Tidak ada barang yang cocok dengan filter ini. <a href="{{ route('barang.index') }}" class="tautan">Hapus filter</a>
                            @else
                                Belum ada barang terdaftar.
                            @endif
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $barang->links() }}</div>
</x-layouts.app>
