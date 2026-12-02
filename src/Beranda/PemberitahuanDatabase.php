<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Beranda;

use AdeMS\Dapur\Database\Pemasang;
use AdeMS\Dapur\User\DaftarUser;
use AdeMS\Dapur\User\Middleware\WajibMasukMiddleware;
use Closure;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

/**
 * Pemberitahuan "Database perlu diperbarui" untuk admin super: hanya muncul bila ada tabel, kolom, atau langkah data
 * modul yang belum dipasang (`php dapur pasang`).
 */
final class PemberitahuanDatabase implements PemberitahuanBeranda
{
    /** @param Closure(): Pemasang $pemasang dibuat hanya bila perlu */
    public function __construct(
        private readonly Closure $pemasang,
        private readonly string $perintahPasang = 'php dapur pasang',
    ) {
    }

    public function isi(ServerRequestInterface $request): ?Pemberitahuan
    {
        if ($request->getAttribute(WajibMasukMiddleware::ATRIBUT_PERAN) !== DaftarUser::PERAN_ADMIN_SUPER) {
            return null;
        }

        try {
            if (! ($this->pemasang)()->perluDiperbarui()) {
                return null;
            }
            $pesan = 'Ada tabel, kolom, atau langkah data modul yang belum dipasang. Beberapa fitur mungkin belum berjalan sampai database diperbarui.';
        } catch (Throwable $e) {
            error_log('dapur-dashboard: pemeriksaan database gagal: ' . $e->getMessage());
            $pesan = 'Pemeriksaan tabel modul gagal: ' . $e->getMessage();
        }

        return new Pemberitahuan(
            Pemberitahuan::PERINGATAN,
            'Database perlu diperbarui',
            $pesan . ' Jalankan dari folder inti di server:',
            $this->perintahPasang,
            ikon: 'database-exclamation',
        );
    }
}
