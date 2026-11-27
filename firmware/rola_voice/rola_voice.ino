/*
  Rola 9 Part - perangkat tanya stok lewat suara.

  Cara pakai: tekan dan tahan tombol, sebut nama barang ("stok kampas rem afrika"),
  lepas. Perangkat mengirim rekaman ke server, lalu memutar jawabannya.

  Board : ESP32 DevKit (ESP32 klasik, pin P25/P26/P34 dst.)
  Arduino core : esp32 by Espressif 2.x atau 3.x (Tools > Board > ESP32 Dev Module)
  Pustaka tambahan : tidak ada.

  Rangkaian:
    INMP441    VDD -> 3V3, GND & L/R -> GND, WS -> P25, SCK -> P26, SD -> P34
    MAX98357A  VIN -> 5V, GND -> GND, BCLK -> P27, LRC -> P14, DIN -> P22
    Tombol     P32 <-> GND (pakai pull-up internal)
    LED        P33 -> 220 ohm -> kaki panjang LED, kaki pendek -> GND

  LED:
    kedip pelan  = sedang menyambung WiFi
    menyala      = merekam
    kedip cepat  = menunggu jawaban server
    mati         = siap ditanya
    kedip 5x     = gagal (WiFi/server), disertai bunyi rendah
*/

#include <WiFi.h>
#include <WiFiClientSecure.h>
#include <HTTPClient.h>
#include <Ticker.h>
#include <driver/i2s.h>

#include "config.h"

// ---------- Pin ----------
#define PIN_MIC_WS 25
#define PIN_MIC_SCK 26
#define PIN_MIC_SD 34
#define PIN_SPK_BCLK 27
#define PIN_SPK_LRC 14
#define PIN_SPK_DIN 22
#define PIN_TOMBOL 32
#define PIN_LED 33

// ---------- Audio ----------
#define SAMPLE_RATE 16000
// Server menerima sampai 5 detik; 4 detik aman untuk RAM ESP32 klasik.
#define MAKS_DETIK 4
#define MIN_MS 300             // tekan lebih singkat dari ini dianggap tidak sengaja
#define POTONGAN_BYTE 16000    // 0,5 detik per potongan memori
#define MAKS_POTONGAN (MAKS_DETIK * SAMPLE_RATE * 2 / POTONGAN_BYTE)
#define PENGUAT_MIC 4          // naikkan kalau terlalu pelan, turunkan kalau pecah
#define VOLUME 0.7f            // 0.0 - 1.0

// -1 = deteksi otomatis slot mic saat menyala.
// Isi 0 (kiri) atau 1 (kanan) kalau deteksi keliru.
#define SLOT_MIC -1

#define I2S_MIC I2S_NUM_0
#define I2S_SPK I2S_NUM_1

Ticker kedip;
int slotMic = 0;

// ---------- LED ----------
void ledMati() { kedip.detach(); digitalWrite(PIN_LED, LOW); }
void ledNyala() { kedip.detach(); digitalWrite(PIN_LED, HIGH); }
void ledKedip(float detik) {
  kedip.attach(detik, [] { digitalWrite(PIN_LED, !digitalRead(PIN_LED)); });
}
void ledGagal() {
  kedip.detach();
  for (int i = 0; i < 5; i++) {
    digitalWrite(PIN_LED, HIGH); delay(80);
    digitalWrite(PIN_LED, LOW); delay(80);
  }
}

// ---------- I2S ----------
void pasangMic() {
  i2s_config_t c = {};
  c.mode = (i2s_mode_t)(I2S_MODE_MASTER | I2S_MODE_RX);
  c.sample_rate = SAMPLE_RATE;
  c.bits_per_sample = I2S_BITS_PER_SAMPLE_32BIT;
  c.channel_format = I2S_CHANNEL_FMT_RIGHT_LEFT;  // baca dua slot, pilih yang berisi suara
  c.communication_format = I2S_COMM_FORMAT_STAND_I2S;
  c.intr_alloc_flags = ESP_INTR_FLAG_LEVEL1;
  c.dma_buf_count = 8;
  c.dma_buf_len = 256;

  i2s_pin_config_t p = {};
  p.mck_io_num = I2S_PIN_NO_CHANGE;
  p.bck_io_num = PIN_MIC_SCK;
  p.ws_io_num = PIN_MIC_WS;
  p.data_out_num = I2S_PIN_NO_CHANGE;
  p.data_in_num = PIN_MIC_SD;

  i2s_driver_install(I2S_MIC, &c, 0, NULL);
  i2s_set_pin(I2S_MIC, &p);
}

