"""Pembuat suara untuk jawaban perangkat Rola 9 Part.

Server di Vercel tidak memanggil layanan TTS saat runtime. Semua potongan suara
dibuat sekali di laptop dengan edge-tts lalu diubah ke WAV 16 kHz mono 16-bit.

Pemakaian:
  python tools/suara/tts.py potongan            -> isi resources/audio/
  python tools/suara/tts.py batch < daftar.json -> [{"teks": "...", "file": "..."}]

Butuh: pip install edge-tts imageio-ffmpeg
"""

import asyncio
import json
import subprocess
import sys
import tempfile
from pathlib import Path

import edge_tts
import imageio_ffmpeg

SUARA = "id-ID-GadisNeural"
FFMPEG = imageio_ffmpeg.get_ffmpeg_exe()
FOLDER_AUDIO = Path(__file__).resolve().parents[2] / "resources" / "audio"

SATUAN_ANGKA = ["nol", "satu", "dua", "tiga", "empat", "lima", "enam", "tujuh", "delapan", "sembilan"]

# Kunci satuan harus sama dengan isi kolom barang.satuan (huruf kecil).
SATUAN = {
    "pcs": "pis",
    "set": "set",
    "pasang": "pasang",
    "buah": "buah",
    "unit": "unit",
    "lembar": "lembar",
    "liter": "liter",
    "meter": "meter",
    "botol": "botol",
    "roll": "rol",
    "dus": "dus",
    "kotak": "kotak",
    "lusin": "lusin",
}

# Kunci frasa dipakai di App\Services\Suara\PenyusunJawaban.
FRASA = {
    "siap": "Ya, mau cek stok apa?",
    "stoknya": "stoknya",
    "stok_habis": "stoknya habis.",
    "menipis": "Stok sudah menipis.",
    "ada_mirip": "Ada beberapa barang yang mirip.",
    "atau": "atau",
    "sebut_lengkap": "Coba sebut lebih lengkap.",
    "tidak_ditemukan": "Maaf, barangnya tidak ditemukan. Coba sebut nama lain.",
    "gagal_stt": "Maaf, suaranya kurang jelas. Coba ulangi.",
    "gangguan": "Maaf, server sedang gangguan. Coba lagi sebentar.",
    "ratus": "ratus",
    "seratus": "seratus",
    "ribu": "ribu",
    "seribu": "seribu",
}


def angka_ke_kata(n: int) -> str:
    if n < 10:
        return SATUAN_ANGKA[n]
    if n == 10:
        return "sepuluh"
    if n == 11:
        return "sebelas"
    if n < 20:
        return f"{SATUAN_ANGKA[n - 10]} belas"
    puluh, sisa = divmod(n, 10)
    kata = f"{SATUAN_ANGKA[puluh]} puluh"
    return f"{kata} {SATUAN_ANGKA[sisa]}" if sisa else kata


async def buat(teks: str, tujuan: Path) -> None:
    with tempfile.TemporaryDirectory() as tmp:
        mp3 = Path(tmp) / "suara.mp3"
        await edge_tts.Communicate(teks, SUARA).save(str(mp3))
        # Potong hening di awal dan akhir supaya potongan bisa disambung rapat.
        hening = "silenceremove=start_periods=1:start_threshold=-45dB"
        subprocess.run(
            [
                FFMPEG, "-y", "-loglevel", "error", "-i", str(mp3),
                "-af", f"{hening},areverse,{hening},areverse",
                "-ar", "16000", "-ac", "1", "-c:a", "pcm_s16le",
                "-map_metadata", "-1", "-fflags", "+bitexact", "-flags:a", "+bitexact",
                str(tujuan),
            ],
            check=True,
        )


async def potongan() -> None:
    FOLDER_AUDIO.mkdir(parents=True, exist_ok=True)
    daftar = {f"angka_{n}": angka_ke_kata(n) for n in range(100)}
    daftar |= {f"satuan_{k}": v for k, v in SATUAN.items()}
    daftar |= {f"frasa_{k}": v for k, v in FRASA.items()}
    for nama, teks in daftar.items():
        await buat(teks, FOLDER_AUDIO / f"{nama}.wav")
        print(nama, flush=True)


async def batch() -> None:
    for item in json.load(sys.stdin):
        await buat(item["teks"], Path(item["file"]))
        print(item["file"], flush=True)


if __name__ == "__main__":
    perintah = sys.argv[1] if len(sys.argv) > 1 else ""
    if perintah == "potongan":
        asyncio.run(potongan())
    elif perintah == "batch":
        asyncio.run(batch())
    else:
        sys.exit(__doc__)
