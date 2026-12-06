<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Notifikasi;

use AdeMS\Dapur\Dashboard\Beranda\Pemberitahuan;
use AdeMS\Dapur\Dashboard\Pengaturan;
use AdeMS\Dapur\User\Middleware\WajibMasukMiddleware;
use AdeMS\Dapur\User\PengaturanUser;
use AdeMS\Dapur\User\User;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

/**
 * Lonceng gabungan: notifikasi dari semua sumber modul yang boleh dilihat user ini ('dashboard' => ['notifikasi']),
 * dengan tanda "sudah dibaca". Kunci gabungan = "<nama sumber>|<kunci notifikasi>".
 *
 * Tanda dibaca untuk sumber biasa disimpan di pengaturan user (dashboard.notifikasi_dibaca.<lingkup>, bersambung .2,
 * .3, ...), hanya untuk notifikasi yang masih ada: yang sudah hilang dibuang saat menyimpan.
 */
final class Lonceng
{
    /** Notifikasi yang dibaca dari tiap sumber untuk lonceng dan halaman Notifikasi. */
    public const MAKS_SUMBER = 200;
    /** Angka di lonceng paling banyak ini (lebih dari itu tampil "99+"). */
    public const JUMLAH_MAKS = 99;
    private const KUNCI = 'dashboard.notifikasi_dibaca';
    private const PANJANG_NILAI = 255;
    private const BAGIAN_MAKS = 24;
    /** Urutan tingkat di daftar: yang paling mendesak dulu. */
    private const BOBOT = [Pemberitahuan::KRITIS => 0, Pemberitahuan::PERINGATAN => 1, Pemberitahuan::INFO => 2, Pemberitahuan::SUKSES => 3];

    /** @var array<string, array{sumber: array, daftar: list<array<string, mixed>>}> per request */
    private array $simpan = [];

    public function __construct(
        private readonly Pengaturan $pengaturan,
        private readonly ContainerInterface $container,
        private readonly ?PengaturanUser $pengaturanUser,
        private readonly string $lingkup,
    ) {
    }

    /**
     * Sumber yang boleh dilihat user ini.
     *
     * @return list<array{nama: string, label: string, ikon: string, kelas: string, peran: ?string, urutan: int, objek: SumberNotifikasi}>
     */
    public function sumber(ServerRequestInterface $request): array
    {
        $peran = $request->getAttribute(WajibMasukMiddleware::ATRIBUT_PERAN);
        $hasil = [];
        foreach ($this->pengaturan->notifikasi as $s) {
            if (! Pengaturan::boleh($s['peran'], $peran)) {
                continue;
            }
            try {
                $objek = $this->container->get($s['kelas']);
                if (! $objek instanceof SumberNotifikasi) {
                    throw new \RuntimeException("Layanan {$s['kelas']} bukan SumberNotifikasi.");
                }
                $hasil[] = $s + ['objek' => $objek];
            } catch (Throwable $e) {
                error_log("dapur-dashboard: sumber notifikasi {$s['nama']} gagal: " . $e->getMessage());
            }
        }

        return $hasil;
    }

    /** Lonceng tampil bila ada sumber yang berlaku untuk user ini. */
    public function tersedia(ServerRequestInterface $request): bool
    {
        return $this->sumber($request) !== [];
    }

