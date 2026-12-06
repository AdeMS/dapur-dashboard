<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Handler;

use AdeMS\Dapur\Dashboard\Notifikasi\Lonceng;
use AdeMS\Dapur\Dashboard\Notifikasi\Notifikasi;
use AdeMS\Dapur\Dashboard\Tampilan;
use AdeMS\Dapur\User\Sesi;
use AdeMS\Dapur\User\TokenCsrf;
use Laminas\Diactoros\Response\EmptyResponse;
use Laminas\Diactoros\Response\RedirectResponse;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

/**
 * Halaman Notifikasi: semua notifikasi lonceng dari semua modul, dengan saringan modul (?modul=) dan "belum dibaca"
 * (?belum=1), tombol aksi dari modul, dan tanda dibaca.
 *
 * GET ?buka=<kunci> menandai notifikasi itu dibaca lalu membuka tujuannya (dipakai baris di lonceng dan halaman ini).
 * POST aksi=baca|belum&kunci=... atau aksi=semua[&modul=...] mengubah tanda dibaca lalu kembali ke halaman ini.
 */
final class NotifikasiHandler implements RequestHandlerInterface
{
    /** Notifikasi per tampilan; "Tampilkan lebih banyak" menambah sebanyak ini. */
    public const JUMLAH = 50;

    public function __construct(
        private readonly Tampilan $tampilan,
        private readonly Lonceng $lonceng,
    ) {
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() === 'POST') {
            return $this->kirim($request);
        }
        $q    = $request->getQueryParams();
        $buka = is_string($q['buka'] ?? null) ? $q['buka'] : null;
        if ($buka !== null) {
            $r = $this->lonceng->cari($request, $buka);
            if ($r !== null) {
                $this->lonceng->tandai($request, $buka, true);
                if ($r['n']->tautan !== null) {
                    return new RedirectResponse($r['n']->tautan);
                }
            }

            return new RedirectResponse((string) $request->getUri()->withQuery(''));
        }

        $semua  = $this->lonceng->daftar($request);
        $modul  = [];
        foreach ($this->lonceng->sumber($request) as $s) {
            $modul[$s['nama']] = ['nama' => $s['nama'], 'label' => $s['label'], 'ikon' => $s['ikon'], 'jumlah' => 0, 'belum' => 0];
        }
        foreach ($semua as $r) {
            $modul[$r['modul']]['jumlah']++;
            $modul[$r['modul']]['belum'] += $r['dibaca'] ? 0 : 1;
        }
        $pilih  = is_string($q['modul'] ?? null) && isset($modul[$q['modul']]) ? $q['modul'] : null;
        $belum  = ($q['belum'] ?? null) === '1';
        $daftar = array_values(array_filter($semua, static fn (array $r): bool => ($pilih === null || $r['modul'] === $pilih) && (! $belum || ! $r['dibaca'])));
        $jumlah = is_string($q['jumlah'] ?? null) && ctype_digit($q['jumlah']) ? max(self::JUMLAH, min(1000, (int) $q['jumlah'])) : self::JUMLAH;

        return $this->tampilan->halaman('dashboard::notifikasi', $request, [
            'daftar'      => array_slice($daftar, 0, $jumlah),
            'lebihBanyak' => count($daftar) > $jumlah ? $jumlah + self::JUMLAH : null,
            'modul'       => array_values($modul),
            'pilihModul'  => $pilih,
            'hanyaBelum'  => $belum,
            'adaBelum'    => in_array(false, array_column($daftar, 'dibaca'), true),
            'bisaMenandai' => $this->lonceng->bisaMenandai(),
        ]);
    }

    private function kirim(ServerRequestInterface $request): ResponseInterface
    {
        $sesi = $request->getAttribute(Sesi::class);
        $isi  = (array) $request->getParsedBody();
        if (! $sesi instanceof Sesi || ! (new TokenCsrf($sesi))->sah($isi[TokenCsrf::FIELD] ?? null)) {
            return new EmptyResponse(400);
        }
        $aksi  = $isi['aksi'] ?? null;
        $kunci = is_string($isi['kunci'] ?? null) ? $isi['kunci'] : '';
        match ($aksi) {
            'baca', 'belum' => $this->lonceng->tandai($request, $kunci, $aksi === 'baca'),
            'semua'         => $this->lonceng->tandaiSemua($request, is_string($isi['modul'] ?? null) && $isi['modul'] !== '' ? $isi['modul'] : null),
            default         => null,
        };
        if (($isi['json'] ?? null) === '1') {
            return new EmptyResponse(204);
        }
        // Kembali ke tampilan yang sama (saringan dipertahankan; hanya query dari halaman ini).
        $kembali = is_string($isi['kembali'] ?? null) && preg_match('/^\?[A-Za-z0-9=&_.%-]*$/', $isi['kembali']) === 1 ? $isi['kembali'] : '';

        return new RedirectResponse($request->getUri()->getPath() . $kembali);
    }

    /** Alamat untuk membuka satu notifikasi (ditandai dibaca, lalu ke tujuannya). */
    public static function alamatBuka(string $alamatNotifikasi, string $kunci): string
    {
        return $alamatNotifikasi . '?buka=' . rawurlencode($kunci);
    }

    /** @return list<array{label: string, tautan: string, metode: string, isi: array<string, string>, konfirmasi: ?string, ikon: ?string, utama: bool}> */
    public static function aksi(Notifikasi $n): array
    {
        return array_map(static fn (array $a): array => [
            'label'      => $a['label'],
            'tautan'     => $a['tautan'],
            'metode'     => ($a['metode'] ?? 'get') === 'post' ? 'post' : 'get',
            'isi'        => array_map('strval', $a['isi'] ?? []),
            'konfirmasi' => $a['konfirmasi'] ?? null,
            'ikon'       => $a['ikon'] ?? null,
            'utama'      => (bool) ($a['utama'] ?? false),
        ], $n->aksi);
    }
}
