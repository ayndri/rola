<x-layouts.app judul="Dasbor">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="judul text-4xl leading-none">Halo, {{ auth()->user()->nama }}</h1>
            <p class="mt-2 text-sm text-stone-600">
                {{ angka($jumlahBarang) }} barang terdaftar · {{ angka($transaksiHariIni) }} transaksi hari ini · {{ angka($suaraHariIni) }} pertanyaan suara hari ini
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('transaksi.create', 'keluar') }}" class="btn-utama">Catat barang keluar</a>
            <a href="{{ route('transaksi.create', 'masuk') }}" class="btn-biasa">Catat barang masuk</a>
            <a href="{{ route('transaksi.create', 'penyesuaian') }}" class="btn-biasa">Stock opname</a>
        </div>
    </div>

    <div class="mt-6 grid items-start gap-6 lg:grid-cols-[1.5fr_1fr]">
        <section class="panel" aria-labelledby="judul-menipis">
            <div class="panel-judul">
                <h2 id="judul-menipis">
                    Perlu dipesan ulang
                    @if ($jumlahMenipis > 0)
                        <span class="hitungan ml-1">{{ $jumlahMenipis }}</span>
                    @endif
                </h2>
                @if ($jumlahMenipis > $menipis->count())
                    <a href="{{ route('barang.index', ['menipis' => 1]) }}" class="font-sans text-sm normal-case tracking-normal tautan">Lihat semua</a>
                @endif
            </div>

            @if ($menipis->isEmpty())
                <p class="px-4 py-8 text-center text-sm text-stone-500">
                    @if ($jumlahBarang === 0)
                        Belum ada barang. <a href="{{ auth()->user()->isPemilik() ? route('barang.create') : route('barang.index') }}" class="tautan">Tambahkan barang pertama</a> supaya stoknya bisa dipantau.
                    @else
                        Semua barang masih di atas batas minimum.
                    @endif
                </p>
            @else
                <ul>
                    @foreach ($menipis as $b)
                        <li class="border-b border-stone-100 px-4 py-3 last:border-b-0">
                            <div class="flex items-center justify-between gap-4">
                                <div class="min-w-0">
                                    <a href="{{ route('barang.show', $b) }}" class="font-semibold hover:underline">{{ $b->nama }}</a>
                                    <span class="block text-xs text-stone-500">{{ $b->kode }} · {{ $b->kategori->nama }} · min. {{ angka($b->stok_minimum) }}</span>
                                </div>
                                <div class="shrink-0 text-right">
                                    @if ($b->stok === 0)
                                        <span class="tanda-habis">HABIS</span>
                                    @else
                                        <span class="angka-besar text-3xl">{{ angka($b->stok) }}</span>
                                        <span class="text-xs text-stone-500">{{ $b->satuan }}</span>
                                    @endif
                                </div>
                            </div>
                            <div @class(['batang mt-2', 'habis' => $b->stok === 0]) role="img" aria-label="Sisa {{ $b->stok }}, batas minimum {{ $b->stok_minimum }}">
                                @if ($b->stok > 0)
                                    <i style="width: {{ min(100, round($b->stok / max(1, $b->stok_minimum * 2) * 100)) }}%"></i>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <div class="space-y-6">
            <section class="panel" aria-labelledby="judul-transaksi">
                <div class="panel-judul">
                    <h2 id="judul-transaksi">Transaksi terakhir</h2>
                    <a href="{{ route('transaksi.index') }}" class="font-sans text-sm normal-case tracking-normal tautan">Semua</a>
                </div>
                @forelse ($transaksiTerakhir as $t)
                    <a href="{{ route('transaksi.show', $t) }}" class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-2.5 text-sm last:border-b-0 hover:bg-kuning-50">
                        <span>
                            <span class="font-judul text-[17px] font-bold tracking-wide">{{ $t->kode }}</span>
                            <span class="block text-xs text-stone-500">{{ $t->tanggal->translatedFormat('d M, H:i') }} · {{ $t->user->nama }}</span>
                        </span>
                        <span class="text-xs text-stone-500">{{ $t->detail_count }} barang</span>
                    </a>
                @empty
                    <p class="px-4 py-6 text-center text-sm text-stone-500">Belum ada transaksi tercatat.</p>
                @endforelse
            </section>

            <section class="panel" aria-labelledby="judul-perangkat">
                <div class="panel-judul">
                    <h2 id="judul-perangkat">Perangkat suara</h2>
                    @if (auth()->user()->isPemilik())
                        <a href="{{ route('perangkat.index') }}" class="font-sans text-sm normal-case tracking-normal tautan">Kelola</a>
                    @endif
                </div>
                @forelse ($perangkat as $p)
                    @php $online = $p->aktif && $p->terakhir_aktif?->gt(now()->subMinutes(10)); @endphp
                    <div class="flex items-center justify-between px-4 py-2.5 text-sm">
                        <span>
                            <span class="font-semibold">{{ $p->nama }}</span>
                            @if ($p->lokasi)<span class="text-stone-500"> · {{ $p->lokasi }}</span>@endif
                        </span>
                        <span class="text-xs {{ $online ? 'font-semibold text-emerald-700' : 'text-stone-500' }}">
                            @if (! $p->aktif)
                                Nonaktif
                            @elseif ($p->terakhir_aktif)
                                Terakhir dipakai {{ $p->terakhir_aktif->diffForHumans() }}
                            @else
                                Belum pernah dipakai
                            @endif
                        </span>
                    </div>
                @empty
                    <p class="px-4 py-6 text-center text-sm text-stone-500">Belum ada perangkat terdaftar.</p>
                @endforelse
            </section>
        </div>
    </div>
</x-layouts.app>
