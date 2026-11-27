<x-layouts.app judul="Pengguna">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="judul text-3xl">Pengguna</h1>
            <p class="mt-1 text-sm text-stone-600">Pemilik bisa mengelola semuanya. Staf mencatat transaksi dan melihat stok.</p>
        </div>
        <a href="{{ route('pengguna.create') }}" class="btn-utama">Tambah akun</a>
    </div>

    <div class="panel mt-4 overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr>
                    <x-th-urut kolom="nama" label="Nama" bawaan="nama" />
                    <x-th-urut kolom="username" label="Username" bawaan="nama" />
                    <x-th-urut kolom="peran" label="Peran" bawaan="nama" />
                    <x-th-urut kolom="status" label="Status" bawaan="nama" />
                    <x-th-urut kolom="transaksi" label="Transaksi dicatat" bawaan="nama" kanan />
                    <th><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pengguna as $u)
                    <tr @class(['text-stone-500' => ! $u->aktif])>
                        <td class="font-medium">{{ $u->nama }}@if ($u->is(auth()->user())) <span class="text-xs font-normal text-stone-500">(kamu)</span>@endif</td>
                        <td>{{ $u->username }}</td>
                        <td>{{ ucfirst($u->role) }}</td>
                        <td>{{ $u->aktif ? 'Aktif' : 'Nonaktif' }}</td>
                        <td class="angka text-right">{{ angka($u->transaksi_count) }}</td>
                        <td class="text-right"><a href="{{ route('pengguna.edit', $u) }}" class="text-sm text-stone-600 hover:underline">Ubah</a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
