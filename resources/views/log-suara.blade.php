@php
    $labelHasil = ['ditemukan' => 'Ditemukan', 'ambigu' => 'Ambigu', 'tidak_ditemukan' => 'Tidak ditemukan', 'gagal_stt' => 'Suara tidak terbaca'];
@endphp
<x-layouts.app judul="Log suara">
    <h1 class="judul text-3xl">Log suara</h1>
    <p class="mt-1 max-w-2xl text-sm text-stone-600">Setiap pertanyaan ke perangkat. Transkrip yang gagal dicocokkan bisa jadi sebutan baru di halaman barang.</p>

    @if ($ringkas->total > 0)
        <dl class="mt-4 flex flex-wrap gap-x-8 gap-y-2 text-sm">
            <div><dt class="inline text-stone-500">30 hari terakhir:</dt> <dd class="angka inline font-semibold">{{ angka($ringkas->total) }} pertanyaan</dd></div>
            <div><dt class="inline text-stone-500">Barang ditemukan:</dt> <dd class="angka inline font-semibold">{{ round($ringkas->ditemukan / $ringkas->total * 100) }}%</dd></div>
            <div><dt class="inline text-stone-500">Rata-rata waktu server:</dt> <dd class="angka inline font-semibold">{{ angka((int) $ringkas->rata_ms) }} ms</dd></div>
            <div><dt class="inline text-stone-500">95% selesai dalam:</dt> <dd class="angka inline font-semibold">{{ angka((int) $ringkas->p95_ms) }} ms</dd></div>
            <div><dt class="inline text-stone-500">Lewat 3 detik:</dt> <dd class="angka inline font-semibold {{ $ringkas->lewat_3_detik ? 'text-kuning-700' : '' }}">{{ angka($ringkas->lewat_3_detik) }}</dd></div>
        </dl>
    @endif

    <form method="GET" class="mt-4 flex items-end gap-3">
        @foreach (request()->only(['urut', 'arah']) as $k => $v)<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endforeach
        <div>
            <label for="hasil" class="label">Hasil</label>
            <select id="hasil" name="hasil" class="input" onchange="this.form.submit()">
                <option value="">Semua</option>
                @foreach ($labelHasil as $nilai => $label)
                    <option value="{{ $nilai }}" @selected(request('hasil') === $nilai)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <noscript><button class="btn-biasa">Terapkan</button></noscript>
    </form>

    <div class="panel mt-4 overflow-x-auto">
        <table class="tabel">
            <thead>
                <tr>
                    <x-th-urut kolom="waktu" label="Waktu" bawaan="waktu" arah-bawaan="desc" />
                    <th>Transkrip</th>
                    <x-th-urut kolom="hasil" label="Hasil" bawaan="waktu" arah-bawaan="desc" />
                    <th class="text-right">Stok dijawab</th>
                    <x-th-urut kolom="durasi" label="STT / total" bawaan="waktu" arah-bawaan="desc" kanan />
                    <th>Perangkat</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($log as $l)
                    <tr>
                        <td class="whitespace-nowrap text-stone-600">{{ $l->created_at->translatedFormat('d M, H:i:s') }}</td>
                        <td>{!! $l->transkrip ? '"'.e($l->transkrip).'"' : '<span class="text-stone-400">-</span>' !!}</td>
                        <td>
                            <span @class(['font-medium', 'text-kuning-700' => $l->hasil !== 'ditemukan'])>{{ $labelHasil[$l->hasil] }}</span>
                            @if ($l->barang)
                                <a href="{{ route('barang.show', $l->barang_id) }}" class="block text-xs text-stone-500 hover:underline">{{ $l->barang->nama }}</a>
                            @endif
                        </td>
                        <td class="angka text-right">{{ angka($l->stok_dijawab) }}</td>
                        <td class="angka whitespace-nowrap text-right {{ $l->durasi_total_ms > 3000 ? 'text-kuning-700' : '' }}">{{ angka($l->durasi_stt_ms) }} / {{ angka($l->durasi_total_ms) }} ms</td>
                        <td class="text-stone-600">{{ $l->perangkat->nama }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="py-8 text-center text-stone-500">
                            {{ request('hasil') ? 'Tidak ada pertanyaan dengan hasil ini.' : 'Belum ada pertanyaan suara. Log muncul setelah perangkat pertama kali dipakai.' }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4">{{ $log->links() }}</div>
</x-layouts.app>
