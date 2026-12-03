<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Beranda;

use AdeMS\Dapur\Dashboard\Pengaturan;
use AdeMS\Dapur\User\Middleware\WajibMasukMiddleware;
use AdeMS\Dapur\User\PengaturanUser;
use AdeMS\Dapur\User\Sesi;
use AdeMS\Dapur\User\TokenCsrf;
use AdeMS\Dapur\User\User;
use Mezzio\Template\TemplateRendererInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

/**
 * Beranda modular: kartu dari semua modul ('dashboard' => ['kartu' => ...]), disusun menurut pilihan akun (kartu mana
 * yang tampil dan urutannya). Pilihan disimpan per akun dan per website di pengaturan user (adems/dapur-user), dengan
 * bentuk "uang.saldo,-uang.akun,..." (tanda minus = disembunyikan). Kartu baru dari modul yang belum ada di pilihan
 * ditaruh di akhir dan tampil bila 'bawaan' bernilai true.
 */
final class Beranda
{
    public const TEMPLATE = 'dashboard::beranda';

    public function __construct(
        private readonly Pengaturan $pengaturan,
        private readonly ContainerInterface $container,
        private readonly TemplateRendererInterface $renderer,
        private readonly ?PengaturanUser $pengaturanUser,
        private readonly string $lingkup,
        private readonly string $alamatAtur,
        private readonly string $alamatKartu = '',
    ) {
    }

    /** Kunci pengaturan user untuk susunan beranda di lingkup (website) ini. */
    public function kunci(): string
    {
        return 'dashboard.beranda.' . $this->lingkup;
    }

    /**
     * Kartu yang boleh dilihat user ini, menurut susunan pilihannya.
     *
     * @return list<array{nama: string, judul: string, kelas: string, lebar: string, urutan: int, peran: ?string, bawaan: bool, ikon: string, tampil: bool}>
     */
    public function susunan(int $userId, mixed $peran): array
    {
        $boleh = [];
        foreach ($this->pengaturan->kartu as $k) {
            if (Pengaturan::boleh($k['peran'], $peran)) {
                $boleh[$k['nama']] = $k;
            }
        }

        $hasil = [];
        foreach (self::uraikan($this->simpanan($userId)) as $nama => $tampil) {
            if (isset($boleh[$nama])) {
                $hasil[] = $boleh[$nama] + ['tampil' => $tampil];
                unset($boleh[$nama]);
            }
        }
        foreach ($boleh as $k) {
            $hasil[] = $k + ['tampil' => $k['bawaan']];
        }

        return $hasil;
    }

