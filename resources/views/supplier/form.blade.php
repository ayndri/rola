<x-layouts.app :judul="$supplier->exists ? 'Ubah supplier' : 'Tambah supplier'">
    <a href="{{ route('supplier.index') }}" class="text-sm text-stone-600 hover:underline">Semua supplier</a>
    <h1 class="mt-2 judul text-3xl">{{ $supplier->exists ? 'Ubah '.$supplier->nama : 'Tambah supplier' }}</h1>

    <form method="POST" action="{{ $supplier->exists ? route('supplier.update', $supplier) : route('supplier.store') }}" class="panel mt-4 max-w-xl space-y-4 p-5">
        @csrf
        @if ($supplier->exists) @method('PUT') @endif
        <div>
            <label for="nama" class="label">Nama</label>
            <input id="nama" name="nama" value="{{ old('nama', $supplier->nama) }}" class="input" required maxlength="100">
        </div>
        <div>
            <label for="telepon" class="label">Telepon <span class="font-normal text-stone-500">(boleh kosong)</span></label>
            <input id="telepon" name="telepon" type="tel" value="{{ old('telepon', $supplier->telepon) }}" class="input" maxlength="20">
        </div>
        <div>
            <label for="alamat" class="label">Alamat <span class="font-normal text-stone-500">(boleh kosong)</span></label>
            <textarea id="alamat" name="alamat" rows="3" class="input" maxlength="500">{{ old('alamat', $supplier->alamat) }}</textarea>
        </div>
        <div class="flex gap-2">
            <button class="btn-utama">Simpan</button>
            <a href="{{ route('supplier.index') }}" class="btn-biasa">Batal</a>
        </div>
    </form>

    @if ($supplier->exists)
        <form method="POST" action="{{ route('supplier.destroy', $supplier) }}" class="mt-4" x-data
            @submit="if (!confirm('Hapus supplier ini?')) $event.preventDefault()">
            @csrf @method('DELETE')
            <button class="btn-bahaya">Hapus supplier</button>
            <span class="ml-2 text-xs text-stone-500">Hanya bisa kalau belum pernah ada barang masuk darinya.</span>
        </form>
    @endif
</x-layouts.app>
