<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Test;

use AdeMS\Dapur\Dashboard\ConfigProvider;
use AdeMS\Dapur\Dashboard\Pengaturan;
use AdeMS\Dapur\Dashboard\Tampilan;
use AdeMS\Dapur\User\Middleware\WajibMasukMiddleware;
use AdeMS\Dapur\User\Sesi;
use Laminas\Diactoros\ServerRequest;
use Mezzio\Template\TemplatePath;
use Mezzio\Template\TemplateRendererInterface;
use PHPUnit\Framework\TestCase;

final class TampilanTest extends TestCase
{
    /** @return array<string, mixed> data template yang dirender */
    private function render(?string $peran): array
    {
        $renderer = new class implements TemplateRendererInterface {
            /** @var array<string, mixed> data template terakhir (kerangka) */
            public array $data = [];

            /** @var list<array{0: string, 1: array<string, mixed>}> semua template yang dirender, berurutan */
            public array $render = [];

            public function render(string $name, $params = []): string
            {
                $this->data     = (array) $params;
                $this->render[] = [$name, (array) $params];

                return "<{$name}>";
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

        $sesi = new class implements Sesi {
            /** @var array<string, mixed> */
            private array $isi = [];

            public function ambil(string $kunci): mixed
            {
                return $this->isi[$kunci] ?? null;
            }

            public function simpan(string $kunci, mixed $nilai): void
            {
                $this->isi[$kunci] = $nilai;
            }

            public function hapus(string $kunci): void
            {
                unset($this->isi[$kunci]);
            }

            public function gantiId(): void
            {
            }

            public function hancurkan(): void
            {
            }
        };

        $tampilan = new Tampilan($renderer, new Pengaturan((new ConfigProvider())()['dashboard']));
        $tampilan->halaman('dashboard::ringkasan', (new ServerRequest())
            ->withAttribute(Sesi::class, $sesi)
            ->withAttribute(WajibMasukMiddleware::ATRIBUT_PERAN, $peran));

        $this->render = $renderer->render;

        return $renderer->data;
    }

    /** @var list<array{0: string, 1: array<string, mixed>}> */
    private array $render = [];

    public function testAdminMelihatMenuUser(): void
    {
        $data = $this->render('admin');

        self::assertSame(['dashboard.ringkasan', 'dashboard.berkas', 'dashboard.user'], array_column($data['menu'], 'rute'));
        self::assertSame('admin', $data['peranUser']);
        self::assertSame('/dashboard/profil', $data['alamatProfil']);
        self::assertSame('/dashboard/pengaturan', $data['alamatPengaturan']);
    }

    public function testAdminSuperDanAdminWebMelihatMenuUser(): void
    {
        foreach (['admin_super', 'admin_web'] as $peran) {
            self::assertSame(['dashboard.ringkasan', 'dashboard.berkas', 'dashboard.user'], array_column($this->render($peran)['menu'], 'rute'), $peran);
        }
    }

    public function testAnggotaTidakMelihatMenuUser(): void
    {
        self::assertSame(['dashboard.ringkasan', 'dashboard.berkas'], array_column($this->render('anggota')['menu'], 'rute'));
    }

    public function testMenuDikumpulkanPerKelompok(): void
    {
        $tampilan = new Tampilan($this->rendererKosong(), new Pengaturan(['menu' => [
            ['label' => 'Ringkasan', 'rute' => 'a'],
            ['label' => 'User', 'rute' => 'b', 'kelompok' => 'Pengaturan'],
            ['label' => 'Laporan', 'rute' => 'c'],
        ]]));
        $menu = (new \ReflectionMethod($tampilan, 'menu'))->invoke($tampilan, new \Laminas\Diactoros\ServerRequest(), 'anggota');

        self::assertSame(['a', 'c', 'b'], array_column($menu, 'rute'));
        self::assertSame(['Dashboard', 'Dashboard', 'Pengaturan'], array_column($menu, 'kelompok'));
    }

    public function testMenuDenganIzin(): void
    {
        $atur = new Pengaturan(['halaman' => [
            ['rute' => 'uji.beranda', 'jalur' => '', 'handler' => 'H', 'menu' => ['label' => 'Beranda']],
            ['rute' => 'uji.aset', 'jalur' => '/aset', 'handler' => 'H', 'izin' => 'uji.lihat', 'menu' => ['label' => 'Aset', 'izin' => null]],
            ['rute' => 'uji.impor', 'jalur' => '/impor', 'handler' => 'H', 'izin' => ['uji.impor', 'uji.putuskan'], 'menu' => ['label' => 'Impor', 'induk' => 'uji.aset']],
        ]]);
        $penjaga = new class implements \AdeMS\Dapur\Dashboard\PenjagaIzin {
            public function boleh(\Psr\Http\Message\ServerRequestInterface $request, string $izin): bool
            {
                return in_array($izin, (array) $request->getAttribute('izin'), true);
            }
        };
        $menu = function (?\AdeMS\Dapur\Dashboard\PenjagaIzin $p, array $izin) use ($atur): array {
            $t = new Tampilan($this->rendererKosong(), $atur, null, $p);

            return array_column((new \ReflectionMethod($t, 'menu'))->invoke($t, (new \Laminas\Diactoros\ServerRequest())->withAttribute('izin', $izin), 'anggota'), 'rute');
        };

        self::assertSame(['uji.beranda', 'uji.aset', 'uji.impor'], $menu($penjaga, ['uji.lihat', 'uji.impor']));
        self::assertSame(['uji.beranda', 'uji.aset', 'uji.impor'], $menu($penjaga, ['uji.lihat', 'uji.putuskan']));
        self::assertSame(['uji.beranda', 'uji.aset'], $menu($penjaga, ['uji.lihat']));
        self::assertSame(['uji.beranda'], $menu($penjaga, []));
        self::assertSame(['uji.beranda'], $menu(null, ['uji.lihat']), 'Tanpa penjaga: tertutup.');

        // Alamatnya sepakat dengan menunya.
        $sesi   = new class implements \AdeMS\Dapur\User\Sesi {
            public function ambil(string $kunci): mixed { return null; }
            public function simpan(string $kunci, mixed $nilai): void {}
            public function hapus(string $kunci): void {}
            public function gantiId(): void {}
            public function hancurkan(): void {}
        };
        $handler = new class implements \Psr\Http\Server\RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface { return new \Laminas\Diactoros\Response\EmptyResponse(204); }
        };
        $minta = (new \Laminas\Diactoros\ServerRequest())->withAttribute(\AdeMS\Dapur\User\Sesi::class, $sesi);
        $buka  = fn (?\AdeMS\Dapur\Dashboard\PenjagaIzin $p, array $izin): int => (new \AdeMS\Dapur\Dashboard\IzinHalamanMiddleware(['uji.impor', 'uji.putuskan'], new Tampilan($this->rendererKosong(), $atur, null, $p), $p))
            ->process($minta->withAttribute('izin', $izin), $handler)->getStatusCode();
        self::assertSame(204, $buka($penjaga, ['uji.impor']));
        self::assertSame(204, $buka($penjaga, ['uji.putuskan']), 'Salah satu cukup.');
        self::assertSame(403, $buka($penjaga, ['uji.lihat']));
        self::assertSame(403, $buka(null, ['uji.impor']));
    }

    public function testBerandaDanHalamanPublikTidakBolehMemakaiIzin(): void
    {
        $atur = new Pengaturan(['halaman' => [
            ['rute' => 'uji.beranda', 'jalur' => '', 'handler' => 'H', 'izin' => 'uji.lihat'],
            ['rute' => 'uji.publik', 'jalur' => '/p', 'handler' => 'H', 'izin' => 'uji.lihat', 'publik' => true],
            ['rute' => 'uji.aneh', 'jalur' => '/a', 'handler' => 'H', 'izin' => ['uji.lihat', 5]],
            ['rute' => 'uji.kosong', 'jalur' => '/k', 'handler' => 'H', 'izin' => []],
        ]]);
        self::assertSame([], $atur->halaman);
    }

    public function testKepalaMenuDariModul(): void
    {
        $buat = function (?\Closure $isi): Tampilan {
            $kepala = $isi === null ? null : new class ($isi) implements \AdeMS\Dapur\Dashboard\KepalaMenu {
                public function __construct(private readonly \Closure $isi)
                {
                }

                public function kepala(\Psr\Http\Message\ServerRequestInterface $request): ?array
                {
                    return ($this->isi)($request);
                }
            };

            return new Tampilan($this->rendererKosong(), new Pengaturan([]), null, null, $kepala);
        };
        $ambil = static fn (Tampilan $t): ?array => (new \ReflectionMethod($t, 'kepalaMenu'))->invoke($t, new ServerRequest());

        self::assertNull($ambil($buat(null)), 'Tanpa modul: menu seperti biasa.');
        self::assertNull($ambil($buat(static fn (): ?array => null)));
        $isi = ['template' => 'uji::kepala', 'data' => ['a' => 1]];
        self::assertSame($isi, $ambil($buat(static fn (): array => $isi)));

        // Modul yang gagal tidak menjatuhkan halaman; sebabnya tercatat di log server.
        $log = ini_set('error_log', '/dev/null');
        try {
            self::assertNull($ambil($buat(static fn () => throw new \RuntimeException('rusak'))));
        } finally {
            ini_set('error_log', (string) $log);
        }
    }

    private function rendererKosong(): TemplateRendererInterface
    {
        return $this->createStub(TemplateRendererInterface::class);
    }

    public function testTanpaPesanErrorTidakAdaNotifikasi(): void
    {
        self::assertNull($this->render('admin_super')['notifikasi']);
    }

    public function testHalamanDibungkusKerangkaDenganLayoutWebsite(): void
    {
        $data = $this->render('admin');

        self::assertSame(['dashboard::ringkasan', Tampilan::KERANGKA], array_column($this->render, 0));
        self::assertSame(Tampilan::ISI, $this->render[0][1]['layout'], 'Isi halaman dirender tanpa layout website.');
        self::assertSame('<dashboard::ringkasan>', $data['isi']);
        self::assertSame('layout::default', $data['layout']);
        self::assertSame('', $data['judulHalaman'], 'Halaman tanpa judul.');
    }

    public function testJudulHalamanDipisahkanDariIsi(): void
    {
        $judul = 'Jenis & Kelompok "A" --> ☕';

        self::assertSame([$judul, '<p>isi</p>'], Tampilan::pisahJudul('<!--judul:' . rawurlencode($judul) . '--><p>isi</p>'));
        self::assertSame(['', '<p>isi</p>'], Tampilan::pisahJudul('<!--judul:--><p>isi</p>'));
        self::assertSame(['', '<p><!--judul:x--></p>'], Tampilan::pisahJudul('<p><!--judul:x--></p>'));
    }
}
