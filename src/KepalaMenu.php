<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use Psr\Http\Message\ServerRequestInterface;

/**
 * Bagian paling atas menu samping, di atas kelompok menu pertama. Modul yang punya konteks kerja sendiri memakainya untuk
 * menunjukkan konteks itu di setiap halaman, mis. adems/dapur-organisasi: organisasi yang sedang dipakai dan tombol
 * menggantinya.
 *
 * Teks di dalam templatenya sebaiknya berkelas 'dashboard-menu-kepala-teks': halaman yang mengecilkan menu samping menjadi
 * ikon menyembunyikan kelas itu.
 *
 * Modul mendaftarkan layanan dengan nama interface ini di container. Tanpa layanan itu menu samping tidak berubah.
 */
interface KepalaMenu
{
    /**
     * Dipanggil di setiap halaman dashboard sesudah user masuk: atribut User dan Sesi sudah ada di $request.
     *
     * @return array{template: string, data: array<string, mixed>}|null template yang dirender di dalam <li> menu samping
     *         ('tokenCsrf' dan 'fieldCsrf' ditambahkan ke datanya), atau null bila tidak ada yang ditampilkan
     */
    public function kepala(ServerRequestInterface $request): ?array;
}
