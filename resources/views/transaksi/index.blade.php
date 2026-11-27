@php $labelJenis = ['masuk' => 'Masuk', 'keluar' => 'Keluar', 'penyesuaian' => 'Penyesuaian']; @endphp
<x-layouts.app judul="Transaksi">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="judul text-3xl">Transaksi</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('transaksi.create', 'keluar') }}" class="btn-utama">Barang keluar</a>
            <a href="{{ route('transaksi.create', 'masuk') }}" class="btn-biasa">Barang masuk</a>
            <a href="{{ route('transaksi.create', 'penyesuaian') }}" class="btn-biasa">Penyesuaian</a>
        </div>
    </div>

    <form method="GET" class="mt-4 flex flex-wrap items-end gap-3">
        @foreach (request()->only(['urut', 'arah']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <div class="min-w-48 flex-1">
            <label for="q" class="label">Kode atau no. nota</label>
            <input id="q" name="q" value="{{ request('q') }}" class="input" placeholder="BK-20261029-001">
        </div>
        <div>
            <label for="jenis" class="label">Jenis</label>
            <select id="jenis" name="jenis" class="input">
                <option value="">Semua</option>
                @foreach ($labelJenis as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(request('jenis') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="dari" class="label">Dari</label>
            <input id="dari" name="dari" type="date" value="{{ request('dari') }}" class="input">
        </div>
        <div>
            <label for="sampai" class="label">Sampai</label>
            <input id="sampai" name="sampai" type="date" value="{{ request('sampai') }}" class="input">
        </div>
        <button class="btn-biasa">Terapkan</button>
    </form>

    <div class="panel mt-4 overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr>
                    <x-th-urut kolom="kode" label="Kode" bawaan="tanggal" arah-bawaan="desc" />
                    <x-th-urut kolom="tanggal" label="Tanggal" bawaan="tanggal" arah-bawaan="desc" />
                    <x-th-urut kolom="jenis" label="Jenis" bawaan="tanggal" arah-bawaan="desc" />
                    <th>Keterangan</th>
                    <x-th-urut kolom="barang" label="Barang" bawaan="tanggal" arah-bawaan="desc" kanan />
                    <x-th-urut kolom="pencatat" label="Dicatat oleh" bawaan="tanggal" arah-bawaan="desc" />
                </tr>
            </thead>
            <tbody>
                @forelse ($transaksi as $t)
                    <tr>
                        <td><a href="{{ route('transaksi.show', $t) }}" class="font-medium hover:underline">{{ $t->kode }}</a></td>
                        <td class="whitespace-nowrap text-stone-600">{{ $t->tanggal->translatedFormat('d M Y, H:i') }}</td>
                        <td>{{ $labelJenis[$t->jenis] }}</td>
                        <td class="text-stone-600">{{ $t->supplier?->nama ?? $t->keterangan ?? '-' }}@if ($t->no_nota) <span class="text-xs text-stone-500">· nota {{ $t->no_nota }}</span>@endif</td>
                        <td class="angka text-right">{{ $t->detail_count }}</td>
                        <td class="text-stone-600">{{ $t->user->nama }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-stone-500">
                            {{ request()->hasAny(['q', 'jenis', 'dari', 'sampai']) ? 'Tidak ada transaksi yang cocok dengan filter ini.' : 'Belum ada transaksi tercatat.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $transaksi->links() }}</div>
</x-layouts.app>
