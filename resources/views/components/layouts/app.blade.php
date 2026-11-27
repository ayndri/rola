@props(['judul' => null])
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $judul ?? 'Rola 9 Part' }} · Rola 9 Part</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=barlow:400,500,600,700|barlow-condensed:600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
@php
    $menu = [
        ['dasbor', 'Dasbor', 'dasbor'],
        ['barang.index', 'Barang', 'barang.*'],
        ['transaksi.index', 'Transaksi', 'transaksi.*'],
        ['laporan', 'Laporan', 'laporan'],
    ];
    $menuPemilik = [
        ['kategori.index', 'Kategori', 'kategori.*'],
        ['merek.index', 'Merek', 'merek.*'],
        ['supplier.index', 'Supplier', 'supplier.*'],
        ['pengguna.index', 'Pengguna', 'pengguna.*'],
        ['perangkat.index', 'Perangkat', 'perangkat.*'],
        ['log-suara', 'Log suara', 'log-suara'],
        ['uji-suara', 'Uji suara', 'uji-suara*'],
    ];
@endphp
<div x-data="{ buka: false }">
    <header class="bg-arang text-stone-300">
        <div class="mx-auto flex h-14 max-w-6xl items-stretch gap-8 px-4">
            <a href="{{ route('dasbor') }}" class="flex shrink-0 self-center items-center gap-2 font-judul text-xl font-bold uppercase tracking-wide text-white">
                <span class="grid size-7 place-items-center rounded-sm bg-kuning text-xs font-extrabold text-arang">R9</span>
                <span>Rola 9 Part</span>
            </a>

            <nav class="hidden h-full flex-1 items-stretch gap-5 lg:flex" aria-label="Menu utama">
                @foreach ($menu as [$rute, $label, $pola])
                    <a href="{{ route($rute) }}" @class([
                        'flex items-center border-b-[3px] pt-[3px] text-sm',
                        'border-kuning font-semibold text-white' => request()->routeIs($pola),
                        'border-transparent hover:text-white' => ! request()->routeIs($pola),
                    ]) @if (request()->routeIs($pola)) aria-current="page" @endif>
                        {{ $label }}
                        @if ($rute === 'barang.index' && $jumlahMenipis > 0)
                            <span class="ml-1.5 rounded-sm bg-kuning px-1.5 text-xs font-bold text-arang" title="Barang yang stoknya di bawah batas minimum">{{ $jumlahMenipis }}</span>
                        @endif
                    </a>
                @endforeach

                @if (auth()->user()->isPemilik())
                    <div class="relative flex" x-data="{ kelola: false }" @click.outside="kelola = false">
                        <button type="button" @click="kelola = !kelola" :aria-expanded="kelola"
                            @class([
                                'flex items-center gap-1 border-b-[3px] pt-[3px] text-sm',
                                'border-kuning font-semibold text-white' => collect($menuPemilik)->contains(fn ($m) => request()->routeIs($m[2])),
                                'border-transparent hover:text-white' => ! collect($menuPemilik)->contains(fn ($m) => request()->routeIs($m[2])),
                            ])>
                            Kelola
                            <svg class="inline size-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5.3 7.3a1 1 0 0 1 1.4 0L10 10.6l3.3-3.3a1 1 0 1 1 1.4 1.4l-4 4a1 1 0 0 1-1.4 0l-4-4a1 1 0 0 1 0-1.4Z"/></svg>
                        </button>
                        <div x-show="kelola" x-cloak class="absolute left-0 top-full z-20 w-44 rounded-sm border border-stone-300 bg-white py-1 text-arang shadow-lg">
                            @foreach ($menuPemilik as [$rute, $label, $pola])
                                <a href="{{ route($rute) }}" class="block px-3 py-1.5 text-sm hover:bg-stone-50 {{ request()->routeIs($pola) ? 'font-medium' : 'text-stone-700' }}">{{ $label }}</a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </nav>

            <div class="ml-auto hidden items-center gap-4 lg:flex">
                <span class="text-sm">{{ auth()->user()->nama }} <span class="text-stone-500">· {{ auth()->user()->role }}</span></span>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="text-sm hover:text-white">Keluar</button>
                </form>
            </div>

            <button type="button" class="ml-auto self-center rounded-sm p-2 text-white lg:hidden" @click="buka = !buka" :aria-expanded="buka" aria-label="Buka menu">
                <svg class="size-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 5h14v2H3zm0 4h14v2H3zm0 4h14v2H3z"/></svg>
            </button>
        </div>

        <nav x-show="buka" x-cloak class="border-t border-arang-700 px-4 py-2 lg:hidden" aria-label="Menu utama">
            @foreach (auth()->user()->isPemilik() ? [...$menu, ...$menuPemilik] : $menu as [$rute, $label, $pola])
                <a href="{{ route($rute) }}" class="block rounded-sm px-3 py-2 text-sm {{ request()->routeIs($pola) ? 'bg-arang-700 font-semibold text-white' : '' }}">{{ $label }}</a>
            @endforeach
            <form method="POST" action="{{ route('logout') }}" class="mt-2 border-t border-arang-700 pt-2">
                @csrf
                <button class="w-full rounded-sm px-3 py-2 text-left text-sm">Keluar ({{ auth()->user()->username }})</button>
            </form>
        </nav>
    </header>

    <main class="mx-auto max-w-6xl px-4 py-6">
        @if (session('status'))
            <div class="mb-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm text-emerald-900" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-4 rounded-md border border-red-200 bg-red-50 px-4 py-2.5 text-sm text-red-900" role="alert">
                @if ($errors->count() === 1)
                    {{ $errors->first() }}
                @else
                    <p class="font-medium">Ada yang perlu diperbaiki:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $pesan)
                            <li>{{ $pesan }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        {{ $slot }}
    </main>
</div>
</body>
</html>