    /** Apakah susunan bisa disimpan (tabel pengaturan user sudah dipasang). */
    public function bisaDiatur(): bool
    {
        try {
            return $this->pengaturanUser !== null && $this->pengaturanUser->tersedia();
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Simpan susunan: daftar nama kartu menurut urutan, dengan awalan '-' untuk yang disembunyikan. Nama yang tidak
     * dikenal dibuang. Null = kembalikan susunan bawaan.
     *
     * @param list<string>|null $susunan
     */
    public function simpan(int $userId, ?array $susunan): void
    {
        if ($this->pengaturanUser === null) {
            return;
        }
        if ($susunan === null) {
            $this->pengaturanUser->hapus($userId, $this->kunci());

            return;
        }

        $dikenal = array_column($this->pengaturan->kartu, 'nama', 'nama');
        $bagian  = [];
        foreach ($susunan as $s) {
            $nama = ltrim($s, '-');
            if (isset($dikenal[$nama]) && ! isset($bagian[$nama])) {
                $bagian[$nama] = (str_starts_with($s, '-') ? '-' : '') . $nama;
            }
        }

        // Nilai pengaturan paling panjang 255 byte: kartu yang tidak muat kembali mengikuti bawaannya.
        $nilai = '';
        foreach ($bagian as $b) {
            if (strlen($nilai) + strlen($b) + 1 > 255) {
                break;
            }
            $nilai .= ($nilai === '' ? '' : ',') . $b;
        }
        $this->pengaturanUser->simpan($userId, $this->kunci(), $nilai);
    }

    /** HTML kartu-kartu beranda untuk user yang sedang masuk, beserta tombol dan mode "Atur beranda". */
    public function render(ServerRequestInterface $request): string
    {
        $user = $request->getAttribute(User::class);
        if (! $user instanceof User) {
            return '';
        }

        $kartu = [];
        foreach ($this->susunan($user->id, $request->getAttribute(WajibMasukMiddleware::ATRIBUT_PERAN)) as $k) {
            $k['html'] = $k['tampil'] ? $this->isi($k, $request) : null;
            // Kartu yang tampil tetapi tidak punya isi untuk saat ini (null) tidak diberi kolom, kecuali di mode atur.
            $kartu[] = $k;
        }

        $sesi = $request->getAttribute(Sesi::class);

        return $this->renderer->render(self::TEMPLATE, [
            'layout'        => false,
            'pemberitahuan' => $this->pemberitahuan($request),
            'kartu'         => $kartu,
            'bisaDiatur' => $this->bisaDiatur() && $kartu !== [],
            'alamatAtur' => $this->alamatAtur,
            'alamatKartu' => $this->alamatKartu,
            'tokenCsrf'  => $sesi instanceof Sesi ? (new TokenCsrf($sesi))->token() : '',
            'fieldCsrf'  => TokenCsrf::FIELD,
        ]);
    }

    /**
     * Pemberitahuan yang berlaku untuk user ini, menurut urutan sumbernya. Sumber yang gagal dilewati (galatnya tercatat).
     *
     * @return list<Pemberitahuan>
     */
    public function pemberitahuan(ServerRequestInterface $request): array
    {
        $peran = $request->getAttribute(WajibMasukMiddleware::ATRIBUT_PERAN);
        $hasil = [];
        foreach ($this->pengaturan->pemberitahuan as $p) {
            if (! Pengaturan::boleh($p['peran'], $peran)) {
                continue;
            }
            try {
                $sumber = $this->container->get($p['kelas']);
                if (! $sumber instanceof PemberitahuanBeranda) {
                    throw new \RuntimeException("Layanan {$p['kelas']} bukan PemberitahuanBeranda.");
                }
                $isi = $sumber->isi($request);
                foreach ($isi instanceof Pemberitahuan ? [$isi] : ($isi ?? []) as $satu) {
                    if ($satu instanceof Pemberitahuan) {
                        $hasil[] = $satu;
                    }
                }
            } catch (Throwable $e) {
                error_log("dapur-dashboard: pemberitahuan beranda {$p['nama']} gagal: " . $e->getMessage());
            }
        }

        return $hasil;
    }

    /**
     * HTML satu kartu untuk user ini (mis. sesudah memilih bulan lain di kartu itu), atau null bila kartu tidak dikenal,
     * tidak boleh dilihat perannya, atau tidak punya isi saat ini. Query request diteruskan ke kartu.
     */
    public function kartuHtml(ServerRequestInterface $request, string $nama): ?string
    {
        $peran = $request->getAttribute(WajibMasukMiddleware::ATRIBUT_PERAN);
        foreach ($this->pengaturan->kartu as $k) {
            if ($k['nama'] === $nama && Pengaturan::boleh($k['peran'], $peran)) {
                return $this->isi($k, $request);
            }
        }

        return null;
    }

    /** @param array{nama: string, judul: string, kelas: string} $k */
    private function isi(array $k, ServerRequestInterface $request): ?string
    {
        try {
            $kartu = $this->container->get($k['kelas']);
            if (! $kartu instanceof KartuBeranda) {
                throw new \RuntimeException("Layanan {$k['kelas']} bukan KartuBeranda.");
            }
            $isi = $kartu->isi($request);
            if ($isi === null) {
                return null;
            }

            return $this->renderer->render($isi['template'], ['layout' => false] + $isi['data']);
        } catch (Throwable $e) {
            // Satu kartu yang gagal tidak membuat seluruh beranda gagal; galatnya tetap tercatat.
            error_log("dapur-dashboard: kartu beranda {$k['nama']} gagal: " . $e->getMessage());

            return '<div class="card h-100 border-warning"><div class="card-body small text-body-secondary">'
                . '<i class="bi bi-exclamation-triangle text-warning me-1"></i>Kartu <b>' . htmlspecialchars($k['judul'])
                . '</b> gagal dimuat.</div></div>';
        }
    }

    private function simpanan(int $userId): string
    {
        try {
            return $this->bisaDiatur() ? (string) $this->pengaturanUser?->ambil($userId, $this->kunci()) : '';
        } catch (Throwable) {
            return '';
        }
    }

    /** "a,-b,c" => ['a' => true, 'b' => false, 'c' => true]. @return array<string, bool> */
    public static function uraikan(string $nilai): array
    {
        $hasil = [];
        foreach (explode(',', $nilai) as $s) {
            $s = trim($s);
            $nama = ltrim($s, '-');
            if ($nama !== '' && ! isset($hasil[$nama])) {
                $hasil[$nama] = ! str_starts_with($s, '-');
            }
        }

        return $hasil;
    }
}
