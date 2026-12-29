<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use AdeMS\Dapur\Dashboard\Handler\AsetHandler;
use AdeMS\Dapur\Dashboard\Handler\BerandaAturHandler;
use AdeMS\Dapur\Dashboard\Handler\BerandaKartuHandler;
use AdeMS\Dapur\Dashboard\Handler\NotifikasiHandler;
use AdeMS\Dapur\Dashboard\Handler\PesanErrorHandler;
use AdeMS\Dapur\Dashboard\Handler\RingkasanHandler;
use AdeMS\Dapur\Dashboard\Handler\WebsiteHandler;
use AdeMS\Dapur\User\FotoUser;
use AdeMS\Dapur\User\Middleware\MulaiSesiMiddleware;
use Mezzio\Application;
use Psr\Container\ContainerInterface;

/** Mendaftarkan route dashboard ke Application. */
final class RuteDelegator
{
    public function __invoke(ContainerInterface $container, string $name, callable $callback): Application
    {
        $app = $callback();
        assert($app instanceof Application);

        $atur   = $container->get(Pengaturan::class);
        $publik = [MulaiSesiMiddleware::class];
        $masuk  = [MulaiSesiMiddleware::class, ConfigProvider::WAJIB_MASUK];

        $app->route($atur->rute('/masuk'), [...$publik, ConfigProvider::MASUK], ['GET', 'POST'], 'dashboard.masuk');
        // Langkah kedua login (verifikasi dua langkah): orangnya belum masuk, jadi tanpa WAJIB_MASUK.
        $app->route($atur->rute('/masuk/kode'), [...$publik, ConfigProvider::KODE_MASUK], ['GET', 'POST'], 'dashboard.masuk.kode');
        $app->route($atur->rute('/lupa-sandi'), [...$publik, ConfigProvider::LUPA_SANDI], ['GET', 'POST'], 'dashboard.lupa_sandi');
        $app->route($atur->rute('/atur-sandi'), [...$publik, ConfigProvider::ATUR_SANDI], ['GET', 'POST'], 'dashboard.atur_sandi');
        $app->route($atur->rute('/verifikasi-email'), [...$publik, ConfigProvider::VERIFIKASI_EMAIL], ['GET', 'POST'], 'dashboard.verifikasi_email');
        $app->post($atur->rute('/keluar'), [...$masuk, ConfigProvider::KELUAR], 'dashboard.keluar');
        // Ringkasan di beranda dashboard, atau di /ringkasan bila beranda dipakai halaman modul (mis. Uang AdeMS).
        $app->get($atur->beranda === null ? $atur->rute() : $atur->rute(Pengaturan::ALAMAT_RINGKASAN), [...$masuk, RingkasanHandler::class], 'dashboard.ringkasan');
        $app->post($atur->rute(Pengaturan::ALAMAT_ATUR_BERANDA), [...$masuk, BerandaAturHandler::class], 'dashboard.beranda.atur');
        $app->get($atur->rute(Pengaturan::ALAMAT_KARTU_BERANDA), [...$masuk, BerandaKartuHandler::class], 'dashboard.beranda.kartu');
        $app->route($atur->rute('/profil'), [...$masuk, ConfigProvider::PROFIL], ['GET', 'POST'], 'dashboard.profil');
        $app->route($atur->rute('/pengaturan'), [...$masuk, ConfigProvider::PENGATURAN], ['GET', 'POST'], 'dashboard.pengaturan');
        $app->route($atur->rute('/user'), [...$masuk, ConfigProvider::KELOLA_USER], ['GET', 'POST'], 'dashboard.user');
        // Kode foto: 32 heksadesimal (data/upload/avatar) atau 22 huruf/angka (foto di folder Foto Profil berkas).
        $app->get($atur->rute('/foto/{kode:' . FotoUser::POLA_KODE . '}'), [...$masuk, ConfigProvider::FOTO], 'dashboard.foto');
        $app->get($atur->rute('/lokasi'), [...$masuk, ConfigProvider::LOKASI], 'dashboard.lokasi');
        $app->route($atur->rute('/error'), [...$masuk, PesanErrorHandler::class], ['GET', 'POST'], 'dashboard.error');
        $app->route($atur->rute('/notifikasi'), [...$masuk, NotifikasiHandler::class], ['GET', 'POST'], 'dashboard.notifikasi');
        $app->route($atur->rute('/berkas'), [...$masuk, ConfigProvider::BERKAS], ['GET', 'POST'], 'dashboard.berkas');
        $app->get($atur->rute('/berkas/{kode:[0-9A-Za-z]{22}}[/{nama:.+}]'), [...$masuk, ConfigProvider::BERKAS_BUKA], 'dashboard.berkas.buka');
        // Tautan publik berkas: tanpa login dan tanpa session.
        $app->get($atur->rute('/b/{token:[0-9A-Za-z]{32}}[/{sisa:.+}]'), ConfigProvider::BERKAS_PUBLIK, 'dashboard.berkas.publik');

        // Halaman dari modul lain ('dashboard' => ['halaman' => [...]]): wajib login, tampil di kerangka dashboard, dan
        // dijaga bila halaman itu memakai syarat 'peran' atau 'izin'. Halaman 'publik' tanpa login dan tanpa session.
        foreach ($atur->halaman as $h) {
            if ($h['publik']) {
                $app->route($atur->rute($h['jalur']), $h['handler'], $h['metode'], $h['rute']);
                continue;
            }
            $jaga = $h['peran'] === null ? [] : [new PeranHalamanMiddleware($h['peran'], $container->get(Tampilan::class))];
            if ($h['izin'] !== null) {
                $jaga[] = new IzinHalamanMiddleware(
                    $h['izin'],
                    $container->get(Tampilan::class),
                    $container->has(PenjagaIzin::class) ? $container->get(PenjagaIzin::class) : null,
                );
            }
            $app->route($atur->rute($h['jalur']), [...$masuk, ...$jaga, $h['handler']], $h['metode'], $h['rute']);
        }

        if ($atur->utama) {
            $app->get($atur->rute('/website'), [...$masuk, WebsiteHandler::class], 'dashboard.website');
            $app->route($atur->rute('/aset'), [...$masuk, AsetHandler::class], ['GET', 'POST'], 'dashboard.aset');
        }

        return $app;
    }
}
