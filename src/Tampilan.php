<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use AdeMS\Dapur\Dashboard\Notifikasi\Lonceng;
use AdeMS\Dapur\User\Middleware\WajibMasukMiddleware;
use AdeMS\Dapur\User\PenyajiHalaman;
use AdeMS\Dapur\User\Sesi;
use AdeMS\Dapur\User\TokenCsrf;
use AdeMS\Dapur\User\User;
use Laminas\Diactoros\Response\HtmlResponse;
use Mezzio\Router\RouteResult;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Merender halaman dashboard di dalam kerangka dashboard (menu samping di kiri dan menu user di navbar),
 * dengan data yang selalu dibutuhkan template. Dipakai juga oleh halaman Profil dan kelola user dari paket
 * user, agar halaman itu tampil dengan menu dashboard.
 */
final class Tampilan implements PenyajiHalaman
{
    /**
     * Template kerangka bawaan yang membungkus setiap halaman dashboard. Bisa diganti lewat 'dashboard' => ['kerangka'];
     * kerangka pengganti sebaiknya membungkus kerangka ini (lihat README), agar menu user dan notifikasi tetap ada.
     */
    public const KERANGKA = 'dashboard::kerangka';

    /** Jumlah notifikasi di dropdown lonceng (sisanya di halaman Notifikasi). */
    public const JUMLAH_NOTIFIKASI = 6;

    public function __construct(
        private readonly TemplateRendererInterface $renderer,
        private readonly Pengaturan $pengaturan,
        private readonly ?Lonceng $lonceng = null,
    ) {
    }

    /** @param array<string, mixed> $data */
    public function halaman(
        string $template,
        ServerRequestInterface $request,
        array $data = [],
        int $status = 200,
    ): ResponseInterface {
        $sesi = $request->getAttribute(Sesi::class);
        assert($sesi instanceof Sesi);

        $user  = $request->getAttribute(User::class);
        $peran = $request->getAttribute(WajibMasukMiddleware::ATRIBUT_PERAN);

        $data += [
            'notifikasi'   => $user instanceof User ? $this->notifikasi($request) : null,
            'layout'       => $this->pengaturan->layout,
            'menu'         => $this->menu($request->getAttribute(WajibMasukMiddleware::ATRIBUT_PERAN)),
            'ruteAktif'    => $request->getAttribute(RouteResult::class)?->getMatchedRouteName() ?: null,
            'user'         => $user,
            'emailTampil'  => $request->getAttribute(WajibMasukMiddleware::ATRIBUT_EMAIL),
            'identitas'    => $request->getAttribute(WajibMasukMiddleware::ATRIBUT_IDENTITAS),
            'alamatKeluar' => $this->pengaturan->rute('/keluar'),
            'alamatProfil' => $this->pengaturan->rute('/profil'),
            'alamatPengaturan' => $this->pengaturan->rute('/pengaturan'),
            'peranUser'    => $peran,
            'tokenCsrf'    => (new TokenCsrf($sesi))->token(),
            'fieldCsrf'    => TokenCsrf::FIELD,
        ];

        // Halaman dirender tanpa layout, lalu dimasukkan ke kerangka dashboard (menu samping + menu user),
        // dan kerangka itulah yang memakai layout website.
        $isi = $this->renderer->render($template, ['layout' => false] + $data);

        return new HtmlResponse($this->renderer->render($this->pengaturan->kerangka, ['isi' => $isi] + $data), $status);
    }

    /**
     * Lonceng gabungan: jumlah yang belum dibaca, beberapa notifikasi teratas, dan jumlah per modul (saringan). Null bila
     * tidak ada sumber notifikasi yang berlaku untuk user ini (lonceng tidak tampil).
     *
     * @return array{jumlah: int, terbaru: list<array<string, mixed>>, alamat: string, modul: list<array{nama: string, label: string, jumlah: int}>}|null
     */
    private function notifikasi(ServerRequestInterface $request): ?array
    {
        if ($this->lonceng === null || ! $this->lonceng->tersedia($request)) {
            return null;
        }
        try {
            $daftar = $this->lonceng->daftar($request);
            $jumlah = $this->lonceng->jumlahBelumDibaca($request);
        } catch (\Throwable $e) {
            error_log('dapur-dashboard: lonceng gagal: ' . $e->getMessage());

            return null;
        }
        $modul = [];
        foreach ($this->lonceng->sumber($request) as $s) {
            $modul[$s['nama']] = ['nama' => $s['nama'], 'label' => $s['label'], 'jumlah' => 0];
        }
        foreach ($daftar as $r) {
            $modul[$r['modul']]['jumlah']++;
        }

        return [
            'jumlah'  => $jumlah,
            'terbaru' => array_slice($daftar, 0, self::JUMLAH_NOTIFIKASI),
            'semua'   => count($daftar),
            'alamat'  => $this->pengaturan->rute('/notifikasi'),
            'modul'   => array_values($modul),
        ];
    }

    /**
     * Menu yang boleh dilihat user ini: item dengan 'peran' hanya tampil untuk peran tersebut. Peran 'admin'
     * berarti admin mana pun (admin super atau admin web). Item dikumpulkan per kelompok, dengan urutan kelompok
     * menurut kemunculan pertamanya, agar item tambahan dari website masuk ke kelompok yang sama.
     *
     * @return list<array{label: string, rute: string, ikon: string, peran: ?string, kelompok: string}>
     */
    private function menu(mixed $peran): array
    {
        $kelompok = [];
        foreach ($this->pengaturan->menu as $item) {
            if (Pengaturan::boleh($item['peran'], $peran)) {
                $kelompok[$item['kelompok']][] = $item;
            }
        }

        return $kelompok === [] ? [] : array_merge(...array_values($kelompok));
    }
}
