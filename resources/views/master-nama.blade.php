<x-layouts.app :judul="$judul">
    <h1 class="judul text-3xl">{{ $judul }}</h1>

    <div class="mt-6 grid gap-6 md:grid-cols-[1fr_2fr]">
        <form method="POST" action="{{ route($rute.'.store') }}" class="panel h-fit space-y-3 p-5">
            @csrf
            <label for="nama-baru" class="label">{{ $judul }} baru</label>
            <input id="nama-baru" name="nama" class="input" maxlength="50" required placeholder="Contoh: {{ $contoh }}">
            <button class="btn-utama">Tambah</button>
        </form>

        <div class="panel">
            @forelse ($daftar as $item)
                <div class="flex flex-wrap items-center gap-3 border-b border-stone-100 px-4 py-2.5 last:border-b-0" x-data="{ ubah: false }">
                    <template x-if="!ubah">
                        <div class="flex flex-1 items-center justify-between gap-3">
                            <span>
                                <span class="font-medium">{{ $item->nama }}</span>
                                <span class="text-sm text-stone-500">· {{ $item->barang_count }} barang</span>
                            </span>
                            <span class="flex gap-1">
                                <button type="button" class="rounded px-2 py-1 text-sm text-stone-600 hover:bg-stone-100" @click="ubah = true">Ubah</button>
                                <form method="POST" action="{{ route($rute.'.destroy', $item) }}"
                                    @submit="if (!confirm('Hapus {{ addslashes($item->nama) }}?')) $event.preventDefault()">
                                    @csrf @method('DELETE')
                                    <button class="rounded px-2 py-1 text-sm text-red-700 hover:bg-red-50">Hapus</button>
                                </form>
                            </span>
                        </div>
                    </template>
                    <template x-if="ubah">
                        <form method="POST" action="{{ route($rute.'.update', $item) }}" class="flex flex-1 gap-2">
                            @csrf @method('PUT')
                            <input name="nama" value="{{ $item->nama }}" class="input" maxlength="50" required aria-label="Nama {{ strtolower($judul) }}">
                            <button class="btn-utama">Simpan</button>
                            <button type="button" class="btn-biasa" @click="ubah = false">Batal</button>
                        </form>
                    </template>
                </div>
            @empty
                <p class="px-4 py-8 text-center text-sm text-stone-500">Belum ada {{ strtolower($judul) }}. Tambahkan lewat formulir di samping.</p>
            @endforelse
        </div>
    </div>
</x-layouts.app>
