<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard\Test;

use AdeMS\Dapur\Dashboard\Beranda\Pemberitahuan;
use AdeMS\Dapur\Dashboard\Notifikasi\Lonceng;
use AdeMS\Dapur\Dashboard\Notifikasi\Notifikasi;
use AdeMS\Dapur\Dashboard\Notifikasi\PenandaNotifikasi;
use AdeMS\Dapur\Dashboard\Notifikasi\SumberNotifikasi;
use AdeMS\Dapur\Dashboard\Pengaturan;
use AdeMS\Dapur\User\Middleware\WajibMasukMiddleware;
use AdeMS\Dapur\User\NamaTabel;
use AdeMS\Dapur\User\PengaturanUser;
use AdeMS\Dapur\User\User;
use InvalidArgumentException;
use Laminas\Db\Adapter\Adapter;
use Laminas\Diactoros\ServerRequest;
use Laminas\ServiceManager\ServiceManager;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;

/** Lonceng gabungan: sumber per peran, urutan, tanda dibaca biasa dan milik sumber, notifikasi yang hilang. */
final class LoncengTest extends TestCase
{
    /** @var list<Notifikasi> isi sumber biasa (bisa diubah di tengah uji) */
    public array $pengingat = [];

    private function lonceng(): Lonceng
    {
        $db = new Adapter(['driver' => 'Pdo_Sqlite', 'database' => ':memory:']);
        $db->query('CREATE TABLE user_pengaturan (user_id INTEGER, kunci TEXT, nilai TEXT)', Adapter::QUERY_MODE_EXECUTE);
        $uji = $this;

        $biasa = new class ($uji) implements SumberNotifikasi {
            public function __construct(private readonly LoncengTest $uji)
            {
            }

            public function daftar(ServerRequestInterface $request, int $maks): array
            {
                return $this->uji->pengingat;
            }
        };
        $penanda = new class implements PenandaNotifikasi {
            /** @var array<string, bool> */
            public array $dibaca = ['E1' => false, 'E2' => true];

            public function daftar(ServerRequestInterface $request, int $maks): array
            {
                return array_map(static fn (string $k, bool $d): Notifikasi => new Notifikasi($k, 'Error ' . $k, waktu: '2026-12-01 10:00:00',
                    tingkat: Pemberitahuan::KRITIS, dibaca: $d, bisaBelum: false), array_keys($this->dibaca), $this->dibaca);
            }

            public function jumlahBelumDibaca(ServerRequestInterface $request): int
            {
                return count(array_filter($this->dibaca, static fn (bool $d): bool => ! $d));
            }

            public function tandai(ServerRequestInterface $request, string $kunci, bool $dibaca): void
            {
                $this->dibaca[$kunci] = $dibaca;
            }

            public function tandaiSemua(ServerRequestInterface $request): void
            {
                $this->dibaca = array_map(static fn (): bool => true, $this->dibaca);
            }
        };

        return new Lonceng(new Pengaturan(['notifikasi' => [
            ['nama' => 'uji.error', 'label' => 'Sistem', 'kelas' => 'penanda', 'peran' => 'admin', 'urutan' => 900],
            ['nama' => 'uji.pengingat', 'label' => 'Uang', 'ikon' => 'wallet2', 'kelas' => 'biasa', 'urutan' => 10],
            ['nama' => 'salah', 'label' => 'X', 'kelas' => 'biasa'],
        ]]), new ServiceManager(['services' => ['biasa' => $biasa, 'penanda' => $penanda]]), new PengaturanUser($db, new NamaTabel()), 'uji.test');
    }

    private function request(?string $peran = 'anggota'): ServerRequestInterface
    {
        $user = new User(7, 'a@contoh.test', 'A', '', true);

        return (new ServerRequest())->withAttribute(User::class, $user)->withAttribute(WajibMasukMiddleware::ATRIBUT_PERAN, $peran);
    }

    public function testSumberMenurutPeranDanUrutan(): void
    {
        $l = $this->lonceng();
        self::assertSame(['uji.pengingat'], array_column($l->sumber($this->request()), 'nama'), 'nama tanpa titik dilewati; error hanya admin');
        self::assertSame(['uji.pengingat', 'uji.error'], array_column($l->sumber($this->request('admin_web')), 'nama'));
        self::assertSame('wallet2', $l->sumber($this->request())[0]['ikon']);
    }

    public function testDibacaBiasaDanNotifikasiYangHilang(): void
    {
        $l = $this->lonceng();
        $this->pengingat = [
            new Notifikasi('j:a:0', 'Listrik', waktu: '2026-12-01', tugas: true),
            new Notifikasi('j:b:0', 'Air', waktu: '2026-11-30', tingkat: Pemberitahuan::PERINGATAN, tugas: true),
        ];
        $r = $this->request('admin_super');

        // Paling mendesak dulu (kritis, peringatan, info); error yang sudah dibaca di bawah.
        self::assertSame(['uji.error|E1', 'uji.pengingat|j:b:0', 'uji.pengingat|j:a:0', 'uji.error|E2'], array_column($l->daftar($r), 'kunci'));
        self::assertSame(3, $l->jumlahBelumDibaca($r));

        $l->tandai($r, 'uji.pengingat|j:a:0', true);
        $r = $this->request('admin_super');
        self::assertSame(2, $l->jumlahBelumDibaca($r));
        self::assertSame(['uji.error|E1', 'uji.pengingat|j:b:0', 'uji.pengingat|j:a:0', 'uji.error|E2'], array_column($l->daftar($r), 'kunci'), 'tugas tidak turun');
        $l->tandai($r, 'uji.pengingat|j:a:0', false);
        $r = $this->request('admin_super');
        self::assertSame(3, $l->jumlahBelumDibaca($r), 'tandai belum dibaca');

        // Tanda dibaca milik sumber (Pesan Error) diteruskan ke sumbernya.
        $l->tandai($r, 'uji.error|E1', true);
        $r = $this->request('admin_super');
        self::assertSame(2, $l->jumlahBelumDibaca($r));

        $l->tandaiSemua($r, 'uji.pengingat');
        $r = $this->request('admin_super');
        self::assertSame(0, $l->jumlahBelumDibaca($r));

        // Pengingat yang sudah ditangani hilang; yang baru muncul belum dibaca.
        $this->pengingat = [new Notifikasi('j:b:0', 'Air', waktu: '2026-11-30'), new Notifikasi('j:c:0', 'Kos', waktu: '2026-12-05')];
        $r = $this->request('admin_super');
        self::assertSame(['uji.pengingat|j:c:0'], array_column(array_filter($l->daftar($r), static fn (array $x): bool => ! $x['dibaca']), 'kunci'));
        self::assertNull($l->cari($r, 'uji.pengingat|j:a:0'));
    }

    public function testNotifikasiDiperiksa(): void
    {
        foreach ([
            static fn () => new Notifikasi('ada spasi', 'x'),
            static fn () => new Notifikasi('a', 'x', tautan: 'https://luar.test/'),
            static fn () => new Notifikasi('a', 'x', tautan: '//luar.test/'),
            static fn () => new Notifikasi('a', 'x', tingkat: 'aneh'),
            static fn () => new Notifikasi('a', 'x', aksi: [['label' => 'Buka', 'tautan' => 'javascript:alert(1)']]),
        ] as $buat) {
            try {
                $buat();
                self::fail('Seharusnya ditolak.');
            } catch (InvalidArgumentException) {
                self::addToAssertionCount(1);
            }
        }
        self::assertSame('/jadwal?a=1', (new Notifikasi('j:a:1', 'x', tautan: '/jadwal?a=1'))->tautan);
    }
}
