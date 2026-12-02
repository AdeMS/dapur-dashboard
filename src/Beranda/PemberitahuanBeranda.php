<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Beranda;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Sumber pemberitahuan di bagian atas beranda dashboard. Berbeda dengan kartu, pemberitahuan tidak bisa disembunyikan
 * atau dipindah lewat "Atur beranda": ia selalu tampil paling atas selama ada yang perlu diberitahukan, lalu hilang
 * sendiri. Modul mendaftarkannya lewat config:
 *
 *     'dashboard' => ['pemberitahuan' => [
 *         ['nama' => 'uang.tagihan', 'kelas' => PemberitahuanTagihan::class, 'peran' => null, 'urutan' => 50],
 *     ]]
 */
interface PemberitahuanBeranda
{
    /**
     * Pemberitahuan untuk request ini (atribut User, Sesi, dan peran dari WajibMasuk tersedia), atau null bila tidak ada
     * yang perlu diberitahukan.
     *
     * @return Pemberitahuan|list<Pemberitahuan>|null
     */
    public function isi(ServerRequestInterface $request): Pemberitahuan|array|null;
}
