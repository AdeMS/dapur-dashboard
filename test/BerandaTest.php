<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Test;

use AdeMS\Dapur\Dashboard\Beranda\Beranda;
use AdeMS\Dapur\Dashboard\Beranda\KartuBeranda;
use AdeMS\Dapur\Dashboard\Beranda\KartuBerganda;
use AdeMS\Dapur\Dashboard\Beranda\Pemberitahuan;
use AdeMS\Dapur\Dashboard\Beranda\PemberitahuanBeranda;
use AdeMS\Dapur\Dashboard\Pengaturan;
use AdeMS\Dapur\User\Middleware\WajibMasukMiddleware;
use AdeMS\Dapur\User\NamaTabel;
use AdeMS\Dapur\User\PengaturanUser;
use AdeMS\Dapur\User\User;
use Laminas\Db\Adapter\Adapter;
use Laminas\Diactoros\ServerRequest;
use Laminas\ServiceManager\ServiceManager;
use Mezzio\Template\TemplatePath;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;

final class BerandaTest extends TestCase
{
    private PengaturanUser $pu;

    /** @var array<string, array<string, mixed>> template => data terakhir yang dirender */
    private array $dirender = [];

    private function beranda(array $kartu, array $layanan = [], array $pemberitahuan = []): Beranda
    {
        $db = new Adapter(['driver' => 'Pdo_Sqlite', 'database' => ':memory:']);
        $db->query('CREATE TABLE user_pengaturan (user_id INTEGER, kunci TEXT, nilai TEXT)', Adapter::QUERY_MODE_EXECUTE);
        $this->pu = new PengaturanUser($db, new NamaTabel());

        $uji      = $this;
        $renderer = new class ($uji) implements TemplateRendererInterface {
            public function __construct(private readonly BerandaTest $uji)
            {
            }

            public function render(string $name, $params = []): string
            {
                $this->uji->catat($name, (array) $params);

                return "[{$name}]";
            }

            public function addPath(string $path, ?string $namespace = null): void
            {
            }

            /** @return TemplatePath[] */
            public function getPaths(): array
            {
                return [];
            }

            public function addDefaultParam(string $templateName, string $param, mixed $value): void
            {
            }
        };

        return new Beranda(new Pengaturan(['kartu' => $kartu, 'pemberitahuan' => $pemberitahuan]), new ServiceManager(['services' => $layanan]), $renderer, $this->pu, 'tes.contoh', '/beranda/atur');
    }

    /** @param array<string, mixed> $data */
    public function catat(string $template, array $data): void
    {
        $this->dirender[$template] = $data;
    }

    private static function kartu(?array $isi): KartuBeranda
    {
        return new class ($isi) implements KartuBeranda {
            public function __construct(private readonly ?array $isi)
            {
            }

            public function isi(ServerRequestInterface $request): ?array
            {
                return $this->isi;
            }
        };
    }

    private const KARTU = [
        ['nama' => 'a.satu', 'judul' => 'Satu', 'kelas' => 'K1', 'urutan' => 20],
        ['nama' => 'a.dua', 'judul' => 'Dua', 'kelas' => 'K2', 'urutan' => 10, 'lebar' => 'penuh'],
        ['nama' => 'a.admin', 'judul' => 'Admin', 'kelas' => 'K3', 'urutan' => 30, 'peran' => 'admin'],
        ['nama' => 'a.pilihan', 'judul' => 'Pilihan', 'kelas' => 'K4', 'urutan' => 40, 'bawaan' => false],
        ['nama' => 'Tidak Sah', 'judul' => 'X', 'kelas' => 'X'],
    ];

    public function testSusunanBawaanMenurutUrutanDanPeran(): void
    {
        $b = $this->beranda(self::KARTU);

        $anggota = $b->susunan(1, 'anggota');
        self::assertSame(['a.dua', 'a.satu', 'a.pilihan'], array_column($anggota, 'nama'));
        self::assertSame([true, true, false], array_column($anggota, 'tampil'));
        self::assertSame(['penuh', 'setengah', 'setengah'], array_column($anggota, 'lebar'));
        self::assertSame(['a.dua', 'a.satu', 'a.admin', 'a.pilihan'], array_column($b->susunan(1, 'admin_web'), 'nama'));
    }

