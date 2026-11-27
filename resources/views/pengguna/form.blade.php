<x-layouts.app :judul="$user->exists ? 'Ubah akun' : 'Tambah akun'">
    <a href="{{ route('pengguna.index') }}" class="text-sm text-stone-600 hover:underline">Semua pengguna</a>
    <h1 class="mt-2 judul text-3xl">{{ $user->exists ? 'Ubah akun '.$user->username : 'Tambah akun' }}</h1>

    <form method="POST" action="{{ $user->exists ? route('pengguna.update', $user) : route('pengguna.store') }}" class="panel mt-4 max-w-xl space-y-4 p-5">
        @csrf
        @if ($user->exists) @method('PUT') @endif
        <div>
            <label for="nama" class="label">Nama</label>
            <input id="nama" name="nama" value="{{ old('nama', $user->nama) }}" class="input" required maxlength="100">
        </div>
        <div>
            <label for="username" class="label">Username</label>
            <input id="username" name="username" value="{{ old('username', $user->username) }}" class="input" required maxlength="50" autocomplete="off">
            <p class="mt-1 text-xs text-stone-500">Huruf, angka, tanda hubung, atau garis bawah. Tanpa spasi.</p>
        </div>
        <fieldset>
            <legend class="label">Peran</legend>
            <div class="flex gap-6 text-sm">
                <label class="flex items-center gap-2"><input type="radio" name="role" value="staf" @checked(old('role', $user->role) === 'staf')> Staf</label>
                <label class="flex items-center gap-2"><input type="radio" name="role" value="pemilik" @checked(old('role', $user->role) === 'pemilik')> Pemilik</label>
            </div>
        </fieldset>
        <div>
            <label for="password" class="label">{{ $user->exists ? 'Password baru' : 'Password' }}</label>
            <input id="password" name="password" type="password" class="input" minlength="8" autocomplete="new-password" @required(! $user->exists)>
            <p class="mt-1 text-xs text-stone-500">{{ $user->exists ? 'Kosongkan kalau tidak diganti. ' : '' }}Minimal 8 karakter.</p>
        </div>
        @if ($user->exists)
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="aktif" value="0">
                <input type="checkbox" name="aktif" value="1" @checked(old('aktif', $user->aktif))>
                Akun aktif
            </label>
            <p class="-mt-2 text-xs text-stone-500">Akun nonaktif tidak bisa masuk, tapi namanya tetap tercatat di transaksi lama.</p>
        @endif
        <div class="flex gap-2">
            <button class="btn-utama">Simpan</button>
            <a href="{{ route('pengguna.index') }}" class="btn-biasa">Batal</a>
        </div>
    </form>
</x-layouts.app>
