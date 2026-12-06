<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Notifikasi;

use AdeMS\Dapur\Dashboard\Beranda\Pemberitahuan;
use InvalidArgumentException;

/**
 * Satu notifikasi di lonceng navbar dan halaman Notifikasi: judul, keterangan, waktu, tautan tujuan, dan tombol aksi
 * opsional. Dibuat oleh SumberNotifikasi milik modul.
 */
final class Notifikasi
{
    /** Kunci unik di dalam satu sumber: huruf, angka, dan : . _ - (paling panjang 100). */
    public const POLA_KUNCI = '/^[A-Za-z0-9:._-]{1,100}$/';

    /**
     * @param string      $waktu      tanggal 'Y-m-d' atau waktu 'Y-m-d H:i:s' (dipakai untuk urutan)
     * @param string|null $waktuTeks  waktu yang ditampilkan (bawaan: $waktu)
     * @param string|null $tautan     tujuan saat notifikasi diketuk (jalur di website ini, mis. '/transaksi?jadwal=...')
     * @param string|null $nilai      angka di kanan judul (mis. jumlah rupiah), sudah diformat
     * @param string|null $nilaiKelas kelas warna untuk nilai (mis. 'text-danger')
     * @param bool|null   $dibaca     diisi sumber yang menyimpan tanda dibaca sendiri (PenandaNotifikasi); null = disimpan dashboard
     * @param bool        $bisaBelum  bisa ditandai belum dibaca lagi
     * @param bool        $tugas      tetap ada sampai ditangani (mis. pengingat): posisinya menurut tingkat dan urutan
     *                                sumber saja, tidak turun ke bawah sesudah dibaca (hanya tampilannya berubah)
     * @param list<array{label: string, tautan: string, metode?: string, isi?: array<string, string>, konfirmasi?: ?string, ikon?: ?string, utama?: bool}> $aksi
     *        tombol di halaman Notifikasi; metode 'post' mengirim isi + token CSRF ke tautan, konfirmasi = teks HTML aman
     */
    public function __construct(
        public readonly string $kunci,
        public readonly string $judul,
        public readonly string $keterangan = '',
        public readonly string $waktu = '',
        public readonly ?string $waktuTeks = null,
        public readonly ?string $tautan = null,
        public readonly string $tingkat = Pemberitahuan::INFO,
        public readonly ?string $ikon = null,
        public readonly ?string $nilai = null,
        public readonly ?string $nilaiKelas = null,
        public readonly ?bool $dibaca = null,
        public readonly bool $bisaBelum = true,
        public readonly array $aksi = [],
        public readonly bool $tugas = false,
    ) {
        if (preg_match(self::POLA_KUNCI, $kunci) !== 1) {
            throw new InvalidArgumentException('Kunci notifikasi tidak sah.');
        }
        if (! isset(Pemberitahuan::TINGKAT[$tingkat])) {
            throw new InvalidArgumentException('Tingkat notifikasi tidak dikenal.');
        }
        if ($tautan !== null && ! self::jalurSah($tautan)) {
            throw new InvalidArgumentException('Tautan notifikasi harus jalur di website ini.');
        }
        foreach ($aksi as $a) {
            if (! is_string($a['label'] ?? null) || ! is_string($a['tautan'] ?? null) || ! self::jalurSah($a['tautan'])) {
                throw new InvalidArgumentException('Aksi notifikasi tidak sah.');
            }
        }
    }

    /** Jalur di website ini saja (mencegah tautan ke luar / open redirect). */
    public static function jalurSah(string $tautan): bool
    {
        return str_starts_with($tautan, '/') && ! str_starts_with($tautan, '//') && ! str_contains($tautan, '\\')
            && preg_match('/[\x00-\x1f\x7f]/', $tautan) !== 1;
    }
}
