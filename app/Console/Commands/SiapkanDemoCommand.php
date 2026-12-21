<?php

namespace App\Console\Commands;

use App\Models\Admin;
use App\Models\DetailPesanan;
use App\Models\PeriodePo;
use App\Models\Pesanan;
use App\Models\Produk;
use App\Models\TarifOngkir;
use App\Services\HppService;
use App\Services\PeriodePoService;
use App\Services\UploadBuktiService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Menyiapkan data demo bersih di komputer LOKAL.
 *
 * Yang dihapus : semua pesanan (beserta detailnya), bukti bayar, dan semua periode PO.
 * Yang dibuat  : satu periode PO demo (aktif) dan 8 pesanan demo di berbagai status.
 * Tidak disentuh: produk, bahan baku, komposisi, tarif ongkir, dan akun admin.
 *               (Untuk mengembalikan itu semua ke data awal: php artisan migrate:fresh --seed.)
 *
 * Hanya jalan di lingkungan "local". Data pelanggan di sini fiktif.
 */
class SiapkanDemoCommand extends Command
{
    public const PERTANYAAN = 'Ini menghapus SEMUA pesanan, bukti bayar, dan periode PO di database lokal, lalu membuat data demo. Lanjutkan?';

    /** Gambar 1x1 piksel agar bukti demo bisa dibuka di halaman admin. */
    private const PNG_KECIL = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /** [nama, cara terima, cara bayar, status bayar, status pesanan, tambahan] */
    private const SKENARIO = [
        ['Pelanggan Demo 1', Pesanan::METODE_AMBIL, Pesanan::METODE_BAYAR_NON_TUNAI, Pesanan::BAYAR_LUNAS, Pesanan::PESANAN_SELESAI, []],
        ['Pelanggan Demo 2', Pesanan::METODE_ANTAR, Pesanan::METODE_BAYAR_NON_TUNAI, Pesanan::BAYAR_LUNAS, Pesanan::PESANAN_DIPROSES, []],
        ['Pelanggan Demo 3', Pesanan::METODE_AMBIL, Pesanan::METODE_BAYAR_NON_TUNAI, Pesanan::BAYAR_MENUNGGU, Pesanan::PESANAN_BARU, ['bukti' => true]],
        ['Pelanggan Demo 4', Pesanan::METODE_ANTAR, Pesanan::METODE_BAYAR_COD, Pesanan::BAYAR_BELUM, Pesanan::PESANAN_BARU, []],
        ['Pelanggan Demo 5', Pesanan::METODE_AMBIL, Pesanan::METODE_BAYAR_COD, Pesanan::BAYAR_LUNAS, Pesanan::PESANAN_SELESAI, []],
        ['Pelanggan Demo 6', Pesanan::METODE_AMBIL, Pesanan::METODE_BAYAR_NON_TUNAI, Pesanan::BAYAR_DITOLAK, Pesanan::PESANAN_BARU,
            ['bukti' => true, 'alasan_tolak' => 'Nominal transfer tidak sesuai']],
        ['Pelanggan Demo 7', Pesanan::METODE_AMBIL, Pesanan::METODE_BAYAR_NON_TUNAI, Pesanan::BAYAR_BELUM, Pesanan::PESANAN_BARU, []],
        ['Pelanggan Demo 8', Pesanan::METODE_AMBIL, Pesanan::METODE_BAYAR_NON_TUNAI, Pesanan::BAYAR_LUNAS, Pesanan::PESANAN_DIBATALKAN,
            ['alasan_batal' => 'Dibatalkan pelanggan lewat WhatsApp']],
    ];

    protected $signature = 'demo:siapkan
        {--buka= : Tanggal buka periode demo (Y-m-d). Bawaan: hari ini}
        {--tutup= : Tanggal tutup (Y-m-d). Bawaan: 14 hari dari hari ini}
        {--terima= : Tanggal terima (Y-m-d). Bawaan: 3 hari setelah tanggal tutup}
        {--hpp : Hitung dan simpan HPP semua produk yang punya komposisi}
        {--yes : Lewati pertanyaan konfirmasi}';

    protected $description = 'Siapkan data demo bersih (hanya lokal): hapus pesanan lama, buat periode PO dan 8 pesanan demo';

