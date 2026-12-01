<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Beranda;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Satu kartu di beranda dashboard. Modul mendaftarkan kartunya lewat config:
 *
 *     'dashboard' => ['kartu' => [
 *         ['nama' => 'uang.saldo', 'judul' => 'Saldo', 'kelas' => KartuSaldo::class, 'lebar' => 'penuh', 'urutan' => 10],
 *     ]]
 *
 * 'kelas' adalah nama layanan di container yang menerapkan interface ini. Kartu merender kotaknya sendiri (biasanya
 * <div class="card h-100">), dashboard hanya mengatur kolom, urutan, dan pilihan tampil milik tiap akun.
 */
interface KartuBeranda
{
    /**
     * Isi kartu untuk request ini (atribut User, Sesi, dan peran dari WajibMasuk tersedia).
     *
     * @return array{template: string, data: array<string, mixed>}|null null bila kartu tidak perlu ditampilkan
     *         (mis. tidak ada yang perlu diberitahukan, atau user tidak berhak)
     */
    public function isi(ServerRequestInterface $request): ?array;
}