    public function testSimpanSusunanPerAkunDanKembalikanBawaan(): void
    {
        $b = $this->beranda(self::KARTU);

        $b->simpan(1, ['a.pilihan', '-a.dua', 'tidak.dikenal', 'a.satu', 'a.satu']);
        self::assertSame('a.pilihan,-a.dua,a.satu', $this->pu->ambil(1, 'dashboard.beranda.tes.contoh'));

        $s = $b->susunan(1, 'admin');
        // Kartu yang belum ada di pilihan (a.admin) ditaruh di akhir menurut bawaannya.
        self::assertSame(['a.pilihan', 'a.dua', 'a.satu', 'a.admin'], array_column($s, 'nama'));
        self::assertSame([true, false, true, true], array_column($s, 'tampil'));
        // Akun lain tetap memakai susunan bawaan.
        self::assertSame(['a.dua', 'a.satu', 'a.pilihan'], array_column($b->susunan(2, 'anggota'), 'nama'));

        $b->simpan(1, null);
        self::assertNull($this->pu->ambil(1, 'dashboard.beranda.tes.contoh'));
    }

    public function testRenderKartuKosongGagalDanTersembunyi(): void
    {
        $b = $this->beranda(self::KARTU, [
            'K1' => self::kartu(['template' => 'x::satu', 'data' => ['n' => 1]]),
            'K2' => self::kartu(null),
            'K3' => new \stdClass(),
            'K4' => self::kartu(['template' => 'x::empat', 'data' => []]),
        ]);
        $b->render((new ServerRequest())
            ->withAttribute(User::class, new User(1, 'a@contoh.com', 'A', '', true))
            ->withAttribute(WajibMasukMiddleware::ATRIBUT_PERAN, 'admin_web'));

        $kartu = array_column($this->dirender[Beranda::TEMPLATE]['kartu'], 'html', 'nama');
        self::assertNull($kartu['a.dua']);                       // tidak punya isi saat ini
        self::assertSame('[x::satu]', $kartu['a.satu']);
        self::assertSame(1, $this->dirender['x::satu']['n']);
        self::assertStringContainsString('gagal dimuat', (string) $kartu['a.admin']); // bukan KartuBeranda
        self::assertNull($kartu['a.pilihan']);                   // disembunyikan (bawaan false): tidak dirender
        self::assertArrayNotHasKey('x::empat', $this->dirender);
        self::assertTrue($this->dirender[Beranda::TEMPLATE]['bisaDiatur']);
    }

    public function testPemberitahuanSelaluDiAtasMenurutPeranDanUrutan(): void
    {
        $sumber = static fn (mixed $isi): PemberitahuanBeranda => new class ($isi) implements PemberitahuanBeranda {
            public function __construct(private readonly mixed $isi)
            {
            }

            public function isi(ServerRequestInterface $request): Pemberitahuan|array|null
            {
                if ($this->isi instanceof \Throwable) {
                    throw $this->isi;
                }

                return $this->isi;
            }
        };
        $b = $this->beranda(self::KARTU, [
            'P1' => $sumber(new Pemberitahuan(Pemberitahuan::INFO, 'Satu')),
            'P2' => $sumber([new Pemberitahuan(Pemberitahuan::KRITIS, 'Dua'), new Pemberitahuan(Pemberitahuan::SUKSES, 'Tiga')]),
            'P3' => $sumber(null),
            'P4' => $sumber(new RuntimeException('rusak')),
            'P5' => $sumber(new Pemberitahuan(Pemberitahuan::PERINGATAN, 'Khusus super')),
        ], [
            ['nama' => 'p.satu', 'kelas' => 'P1', 'urutan' => 20],
            ['nama' => 'p.dua', 'kelas' => 'P2', 'urutan' => 10],
            ['nama' => 'p.kosong', 'kelas' => 'P3'],
            ['nama' => 'p.rusak', 'kelas' => 'P4'],
            ['nama' => 'p.super', 'kelas' => 'P5', 'peran' => 'admin_super', 'urutan' => 1],
            ['nama' => 'tanpa-titik', 'kelas' => 'P1'],
        ]);
        $request = (new ServerRequest())
            ->withAttribute(User::class, new User(1, 'a@contoh.com', 'A', '', true))
            ->withAttribute(WajibMasukMiddleware::ATRIBUT_PERAN, 'admin_web');

        $b->render($request);
        self::assertSame(['Dua', 'Tiga', 'Satu'], array_map(static fn (Pemberitahuan $p): string => $p->judul, $this->dirender[Beranda::TEMPLATE]['pemberitahuan']));
        // Pemberitahuan tidak ikut susunan kartu, jadi tidak bisa disembunyikan atau dipindah.
        self::assertNotContains('p.satu', array_column($b->susunan(1, 'admin_web'), 'nama'));

        $super = array_map(static fn (Pemberitahuan $p): string => $p->judul, $b->pemberitahuan($request->withAttribute(WajibMasukMiddleware::ATRIBUT_PERAN, 'admin_super')));
        self::assertSame('Khusus super', $super[0]);
    }