    /**
     * Semua notifikasi menurut tingkat mendesak, lalu urutan sumber (mis. pengingat menurut tanggal). Kejadian yang sudah
     * dibaca turun ke bawah; tugas (Notifikasi::$tugas) tetap di posisinya walau sudah dibaca.
     *
     * @return list<array{kunci: string, modul: string, label: string, ikon: string, n: Notifikasi, dibaca: bool}>
     */
    public function daftar(ServerRequestInterface $request): array
    {
        $kunciReq = spl_object_hash($request);
        if (isset($this->simpan[$kunciReq])) {
            return $this->simpan[$kunciReq];
        }
        $user   = $request->getAttribute(User::class);
        $dibaca = $user instanceof User ? array_flip($this->bacaDibaca($user->id)) : [];
        $hasil  = [];
        $urut   = 0;
        foreach ($this->sumber($request) as $i => $s) {
            try {
                $daftar = $s['objek']->daftar($request, self::MAKS_SUMBER);
            } catch (Throwable $e) {
                error_log("dapur-dashboard: sumber notifikasi {$s['nama']} gagal: " . $e->getMessage());
                continue;
            }
            foreach ($daftar as $n) {
                if (! $n instanceof Notifikasi) {
                    continue;
                }
                $kunci   = $s['nama'] . '|' . $n->kunci;
                $hasil[] = [
                    'kunci'  => $kunci,
                    'modul'  => $s['nama'],
                    'label'  => $s['label'],
                    'ikon'   => $n->ikon ?? $s['ikon'],
                    'n'      => $n,
                    'dibaca' => $s['objek'] instanceof PenandaNotifikasi ? (bool) $n->dibaca : isset($dibaca[$kunci]),
                    'urut'   => [$i, $urut++],
                ];
            }
        }
        // Kejadian (mis. error) yang sudah dibaca turun ke bawah; tugas (mis. pengingat) tetap di tempatnya sampai ditangani.
        $turun = static fn (array $r): bool => $r['dibaca'] && ! $r['n']->tugas;
        usort($hasil, static fn (array $a, array $b): int => [$turun($a), self::BOBOT[$a['n']->tingkat], $a['urut']]
            <=> [$turun($b), self::BOBOT[$b['n']->tingkat], $b['urut']]);

        return $this->simpan[$kunciReq] = array_map(static function (array $r): array {
            unset($r['urut']);

            return $r;
        }, $hasil);
    }

    /** Jumlah yang belum dibaca dari semua sumber, paling banyak JUMLAH_MAKS. */
    public function jumlahBelumDibaca(ServerRequestInterface $request): int
    {
        $jumlah = 0;
        $biasa  = false;
        foreach ($this->sumber($request) as $s) {
            if ($s['objek'] instanceof PenandaNotifikasi) {
                try {
                    $jumlah += $s['objek']->jumlahBelumDibaca($request);
                } catch (Throwable $e) {
                    error_log("dapur-dashboard: sumber notifikasi {$s['nama']} gagal: " . $e->getMessage());
                }
            } else {
                $biasa = true;
            }
        }
        if ($biasa) {
            $penanda = array_column(array_filter($this->sumber($request), static fn (array $s): bool => $s['objek'] instanceof PenandaNotifikasi), 'nama');
            foreach ($this->daftar($request) as $r) {
                if (! $r['dibaca'] && ! in_array($r['modul'], $penanda, true)) {
                    $jumlah++;
                }
            }
        }

        return min($jumlah, self::JUMLAH_MAKS);
    }

    /** Satu notifikasi menurut kunci gabungannya, atau null. @return array<string, mixed>|null */
    public function cari(ServerRequestInterface $request, string $kunci): ?array
    {
        foreach ($this->daftar($request) as $r) {
            if ($r['kunci'] === $kunci) {
                return $r;
            }
        }

        return null;
    }

    /** Tandai satu notifikasi (kunci gabungan) sudah atau belum dibaca. */
    public function tandai(ServerRequestInterface $request, string $kunci, bool $dibaca): void
    {
        $user = $request->getAttribute(User::class);
        $r    = $this->cari($request, $kunci);
        if (! $user instanceof User || $r === null) {
            return;
        }
        $objek = $this->objek($request, $r['modul']);
        if ($objek instanceof PenandaNotifikasi) {
            $objek->tandai($request, $r['n']->kunci, $dibaca);
        } elseif ($dibaca || $r['n']->bisaBelum) {
            $this->simpanDibaca($request, $user->id, static fn (array $sudah): array => $dibaca
                ? [...$sudah, $kunci]
                : array_values(array_diff($sudah, [$kunci])));
        }
        unset($this->simpan[spl_object_hash($request)]);
    }

