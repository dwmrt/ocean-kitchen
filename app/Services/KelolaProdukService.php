<?php

namespace App\Services;

use App\Models\Produk;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Tambah dan ubah produk oleh admin, termasuk foto.
 *
 * - Foto disimpan di disk "public" folder "produk" dengan nama acak
 *   (kolom foto berisi path relatif, mis. "produk/abc123.jpg").
 * - Foto lama dihapus setelah foto baru berhasil tersimpan, kecuali masih dipakai produk lain.
 * - Kalau penyimpanan ke database gagal, foto yang baru diunggah dibuang (tidak ada file yatim).
 * - Produk TIDAK dihapus. Produk yang pernah dipesan harus tetap ada, jadi cukup dinonaktifkan.
 * - HPP tidak diisi di sini (dihitung dari komposisi bahan).
 */
class KelolaProdukService
{
    private const DISK = 'public';
    private const FOLDER = 'produk';

    public function buat(array $data, ?UploadedFile $foto = null): Produk
    {
        $baru = $foto?->store(self::FOLDER, self::DISK);

        try {
            return Produk::create($baru ? $data + ['foto' => $baru] : $data);
        } catch (\Throwable $e) {
            $this->hapusBerkas($baru);
            throw $e;
        }
    }

    public function ubah(Produk $produk, array $data, ?UploadedFile $foto = null): Produk
    {
        $lama = $produk->foto;
        $baru = $foto?->store(self::FOLDER, self::DISK);

        try {
            $produk->update($baru ? $data + ['foto' => $baru] : $data);
        } catch (\Throwable $e) {
            $this->hapusBerkas($baru);
            throw $e;
        }

        if ($baru && $lama && $lama !== $baru && ! Produk::where('foto', $lama)->exists()) {
            $this->hapusBerkas($lama);
        }

        return $produk;
    }

    private function hapusBerkas(?string $path): void
    {
        if ($path && str_starts_with($path, self::FOLDER.'/')) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
