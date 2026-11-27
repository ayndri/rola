<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\BarangAlias;
use App\Models\Kategori;
use App\Models\Merek;
use App\Models\Supplier;
use App\Models\User;
use App\Services\StokService;
use Illuminate\Database\Seeder;

/**
 * 35 barang dari daftar toko, dengan harga, stok, dan "cocok untuk" yang masih dummy.
 * Jalankan: php artisan db:seed --class=ContohDataSeeder
 */
class ContohDataSeeder extends Seeder
{
    public function run(StokService $stok): void
    {
        $pemilik = User::where('role', 'pemilik')->firstOrFail();

        Supplier::firstOrCreate(['nama' => 'Supplier contoh'], ['telepon' => null]);

        // [nama, kategori, merek, cocok untuk, satuan, harga, minimum, stok awal, sebutan tambahan]
        $data = [
            ['Stir Palang CB150R', 'Kaki-kaki', null, 'CB150R', 'pcs', 185000, 2, 6, ['stang palang cb150r', 'setang palang']],
            ['Kupingan Lampu Tralis W9 Walisongo', 'Lampu', 'Walisongo', 'CB, GL, motor klasik', 'pasang', 95000, 2, 8, ['kuping lampu w9', 'kupingan lampu tralis']],
            ['Piringan W9 Walisongo', 'Body', 'Walisongo', null, 'pcs', 65000, 3, 2, ['piringan w9']],
            ['Underbone Ninja RR/R CNC DKT', 'Body', 'DKT', 'Ninja RR, Ninja R', 'pcs', 275000, 2, 5, ['underbone ninja', 'ub ninja']],
            ['Holder Saklar Kiri GSX 1000 Ride It', 'Aksesoris', 'Ride It', null, 'pcs', 120000, 2, 7, ['holder kiri gsx', 'saklar kiri gsx']],
            ['Dudukan Shock Arm Kaze W175 Standar', 'Kaki-kaki', null, 'Kaze, W175', 'pasang', 85000, 3, 2, ['dudukan skok arm kaze', 'dudukan shock w175']],
            ['Slebor Depan RXS GL100', 'Body', null, 'GL100, RX-S', 'pcs', 110000, 2, 4, ['slebor rxs', 'spakbor depan gl100']],
            ['Lampu Biled RGB 5,7 Inch Sports Day Gen 3', 'Lampu', 'Sports Day', null, 'pcs', 450000, 1, 3, ['biled rgb', 'lampu biled lima koma tujuh inch']],
            ['Spion Oval Kaca Putih Biru Sports Day', 'Aksesoris', 'Sports Day', null, 'pasang', 135000, 2, 9, ['spion oval', 'spion sports day']],
            ['Jok GL100 Mojokertoan MBTech', 'Body', 'MBTech', 'GL100', 'pcs', 350000, 2, 1, ['jok gl100', 'jok mojokertoan']],
            ['As Jagang Tengah', 'Kaki-kaki', null, null, 'pcs', 45000, 3, 10, ['as standar tengah', 'as jagang']],
            ['Daymaker 7 Inch 19 LED', 'Lampu', null, null, 'pcs', 285000, 1, 0, ['daymaker tujuh inch', 'daymaker']],
            ['Kick Starter PNP CB GL MP Tiger', 'Mesin', null, 'CB, GL, Megapro, Tiger', 'pcs', 95000, 2, 6, ['kick starter', 'kickstater', 'selahan']],
            ['Kaliper Formula Traction 4 Piston', 'Rem', null, null, 'pcs', 650000, 1, 1, ['kaliper formula', 'kaliper empat piston']],
            ['Pangkon Aki PNP CB GL MP Tiger', 'Body', null, 'CB, GL, Megapro, Tiger', 'pcs', 75000, 2, 5, ['pangkon aki']],
            ['Buntutan GL100 Cepek', 'Body', null, 'GL100', 'pcs', 160000, 2, 4, ['buntutan gl100', 'buntut cepek']],
            ['Slebor Depan Satria FU Potongan W9', 'Body', 'Walisongo', null, 'pcs', 90000, 2, 3, ['slebor satria fu', 'slebor potongan w9']],
            ['Stoplamp CB Monkey', 'Lampu', null, null, 'pcs', 70000, 2, 8, ['lampu belakang cb monkey', 'stoplamp monkey']],
            ['Breket Pangkon Kaliper Nissin Monoblok 4 Piston', 'Rem', 'Nissin', 'kaliper Nissin monoblok', 'pcs', 145000, 2, 0, ['breket kaliper nissin', 'pangkon kaliper monoblok']],
            ['Bosh Tromol CB GL MP Tiger', 'Kaki-kaki', null, 'CB, GL, Megapro, Tiger', 'set', 35000, 3, 12, ['boshing tromol', 'bosh tromol']],
            ['Swing Arm Supit Shijiro Coak P50', 'Kaki-kaki', 'Shijiro', null, 'pcs', 1250000, 1, 1, ['swing arm supit', 'swing arm shijiro']],
            ['Box Aki GL Pro Max', 'Body', null, 'GL Pro, GL Max', 'pcs', 85000, 2, 5, ['box aki gl pro', 'tempat aki gl']],
            ['Emblem Tangki CB125 Sultan Part', 'Aksesoris', 'Sultan Part', 'CB125', 'pasang', 60000, 2, 6, ['emblem tangki cb', 'emblem cb125']],
            ['Master Rem Brembo Copy RCB Oval', 'Rem', null, null, 'pcs', 225000, 2, 4, ['master rem brembo', 'master rem rcb']],
            ['Master Rem Yamaha R25', 'Rem', null, 'R25', 'pcs', 380000, 2, 2, ['master rem r25', 'master rem r dua lima']],
            ['Jari-jari Velg Stainless TAD Racing', 'Kaki-kaki', 'TAD Racing', 'ring 17', 'set', 165000, 2, 5, ['jari jari stainless', 'ari jari', 'ruji']],
            ['Batok Jute Set', 'Body', null, null, 'set', 210000, 2, 3, ['batok jute']],
            ['Patahan Rangka Belakang GL Pro', 'Body', null, 'GL Pro', 'pcs', 175000, 1, 0, ['patahan rangka gl pro']],
            ['Begel GL100 CPX Chrome Gen 2', 'Body', null, 'GL100', 'pcs', 195000, 2, 4, ['begel gl100', 'behel gl100']],
            ['Kampas Rem Twin Afrika M7 M432 M3', 'Rem', null, null, 'set', 55000, 3, 9, ['kampas rem twin afrika', 'kampas afrika']],
            ['Lampu Riting Scoop Stainless', 'Lampu', null, null, 'pasang', 85000, 2, 6, ['lampu riting scoop', 'sein scoop']],
            ['Borgol Shock Depan Ninja RR R SS', 'Kaki-kaki', null, 'Ninja RR, R, SS', 'pasang', 130000, 2, 4, ['borgol shock ninja', 'borgol skok depan']],
            ['Selang Rem TAD Racing 76 cm Hitam', 'Rem', 'TAD Racing', null, 'pcs', 75000, 2, 7, ['selang rem tad', 'selang rem tujuh enam']],
            ['Komstir T Megapro Tiger Ninja Stainless', 'Kaki-kaki', null, 'Megapro, Tiger, Ninja', 'set', 320000, 2, 2, ['komstir t', 'komstir megapro']],
            ['Karburator Keihin', 'Mesin', 'Keihin', null, 'pcs', 450000, 2, 3, ['karbulator keihin', 'karbu keihin']],
        ];

        foreach ($data as $i => [$nama, $kat, $mer, $cocok, $satuan, $harga, $min, $awal, $sebutan]) {
            $kode = 'R9-'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT);
            if (Barang::withTrashed()->where('kode', $kode)->exists()) {
                continue;
            }

            $barang = Barang::create([
                'kode' => $kode,
                'nama' => $nama,
                'kategori_id' => Kategori::firstOrCreate(['nama' => $kat])->id,
                'merek_id' => $mer ? Merek::firstOrCreate(['nama' => $mer])->id : null,
                'satuan' => $satuan,
                'harga_jual' => $harga,
                'stok_minimum' => $min,
                'cocok_untuk' => $cocok,
                'tampil_katalog' => true,
            ]);

            foreach ([$nama, ...$sebutan] as $s) {
                $barang->alias()->firstOrCreate(['alias' => BarangAlias::normalisasi($s)]);
            }

            if ($awal > 0) {
                $stok->catat($pemilik, ['jenis' => 'penyesuaian', 'keterangan' => 'Saldo awal', 'tanggal' => now()->subDays(7)], [
                    ['barang_id' => $barang->id, 'jumlah' => $awal],
                ]);
            }
        }

        $this->command->info(count($data).' barang contoh siap.');
    }
}
