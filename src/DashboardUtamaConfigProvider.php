<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use AdeMS\Dapur\User\DaftarUser;
use AdeMS\Dapur\User\Konteks;

/**
 * Lapis dashboard utama: lapis dasar di alamat '/' ditambah halaman yang menyangkut semua website.
 *
 * Cantumkan kelas ini di config/modul.local.php milik inti. Modul inti ikut dimuat untuk semua
 * website, jadi kelas ini sengaja kosong saat yang dilayani adalah website, sehingga halaman
 * dashboard utama tidak pernah ada di domain website. Cache konfigurasi terpisah per website.
 */
final class DashboardUtamaConfigProvider
{
    /** @return array<string, mixed> */
    public function __invoke(): array
    {
        if (Konteks::websiteAktif() !== null) {
            return [];
        }

        $config = (new ConfigProvider())();

        $config['dashboard']['alamat_dasar'] = '/';
        $config['dashboard']['utama']        = true;

        // Website disisipkan sesudah Ringkasan dan Berkas (kelompok Alat), sebagai item pertama kelompok Pengaturan.
        array_splice($config['dashboard']['menu'], 2, 0, [[
            'label'    => 'Website',
            'rute'     => 'dashboard.website',
            'ikon'     => 'globe',
            'kelompok' => 'Pengaturan',
        ]]);

        // Aset (adems/dapur-asset) dikelola di dashboard utama, khusus admin super.
        $config['dashboard']['menu'][] = [
            'label'    => 'Aset',
            'rute'     => 'dashboard.aset',
            'ikon'     => 'box-seam',
            'peran'    => DaftarUser::PERAN_ADMIN_SUPER,
            'kelompok' => 'Pengaturan',
            'urutan'   => 110,
        ];

        return $config;
    }
}
