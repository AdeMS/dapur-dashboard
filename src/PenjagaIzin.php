<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Menjawab apakah user pada permintaan ini memiliki sebuah izin modul, mis. 'kabel.aset.impor'. Dipakai untuk halaman dan
 * menu yang menulis kunci 'izin' (lihat Pengaturan::halaman()).
 *
 * Dashboard tidak mengenal arti izin. Modul yang mengaturnya (mis. adems/dapur-organisasi) mendaftarkan layanan dengan
 * nama interface ini di container. Tanpa layanan itu, halaman yang membutuhkan izin tertutup.
 */
interface PenjagaIzin
{
    /** Dipanggil sesudah user masuk: atribut User dan Sesi sudah ada di $request. */
    public function boleh(ServerRequestInterface $request, string $izin): bool;
}
