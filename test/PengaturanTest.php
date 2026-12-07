<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Test;

use AdeMS\Dapur\Dashboard\ConfigProvider;
use AdeMS\Dapur\Dashboard\DashboardUtamaConfigProvider;
use AdeMS\Dapur\Dashboard\Pengaturan;
use AdeMS\Dapur\User\DaftarUser;
use AdeMS\Dapur\User\Middleware\MulaiSesiMiddleware;
use AdeMS\Dapur\MultiWebsite\Website;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class PengaturanTest extends TestCase
{
    public function testAlamatDasarAkar(): void
    {
        $atur = new Pengaturan(['alamat_dasar' => '/']);

        self::assertSame('/', $atur->rute());
        self::assertSame('/masuk', $atur->rute('/masuk'));
    }

    public function testAlamatDasarBawaan(): void
    {
        $atur = new Pengaturan([]);

        self::assertSame('/dashboard', $atur->rute());
        self::assertSame('/dashboard/masuk', $atur->rute('/masuk'));
    }

    public function testGarisMiringAkhirDibuang(): void
    {
        self::assertSame('/admin/masuk', (new Pengaturan(['alamat_dasar' => '/admin/']))->rute('/masuk'));
    }

    /** @return array<string, array{mixed}> */
    public static function alamatTidakSah(): array
    {
        return [
            'kosong'       => [''],
            'tanpa miring' => ['admin'],
            'keluar folder' => ['/../admin'],
            'tanda kurung' => ['/{id}'],
            'bukan teks'   => [5],
        ];
    }

    #[DataProvider('alamatTidakSah')]
    public function testAlamatTidakSahDitolak(mixed $alamat): void
    {
        $this->expectException(RuntimeException::class);

        new Pengaturan(['alamat_dasar' => $alamat]);
    }

    public function testLapisDasarTanpaHalamanUtama(): void
    {
        $config = (new ConfigProvider())();

        self::assertFalse($config['dashboard']['utama']);
        self::assertSame('/dashboard', $config['dashboard']['alamat_dasar']);
        self::assertSame(['dashboard.ringkasan', 'dashboard.berkas', 'dashboard.user'], array_column($config['dashboard']['menu'], 'rute'));
    }

    public function testPintuMengikutiPengaturanDashboard(): void
    {
        $pintu = (new Pengaturan(['alamat_dasar' => '/admin', 'batas_diam' => 600, 'layout' => 'layout::lain']))->pintu('blog.contoh.com');

        self::assertSame('blog.contoh.com', $pintu->lingkup);
        self::assertSame('/admin/masuk', $pintu->alamatMasuk());
        self::assertSame('/admin/keluar', $pintu->alamatKeluar());
        self::assertSame(600, $pintu->batasDiam);
        self::assertSame('layout::lain', $pintu->layout);
        self::assertTrue($pintu->tujuanSah('/admin/website'));
        self::assertFalse($pintu->tujuanSah('/halaman-publik'));
    }

    public function testPintuDashboardUtamaDiAkar(): void
    {
        $pintu = (new Pengaturan(['alamat_dasar' => '/']))->pintu('dashboard');

        self::assertSame('/masuk', $pintu->alamatMasuk());
        self::assertSame('/profil', $pintu->alamatProfil());
        self::assertTrue($pintu->tujuanSah('/website?urut=nama'));
    }

    public function testLayananUserIkutDimuat(): void
    {
        $config = (new ConfigProvider())();

        self::assertArrayHasKey(DaftarUser::class, $config['dependencies']['factories']);
        self::assertArrayHasKey(MulaiSesiMiddleware::class, $config['dependencies']['factories']);
        self::assertArrayHasKey(ConfigProvider::MASUK, $config['dependencies']['factories']);
        self::assertArrayHasKey(ConfigProvider::PROFIL, $config['dependencies']['factories']);
        self::assertArrayHasKey(ConfigProvider::KELOLA_USER, $config['dependencies']['factories']);

        // Setiap layanan bernama milik dashboard (dipakai route) harus punya factory.
        foreach ((new \ReflectionClass(ConfigProvider::class))->getConstants() as $nama => $layanan) {
            if (is_string($layanan) && str_starts_with($layanan, 'dashboard.')) {
                self::assertArrayHasKey($layanan, $config['dependencies']['factories'], "Factory {$nama} belum didaftarkan.");
            }
        }
        self::assertArrayHasKey('user', $config['templates']['paths']);
        self::assertArrayHasKey('dashboard', $config['templates']['paths']);
        // Tanpa nilai bawaan, agar pengaturan 'user' inti tidak tertimpa saat modul dipasang di website.
        self::assertArrayNotHasKey('user', $config);
    }

    #[RunInSeparateProcess]
    public function testDashboardUtamaDiInti(): void
    {
        $config = (new DashboardUtamaConfigProvider())();

        self::assertTrue($config['dashboard']['utama']);
        self::assertSame('/', $config['dashboard']['alamat_dasar']);
        self::assertSame(
            ['dashboard.ringkasan', 'dashboard.berkas', 'dashboard.website', 'dashboard.user', 'dashboard.aset'],
            array_column($config['dashboard']['menu'], 'rute'),
        );
        // Kelompok tampil berurutan: Dashboard, Alat (Berkas), lalu Pengaturan.
        self::assertSame(['Alat', 'Pengaturan'], [$config['dashboard']['menu'][1]['kelompok'], $config['dashboard']['menu'][2]['kelompok']]);
    }

    #[RunInSeparateProcess]
    public function testDashboardUtamaKosongDiWebsite(): void
    {
        Website::aktifkan(Website::dariFolderDomain('blog.contoh.com', '/tmp/blog'));

        self::assertSame([], (new DashboardUtamaConfigProvider())());
    }

    public function testMenuUserHanyaUntukAdmin(): void
    {
        $atur = new Pengaturan((new ConfigProvider())()['dashboard']);
        $menu = array_column($atur->menu, 'peran', 'rute');

        self::assertNull($menu['dashboard.ringkasan']);
        self::assertNull($menu['dashboard.berkas']);
        self::assertSame('admin', $menu['dashboard.user']);
    }

    public function testKelompokMenu(): void
    {
        $atur = new Pengaturan(['menu' => [
            ['label' => 'Ringkasan', 'rute' => 'dashboard.ringkasan'],
            ['label' => 'User', 'rute' => 'dashboard.user', 'kelompok' => 'Pengaturan'],
            ['label' => 'Laporan', 'rute' => 'laporan', 'kelompok' => '  '],
        ]]);

        self::assertSame(
            ['dashboard.ringkasan' => 'Dashboard', 'dashboard.user' => 'Pengaturan', 'laporan' => 'Dashboard'],
            array_column($atur->menu, 'kelompok', 'rute'),
        );
    }

    public function testHalamanModulDanUrutanMenu(): void
    {
        $atur = new Pengaturan([
            'alamat_dasar' => '/',
            'menu'         => [
                ['label' => 'Ringkasan', 'rute' => 'dashboard.ringkasan'],
                ['label' => 'User', 'rute' => 'dashboard.user', 'peran' => 'admin', 'kelompok' => 'Pengaturan'],
            ],
            'halaman'      => [
                ['rute' => 'uang.ringkasan', 'jalur' => '', 'handler' => 'H1', 'menu' => ['label' => 'Ringkasan Uang', 'kelompok' => 'Uang', 'urutan' => 10]],
                ['rute' => 'uang.transaksi', 'jalur' => '/transaksi', 'handler' => 'H2', 'metode' => ['get', 'POST'], 'menu' => ['label' => 'Transaksi', 'kelompok' => 'Uang', 'urutan' => 10]],
                ['rute' => 'uang.transaksi.lihat', 'jalur' => '/transaksi/{kode:[0-9A-Za-z]{22}}', 'handler' => 'H3'],
                ['rute' => 'uang.atur', 'jalur' => '/uang-atur', 'handler' => 'H4', 'peran' => 'admin', 'menu' => ['label' => 'Atur', 'kelompok' => 'Pengaturan']],
                ['rute' => 'uang.ics', 'jalur' => '/kalender.ics', 'handler' => 'H5', 'publik' => true],
                // Tidak sah untuk halaman publik: beranda, peran, menu.
                ['rute' => 'lain.p1', 'jalur' => '', 'handler' => 'X', 'publik' => true],
                ['rute' => 'lain.p2', 'jalur' => '/p2', 'handler' => 'X', 'publik' => true, 'peran' => 'admin'],
                ['rute' => 'lain.p3', 'jalur' => '/p3', 'handler' => 'X', 'publik' => true, 'menu' => ['label' => 'P3']],
                // Tidak sah: nama milik dashboard, nama ganda, beranda kedua, jalur salah, metode salah, tanpa handler.
                ['rute' => 'dashboard.lain', 'jalur' => '/lain', 'handler' => 'X'],
                ['rute' => 'uang.transaksi', 'jalur' => '/lagi', 'handler' => 'X'],
                ['rute' => 'lain.beranda', 'jalur' => '', 'handler' => 'X'],
                ['rute' => 'lain.a', 'jalur' => 'tanpa-miring', 'handler' => 'X'],
                ['rute' => 'lain.b', 'jalur' => '/b/', 'handler' => 'X'],
                ['rute' => 'lain.c', 'jalur' => '/c', 'handler' => 'X', 'metode' => ['TRACE']],
                ['rute' => 'lain.d', 'jalur' => '/d'],
                ['rute' => 'TanpaTitik', 'jalur' => '/e', 'handler' => 'X'],
            ],
        ]);

        self::assertSame(['uang.ringkasan', 'uang.transaksi', 'uang.transaksi.lihat', 'uang.atur', 'uang.ics'], array_column($atur->halaman, 'rute'));
        self::assertSame([false, false, false, false, true], array_column($atur->halaman, 'publik'));
        self::assertSame('uang.ringkasan', $atur->beranda);
        self::assertSame(['GET', 'POST'], $atur->halaman[1]['metode']);
        self::assertSame(['GET'], $atur->halaman[2]['metode']);
        self::assertSame('/ringkasan', $atur->alamatRingkasan());
        self::assertSame('/transaksi', $atur->rute($atur->halaman[1]['jalur']));

        // Menu modul ber-urutan 10 tampil sebelum menu dashboard; selebihnya menurut urutan penulisan. Ringkasan dashboard
        // tidak tampil karena beranda dipakai halaman modul.
        self::assertSame(['uang.ringkasan', 'uang.transaksi', 'dashboard.user', 'uang.atur'], array_column($atur->menu, 'rute'));
        // Peran menu mengikuti peran halaman.
        self::assertSame('admin', $atur->menu[3]['peran']);
    }

    public function testTanpaHalamanModulBerandaTetapRingkasan(): void
    {
        $atur = new Pengaturan([]);

        self::assertNull($atur->beranda);
        self::assertSame([], $atur->halaman);
        self::assertSame('/dashboard', $atur->alamatRingkasan());
        self::assertSame(['dashboard.ringkasan'], array_column((new Pengaturan(['menu' => [['label' => 'Ringkasan', 'rute' => 'dashboard.ringkasan']]]))->menu, 'rute'));
    }

    public function testSyaratPeran(): void
    {
        self::assertTrue(Pengaturan::boleh(null, null));
        self::assertTrue(Pengaturan::boleh('admin', DaftarUser::PERAN_ADMIN_WEB));
        self::assertTrue(Pengaturan::boleh('admin', DaftarUser::PERAN_ADMIN_SUPER));
        self::assertFalse(Pengaturan::boleh('admin', DaftarUser::PERAN_ANGGOTA));
        self::assertTrue(Pengaturan::boleh(DaftarUser::PERAN_ANGGOTA, DaftarUser::PERAN_ANGGOTA));
        self::assertFalse(Pengaturan::boleh(DaftarUser::PERAN_ADMIN_SUPER, DaftarUser::PERAN_ADMIN_WEB));
        self::assertFalse(Pengaturan::boleh('admin', null));
    }
}
