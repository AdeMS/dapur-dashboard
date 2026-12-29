<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use AdeMS\Dapur\Asset\DaftarAset;
use AdeMS\Dapur\Asset\Katalog;
use AdeMS\Dapur\Asset\PenjagaAkses;
use AdeMS\Dapur\Asset\Pengaturan as PengaturanAset;
use AdeMS\Dapur\Asset\Unggahan;
use AdeMS\Dapur\Berkas\PabrikLayanan as PabrikBerkas;
use AdeMS\Dapur\Dashboard\Beranda\Beranda;
use AdeMS\Dapur\Dashboard\Beranda\PemberitahuanDatabase;
use AdeMS\Dapur\Dashboard\Handler\AsetHandler;
use AdeMS\Dapur\Dashboard\Handler\BerandaAturHandler;
use AdeMS\Dapur\Dashboard\Handler\BerandaKartuHandler;
use AdeMS\Dapur\Dashboard\Handler\NotifikasiHandler;
use AdeMS\Dapur\Dashboard\Handler\PesanErrorHandler;
use AdeMS\Dapur\Dashboard\Notifikasi\Lonceng;
use AdeMS\Dapur\Dashboard\Notifikasi\SumberPesanError;
use AdeMS\Dapur\Dashboard\Handler\RingkasanHandler;
use AdeMS\Dapur\Dashboard\Handler\WebsiteHandler;
use AdeMS\Dapur\Database\PabrikPemasang;
use AdeMS\Dapur\Database\Pemasang;
use AdeMS\Dapur\User\DaftarUser;
use AdeMS\Dapur\User\Konteks;
use AdeMS\Dapur\User\PabrikLayanan as PabrikUser;
use AdeMS\Dapur\User\Pengaturan as PengaturanUser;
use AdeMS\Dapur\User\PengaturanUser as PengaturanMilikUser;
use App\Error\LogError;
use AdeMS\Dapur\User\Pintu;
use Laminas\Db\Adapter\Adapter;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Container\ContainerInterface;
use RuntimeException;

