<?php

declare(strict_types=1);

namespace AdeMS\Dapur\Dashboard;

use AdeMS\Dapur\User\DaftarUser;
use AdeMS\Dapur\User\Pintu;

/** Isi $config['dashboard'] yang sudah diperiksa. */
final class Pengaturan
{
    public readonly string $alamatDasar;
    public readonly bool $utama;
    public readonly string $layout;

    /** Template kerangka halaman dashboard ('kerangka'); modul seperti Uang AdeMS boleh memberi kerangka sendiri. */
    public readonly string $kerangka;
    public readonly int $batasDiam;

    /** Kelompok menu samping untuk item tanpa kunci 'kelompok'. */
    public const KELOMPOK_BAWAAN = 'Dashboard';

    /** Urutan item menu tanpa kunci 'urutan'. Angka lebih kecil tampil lebih dulu. */
    public const URUTAN_BAWAAN = 100;

    /** Alamat halaman Ringkasan bila beranda dashboard dipakai halaman modul. */
    public const ALAMAT_RINGKASAN = '/ringkasan';

    /** Alamat penyimpan susunan beranda (POST, JSON). */
    public const ALAMAT_ATUR_BERANDA = '/beranda/atur';

    /** Alamat satu kartu beranda (GET ?nama=..., HTML), untuk memuat ulang kartu tanpa memuat ulang halaman. */
    public const ALAMAT_KARTU_BERANDA = '/beranda/kartu';

    /** Nama rute halaman Ringkasan dashboard. */
    public const RUTE_RINGKASAN = 'dashboard.ringkasan';

