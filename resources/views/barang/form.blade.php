<x-layouts.app :judul="$barang->exists ? 'Ubah barang' : 'Tambah barang'">
    <a href="{{ $barang->exists ? route('barang.show', $barang) : route('barang.index') }}" class="text-sm text-stone-600 hover:underline">Kembali</a>
    <h1 class="mt-2 judul text-3xl">{{ $barang->exists ? 'Ubah '.$barang->nama : 'Tambah barang' }}</h1>

    @if ($kategori->isEmpty())
        <p class="mt-4 rounded-md border border-kuning bg-kuning-50 px-4 py-2.5 text-sm text-kuning-700">
            Belum ada kategori. <a href="{{ route('kategori.index') }}" class="font-medium underline">Buat kategori dulu</a>, karena setiap barang wajib punya kategori.
        </p>
    @endif

    <form method="POST" action="{{ $barang->exists ? route('barang.update', $barang) : route('barang.store') }}" class="panel mt-4 grid gap-5 p-5 md:grid-cols-2">
        @csrf
        @if ($barang->exists) @method('PUT') @endif

        <div>
            <label for="kode" class="label">Kode / nomor part</label>
            <input id="kode" name="kode" value="{{ old('kode', $barang->kode) }}" class="input" required maxlength="30">
        </div>
        <div>
            <label for="nama" class="label">Nama barang</label>
            <input id="nama" name="nama" value="{{ old('nama', $barang->nama) }}" class="input" required maxlength="150" placeholder="Nama resmi di nota supplier">
        </div>
        <div>
            <label for="kategori_id" class="label">Kategori</label>
            <select id="kategori_id" name="kategori_id" class="input" required>
                <option value="">Pilih kategori</option>
                @foreach ($kategori as $k)
                    <option value="{{ $k->id }}" @selected(old('kategori_id', $barang->kategori_id) == $k->id)>{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="merek_id" class="label">Merek <span class="font-normal text-stone-500">(boleh kosong)</span></label>
            <select id="merek_id" name="merek_id" class="input">
                <option value="">Tanpa merek</option>
                @foreach ($merek as $m)
                    <option value="{{ $m->id }}" @selected(old('merek_id', $barang->merek_id) == $m->id)>{{ $m->nama }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="satuan" class="label">Satuan</label>
            <input id="satuan" name="satuan" value="{{ old('satuan', $barang->satuan) }}" class="input" required maxlength="20" list="daftar-satuan">
            <datalist id="daftar-satuan"><option value="pcs"><option value="botol"><option value="set"><option value="pasang"><option value="liter"></datalist>
            <p class="mt-1 text-xs text-stone-500">Disebut perangkat suara saat menjawab, misalnya "lima botol".</p>
        </div>
        <div>
            <label for="harga_jual" class="label">Harga jual (Rp)</label>
            <input id="harga_jual" name="harga_jual" type="number" min="0" value="{{ old('harga_jual', $barang->harga_jual ?? 0) }}" class="input angka" required>
        </div>
        <div>
            <label for="stok_minimum" class="label">Stok minimum</label>
            <input id="stok_minimum" name="stok_minimum" type="number" min="0" value="{{ old('stok_minimum', $barang->stok_minimum ?? 0) }}" class="input angka" required>
            <p class="mt-1 text-xs text-stone-500">Kalau stok sampai di angka ini, barang muncul di daftar "Perlu dipesan ulang".</p>
        </div>

        @if ($barang->exists)
            <div>
                <p class="label">Stok sekarang</p>
                <p class="angka py-2 text-sm"><span class="font-semibold">{{ angka($barang->stok) }}</span> {{ $barang->satuan }}</p>
                <p class="text-xs text-stone-500">Stok hanya berubah lewat transaksi. Untuk mengoreksi, <a href="{{ route('transaksi.create', 'penyesuaian') }}" class="tautan">buat penyesuaian</a>.</p>
            </div>
        @else
            <div>
                <label for="stok_awal" class="label">Stok awal</label>
                <input id="stok_awal" name="stok_awal" type="number" min="0" value="{{ old('stok_awal', 0) }}" class="input angka">
                <p class="mt-1 text-xs text-stone-500">Dicatat otomatis sebagai transaksi penyesuaian "Saldo awal".</p>
            </div>
        @endif

        <div class="md:col-span-2">
            <label for="cocok_untuk" class="label">Cocok untuk motor <span class="font-normal text-stone-500">(boleh kosong)</span></label>
            <input id="cocok_untuk" name="cocok_untuk" value="{{ old('cocok_untuk', $barang->cocok_untuk) }}" class="input" maxlength="150" placeholder="Contoh: CB, GL, Megapro, Tiger">
            <p class="mt-1 text-xs text-stone-500">Tampil di katalog pembeli. Kosongkan kalau part ini universal.</p>
        </div>

        <label class="flex items-center gap-2 text-sm md:col-span-2">
            <input type="hidden" name="tampil_katalog" value="0">
            <input type="checkbox" name="tampil_katalog" value="1" @checked(old('tampil_katalog', $barang->exists ? $barang->tampil_katalog : true))>
            Tampilkan di katalog pembeli (halaman depan)
        </label>

        <div class="md:col-span-2">
            <label for="alias" class="label">Sebutan barang untuk perangkat suara</label>
            <textarea id="alias" name="alias" rows="4" class="input" placeholder="Satu sebutan per baris, misalnya:&#10;kampas rem vario&#10;kampas depan vario">{{ old('alias', $barang->exists ? $barang->alias->pluck('alias')->reject(fn ($a) => $a === \App\Models\BarangAlias::normalisasi($barang->nama))->implode("\n") : '') }}</textarea>
            <p class="mt-1 text-xs text-stone-500">Tulis cara staf biasa menyebut barang ini. Nama barang otomatis ikut jadi sebutan. Tulis angka sesuai ucapan, misalnya "mpx dua 800".</p>
        </div>

        <div class="flex gap-2 md:col-span-2">
            <button class="btn-utama">{{ $barang->exists ? 'Simpan perubahan' : 'Tambah barang' }}</button>
            <a href="{{ $barang->exists ? route('barang.show', $barang) : route('barang.index') }}" class="btn-biasa">Batal</a>
        </div>
    </form>
</x-layouts.app>
