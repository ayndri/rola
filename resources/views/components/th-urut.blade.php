@props(['kolom', 'label', 'bawaan' => null, 'arahBawaan' => 'asc', 'kanan' => false])
@php
    $aktifKolom = request('urut', $bawaan);
    $aktif = $aktifKolom === $kolom;
    $arah = $aktif ? request('arah', $kolom === $bawaan ? $arahBawaan : 'asc') : null;
    // Klik kolom aktif membalik arah; kolom lain mulai dari naik (A-Z, kecil ke besar).
    $arahBaru = $aktif && $arah === 'asc' ? 'desc' : 'asc';
    $url = request()->fullUrlWithQuery(['urut' => $kolom, 'arah' => $arahBaru, 'page' => null]);
@endphp
<th {{ $attributes->class(['text-right' => $kanan]) }} @if ($aktif) aria-sort="{{ $arah === 'asc' ? 'ascending' : 'descending' }}" @endif>
    <a href="{{ $url }}" @class([
        'inline-flex items-center gap-1 hover:text-arang',
        'flex-row-reverse' => $kanan,
        'text-arang' => $aktif,
    ]) title="Urutkan menurut {{ strtolower($label) }}">
        <span>{{ $label }}</span>
        <svg class="size-3 shrink-0 {{ $aktif ? '' : 'opacity-30' }}" viewBox="0 0 12 12" fill="currentColor" aria-hidden="true">
            @if (! $aktif)
                <path d="M6 1 9 5H3zM6 11 3 7h6z"/>
            @elseif ($arah === 'asc')
                <path d="M6 2 10 8H2z"/>
            @else
                <path d="M6 10 2 4h8z"/>
            @endif
        </svg>
    </a>
</th>