    private const METODE = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];

    /** @var list<array{label: string, rute: string, ikon: string, peran: ?string, izin: ?list<string>, kelompok: string, urutan: int, induk: ?string}> */
    public readonly array $menu;

    /**
     * Halaman dari modul lain ('dashboard' => ['halaman' => [...]]), sudah diperiksa.
     *
     * @var list<array{rute: string, jalur: string, handler: string, metode: list<string>, peran: ?string, izin: ?list<string>, publik: bool}>
     */
    public readonly array $halaman;

    /**
     * Kartu beranda dari semua modul ('dashboard' => ['kartu' => [...]]), sudah diperiksa dan diurutkan.
     *
     * @var list<array{nama: string, judul: string, kelas: string, lebar: string, urutan: int, peran: ?string, bawaan: bool, ikon: string}>
     */
    public readonly array $kartu;

    /**
     * Pemberitahuan beranda dari semua modul ('dashboard' => ['pemberitahuan' => [...]]), sudah diperiksa dan diurutkan.
     *
     * @var list<array{nama: string, kelas: string, urutan: int, peran: ?string}>
     */
    public readonly array $pemberitahuan;

    /**
     * Sumber notifikasi lonceng dari semua modul ('dashboard' => ['notifikasi' => [...]]), sudah diperiksa dan diurutkan.
     *
     * @var list<array{nama: string, label: string, ikon: string, kelas: string, urutan: int, peran: ?string}>
     */
    public readonly array $notifikasi;

    /** Lebar kartu beranda: penuh = satu baris, setengah = dua kolom di layar lebar (satu kolom di HP). */
    public const LEBAR_KARTU = ['penuh', 'setengah'];

    /** Nama rute halaman modul yang menjadi beranda dashboard (jalur ''), atau null bila beranda tetap Ringkasan. */
    public readonly ?string $beranda;

    /** @param array<string, mixed> $config */
    public function __construct(array $config)
    {
        $this->alamatDasar = Pintu::normalkanAlamat($config['alamat_dasar'] ?? ConfigProvider::ALAMAT_DASAR);
        $this->utama       = ($config['utama'] ?? false) === true;
        $this->layout      = is_string($config['layout'] ?? null) ? $config['layout'] : 'layout::default';
        $this->batasDiam   = max(60, (int) ($config['batas_diam'] ?? 3600));
        $this->kerangka    = is_string($config['kerangka'] ?? null) && $config['kerangka'] !== '' ? $config['kerangka'] : Tampilan::KERANGKA;

        $menu = [];
        foreach (is_array($config['menu'] ?? null) ? $config['menu'] : [] as $item) {
            if (is_array($item) && ($m = self::itemMenu($item, $item['rute'] ?? null)) !== null) {
                $menu[] = $m;
            }
        }

        $halaman = [];
        $beranda = null;
        $dipakai = [];
        foreach (is_array($config['halaman'] ?? null) ? $config['halaman'] : [] as $h) {
            $h = is_array($h) ? self::halaman($h) : null;
            if ($h === null || isset($dipakai[$h['rute']]) || ($h['jalur'] === '' && $beranda !== null)) {
                // Halaman yang tidak sah atau bentrok tidak didaftarkan; dashboard tetap berjalan.
                error_log('dapur-dashboard: halaman modul dilewati (tidak sah, nama rute ganda, atau beranda ganda): '
                    . json_encode($h ?? '?', JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
                continue;
            }

            $dipakai[$h['rute']] = true;
            if ($h['jalur'] === '') {
                $beranda = $h['rute'];
            }
            $halaman[] = $h['halaman'];
            if ($h['menu'] !== null) {
                $menu[] = $h['menu'];
            }
        }

        // Bila beranda dipakai halaman modul (mis. Uang AdeMS), Ringkasan dashboard tidak tampil di menu: berandanya sudah
        // menjadi ringkasan website itu. Halamannya tetap ada di /ringkasan.
        if ($beranda !== null) {
            $menu = array_values(array_filter($menu, static fn (array $m): bool => $m['rute'] !== self::RUTE_RINGKASAN));
        }

        // Urutan menu: menurut 'urutan', lalu menurut urutan penulisan (usort PHP 8 stabil).
        usort($menu, static fn (array $a, array $b): int => $a['urutan'] <=> $b['urutan']);

        $kartu = [];
        foreach (is_array($config['kartu'] ?? null) ? $config['kartu'] : [] as $k) {
            $k = is_array($k) ? self::kartu($k) : null;
            if ($k === null || isset($kartu[$k['nama']])) {
                error_log('dapur-dashboard: kartu beranda dilewati (tidak sah atau nama ganda).');
                continue;
            }
            $kartu[$k['nama']] = $k;
        }
        $kartu = array_values($kartu);
        usort($kartu, static fn (array $a, array $b): int => $a['urutan'] <=> $b['urutan']);
        $this->kartu = $kartu;

        $pemberitahuan = [];
        foreach (is_array($config['pemberitahuan'] ?? null) ? $config['pemberitahuan'] : [] as $p) {
            $p = is_array($p) ? self::pemberitahuan($p) : null;
            if ($p === null || isset($pemberitahuan[$p['nama']])) {
                error_log('dapur-dashboard: pemberitahuan beranda dilewati (tidak sah atau nama ganda).');
                continue;
            }
            $pemberitahuan[$p['nama']] = $p;
        }
        $pemberitahuan = array_values($pemberitahuan);
        usort($pemberitahuan, static fn (array $a, array $b): int => $a['urutan'] <=> $b['urutan']);
        $this->pemberitahuan = $pemberitahuan;

        $notifikasi = [];
        foreach (is_array($config['notifikasi'] ?? null) ? $config['notifikasi'] : [] as $s) {
            $p = is_array($s) ? self::pemberitahuan($s) : null;
            if ($p === null || isset($notifikasi[$p['nama']]) || ! is_string($s['label'] ?? null) || $s['label'] === '') {
                error_log('dapur-dashboard: sumber notifikasi dilewati (tidak sah atau nama ganda).');
                continue;
            }
            $notifikasi[$p['nama']] = $p + [
                'label' => $s['label'],
                'ikon'  => is_string($s['ikon'] ?? null) && preg_match('/^[a-z0-9-]{1,40}$/', $s['ikon']) === 1 ? $s['ikon'] : 'bell',
            ];
        }
        $notifikasi = array_values($notifikasi);
        usort($notifikasi, static fn (array $a, array $b): int => $a['urutan'] <=> $b['urutan']);
        $this->notifikasi = $notifikasi;

        $this->menu    = $menu;
        $this->halaman = $halaman;
        $this->beranda = $beranda;
    }

    /** Alamat lengkap untuk akhiran seperti '/masuk'; akhiran kosong berarti beranda dashboard. */
    public function rute(string $akhiran = ''): string
    {
        $alamat = $this->alamatDasar . $akhiran;

        return $alamat === '' ? '/' : $alamat;
    }

    /** Alamat halaman Ringkasan: beranda dashboard, atau /ringkasan bila beranda dipakai halaman modul. */
    public function alamatRingkasan(): string
    {
        return $this->rute($this->beranda === null ? '' : self::ALAMAT_RINGKASAN);
    }

    /** Pintu login dashboard untuk lingkup akses tertentu. */
    public function pintu(string $lingkup): Pintu
    {
        return new Pintu($lingkup, $this->rute(), $this->batasDiam, $this->layout);
    }

    /**
     * Apakah user dengan peran ini boleh melihat menu atau halaman dengan syarat peran tersebut. Syarat null = semua
     * user yang masuk; 'admin' = admin mana pun (admin super atau admin website); selain itu peran harus sama persis.
     */
    public static function boleh(?string $syarat, mixed $peran): bool
    {
        $peran = is_string($peran) ? $peran : null;

        return $syarat === null
            || $syarat === $peran
            || ($syarat === 'admin' && DaftarUser::peranAdmin($peran));
    }

    /**
     * @param array<mixed> $item
     * @return array{label: string, rute: string, ikon: string, peran: ?string, izin: ?list<string>, kelompok: string, urutan: int}|null
     */
    private static function itemMenu(array $item, mixed $rute): ?array
    {
        if (! is_string($item['label'] ?? null) || ! is_string($rute)) {
            return null;
        }

        return [
            'label'    => $item['label'],
            'rute'     => $rute,
            'ikon'     => is_string($item['ikon'] ?? null) ? $item['ikon'] : 'circle',
            'peran'    => is_string($item['peran'] ?? null) ? $item['peran'] : null,
            // Izin modul yang dibutuhkan (dijawab PenjagaIzin); item tanpa izin itu disembunyikan.
            'izin'     => self::daftarIzin($item['izin'] ?? null) ?: null,
            'kelompok' => is_string($item['kelompok'] ?? null) && trim($item['kelompok']) !== ''
                ? trim($item['kelompok'])
                : self::KELOMPOK_BAWAAN,
            'urutan'   => is_int($item['urutan'] ?? null) ? $item['urutan'] : self::URUTAN_BAWAAN,
            // Nama rute menu induknya: item tampil menjorok tepat di bawah induk itu (satu tingkat saja).
            'induk'    => is_string($item['induk'] ?? null) && $item['induk'] !== '' && $item['induk'] !== $rute ? $item['induk'] : null,
        ];
    }

    /** @return list<string> kosong bila tidak sah */
    private static function daftarIzin(mixed $izin): array
    {
        $izin = is_array($izin) ? array_values($izin) : [$izin];

        return array_filter($izin, static fn (mixed $i): bool => ! is_string($i) || $i === '') === [] ? $izin : [];
    }

    /**
     * Satu kartu beranda: 'nama' (mis. 'uang.saldo', paling panjang 40), 'judul', 'kelas' (layanan KartuBeranda),
     * 'lebar' (penuh/setengah), 'urutan' (bawaan 100), 'peran' (syarat seperti menu), 'bawaan' (tampil bila akun belum
     * mengatur beranda; bawaan true), 'ikon' (Bootstrap Icons, untuk mode atur), 'ganda' (kartu berganda: jumlah salinan
     * paling banyak, lihat KartuBerganda).
     *
     * @param array<mixed> $k
     * @return array{nama: string, judul: string, kelas: string, lebar: string, urutan: int, peran: ?string, bawaan: bool, ikon: string, maks: int}|null
     */
    private static function kartu(array $k): ?array
    {
        $nama = $k['nama'] ?? null;
        if (
            ! is_string($nama) || strlen($nama) > 40 || preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)+$/', $nama) !== 1
            || ! is_string($k['judul'] ?? null) || ! is_string($k['kelas'] ?? null) || $k['kelas'] === ''
        ) {
            return null;
        }

        return [
            'nama'   => $nama,
            'judul'  => $k['judul'],
            'kelas'  => $k['kelas'],
            'lebar'  => in_array($k['lebar'] ?? null, self::LEBAR_KARTU, true) ? $k['lebar'] : 'setengah',
            'urutan' => is_int($k['urutan'] ?? null) ? $k['urutan'] : self::URUTAN_BAWAAN,
            'peran'  => is_string($k['peran'] ?? null) ? $k['peran'] : null,
            'bawaan' => ($k['bawaan'] ?? true) !== false,
            'ikon'   => is_string($k['ikon'] ?? null) ? $k['ikon'] : 'grid',
            // Kartu berganda (KartuBerganda): jumlah salinan paling banyak per akun; 0 = kartu biasa.
            'maks'   => is_int($k['ganda'] ?? null) ? max(1, min(20, $k['ganda'])) : 0,
        ];
    }

    /**
     * Satu sumber pemberitahuan beranda: 'nama' (aturan sama dengan nama kartu), 'kelas' (layanan PemberitahuanBeranda),
     * 'urutan' (bawaan 100), 'peran' (syarat seperti menu).
     *
     * @param array<mixed> $p
     * @return array{nama: string, kelas: string, urutan: int, peran: ?string}|null
     */
    private static function pemberitahuan(array $p): ?array
    {
        $nama = $p['nama'] ?? null;
        if (
            ! is_string($nama) || strlen($nama) > 40 || preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)+$/', $nama) !== 1
            || ! is_string($p['kelas'] ?? null) || $p['kelas'] === ''
        ) {
            return null;
        }

        return [
            'nama'   => $nama,
            'kelas'  => $p['kelas'],
            'urutan' => is_int($p['urutan'] ?? null) ? $p['urutan'] : self::URUTAN_BAWAAN,
            'peran'  => is_string($p['peran'] ?? null) ? $p['peran'] : null,
        ];
    }

    /**
     * Satu halaman modul. Nama rute bebas tetapi tidak boleh berawalan 'dashboard.' (milik dashboard); jalur relatif
     * terhadap alamat dasar dashboard ('' = beranda, '/transaksi', boleh memakai parameter rute seperti
     * '/transaksi/{kode:[0-9A-Za-z]{22}}'); handler = nama layanan di container.
     *
     * 'publik' => true: halaman bisa dibuka tanpa login dan tanpa session (mis. kalender .ics untuk aplikasi lain);
     * handler sendiri yang memeriksa haknya. Halaman publik tidak boleh menjadi beranda, memakai 'peran', 'izin', atau 'menu'.
     *
     * 'izin' => '<nama izin>' atau daftar nama: halaman hanya untuk user yang memiliki izin itu (salah satu, bila daftar)
     * menurut PenjagaIzin; menunya ikut disembunyikan. Beranda tidak boleh memakai 'izin', agar selalu ada halaman yang bisa dibuka sesudah masuk.
     *
     * @param array<mixed> $h
     * @return array{rute: string, jalur: string, halaman: array{rute: string, jalur: string, handler: string, metode: list<string>, peran: ?string, izin: ?list<string>, publik: bool}, menu: ?array{label: string, rute: string, ikon: string, peran: ?string, izin: ?list<string>, kelompok: string, urutan: int}}|null
     */
    private static function halaman(array $h): ?array
    {
        $rute    = $h['rute'] ?? null;
        $jalur   = $h['jalur'] ?? null;
        $handler = $h['handler'] ?? null;
        if (
            ! is_string($rute) || preg_match('/^[a-z0-9_]+(\.[a-z0-9_]+)+$/', $rute) !== 1 || str_starts_with($rute, 'dashboard.')
            || ! is_string($jalur) || ($jalur !== '' && (! str_starts_with($jalur, '/') || str_ends_with($jalur, '/') || str_contains($jalur, '..')))
            || ! is_string($handler) || $handler === ''
        ) {
            return null;
        }

        $metode = $h['metode'] ?? ['GET'];
        $metode = array_values(array_unique(array_map('strtoupper', is_array($metode) ? array_filter($metode, 'is_string') : [])));
        if ($metode === [] || array_diff($metode, self::METODE) !== []) {
            return null;
        }

        $peran  = is_string($h['peran'] ?? null) ? $h['peran'] : null;
        $publik = ($h['publik'] ?? false) === true;
        $izin   = isset($h['izin']) ? self::daftarIzin($h['izin']) : null;
        if ($izin === [] || ($izin !== null && $jalur === '')) {
            return null;
        }
        if ($publik && ($jalur === '' || $peran !== null || $izin !== null || isset($h['menu']))) {
            return null;
        }
        $menu = null;
        if (is_array($h['menu'] ?? null)) {
            // Peran menu mengikuti peran halaman, kecuali ditulis sendiri. Izinnya selalu sama dengan halamannya.
            $menu = self::itemMenu(['izin' => $izin] + $h['menu'] + ['peran' => $peran], $rute);
        }

        return [
            'rute'    => $rute,
            'jalur'   => $jalur,
            'halaman' => ['rute' => $rute, 'jalur' => $jalur, 'handler' => $handler, 'metode' => $metode, 'peran' => $peran, 'izin' => $izin, 'publik' => $publik],
            'menu'    => $menu,
        ];
    }
}
