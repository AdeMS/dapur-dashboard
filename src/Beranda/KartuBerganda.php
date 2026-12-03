<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Beranda;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Kartu beranda yang bisa ditambahkan user lebih dari sekali, masing-masing dengan satu pilihan (mis. satu akun pada
 * kartu "Ringkasan Akun"). Didaftarkan seperti kartu biasa dengan 'ganda' => <jumlah paling banyak>:
 *
 *     ['nama' => 'uang.akun_ringkas', 'judul' => 'Ringkasan Akun', 'kelas' => KartuAkunRingkas::class, 'ganda' => 10]
 *
 * User menambahkannya lewat "Atur beranda"; setiap salinan bernama "<nama>:<nilai>". Saat dirender, nilai salinan itu
 * ada di atribut request Beranda::ATRIBUT_NILAI. Kartu berganda tidak tampil sebelum ditambahkan user.
 */
interface KartuBerganda extends KartuBeranda
{
    /**
     * Pilihan yang bisa ditambahkan user ini: nilai => label (mis. kode akun => nama akun). Nilai paling panjang 40
     * karakter, hanya huruf, angka, garis bawah, dan tanda hubung.
     *
     * @return array<string, string>
     */
    public function pilihan(ServerRequestInterface $request): array;
}