void pasangSpeaker() {
  i2s_config_t c = {};
  c.mode = (i2s_mode_t)(I2S_MODE_MASTER | I2S_MODE_TX);
  c.sample_rate = SAMPLE_RATE;
  c.bits_per_sample = I2S_BITS_PER_SAMPLE_16BIT;
  c.channel_format = I2S_CHANNEL_FMT_RIGHT_LEFT;  // sampel mono dikirim ke dua slot
  c.communication_format = I2S_COMM_FORMAT_STAND_I2S;
  c.intr_alloc_flags = ESP_INTR_FLAG_LEVEL1;
  c.dma_buf_count = 8;
  c.dma_buf_len = 256;
  c.tx_desc_auto_clear = true;  // tanpa ini, sisa suara terakhir berulang-ulang

  i2s_pin_config_t p = {};
  p.mck_io_num = I2S_PIN_NO_CHANGE;
  p.bck_io_num = PIN_SPK_BCLK;
  p.ws_io_num = PIN_SPK_LRC;
  p.data_out_num = PIN_SPK_DIN;
  p.data_in_num = I2S_PIN_NO_CHANGE;

  i2s_driver_install(I2S_SPK, &c, 0, NULL);
  i2s_set_pin(I2S_SPK, &p);
  i2s_zero_dma_buffer(I2S_SPK);
}

// Buang data lama di DMA supaya rekaman dimulai dari saat tombol ditekan.
void kurasMic() {
  int32_t buang[256];
  size_t n;
  do {
    i2s_read(I2S_MIC, buang, sizeof(buang), &n, 0);
  } while (n > 0);
}

// INMP441 dengan L/R ke GND bicara di slot kiri, tapi urutan slot di driver ESP32 klasik
// berbeda-beda antar versi. Slot yang berisi suara selalu lebih "ramai" dari slot kosong.
void deteksiSlotMic() {
  if (SLOT_MIC >= 0) { slotMic = SLOT_MIC; return; }
  int32_t bingkai[512];
  int64_t ramai[2] = {0, 0};
  for (int ulang = 0; ulang < 16; ulang++) {
    size_t n;
    i2s_read(I2S_MIC, bingkai, sizeof(bingkai), &n, portMAX_DELAY);
    for (size_t i = 2; i + 1 < n / 4; i += 2) {
      ramai[0] += abs((bingkai[i] >> 14) - (bingkai[i - 2] >> 14));
      ramai[1] += abs((bingkai[i + 1] >> 14) - (bingkai[i - 1] >> 14));
    }
  }
  slotMic = ramai[1] > ramai[0] ? 1 : 0;
  Serial.printf("Mic di slot %s (kiri=%lld kanan=%lld)\n",
                slotMic ? "kanan" : "kiri", ramai[0], ramai[1]);
}

void bunyi(int frek, int ms) {
  int16_t buf[2 * 128];
  int total = SAMPLE_RATE * ms / 1000;
  for (int i = 0; i < total; i += 128) {
    for (int j = 0; j < 128; j++) {
      int16_t s = (int16_t)(sinf(2 * PI * frek * (i + j) / SAMPLE_RATE) * 6000 * VOLUME);
      buf[2 * j] = buf[2 * j + 1] = s;
    }
    size_t n;
    i2s_write(I2S_SPK, buf, sizeof(buf), &n, portMAX_DELAY);
  }
  i2s_zero_dma_buffer(I2S_SPK);
}

// ---------- Rekaman ----------
// WAV dipecah per 0,5 detik supaya tidak butuh satu blok RAM besar.
class Rekaman : public Stream {
 public:
  uint8_t header[44];
  uint8_t *potongan[MAKS_POTONGAN] = {};
  size_t panjang = 0;  // byte PCM
  size_t posisi = 0;   // posisi baca saat upload, termasuk header

