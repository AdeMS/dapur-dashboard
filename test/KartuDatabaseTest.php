<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Test;

use AdeMS\Dapur\Asset\AsetSkema;
use AdeMS\Dapur\Berkas\BerkasSkema;
use AdeMS\Dapur\Dashboard\Beranda\KartuDatabase;
use AdeMS\Dapur\Dashboard\ConfigProvider;
use AdeMS\Dapur\Database\KonteksSkema;
use AdeMS\Dapur\Database\Pemasang;
use AdeMS\Dapur\User\Middleware\WajibMasukMiddleware;
use AdeMS\Dapur\User\UserSkema;
use Closure;
use Laminas\Db\Adapter\Adapter;
use Laminas\Diactoros\ServerRequest;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class KartuDatabaseTest extends TestCase
{
    /** @return array{template: string, data: array<string, mixed>}|null */
    private function isi(?string $peran, Closure $pemasang): ?array
    {
        return (new KartuDatabase($pemasang, 'php dapur pasang'))->isi(
            (new ServerRequest())->withAttribute(WajibMasukMiddleware::ATRIBUT_PERAN, $peran),
        );
    }

    private function pemasang(Adapter $db): Closure
    {
        return static fn (): Pemasang => new Pemasang(new KonteksSkema($db), [new UserSkema()]);
    }

    public function testSkemaUserDanAsetIkutTerdaftarLewatDashboard(): void
    {
        self::assertSame([UserSkema::class, AsetSkema::class, BerkasSkema::class], (new ConfigProvider())()['dapur']['skema']);
    }

    public function testAdminSuperDiingatkanBilaDatabasePerluDiperbarui(): void
    {
        $db = new Adapter(['driver' => 'Pdo_Sqlite', 'database' => ':memory:']);

        $isi = $this->isi('admin_super', $this->pemasang($db));
        self::assertSame('dashboard::kartu/database', $isi['template'] ?? null);
        self::assertSame(['perintah' => 'php dapur pasang', 'galat' => null], $isi['data']);

        // Sesudah dipasang, kartu tidak tampil lagi.
        $p = ($this->pemasang($db))();
        $p->jalankan($p->rencana());
        self::assertNull($this->isi('admin_super', $this->pemasang($db)));
    }

    public function testSelainAdminSuperTidakMemeriksaDatabase(): void
    {
        $dipanggil = false;
        $pemasang  = static function () use (&$dipanggil): Pemasang {
            $dipanggil = true;

            throw new RuntimeException('tidak boleh dipanggil');
        };

        foreach (['admin_web', 'anggota', null] as $peran) {
            self::assertNull($this->isi($peran, $pemasang), (string) $peran);
        }
        self::assertFalse($dipanggil);
    }

    public function testPemeriksaanGagalDitampilkan(): void
    {
        $isi = $this->isi('admin_super', static function (): Pemasang {
            throw new RuntimeException('Modul uang membutuhkan modul user.');
        });

        self::assertSame('Modul uang membutuhkan modul user.', $isi['data']['galat'] ?? null);
    }
}
