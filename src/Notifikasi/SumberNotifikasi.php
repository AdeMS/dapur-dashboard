<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Notifikasi;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Sumber notifikasi lonceng dari sebuah modul. Didaftarkan lewat config:
 *
 *     'dashboard' => ['notifikasi' => [
 *         ['nama' => 'uang.pengingat', 'label' => 'Uang', 'ikon' => 'wallet2', 'kelas' => SumberPengingat::class,
 *          'peran' => null, 'urutan' => 10],
 *     ]]
 *
 * Tanda "sudah dibaca" disimpan dashboard per akun dan per website, kecuali sumber yang menerapkan PenandaNotifikasi.
 * Notifikasi yang tidak lagi dikembalikan sumber (mis. pengingat yang sudah dicatat) hilang sendiri.
 */
interface SumberNotifikasi
{
    /**
     * Notifikasi untuk request ini (atribut User dan peran dari WajibMasuk tersedia), paling banyak $maks, menurut urutan
     * yang diinginkan sumber (yang paling penting dulu).
     *
     * @return list<Notifikasi>
     */
    public function daftar(ServerRequestInterface $request, int $maks): array;
}
