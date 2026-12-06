<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Notifikasi;

use AdeMS\Dapur\Dashboard\Beranda\Pemberitahuan;
use AdeMS\Dapur\Dashboard\Handler\PesanErrorHandler;
use AdeMS\Dapur\Dashboard\PesanError;
use AdeMS\Dapur\User\User;
use DateTimeZone;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Pesan Error (log error website, hanya admin) sebagai sumber notifikasi berlabel "Sistem". Tanda dibaca memakai
 * penyimpanan Pesan Error sendiri (per error), jadi sama dengan halaman Pesan Error.
 */
final class SumberPesanError implements PenandaNotifikasi
{
    public function __construct(
        private readonly PesanError $pesanError,
        private readonly string $alamat,
        private readonly DateTimeZone $zonaWaktu,
    ) {
    }

    public function daftar(ServerRequestInterface $request, int $maks): array
    {
        $user = $request->getAttribute(User::class);
        if (! $user instanceof User || ! $this->pesanError->tersedia()) {
            return [];
        }
        $hasil = [];
        foreach ($this->pesanError->terbaru($user->id, $maks) as $e) {
            $kode = strtoupper((string) ($e['kode'] ?? ''));
            if (preg_match(Notifikasi::POLA_KUNCI, $kode) !== 1) {
                continue;
            }
            $hasil[] = new Notifikasi(
                kunci: $kode,
                judul: 'Error ' . $kode . ' · ' . (string) ($e['host'] ?? '') . (string) ($e['alamat'] ?? ''),
                keterangan: (string) ($e['pesan'] ?? ''),
                waktu: (string) ($e['waktu'] ?? ''),
                waktuTeks: PesanErrorHandler::waktu((string) ($e['waktu'] ?? ''), $this->zonaWaktu),
                tautan: $this->alamat . '?kode=' . rawurlencode($kode),
                tingkat: Pemberitahuan::KRITIS,
                ikon: 'bug',
                dibaca: ! $e['baru'],
                bisaBelum: false,
            );
        }

        return $hasil;
    }

    public function jumlahBelumDibaca(ServerRequestInterface $request): int
    {
        $user = $request->getAttribute(User::class);

        return $user instanceof User && $this->pesanError->tersedia() ? $this->pesanError->jumlahBelumDibaca($user->id) : 0;
    }

    public function tandai(ServerRequestInterface $request, string $kunci, bool $dibaca): void
    {
        $user = $request->getAttribute(User::class);
        // Pesan Error hanya menyimpan "sudah dibaca"; menandai belum dibaca tidak didukung.
        if ($dibaca && $user instanceof User && $this->pesanError->bisaMenandai()) {
            $this->pesanError->tandaiDibaca($user->id, $kunci);
        }
    }

    public function tandaiSemua(ServerRequestInterface $request): void
    {
        $user = $request->getAttribute(User::class);
        if ($user instanceof User && $this->pesanError->bisaMenandai()) {
            $this->pesanError->tandaiSemuaDibaca($user->id);
        }
    }
}
