<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use AdeMS\Dapur\Asset\ConfigProvider as AsetConfigProvider;
use AdeMS\Dapur\Asset\PenjagaAkses;
use AdeMS\Dapur\Berkas\ConfigProvider as BerkasConfigProvider;
use AdeMS\Dapur\User\ConfigProvider as UserConfigProvider;
use AdeMS\Dapur\User\PenyajiHalaman;
use Mezzio\Application;

/**
 * Lapis dasar dashboard: halaman, tata letak, menu, dan pintu login dari paket adems/dapur-user.
 *
 * Untuk website, cantumkan kelas ini pada 'modul' di config/website.php milik website tersebut.
 * Untuk dashboard utama di inti, pakai DashboardUtamaConfigProvider. Layanan paket user ikut dimuat dari
 * sini, jadi UserConfigProvider tidak perlu dicantumkan sendiri.
 */
final class ConfigProvider
{
    public const ALAMAT_DASAR = '/dashboard';

    /** Nama layanan login untuk pintu dashboard. */
    public const WAJIB_MASUK = 'dashboard.wajib_masuk';
    public const MASUK       = 'dashboard.handler.masuk';
    /** Halaman kode verifikasi dua langkah (adems/dapur-user 2.19). */
    public const KODE_MASUK  = 'dashboard.handler.kode_masuk';
    public const KELUAR      = 'dashboard.handler.keluar';
    public const PROFIL      = 'dashboard.handler.profil';
    public const PENGATURAN  = 'dashboard.handler.pengaturan';
    public const KELOLA_USER = 'dashboard.handler.user';
    public const FOTO        = 'dashboard.handler.foto';
    public const LOKASI      = 'dashboard.handler.lokasi';

    /** Berkas (adems/dapur-berkas): penjelajah, membuka berkas, dan tautan publik. */
    public const BERKAS        = 'dashboard.handler.berkas';
    public const BERKAS_BUKA   = 'dashboard.handler.berkas_buka';
    public const BERKAS_PUBLIK = 'dashboard.handler.berkas_publik';

    /** Halaman tautan email (tanpa login): lupa kata sandi, membuat kata sandi, dan konfirmasi email baru. */
    public const LUPA_SANDI       = 'dashboard.handler.lupa_sandi';
    public const ATUR_SANDI       = 'dashboard.handler.atur_sandi';
    public const VERIFIKASI_EMAIL = 'dashboard.handler.verifikasi_email';

