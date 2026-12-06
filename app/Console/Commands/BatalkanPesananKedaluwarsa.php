<?php

namespace App\Console\Commands;

use App\Services\PembatalanOtomatisService;
use Illuminate\Console\Command;

class BatalkanPesananKedaluwarsa extends Command
{
    protected $signature = 'pesanan:batalkan-kedaluwarsa';

    protected $description = 'Batalkan pesanan non-tunai yang melewati batas bayar 24 jam';

    public function handle(PembatalanOtomatisService $service): int
    {
        $jumlah = $service->batalkanKedaluwarsa();

        $this->info("{$jumlah} pesanan dibatalkan karena melewati batas bayar.");

        return self::SUCCESS;
    }
}
