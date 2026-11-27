@php
    $labelHasil = ['ditemukan' => 'Ditemukan', 'ambigu' => 'Ambigu', 'tidak_ditemukan' => 'Tidak ditemukan', 'gagal_stt' => 'Suara tidak terbaca', 'gangguan' => 'Server gangguan'];
@endphp
<x-layouts.app judul="Uji suara">
    <h1 class="judul text-3xl">Uji suara</h1>
    <p class="mt-1 max-w-2xl text-sm text-stone-600">
        Coba pertanyaan stok tanpa ESP32. Jalurnya sama persis dengan perangkat: suara diubah jadi teks, dicocokkan ke barang, lalu dijawab dengan suara.
        Hasilnya ikut masuk <a href="{{ route('log-suara') }}" class="underline">log suara</a> atas nama "{{ \App\Http\Controllers\UjiSuaraController::NAMA_PERANGKAT }}".
    </p>

    <div class="mt-6 grid gap-6 md:grid-cols-2" x-data="ujiSuara(@js(route('uji-suara.store')), @js($labelHasil))">
        <div class="space-y-4">
            <div class="panel p-5">
                <h2 class="font-semibold">Tekan dan tahan, lalu bicara</h2>
                <p class="mt-1 text-sm text-stone-600">Contoh: "stok kampas rem afrika berapa", "selahan masih ada?". Maksimal 5 detik.</p>
                <button type="button" class="btn-utama mt-4 w-full select-none py-4 text-base"
                    @pointerdown.prevent="mulai()" @pointerup="selesai()" @pointerleave="rekam && selesai()"
                    @keydown.space.prevent="!rekam && mulai()" @keyup.space.prevent="selesai()"
                    :disabled="sibuk" :class="rekam && 'ring-4 ring-kuning-300'">
                    <span x-text="rekam ? 'Merekam... lepas untuk kirim' : (sibuk ? 'Memproses...' : 'Tahan untuk bicara')">Tahan untuk bicara</span>
                </button>
                <p class="mt-2 text-xs text-stone-500" x-show="galatMic" x-text="galatMic" x-cloak></p>
            </div>

            <form class="panel p-5" @submit.prevent="kirimTeks()">
                <label for="teks" class="font-semibold">Atau ketik pertanyaannya</label>
                <p class="mt-1 text-sm text-stone-600">Melewati pengenalan suara. Berguna untuk menguji sebutan barang.</p>
                <div class="mt-3 flex gap-2">
                    <input id="teks" x-model="teks" class="input flex-1" maxlength="200" placeholder="stok master rem brembo">
                    <button class="btn-biasa" :disabled="sibuk || !teks.trim()">Tanya</button>
                </div>
            </form>
        </div>

        <div class="panel p-5" aria-live="polite">
            <h2 class="font-semibold">Jawaban</h2>
            <template x-if="!jawaban && !galat">
                <p class="mt-3 text-sm text-stone-500">Belum ada pertanyaan.</p>
            </template>
            <p class="mt-3 text-sm text-kuning-700" x-show="galat" x-text="galat" x-cloak></p>
            <template x-if="jawaban">
                <dl class="mt-3 space-y-3 text-sm">
                    <div>
                        <dt class="text-stone-500">Terdengar sebagai</dt>
                        <dd class="font-medium" x-text="jawaban.transkrip ? '&quot;' + jawaban.transkrip + '&quot;' : '-'"></dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Hasil</dt>
                        <dd>
                            <span class="font-medium" :class="jawaban.hasil !== 'ditemukan' && 'text-kuning-700'" x-text="label[jawaban.hasil]"></span>
                            <template x-if="jawaban.barang">
                                <span class="text-stone-600" x-text="'· ' + jawaban.barang.nama + ' (' + jawaban.barang.kode + '), stok ' + jawaban.barang.stok + ' ' + jawaban.barang.satuan"></span>
                            </template>
                            <template x-if="jawaban.kandidat.length > 1">
                                <span class="text-stone-600" x-text="'· mirip: ' + jawaban.kandidat.join(', ')"></span>
                            </template>
                        </dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Perangkat akan bilang</dt>
                        <dd class="font-medium" x-text="jawaban.kalimat"></dd>
                    </div>
                    <div>
                        <dt class="text-stone-500">Waktu server</dt>
                        <dd class="angka" x-text="(jawaban.durasi_stt_ms !== null ? 'STT ' + jawaban.durasi_stt_ms + ' ms, ' : '') + 'total ' + jawaban.durasi_total_ms + ' ms'"></dd>
                    </div>
                    <audio controls class="mt-2 w-full" :src="jawaban.audio" x-ref="pemutar"></audio>
                </dl>
            </template>
        </div>
    </div>

    <script>
        function ujiSuara(url, label) {
            return {
                label, teks: '', rekam: false, sibuk: false, jawaban: null, galat: '', galatMic: '',
                perekam: null, potongan: [], batas: null,

                async mulai() {
                    if (this.sibuk || this.rekam) return;
                    this.galatMic = '';
                    try {
                        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                        this.potongan = [];
                        this.perekam = new MediaRecorder(stream);
                        this.perekam.ondataavailable = (e) => this.potongan.push(e.data);
                        this.perekam.onstop = () => {
                            stream.getTracks().forEach((t) => t.stop());
                            this.kirimRekaman();
                        };
                        this.perekam.start();
                        this.rekam = true;
                        this.batas = setTimeout(() => this.selesai(), 5000);
                    } catch (e) {
                        this.galatMic = 'Mikrofon tidak bisa dipakai. Izinkan akses mikrofon di browser, atau ketik pertanyaannya.';
                    }
                },

                selesai() {
                    if (!this.rekam) return;
                    clearTimeout(this.batas);
                    this.rekam = false;
                    this.perekam.stop();
                },

                kirimRekaman() {
                    const tipe = this.perekam.mimeType || 'audio/webm';
                    const ekstensi = tipe.includes('mp4') ? 'mp4' : (tipe.includes('ogg') ? 'ogg' : 'webm');
                    const data = new FormData();
                    data.append('audio', new Blob(this.potongan, { type: tipe }), 'suara.' + ekstensi);
                    this.kirim(data);
                },

                kirimTeks() {
                    const data = new FormData();
                    data.append('teks', this.teks);
                    this.kirim(data);
                },

                async kirim(data) {
                    this.sibuk = true;
                    this.galat = '';
                    try {
                        const r = await fetch(url, {
                            method: 'POST',
                            body: data,
                            headers: { 'X-CSRF-TOKEN': @js(csrf_token()), 'Accept': 'application/json' },
                        });
                        if (!r.ok) throw new Error(r.status === 429 ? 'Terlalu banyak percobaan, tunggu satu menit.' : 'Server menolak (HTTP ' + r.status + ').');
                        this.jawaban = await r.json();
                        this.$nextTick(() => this.$refs.pemutar?.play().catch(() => {}));
                    } catch (e) {
                        this.galat = e.message;
                    } finally {
                        this.sibuk = false;
                    }
                },
            };
        }
    </script>
</x-layouts.app>
