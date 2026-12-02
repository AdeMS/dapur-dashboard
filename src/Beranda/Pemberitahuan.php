<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Beranda;

use InvalidArgumentException;

/**
 * Satu pemberitahuan di bagian atas beranda: kotak berikon menurut tingkatnya, judul, pesan (teks biasa), perintah
 * opsional (tampil sebagai kode), dan tautan opsional.
 */
final class Pemberitahuan
{
    public const INFO       = 'info';
    public const SUKSES     = 'sukses';
    public const PERINGATAN = 'peringatan';
    public const KRITIS     = 'kritis';

    /** Tingkat => [kelas warna Bootstrap, ikon Bootstrap Icons]. */
    public const TINGKAT = [
        self::INFO       => ['info', 'info-circle-fill'],
        self::SUKSES     => ['success', 'check-circle-fill'],
        self::PERINGATAN => ['warning', 'exclamation-triangle-fill'],
        self::KRITIS     => ['danger', 'x-octagon-fill'],
    ];

    public function __construct(
        public readonly string $tingkat,
        public readonly string $judul,
        public readonly string $pesan = '',
        public readonly ?string $perintah = null,
        public readonly ?string $tautan = null,
        public readonly ?string $teksTautan = null,
        /** Ikon Bootstrap Icons pengganti ikon bawaan tingkat ini (mis. 'database-exclamation'). */
        public readonly ?string $ikon = null,
    ) {
        if (! isset(self::TINGKAT[$tingkat])) {
            throw new InvalidArgumentException("Tingkat pemberitahuan tidak dikenal: {$tingkat}");
        }
    }
}
