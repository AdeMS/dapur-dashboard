<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Notifikasi;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Sumber notifikasi yang menyimpan tanda "sudah dibaca" sendiri (mis. Pesan Error), dan bisa menghitung yang belum
 * dibaca tanpa membuat seluruh daftar. Notifikasinya wajib mengisi Notifikasi::$dibaca.
 */
interface PenandaNotifikasi extends SumberNotifikasi
{
    public function jumlahBelumDibaca(ServerRequestInterface $request): int;

    public function tandai(ServerRequestInterface $request, string $kunci, bool $dibaca): void;

    public function tandaiSemua(ServerRequestInterface $request): void;
}