    public function handle(PeriodePoService $aturan, HppService $hpp): int
    {
        if (! app()->environment('local')) {
            $this->error('Perintah ini hanya boleh dijalankan di lingkungan lokal.');

            return self::FAILURE;
        }

        try {
            $buka = $this->tanggal($this->option('buka'), today());
            $tutup = $this->tanggal($this->option('tutup'), $buka->copy()->addDays(14));
            $terima = $this->tanggal($this->option('terima'), $tutup->copy()->addDays(3));
        } catch (\InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if ($pesan = $aturan->cekRentang($buka, $tutup, $terima)) {
            $this->error($pesan);

            return self::FAILURE;
        }

        $produk = Produk::aktif()->orderBy('id_produk')->take(3)->get();

        if ($produk->isEmpty()) {
            $this->error('Belum ada produk aktif. Jalankan php artisan db:seed dulu.');

            return self::FAILURE;
        }

        if (! $this->option('yes') && ! $this->confirm(self::PERTANYAAN, false)) {
            $this->warn('Dibatalkan. Tidak ada yang diubah.');

            return self::SUCCESS;
        }

        DB::transaction(function () {
            DetailPesanan::query()->delete();
            Pesanan::query()->delete();
            PeriodePo::query()->delete();
        });
        Storage::disk(UploadBuktiService::DISK)->deleteDirectory('bukti');

        $po = PeriodePo::create([
            'nama_periode' => 'PO Demo',
            'tanggal_buka' => $buka->toDateString(),
            'tanggal_tutup' => $tutup->toDateString(),
            'tanggal_terima' => $terima->toDateString(),
            'status' => PeriodePo::STATUS_AKTIF,
        ]);

        $baris = $this->buatPesananDemo($po, $produk, $terima);

        $this->info('Data demo siap. Periode PO Demo: buka '.$buka->format('d/m/Y').', tutup '.$tutup->format('d/m/Y')
            .', terima '.$terima->format('d/m/Y').'.');
        $this->table(['Kode', 'Cara bayar', 'Status bayar', 'Status pesanan'], $baris);
        $this->warn('Pesanan "belum dibayar" dan "ditolak" dibatalkan otomatis setelah 24 jam. Jalankan ulang perintah ini menjelang demo.');

        if ($this->option('hpp')) {
            $tersimpan = 0;

            foreach (Produk::all() as $p) {
                try {
                    $hpp->simpan($p);
                    $tersimpan++;
                } catch (ValidationException) {
                    // produk tanpa komposisi atau data bahan tidak valid: dilewati
                }
            }

            $this->info("HPP disimpan untuk $tersimpan produk.");
        }

        return self::SUCCESS;
    }

    /** @return array<int, array<int, string>> */
    private function buatPesananDemo(PeriodePo $po, $produk, Carbon $terima): array
    {
        $tarif = TarifOngkir::orderBy('biaya')->first();
        $idAdmin = Admin::query()->value('id_admin');
        $hasil = [];

        foreach (self::SKENARIO as $i => [$nama, $caraTerima, $caraBayar, $statusBayar, $statusPesanan, $tambahan]) {
            $antar = $caraTerima === Pesanan::METODE_ANTAR;
            $nonTunai = $caraBayar === Pesanan::METODE_BAYAR_NON_TUNAI;
            $ongkir = $antar ? (int) ($tarif->biaya ?? 10000) : 0;

            $item = collect([$produk[$i % $produk->count()], $produk[($i + 1) % $produk->count()]])->unique('id_produk');
            $subtotal = $item->sum(fn (Produk $p) => max(1, (int) $p->min_order) * (int) $p->harga_jual);

            $pesanan = Pesanan::create([
                'kode_pesanan' => $this->kodeBaru(),
                'id_po' => $po->id_po,
                'id_tarif' => $antar ? $tarif?->id_tarif : null,
                'id_admin' => ($statusBayar !== Pesanan::BAYAR_BELUM && $statusBayar !== Pesanan::BAYAR_MENUNGGU) ? $idAdmin : null,
                'nama_pelanggan' => $nama,
                'no_hp' => '081234567'.str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                'alamat' => $antar ? 'Jl. Contoh No. '.($i + 1).', Kota Contoh' : null,
                'metode_terima' => $caraTerima,
                'jadwal_terima' => $terima->copy()->setTime(14, 0),
                'ongkir' => $ongkir,
                'total_bayar' => $subtotal + $ongkir,
                'metode_bayar' => $caraBayar,
                'batas_bayar' => $nonTunai ? now()->addHours(24) : null,
                'status_bayar' => $statusBayar,
                'bukti_bayar' => ! empty($tambahan['bukti']) ? $this->simpanBuktiDemo() : null,
                'alasan_tolak' => $tambahan['alasan_tolak'] ?? null,
                'status_pesanan' => $statusPesanan,
                'alasan_batal' => $tambahan['alasan_batal'] ?? null,
            ]);

            foreach ($item as $p) {
                $jumlah = max(1, (int) $p->min_order);

                DetailPesanan::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_produk' => $p->id_produk,
                    'jumlah' => $jumlah,
                    'harga_satuan' => (int) $p->harga_jual,
                    'subtotal' => $jumlah * (int) $p->harga_jual,
                ]);
            }

            $hasil[] = [$pesanan->kode_pesanan, $caraBayar, $statusBayar, $statusPesanan];
        }

        return $hasil;
    }

    private function simpanBuktiDemo(): string
    {
        $path = 'bukti/demo-'.Str::lower(Str::random(12)).'.png';

        Storage::disk(UploadBuktiService::DISK)->put($path, base64_decode(self::PNG_KECIL));

        return $path;
    }

    private function kodeBaru(): string
    {
        $huruf = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        do {
            $kode = 'OK-';
            for ($i = 0; $i < 8; $i++) {
                $kode .= $huruf[random_int(0, strlen($huruf) - 1)];
            }
        } while (Pesanan::where('kode_pesanan', $kode)->exists());

        return $kode;
    }

    private function tanggal(mixed $nilai, Carbon $bawaan): Carbon
    {
        if ($nilai === null || $nilai === '') {
            return $bawaan->copy()->startOfDay();
        }

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $nilai, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            throw new \InvalidArgumentException("Tanggal \"$nilai\" tidak valid. Pakai format Y-m-d, misalnya 2026-12-28.");
        }

        return Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay();
    }
}