  void kosongkan() {
    for (auto &p : potongan) { free(p); p = nullptr; }
    panjang = posisi = 0;
  }

  bool tambah(int16_t s) {
    size_t idx = panjang / POTONGAN_BYTE;
    if (idx >= MAKS_POTONGAN) return false;
    if (!potongan[idx]) {
      potongan[idx] = (uint8_t *)malloc(POTONGAN_BYTE);
      if (!potongan[idx]) return false;  // RAM habis: berhenti merekam, kirim yang sudah ada
    }
    memcpy(potongan[idx] + panjang % POTONGAN_BYTE, &s, 2);
    panjang += 2;
    return true;
  }

  void tutup() {
    auto tulis32 = [&](int at, uint32_t v) { memcpy(header + at, &v, 4); };
    auto tulis16 = [&](int at, uint16_t v) { memcpy(header + at, &v, 2); };
    memcpy(header, "RIFF", 4); tulis32(4, 36 + panjang);
    memcpy(header + 8, "WAVEfmt ", 8); tulis32(16, 16);
    tulis16(20, 1); tulis16(22, 1); tulis32(24, SAMPLE_RATE); tulis32(28, SAMPLE_RATE * 2);
    tulis16(32, 2); tulis16(34, 16);
    memcpy(header + 36, "data", 4); tulis32(40, panjang);
    posisi = 0;
  }

  size_t ukuran() { return 44 + panjang; }

  int available() override { return ukuran() - posisi; }
  int peek() override { return available() ? byteKe(posisi) : -1; }
  int read() override { return available() ? byteKe(posisi++) : -1; }
  size_t readBytes(char *buf, size_t n) override {
    size_t i = 0;
    while (i < n && available()) buf[i++] = byteKe(posisi++);
    return i;
  }
  size_t write(uint8_t) override { return 0; }

 private:
  uint8_t byteKe(size_t i) {
    if (i < 44) return header[i];
    i -= 44;
    return potongan[i / POTONGAN_BYTE][i % POTONGAN_BYTE];
  }
};

Rekaman rekaman;

// ---------- Pemutar: jawaban server langsung dialirkan ke speaker tanpa ditampung ----------
class Pemutar : public Stream {
 public:
  size_t dilewati = 0;
  int sisaByte = -1;

  void mulai() { dilewati = 0; sisaByte = -1; }

  size_t write(const uint8_t *data, size_t n) override {
    size_t i = 0;
    // Header WAV dari server selalu 44 byte (lihat PenyusunJawaban::header).
    while (i < n && dilewati < 44) { i++; dilewati++; }

    int16_t keluar[2 * 128];
    int jumlah = 0;
    while (i < n) {
      int16_t s;
      if (sisaByte >= 0) {
        s = (int16_t)(sisaByte | (data[i++] << 8));
        sisaByte = -1;
      } else if (i + 1 < n) {
        s = (int16_t)(data[i] | (data[i + 1] << 8));
        i += 2;
      } else {
        sisaByte = data[i++];
        break;
      }
      s = (int16_t)(s * VOLUME);
      keluar[2 * jumlah] = keluar[2 * jumlah + 1] = s;
      if (++jumlah == 128) { kirim(keluar, jumlah); jumlah = 0; }
    }
    if (jumlah) kirim(keluar, jumlah);
    return n;
  }
  size_t write(uint8_t b) override { return write(&b, 1); }
  int available() override { return 0; }
  int read() override { return -1; }
  int peek() override { return -1; }

 private:
  void kirim(int16_t *buf, int jumlah) {
    size_t n;
    i2s_write(I2S_SPK, buf, jumlah * 4, &n, portMAX_DELAY);
  }
};

Pemutar pemutar;
WiFiClientSecure tls;

// ---------- Alur ----------
void sambungWifi() {
  if (WiFi.status() == WL_CONNECTED) return;
  ledKedip(0.5);
  Serial.printf("Menyambung ke WiFi %s", WIFI_SSID);
  WiFi.mode(WIFI_STA);
  WiFi.begin(WIFI_SSID, WIFI_PASS);
  while (WiFi.status() != WL_CONNECTED) { delay(300); Serial.print('.'); }
  Serial.printf("\nWiFi tersambung, IP %s\n", WiFi.localIP().toString().c_str());
  ledMati();
}

