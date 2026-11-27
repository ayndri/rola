<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · Rola 9 Part</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=barlow:400,500,600,700|barlow-condensed:600,700" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-screen place-items-center px-4">
    <main class="w-full max-w-sm">
        <a href="{{ route('landing') }}" class="mb-6 flex items-center justify-center gap-2 font-judul text-2xl font-bold uppercase">
            <span class="grid size-8 place-items-center rounded-sm bg-arang text-xs font-extrabold text-kuning">R9</span>
            Rola 9 Part
        </a>

        <form method="POST" action="{{ route('login') }}" class="panel space-y-4 border-t-4 border-t-kuning p-6">
            @csrf
            <h1 class="judul text-2xl">Masuk ke sistem stok</h1>

            @if ($errors->any())
                <p class="rounded-md border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-900" role="alert">{{ $errors->first() }}</p>
            @endif

            <div>
                <label for="username" class="label">Username</label>
                <input id="username" name="username" value="{{ old('username') }}" class="input" autocomplete="username" required autofocus>
            </div>
            <div>
                <label for="password" class="label">Password</label>
                <input id="password" name="password" type="password" class="input" autocomplete="current-password" required>
            </div>
            <label class="flex items-center gap-2 text-sm text-stone-700">
                <input type="checkbox" name="ingat" value="1" class="rounded border-stone-300 text-kuning-700">
                Ingat saya di perangkat ini
            </label>
            <button class="btn-utama w-full">Masuk</button>
        </form>

        <p class="mt-4 text-center text-sm text-stone-500">Akun dibuat oleh pemilik toko. Lupa password? Minta pemilik untuk menggantinya.</p>
    </main>
</body>
</html>