/** Satu factory untuk semua layanan paket; berupa kelas agar konfigurasi tetap bisa di-cache. */
final class PabrikLayanan
{
    public function __invoke(ContainerInterface $c, string $nama): object
    {
        return match ($nama) {
            Pengaturan::class => new Pengaturan($c->get('config')['dashboard'] ?? []),
            Tampilan::class => new Tampilan(
                $c->get(TemplateRendererInterface::class),
                $c->get(Pengaturan::class),
                $c->get(Lonceng::class),
                $c->has(PenjagaIzin::class) ? $c->get(PenjagaIzin::class) : null,
                $c->has(KepalaMenu::class) ? $c->get(KepalaMenu::class) : null,
            ),
            Lonceng::class => new Lonceng(
                $c->get(Pengaturan::class),
                $c,
                $c->has(PengaturanMilikUser::class) ? $c->get(PengaturanMilikUser::class) : null,
                Konteks::lingkup(),
            ),
            SumberPesanError::class => new SumberPesanError(
                $c->get(PesanError::class),
                $c->get(Pengaturan::class)->rute('/error'),
                $c->get(PengaturanUser::class)->zonaWaktu,
            ),
            NotifikasiHandler::class => new NotifikasiHandler($c->get(Tampilan::class), $c->get(Lonceng::class)),
            PesanError::class => new PesanError(
                self::fileLogError($c),
                $c->has(PengaturanMilikUser::class) ? $c->get(PengaturanMilikUser::class) : null,
                Konteks::lingkup(),
            ),
            PesanErrorHandler::class => new PesanErrorHandler(
                $c->get(Tampilan::class),
                $c->get(PesanError::class),
                $c->get(PengaturanUser::class)->zonaWaktu,
            ),
            ConfigProvider::WAJIB_MASUK => PabrikUser::wajibMasuk($c, self::pintu($c)),
            ConfigProvider::MASUK => PabrikUser::masuk($c, self::pintu($c)),
            ConfigProvider::KODE_MASUK => PabrikUser::kodeMasuk($c, self::pintu($c)),
            ConfigProvider::KELUAR => PabrikUser::keluar($c, self::pintu($c)),
            // Profil dari paket user, dengan menu dashboard (Tampilan) dan template dashboard::profil.
            ConfigProvider::PROFIL => PabrikUser::profil($c, self::pintu($c), $c->get(Tampilan::class), 'dashboard::profil'),
            ConfigProvider::PENGATURAN => PabrikUser::pengaturan($c, self::pintu($c), $c->get(Tampilan::class), 'dashboard::pengaturan'),
            // Aktif/nonaktif akun berlaku di semua website, jadi hanya diizinkan di dashboard utama.
            ConfigProvider::KELOLA_USER => PabrikUser::kelolaUser(
                $c,
                self::pintu($c),
                $c->get(Tampilan::class),
                'dashboard::user',
                $c->get(Pengaturan::class)->utama,
                self::websiteTerdaftar($c),
            ),
            ConfigProvider::FOTO => PabrikUser::foto($c, self::pintu($c)),
            ConfigProvider::LOKASI => PabrikUser::lokasi($c),
            ConfigProvider::BERKAS => PabrikBerkas::jelajah($c, self::pintu($c), $c->get(Tampilan::class)),
            ConfigProvider::BERKAS_BUKA => PabrikBerkas::buka($c, self::pintu($c)),
            ConfigProvider::BERKAS_PUBLIK => PabrikBerkas::publik($c, self::pintu($c)),
            ConfigProvider::LUPA_SANDI => PabrikUser::lupaSandi($c, self::pintu($c)),
            ConfigProvider::ATUR_SANDI => PabrikUser::aturSandi($c, self::pintu($c)),
            ConfigProvider::VERIFIKASI_EMAIL => PabrikUser::verifikasiEmail($c, self::pintu($c)),
            RingkasanHandler::class => new RingkasanHandler($c->get(Tampilan::class), $c->get(Beranda::class)),
            Beranda::class => new Beranda(
                $c->get(Pengaturan::class),
                $c,
                $c->get(TemplateRendererInterface::class),
                $c->has(PengaturanMilikUser::class) ? $c->get(PengaturanMilikUser::class) : null,
                Konteks::lingkup(),
                $c->get(Pengaturan::class)->rute(Pengaturan::ALAMAT_ATUR_BERANDA),
                $c->get(Pengaturan::class)->rute(Pengaturan::ALAMAT_KARTU_BERANDA),
            ),
            BerandaAturHandler::class => new BerandaAturHandler($c->get(Beranda::class)),
            BerandaKartuHandler::class => new BerandaKartuHandler($c->get(Beranda::class)),
            PemberitahuanDatabase::class => new PemberitahuanDatabase(
                static fn (): Pemasang => PabrikPemasang::dariContainer($c),
                'php dapur pasang' . (Konteks::websiteAktif() === null ? '' : ' --website=' . Konteks::websiteAktif()),
            ),
            WebsiteHandler::class => new WebsiteHandler($c->get(Tampilan::class), Konteks::folderInti()),
            AsetHandler::class => new AsetHandler(
                $c->get(Tampilan::class),
                $c->get(Katalog::class),
                $c->has(Adapter::class) ? $c->get(DaftarAset::class) : null,
                $c->get(PengaturanAset::class),
                $c->get(Unggahan::class),
                self::websiteTerdaftar($c),
                $c->get(PengaturanUser::class)->zonaWaktu,
            ),
            PenjagaAkses::class => new PenjagaAksesUser(
                $c->get(DaftarUser::class),
                Konteks::folderSesi(),
                $c->get(Pengaturan::class)->batasDiam,
                Konteks::lingkup(),
            ),
            default => throw new RuntimeException("Layanan dashboard tidak dikenal: {$nama}"),
        };
    }

    /**
     * File log error yang dibaca halaman Pesan Error. Dashboard utama: log inti dan semua website (bila
     * adems/dapur-multiwebsite 1.2 terpasang). Dashboard website: log website itu saja. Kosong bila inti Dapur
     * belum memiliki log error (sebelum 2.8).
     *
     * @return list<string>
     */
    private static function fileLogError(ContainerInterface $c): array
    {
        if (! class_exists(LogError::class) || ! $c->has(LogError::class)) {
            return [];
        }

        $inti = $c->get(LogError::class)->file;
        if (! $c->get(Pengaturan::class)->utama) {
            return [$inti];
        }

        $perintah = 'AdeMS\Dapur\MultiWebsite\Perintah';
        $semua    = class_exists($perintah) && method_exists($perintah, 'fileLogErrorSemua')
            ? (new $perintah(Konteks::folderInti()))->fileLogErrorSemua($inti)
            : null;

        return $semua === null ? [$inti] : array_values(array_filter($semua, 'is_string'));
    }

    /**
     * Website yang aksesnya bisa diatur admin super dari halaman User dashboard utama; null di dashboard website
     * atau bila adems/dapur-multiwebsite tidak terpasang.
     */
    private static function websiteTerdaftar(ContainerInterface $c): ?WebsiteTerdaftar
    {
        $inti = Konteks::folderInti();
        if (! $c->get(Pengaturan::class)->utama || ! WebsiteTerdaftar::tersedia($inti)) {
            return null;
        }

        return new WebsiteTerdaftar($inti, $c->get(PengaturanUser::class)->domainEmail);
    }

    /** Pintu login dashboard: lingkup 'dashboard' di inti, atau nama domain di website. */
    private static function pintu(ContainerInterface $c): Pintu
    {
        return $c->get(Pengaturan::class)->pintu(Konteks::lingkup());
    }
}