    public function testSatuKartuBisaDimuatUlang(): void
    {
        $b = $this->beranda(self::KARTU, [
            'K1' => self::kartu(['template' => 'x::satu', 'data' => ['n' => 1]]),
            'K2' => self::kartu(null),
        ]);
        $request = (new ServerRequest())
            ->withAttribute(User::class, new User(1, 'a@contoh.com', 'A', '', true))
            ->withAttribute(WajibMasukMiddleware::ATRIBUT_PERAN, 'anggota');

        self::assertSame('[x::satu]', $b->kartuHtml($request, 'a.satu'));
        self::assertNull($b->kartuHtml($request, 'a.dua'), 'tanpa isi');
        self::assertNull($b->kartuHtml($request, 'a.admin'), 'peran tidak boleh');
        self::assertNull($b->kartuHtml($request, 'tidak.ada'));
    }

    public function testKartuBerganda(): void
    {
        $ganda = new class implements KartuBerganda {
            public function isi(ServerRequestInterface $request): ?array
            {
                $nilai = $request->getAttribute(Beranda::ATRIBUT_NILAI);

                return $nilai === null ? null : ['template' => 'x::akun', 'data' => ['akun' => $nilai]];
            }

            public function pilihan(ServerRequestInterface $request): array
            {
                $p = [];
                for ($i = 1; $i <= 12; $i++) {
                    $p["Kode{$i}AbcdefghijklmnopQ"] = "Akun {$i}";
                }

                return $p + ['tidak sah!' => 'X'];
            }
        };
        $b = $this->beranda([
            ...self::KARTU,
            ['nama' => 'a.akun', 'judul' => 'Ringkasan Akun', 'kelas' => 'G', 'ganda' => 10],
        ], ['K1' => self::kartu(['template' => 'x::satu', 'data' => []]), 'K2' => self::kartu(null), 'G' => $ganda]);

        // Belum ditambahkan: tidak ada salinan.
        self::assertNotContains('a.akun', array_column($b->susunan(1, 'anggota'), 'dasar'));

        // Simpan 12 salinan + satu nilai tidak sah + kartu biasa: hanya 10 salinan; susunan bersambung lebih dari 255 byte.
        $salinan = array_map(static fn (int $i): string => "a.akun:Kode{$i}AbcdefghijklmnopQ", range(1, 12));
        $b->simpan(1, ['a.satu', ...$salinan, 'a.akun:tidak sah!', 'a.akun', '-a.dua']);
        self::assertNotNull($this->pu->ambil(1, 'dashboard.beranda.tes.contoh.2'), 'disimpan bersambung');
        $susunan = $b->susunan(1, 'anggota');
        self::assertSame(['a.satu', ...array_slice($salinan, 0, 10), 'a.dua', 'a.pilihan'], array_column($susunan, 'nama'));
        self::assertSame('Kode3AbcdefghijklmnopQ', $susunan[3]['nilai']);

        $request = (new ServerRequest())
            ->withAttribute(User::class, new User(1, 'a@contoh.com', 'A', '', true))
            ->withAttribute(WajibMasukMiddleware::ATRIBUT_PERAN, 'anggota');
        $b->render($request);
        $kartu = array_column($this->dirender[Beranda::TEMPLATE]['kartu'], null, 'nama');
        self::assertSame('Akun 2 · Ringkasan Akun', $kartu[$salinan[1]]['judul']);
        self::assertSame('Kode10AbcdefghijklmnopQ', $this->dirender['x::akun']['akun'] ?? null, 'salinan terakhir yang dirender menerima nilainya');
        self::assertSame(12, count($this->dirender[Beranda::TEMPLATE]['ganda'][0]['pilihan']), 'nilai tidak sah dibuang');

        // Satu salinan dimuat ulang; nama dasar tanpa nilai tidak dikenal.
        self::assertSame('[x::akun]', $b->kartuHtml($request, $salinan[0]));
        self::assertNull($b->kartuHtml($request, 'a.akun'));

        // Kembali ke bawaan menghapus semua bagian simpanan.
        $b->simpan(1, null);
        self::assertNull($this->pu->ambil(1, 'dashboard.beranda.tes.contoh.2'));
    }

    public function testUraikan(): void
    {
        self::assertSame(['a.b' => true, 'c.d' => false], Beranda::uraikan(' a.b , -c.d,, a.b'));
        self::assertSame([], Beranda::uraikan(''));
    }
}