    /** @return array<string, mixed> */
    public function __invoke(): array
    {
        $user = (new UserConfigProvider())();
        $aset   = (new AsetConfigProvider())();
        $berkas = (new BerkasConfigProvider())();

        return [
            'dashboard'    => [
                'alamat_dasar' => self::ALAMAT_DASAR,
                'utama'        => false,
                'layout'       => 'layout::default',
                'batas_diam'   => 3600,
                'menu'         => [
                    ['label' => 'Ringkasan', 'rute' => 'dashboard.ringkasan', 'ikon' => 'speedometer2'],
                    ['label' => 'Berkas', 'rute' => 'dashboard.berkas', 'ikon' => 'folder2-open', 'kelompok' => 'Alat'],
                    // 'peran': menu hanya tampil untuk user dengan peran ini ('admin' = admin super atau admin website).
                    // 'kelompok': judul kelompok di menu samping (tanpa kunci ini: 'Dashboard').
                    // 'urutan': angka lebih kecil tampil lebih dulu (tanpa kunci ini: 100).
                    // User paling akhir di kelompok Pengaturan (110): menu pengaturan modul (bawaan 100) tampil sebelumnya.
                    ['label' => 'User', 'rute' => 'dashboard.user', 'ikon' => 'people', 'peran' => 'admin', 'kelompok' => 'Pengaturan', 'urutan' => 110],
                ],
                // Halaman dari modul lain, mis. ['rute' => 'uang.transaksi', 'jalur' => '/transaksi',
                // 'handler' => TransaksiHandler::class, 'metode' => ['GET', 'POST'], 'peran' => null,
                // 'menu' => ['label' => 'Transaksi', 'ikon' => 'arrow-left-right', 'kelompok' => 'Uang']].
                // Lihat README bagian "Menambahkan halaman dari modul lain".
                'halaman'      => [],
                // Kartu beranda dari modul (lihat README "Kartu beranda"). Kartu tanpa isi untuk user itu tidak tampil.
                'kartu'        => [],
                // Pemberitahuan di bagian atas beranda (lihat README "Pemberitahuan beranda"): selalu paling atas, tidak
                // ikut "Atur beranda", hilang sendiri bila tidak ada yang perlu diberitahukan.
                'pemberitahuan' => [
                    ['nama' => 'dashboard.database', 'kelas' => Beranda\PemberitahuanDatabase::class, 'urutan' => 1, 'peran' => 'admin_super'],
                ],
                // Sumber notifikasi lonceng (lihat README "Notifikasi"): Pesan Error berlabel Sistem, hanya admin.
                'notifikasi'   => [
                    ['nama' => 'dashboard.error', 'label' => 'Sistem', 'ikon' => 'bug', 'kelas' => Notifikasi\SumberPesanError::class, 'urutan' => 900, 'peran' => 'admin'],
                ],
            ],
            // Skema tabel user ikut terdaftar, agar `php dapur pasang` memasangnya (adems/dapur-database).
            // Skema (`php dapur pasang`) dan pemeriksaan (`php dapur periksa`) modul yang ikut dimuat dashboard.
            'dapur'        => [
                'skema'   => [...($user['dapur']['skema'] ?? []), ...$aset['dapur']['skema'], ...$berkas['dapur']['skema']],
                'periksa' => [...($user['dapur']['periksa'] ?? []), ...($aset['dapur']['periksa'] ?? []), ...($berkas['dapur']['periksa'] ?? [])],
            ],
            'templates'    => [
                'paths' => $user['templates']['paths'] + $berkas['templates']['paths'] + [
                    'dashboard' => [dirname(__DIR__) . '/templates'],
                ],
            ],
            'dependencies' => [
                'factories'  => $user['dependencies']['factories'] + $aset['dependencies']['factories'] + $berkas['dependencies']['factories'] + array_fill_keys([
                    Pengaturan::class,
                    Tampilan::class,
                    self::WAJIB_MASUK,
                    self::MASUK,
                    self::KODE_MASUK,
                    self::KELUAR,
                    self::PROFIL,
                    self::PENGATURAN,
                    self::KELOLA_USER,
                    self::FOTO,
                    self::LOKASI,
                    self::BERKAS,
                    self::BERKAS_BUKA,
                    self::BERKAS_PUBLIK,
                    self::LUPA_SANDI,
                    self::ATUR_SANDI,
                    self::VERIFIKASI_EMAIL,
                    PesanError::class,
                    Handler\PesanErrorHandler::class,
                    Handler\NotifikasiHandler::class,
                    Notifikasi\Lonceng::class,
                    Notifikasi\SumberPesanError::class,
                    Handler\RingkasanHandler::class,
                    Handler\BerandaAturHandler::class,
                    Handler\BerandaKartuHandler::class,
                    Beranda\Beranda::class,
                    Beranda\PemberitahuanDatabase::class,
                    Handler\WebsiteHandler::class,
                    Handler\AsetHandler::class,
                    // Aset ber-akses "login" (adems/dapur-aset) diperiksa dengan login dashboard.
                    PenjagaAkses::class,
                ], PabrikLayanan::class),
                // Halaman modul lain merender di kerangka dashboard lewat interface PenyajiHalaman (adems/dapur-user),
                // jadi modul tidak perlu mengenal kelas Tampilan.
                'aliases'    => [PenyajiHalaman::class => Tampilan::class],
                // Route /aset/... dan pengirim file aset ikut terdaftar (aman bila modul aset juga dimuat sendiri).
                'delegators' => [
                    Application::class => [...$aset['dependencies']['delegators'][Application::class], RuteDelegator::class],
                ] + $aset['dependencies']['delegators'],
            ],
            'view_helpers' => $aset['view_helpers'],
        ];
    }
}