void rekam() {
  rekaman.kosongkan();
  ledNyala();
  bunyi(1200, 60);
  kurasMic();

  int32_t bingkai[2 * 256];
  float sebelum = 0, tersaring = 0;  // penyaring DC sederhana
  unsigned long mulai = millis();
  bool lanjut = true;

  while (lanjut && digitalRead(PIN_TOMBOL) == LOW && millis() - mulai < MAKS_DETIK * 1000UL) {
    size_t n;
    i2s_read(I2S_MIC, bingkai, sizeof(bingkai), &n, portMAX_DELAY);
    for (size_t i = slotMic; i < n / 4 && lanjut; i += 2) {
      // Data 24-bit ada di bit atas kata 32-bit; ambil 16 bit teratas.
      float x = (float)(bingkai[i] >> 16);
      tersaring = x - sebelum + 0.995f * tersaring;
      sebelum = x;
      float v = tersaring * PENGUAT_MIC;
      v = v > 32767 ? 32767 : (v < -32768 ? -32768 : v);
      lanjut = rekaman.tambah((int16_t)v);
    }
  }
  rekaman.tutup();
  Serial.printf("Rekaman %lu ms, %u byte, RAM bebas %u\n",
                millis() - mulai, rekaman.ukuran(), ESP.getFreeHeap());
}

void kirimDanPutar() {
  ledKedip(0.12);
  HTTPClient http;
  String url = String(SERVER_URL) + (MODE_ECHO ? "/api/voice/echo" : "/api/voice/query");
  http.begin(tls, url);
  http.setConnectTimeout(10000);
  http.setTimeout(20000);  // jaga-jaga cold start Vercel
  http.addHeader("Content-Type", "audio/wav");
  http.addHeader("X-Device-Key", DEVICE_KEY);
  const char *kunci[] = {"X-Hasil", "X-Stok", "X-Transkrip", "X-Durasi-Ms"};
  http.collectHeaders(kunci, 4);

  unsigned long mulai = millis();
  int kode = http.sendRequest("POST", &rekaman, rekaman.ukuran());
  rekaman.kosongkan();  // kembalikan RAM sebelum memutar jawaban

  if (kode != 200) {
    String alasan = kode < 0 ? http.errorToString(kode) : http.getString();
    Serial.printf("Server gagal: %d %s\n", kode, alasan.c_str());
    http.end();
    ledGagal();
    bunyi(300, 150); delay(80); bunyi(300, 150);
    return;
  }

  Serial.printf("Jawaban %lu ms | hasil=%s stok=%s server=%s ms | \"%s\"\n", millis() - mulai,
                http.header("X-Hasil").c_str(), http.header("X-Stok").c_str(),
                http.header("X-Durasi-Ms").c_str(), http.header("X-Transkrip").c_str());

  ledNyala();
  pemutar.mulai();
  http.writeToStream(&pemutar);
  http.end();
  i2s_zero_dma_buffer(I2S_SPK);
  ledMati();
}

void setup() {
  Serial.begin(115200);
  pinMode(PIN_TOMBOL, INPUT_PULLUP);
  pinMode(PIN_LED, OUTPUT);
  ledMati();

  pasangMic();
  pasangSpeaker();
  deteksiSlotMic();

  // Sertifikat tidak diperiksa: cukup untuk purwarupa. Untuk produksi, pasang root CA Vercel.
  tls.setInsecure();

  sambungWifi();
  bunyi(880, 80); delay(60); bunyi(1320, 80);
  Serial.println(MODE_ECHO ? "Siap (mode echo). Tahan tombol lalu bicara."
                           : "Siap. Tahan tombol lalu sebut nama barang.");
}

void loop() {
  sambungWifi();

  if (digitalRead(PIN_TOMBOL) == LOW) {
    delay(20);  // redam pantulan tombol
    if (digitalRead(PIN_TOMBOL) != LOW) return;

    unsigned long mulai = millis();
    rekam();
    if (millis() - mulai < MIN_MS) {
      rekaman.kosongkan();
      ledMati();
      return;
    }
    kirimDanPutar();

    while (digitalRead(PIN_TOMBOL) == LOW) delay(10);  // tunggu tombol dilepas
  }
  delay(10);
}
