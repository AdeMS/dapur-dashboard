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

    /** Atribut request berisi nilai salinan kartu berganda (mis. kode akun) saat kartu itu dirender. */
    public const ATRIBUT_NILAI = 'dashboard.kartu.nilai';

    /** Nilai salinan kartu berganda yang sah. */
    public const POLA_NILAI = '/^[A-Za-z0-9_-]{1,40}$/';

    /** Susunan disimpan bersambung di beberapa kunci pengaturan (nilai satu kunci paling panjang 255 byte). */
    private const BAGIAN_SIMPANAN = 6;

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
     * Kartu yang boleh dilihat user ini, menurut susunan pilihannya. Salinan kartu berganda ("<nama>:<nilai>") hanya ada
     * bila ditambahkan user; kartu biasa yang belum ada di pilihan ditaruh di akhir menurut bawaannya.
     *
     * @return list<array{nama: string, dasar: string, nilai: ?string, judul: string, kelas: string, lebar: string, urutan: int, peran: ?string, bawaan: bool, ikon: string, maks: int, tampil: bool}>
     */
    public function susunan(int $userId, mixed $peran): array
    {
        $boleh = [];
        foreach ($this->pengaturan->kartu as $k) {
            if (Pengaturan::boleh($k['peran'], $peran)) {
                $boleh[$k['nama']] = $k;
            }
        }

        $hasil  = [];
        $dipakai = [];
        $jumlah = [];
        foreach (self::uraikan($this->simpanan($userId)) as $nama => $tampil) {
            [$dasar, $nilai] = self::pisah($nama);
            $k = $boleh[$dasar] ?? null;
            if ($k === null || isset($dipakai[$nama])) {
                continue;
            }
            if ($k['maks'] > 0) {
                if ($nilai === null || ($jumlah[$dasar] ?? 0) >= $k['maks']) {
                    continue;
                }
                $jumlah[$dasar] = ($jumlah[$dasar] ?? 0) + 1;
            } elseif ($nilai !== null) {
                continue;
            }
            $dipakai[$nama] = true;
            $hasil[] = ['nama' => $nama, 'dasar' => $dasar, 'nilai' => $nilai] + $k + ['tampil' => $tampil];
        }
        foreach ($boleh as $k) {
            if ($k['maks'] === 0 && ! isset($dipakai[$k['nama']])) {
                $hasil[] = ['dasar' => $k['nama'], 'nilai' => null] + $k + ['tampil' => $k['bawaan']];
            }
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
     * Simpan susunan: daftar nama kartu menurut urutan, dengan awalan '-' untuk yang disembunyikan; salinan kartu
     * berganda bernama "<nama>:<nilai>". Nama yang tidak dikenal dibuang. Null = kembalikan susunan bawaan.
     *
     * @param list<string>|null $susunan
     */
    public function simpan(int $userId, ?array $susunan): void
    {
        if ($this->pengaturanUser === null) {
            return;
        }
        $bagianLama = $this->kunciSimpanan();
        if ($susunan === null) {
            foreach ($bagianLama as $kunci) {
                $this->pengaturanUser->hapus($userId, $kunci);
            }

            return;
        }

        $dikenal = array_column($this->pengaturan->kartu, null, 'nama');
        $bagian  = [];
        $jumlah  = [];
        foreach ($susunan as $s) {
            $nama = ltrim($s, '-');
            [$dasar, $nilai] = self::pisah($nama);
            $k = $dikenal[$dasar] ?? null;
            if ($k === null || isset($bagian[$nama]) || ($k['maks'] > 0) !== ($nilai !== null)) {
                continue;
            }
            if ($k['maks'] > 0) {
                if (($jumlah[$dasar] ?? 0) >= $k['maks']) {
                    continue;
                }
                $jumlah[$dasar] = ($jumlah[$dasar] ?? 0) + 1;
            }
            $bagian[$nama] = (str_starts_with($s, '-') ? '-' : '') . $nama;
        }

        // Dipotong di batas koma ke beberapa kunci, masing-masing paling panjang 255 byte.
        $potong = [''];
        foreach ($bagian as $b) {
            $akhir = count($potong) - 1;
            if (strlen($potong[$akhir]) + strlen($b) + 1 > 255) {
                if (count($potong) >= self::BAGIAN_SIMPANAN) {
                    break;
                }
                $potong[] = '';
                $akhir++;
            }
            $potong[$akhir] .= ($potong[$akhir] === '' ? '' : ',') . $b;
        }
        foreach ($bagianLama as $i => $kunci) {
            isset($potong[$i])
                ? $this->pengaturanUser->simpan($userId, $kunci, $potong[$i])
                : $this->pengaturanUser->hapus($userId, $kunci);
        }
    }

    /** HTML kartu-kartu beranda untuk user yang sedang masuk, beserta tombol dan mode "Atur beranda". */
    public function render(ServerRequestInterface $request): string
    {
        $user = $request->getAttribute(User::class);
        if (! $user instanceof User) {
            return '';
        }

        $peran = $request->getAttribute(WajibMasukMiddleware::ATRIBUT_PERAN);
        // Kartu berganda yang boleh ditambahkan, dengan pilihannya (nilai => label).
        $ganda = [];
        foreach ($this->pengaturan->kartu as $k) {
            if ($k['maks'] > 0 && Pengaturan::boleh($k['peran'], $peran)) {
                $ganda[$k['nama']] = $k + ['pilihan' => $this->pilihan($k, $request)] + $this->atributPilihan($k, $request);
            }
        }

        $kartu = [];
        foreach ($this->susunan($user->id, $peran) as $k) {
            if ($k['nilai'] !== null) {
                $label      = $ganda[$k['dasar']]['pilihan'][$k['nilai']] ?? 'tidak ditemukan';
                // Nama pilihan lebih dulu, agar tetap terbaca bila judul terpotong di layar sempit.
                $k['judul'] = $label . ' · ' . $k['judul'];
            }
            $k['html'] = $k['tampil'] ? $this->isi($k, $request) : null;
            // Kartu yang tampil tetapi tidak punya isi untuk saat ini (null) tidak diberi kolom, kecuali di mode atur.
            $kartu[] = $k;
        }

        $sesi = $request->getAttribute(Sesi::class);

        return $this->renderer->render(self::TEMPLATE, [
            'layout'        => false,
            'pemberitahuan' => $this->pemberitahuan($request),
            'kartu'         => $kartu,
            'ganda'         => array_values($ganda),
            'bisaDiatur' => $this->bisaDiatur() && ($kartu !== [] || $ganda !== []),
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
        [$dasar, $nilai] = self::pisah($nama);
        foreach ($this->pengaturan->kartu as $k) {
            if ($k['nama'] === $dasar && Pengaturan::boleh($k['peran'], $peran) && ($k['maks'] > 0) === ($nilai !== null)) {
                return $this->isi(['nama' => $nama, 'nilai' => $nilai] + $k, $request);
            }
        }

        return null;
    }

    /**
     * Pilihan kartu berganda untuk user ini (nilai => label); kosong bila layanannya gagal.
     *
     * @param array{nama: string, kelas: string} $k
     * @return array<string, string>
     */
    private function pilihan(array $k, ServerRequestInterface $request): array
    {
        try {
            $kartu = $this->container->get($k['kelas']);
            if (! $kartu instanceof KartuBerganda) {
                throw new \RuntimeException("Layanan {$k['kelas']} bukan KartuBerganda.");
            }

            return array_filter($kartu->pilihan($request), static fn (mixed $label, mixed $nilai): bool => is_string($label)
                && preg_match(self::POLA_NILAI, (string) $nilai) === 1, ARRAY_FILTER_USE_BOTH);
        } catch (Throwable $e) {
            error_log("dapur-dashboard: pilihan kartu beranda {$k['nama']} gagal: " . $e->getMessage());

            return [];
        }
    }

    /**
     * Atribut data-* tambahan untuk kotak pilihan kartu berganda, bila kelas kartunya menyediakan method
     * atributPilihan($request): ['pilih' => [atribut => nilai], 'opsi' => [nilai pilihan => [atribut => nilai]]]. Dipakai
     * modul untuk pemilih yang lebih kaya (mis. lembar pemilih akun Uang AdeMS). Hanya atribut data-* yang dipakai.
     *
     * @param array{nama: string, kelas: string} $k
     * @return array{atributPilih: array<string, string>, atributOpsi: array<string, array<string, string>>}
     */
    private function atributPilihan(array $k, ServerRequestInterface $request): array
    {
        $hasil = ['atributPilih' => [], 'atributOpsi' => []];
        try {
            $kartu = $this->container->get($k['kelas']);
            if (! is_object($kartu) || ! method_exists($kartu, 'atributPilihan')) {
                return $hasil;
            }
            $a     = $kartu->atributPilihan($request);
            $sahkan = static fn (mixed $daftar): array => is_array($daftar) ? array_filter(
                array_map(static fn (mixed $v): string => is_scalar($v) ? (string) $v : '', $daftar),
                static fn (string $v, mixed $nama): bool => is_string($nama) && preg_match('/^data-[a-z0-9-]{1,40}$/', $nama) === 1,
                ARRAY_FILTER_USE_BOTH,
            ) : [];
            $hasil['atributPilih'] = $sahkan($a['pilih'] ?? []);
            foreach (is_array($a['opsi'] ?? null) ? $a['opsi'] : [] as $nilai => $atribut) {
                $hasil['atributOpsi'][(string) $nilai] = $sahkan($atribut);
            }
        } catch (Throwable $e) {
            error_log("dapur-dashboard: atribut pilihan kartu beranda {$k['nama']} gagal: " . $e->getMessage());
        }

        return $hasil;
    }

    /** @param array{nama: string, judul: string, kelas: string, nilai?: ?string} $k */
    private function isi(array $k, ServerRequestInterface $request): ?string
    {
        try {
            $kartu = $this->container->get($k['kelas']);
            if (! $kartu instanceof KartuBeranda) {
                throw new \RuntimeException("Layanan {$k['kelas']} bukan KartuBeranda.");
            }
            if (($k['nilai'] ?? null) !== null) {
                $request = $request->withAttribute(self::ATRIBUT_NILAI, $k['nilai']);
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
            if (! $this->bisaDiatur()) {
                return '';
            }
            $nilai = [];
            foreach ($this->kunciSimpanan() as $kunci) {
                $bagian = $this->pengaturanUser?->ambil($userId, $kunci);
                if ($bagian === null) {
                    break;
                }
                $nilai[] = $bagian;
            }

            return implode(',', $nilai);
        } catch (Throwable) {
            return '';
        }
    }

    /** Kunci pengaturan susunan: kunci() lalu kunci().2, .3, ... @return list<string> */
    private function kunciSimpanan(): array
    {
        $kunci = [$this->kunci()];
        for ($i = 2; $i <= self::BAGIAN_SIMPANAN; $i++) {
            $kunci[] = $this->kunci() . '.' . $i;
        }

        return $kunci;
    }

    /** "uang.akun_ringkas:KODE" => ['uang.akun_ringkas', 'KODE']; nama biasa => [nama, null]. @return array{0: string, 1: ?string} */
    public static function pisah(string $nama): array
    {
        $titik = strpos($nama, ':');
        if ($titik === false) {
            return [$nama, null];
        }
        $nilai = substr($nama, $titik + 1);

        return [substr($nama, 0, $titik), preg_match(self::POLA_NILAI, $nilai) === 1 ? $nilai : null];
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