    /** Tandai semua sudah dibaca; bila $modul diberikan, hanya dari sumber itu. */
    public function tandaiSemua(ServerRequestInterface $request, ?string $modul = null): void
    {
        $user = $request->getAttribute(User::class);
        if (! $user instanceof User) {
            return;
        }
        foreach ($this->sumber($request) as $s) {
            if (($modul === null || $s['nama'] === $modul) && $s['objek'] instanceof PenandaNotifikasi) {
                $s['objek']->tandaiSemua($request);
            }
        }
        $semua = array_column(array_filter($this->daftar($request), static fn (array $r): bool => $modul === null || $r['modul'] === $modul), 'kunci');
        $this->simpanDibaca($request, $user->id, static fn (array $sudah): array => [...$sudah, ...$semua]);
        unset($this->simpan[spl_object_hash($request)]);
    }

    /** Tanda dibaca tersimpan (hanya bila tabel pengaturan user ada). */
    public function bisaMenandai(): bool
    {
        try {
            return $this->pengaturanUser !== null && $this->pengaturanUser->tersedia();
        } catch (Throwable) {
            return false;
        }
    }

    private function objek(ServerRequestInterface $request, string $nama): ?SumberNotifikasi
    {
        foreach ($this->sumber($request) as $s) {
            if ($s['nama'] === $nama) {
                return $s['objek'];
            }
        }

        return null;
    }

    /** @param callable(list<string>): list<string> $ubah */
    private function simpanDibaca(ServerRequestInterface $request, int $userId, callable $ubah): void
    {
        if (! $this->bisaMenandai()) {
            return;
        }
        // Hanya kunci notifikasi yang masih ada dari sumber biasa: yang sudah hilang tidak perlu diingat lagi.
        $ada = [];
        foreach ($this->daftar($request) as $r) {
            if (! $this->objek($request, $r['modul']) instanceof PenandaNotifikasi) {
                $ada[$r['kunci']] = true;
            }
        }
        $kunci = array_values(array_unique(array_filter($ubah($this->bacaDibaca($userId)), static fn (string $k): bool => isset($ada[$k]))));
        $bagian = [];
        foreach ($kunci as $k) {
            $i = array_key_last($bagian);
            if ($i === null || strlen($bagian[$i] . ',' . $k) > self::PANJANG_NILAI) {
                $bagian[] = $k;
            } else {
                $bagian[$i] .= ',' . $k;
            }
        }
        $bagian = array_slice($bagian, -self::BAGIAN_MAKS);
        for ($i = 1; $i <= self::BAGIAN_MAKS; $i++) {
            $nilai = $bagian[$i - 1] ?? null;
            if ($nilai === null && $this->pengaturanUser->ambil($userId, $this->kunci($i)) === null) {
                break;
            }
            $nilai === null ? $this->pengaturanUser->hapus($userId, $this->kunci($i)) : $this->pengaturanUser->simpan($userId, $this->kunci($i), $nilai);
        }
    }

    /** @return list<string> */
    private function bacaDibaca(int $userId): array
    {
        if (! $this->bisaMenandai()) {
            return [];
        }
        $hasil = [];
        try {
            for ($i = 1; $i <= self::BAGIAN_MAKS; $i++) {
                $nilai = $this->pengaturanUser->ambil($userId, $this->kunci($i));
                if ($nilai === null || $nilai === '') {
                    break;
                }
                array_push($hasil, ...explode(',', $nilai));
            }
        } catch (Throwable) {
            return [];
        }

        return $hasil;
    }

    private function kunci(int $bagian): string
    {
        return self::KUNCI . '.' . $this->lingkup . ($bagian === 1 ? '' : '.' . $bagian);
    }
}
