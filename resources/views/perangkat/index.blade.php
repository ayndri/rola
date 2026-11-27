<x-layouts.app judul="Perangkat">
    <h1 class="judul text-3xl">Perangkat suara</h1>
    <p class="mt-1 max-w-2xl text-sm text-stone-600">Setiap ESP32 punya token sendiri. Kalau perangkat hilang atau rusak, buat token baru supaya token lamanya tidak bisa dipakai lagi.</p>

    @if (session('token'))
        <div class="mt-4 rounded-md border border-kuning bg-kuning-50 p-4" x-data="{ tersalin: false }">
            <p class="text-sm font-medium text-kuning-700">Token untuk {{ session('token')['perangkat'] }}. Salin sekarang, karena token ini tidak akan ditampilkan lagi.</p>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <code class="break-all rounded bg-white px-2 py-1 text-sm" x-ref="token">{{ session('token')['nilai'] }}</code>
                <button type="button" class="btn-biasa" @click="navigator.clipboard.writeText($refs.token.textContent); tersalin = true" x-text="tersalin ? 'Tersalin' : 'Salin'">Salin</button>
            </div>
            <p class="mt-2 text-xs text-stone-600">Isi token ini di firmware sebagai header <code>X-Device-Key</code>.</p>
        </div>
    @endif

    <div class="mt-6 grid gap-6 md:grid-cols-[1fr_2fr]">
        <form method="POST" action="{{ route('perangkat.store') }}" class="panel h-fit space-y-3 p-5">
            @csrf
            <h2 class="font-semibold">Daftarkan perangkat</h2>
            <div>
                <label for="nama" class="label">Nama</label>
                <input id="nama" name="nama" class="input" required maxlength="50" placeholder="Contoh: Meja kasir">
            </div>
            <div>
                <label for="lokasi" class="label">Lokasi <span class="font-normal text-stone-500">(boleh kosong)</span></label>
                <input id="lokasi" name="lokasi" class="input" maxlength="100">
            </div>
            <button class="btn-utama">Daftarkan dan buat token</button>
        </form>

        <div class="panel">
            @forelse ($perangkat as $p)
                <div class="border-b border-stone-100 px-4 py-3 last:border-b-0" x-data="{ ubah: false }">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-medium">{{ $p->nama }} @unless ($p->aktif)<span class="text-xs font-normal text-stone-500">(nonaktif)</span>@endunless</p>
                            <p class="text-xs text-stone-500">
                                {{ $p->lokasi ?: 'Lokasi belum diisi' }} ·
                                {{ $p->terakhir_aktif ? 'terakhir dipakai '.$p->terakhir_aktif->diffForHumans() : 'belum pernah dipakai' }} ·
                                {{ angka($p->log_suara_count) }} pertanyaan
                            </p>
                        </div>
                        <div class="flex gap-1">
                            <button type="button" class="rounded px-2 py-1 text-sm text-stone-600 hover:bg-stone-100" @click="ubah = !ubah">Ubah</button>
                            <form method="POST" action="{{ route('perangkat.token', $p) }}"
                                @submit="if (!confirm('Buat token baru? Token lama di perangkat langsung tidak berlaku.')) $event.preventDefault()">
                                @csrf
                                <button class="rounded px-2 py-1 text-sm text-kuning-700 hover:bg-kuning-50">Token baru</button>
                            </form>
                        </div>
                    </div>
                    <form method="POST" action="{{ route('perangkat.update', $p) }}" x-show="ubah" x-cloak class="mt-3 grid gap-3 sm:grid-cols-[1fr_1fr_auto_auto] sm:items-end">
                        @csrf @method('PUT')
                        <div>
                            <label class="label" for="nama-{{ $p->id }}">Nama</label>
                            <input id="nama-{{ $p->id }}" name="nama" value="{{ $p->nama }}" class="input" required maxlength="50">
                        </div>
                        <div>
                            <label class="label" for="lokasi-{{ $p->id }}">Lokasi</label>
                            <input id="lokasi-{{ $p->id }}" name="lokasi" value="{{ $p->lokasi }}" class="input" maxlength="100">
                        </div>
                        <label class="flex items-center gap-2 pb-2 text-sm">
                            <input type="checkbox" name="aktif" value="1" @checked($p->aktif)> Aktif
                        </label>
                        <button class="btn-utama">Simpan</button>
                    </form>
                </div>
            @empty
                <p class="px-4 py-8 text-center text-sm text-stone-500">Belum ada perangkat. Daftarkan ESP32 pertama untuk mendapatkan tokennya.</p>
            @endforelse
        </div>
    </div>
</x-layouts.app>
