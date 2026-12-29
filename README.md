# Dapur AdeMS Dashboard

Modul dashboard untuk [Dapur AdeMS](https://github.com/AdeMS/dapur): halaman pengelolaan, dengan login dari
[adems/dapur-user](https://github.com/AdeMS/dapur-user). Dashboard bisa dipakai sebagai dashboard utama di inti
Dapur, atau sebagai dashboard milik satu website.

## Kebutuhan

- Dapur AdeMS 2.9 atau lebih baru (layout dengan menu samping dan placeholder `menu-alat`, log error); 2.13 atau
  lebih baru untuk helper `rupiah()` dan `tanggal()` yang dipakai modul seperti Uang AdeMS
- [adems/dapur-user](https://github.com/AdeMS/dapur-user) 2.19 (ikut terpasang otomatis, bersama
  [adems/dapur-email](https://github.com/AdeMS/dapur-email),
  [adems/dapur-database](https://github.com/AdeMS/dapur-database),
  [adems/dapur-aset](https://github.com/AdeMS/dapur-aset), dan
  [adems/dapur-berkas](https://github.com/AdeMS/dapur-berkas))
- Dapur AdeMS 2.11 atau lebih baru agar Bootstrap di layout bisa dipilih versinya per website lewat halaman Aset
  (pada inti yang lebih lama, layout tetap memakai Bootstrap bawaan)
- Dapur AdeMS 2.10 atau lebih baru untuk perintah `php dapur pasang` (pada inti yang lebih lama, pakai
  `vendor/bin/dapur-user pasang`)
- MariaDB/MySQL, PostgreSQL, atau SQLite yang sudah diatur di `config/autoload/database.local.php`
- [adems/dapur-multiwebsite](https://github.com/AdeMS/dapur-multiwebsite) 1.1 atau lebih baru, untuk halaman
  daftar website dan dashboard per website; 1.2 agar dashboard utama membaca log error semua website

## Pemasangan

Tulis paketnya di `composer.local.json`, lalu jalankan `composer update`:

```json
{
    "require": {
        "adems/dapur-dashboard": "^2.9"
    }
}
```

Bila tabel perlu awalan nama, atur `'database' => ['awalan_tabel' => ...]` lebih dulu (lihat
[README dapur-database](https://github.com/AdeMS/dapur-database#awalan-nama-tabel)). Lalu buat tabel dan admin
pertama dari folder inti. Admin yang dibuat di inti menjadi admin super. Kata sandi diketik tanpa terlihat; minimal
12 karakter untuk admin:

```bash
php dapur pasang
vendor/bin/dapur-user buat-admin admin@contoh.com --nama="Nama Lengkap"
```

Lalu aktifkan salah satu lapis di bawah, dan hapus cache konfigurasi.

## Dua lapis dashboard

### Dashboard utama

Berada di alamat `/`, dengan tambahan halaman yang menyangkut semua website. Aktifkan di
`config/modul.local.php` milik inti:

```php
return [
    AdeMS\Dapur\Dashboard\DashboardUtamaConfigProvider::class,
];
```

Dengan multi-website aktif, dashboard utama hanya tampil pada host yang tercantum di `'dashboard'` pada
`config/multiwebsite.local.php`. Domain website tidak memiliki halaman ini.

### Dashboard website

Berada di alamat `/dashboard`, sehingga halaman `/` tetap milik website. Aktifkan di `config/website.php` milik
website tersebut:

```php
return [
    'judul' => 'Contoh',
    'modul' => [AdeMS\Dapur\Dashboard\ConfigProvider::class],
];
```

Admin dashboard website dibuat dengan opsi `--website`:

```bash
vendor/bin/dapur-user buat-admin admin@contoh.com --website=contoh.com
```

Akses diberikan per lingkup: admin dashboard utama tidak otomatis bisa masuk ke dashboard website, dan
sebaliknya. Website yang tidak mengaktifkan modul ini tidak memiliki alamat dashboard.

### Profil dan Pengaturan & Privasi

Setiap dashboard punya dua halaman milik user dari paket user, dengan tautan di submenu avatar:

| Dashboard utama | Dashboard website        | Isi                                                             |
|-----------------|--------------------------|-----------------------------------------------------------------|
| `/profil`       | `/dashboard/profil`      | kartu user dan Tentang (hanya dibaca); `?id=<nomor>` untuk profil rekan |
| `/pengaturan`   | `/dashboard/pengaturan`  | Pengaturan & Privasi: Akun Saya (foto, nama, email, kata sandi, Tentang, profil di website ini), Aktivitas, Riwayat masuk |
| `/foto/<kode>`  | `/dashboard/foto/<kode>` | foto profil, hanya untuk user yang login dan berbagi lingkup     |
| `/lokasi`       | `/dashboard/lokasi`      | saran kota untuk isian Lokasi (JSON), hanya untuk user yang login; 404 bila tidak diatur |

Keduanya tampil dengan menu dashboard; isinya dijelaskan di
[README dapur-user](https://github.com/AdeMS/dapur-user#profil).

### Email: undangan, lupa kata sandi, dan ganti email

Bila pengiriman email diatur (lihat [README dapur-email](https://github.com/AdeMS/dapur-email#pengaturan)),
dashboard menyediakan halaman dari paket user untuk tautan di email. Halaman ini bisa dibuka tanpa login:

| Dashboard utama     | Dashboard website             | Kegunaan                                              |
|---------------------|-------------------------------|-------------------------------------------------------|
| `/lupa-sandi`       | `/dashboard/lupa-sandi`       | meminta tautan atur ulang kata sandi                  |
| `/atur-sandi`       | `/dashboard/atur-sandi`       | membuat kata sandi dari undangan atau tautan lupa sandi |
| `/verifikasi-email` | `/dashboard/verifikasi-email` | mengonfirmasi email baru dari halaman Profil          |

Tanpa email, `/lupa-sandi` menjawab 404, tautan "Lupa kata sandi?" di halaman masuk tidak tampil, dan user baru
tetap mendapat kata sandi sementara seperti sebelumnya. Rinciannya ada di
[README dapur-user](https://github.com/AdeMS/dapur-user#email).

### Menu samping

Semua halaman dashboard memakai menu samping di kiri, berisi item dari pengaturan `'menu'`. Di layar lebar menu
selalu tampil dan tetap terlihat saat halaman digulir. Di layar kecil menu disembunyikan dan dibuka dengan tombol
menu (hamburger) di kiri navbar sebagai panel geser. Menu user (avatar) tetap di navbar. Di layar lebar, navbar
juga menampilkan tombol layar penuh di kanan pemilih tema.

Template `dashboard::kerangka` mengisi placeholder `menu-samping`, `menu-alat` (layar penuh dan lonceng), dan
`menu-kanan` (avatar) milik layout Dapur 2.9; kelas
`Tampilan` merender halaman lebih dulu, lalu memasukkan hasilnya ke kerangka sebagai `$isi`. Template halaman
cukup berisi isinya sendiri. Dengan layout sendiri yang tidak menampilkan `menu-samping`, menu dashboard tidak
terlihat.

### Menambahkan halaman dari modul lain

Modul lain (misalnya [Uang AdeMS](https://github.com/AdeMS/adems-uang)) bisa menambahkan halaman ke dashboard
tanpa mengubah paket ini. Halamannya otomatis wajib login, tampil di kerangka dashboard (menu samping, avatar,
lonceng), dan muncul di menu samping. Daftarkan di ConfigProvider modul itu:

```php
'dashboard' => [
    'halaman' => [
        [
            'rute'    => 'uang.ringkasan',          // nama rute, unik, tidak boleh berawalan "dashboard."
            'jalur'   => '',                        // '' = beranda dashboard (Ringkasan pindah ke /ringkasan)
            'handler' => RingkasanHandler::class,   // nama layanan di container
            'menu'    => ['label' => 'Ringkasan', 'ikon' => 'wallet2', 'kelompok' => 'Uang', 'urutan' => 10],
        ],
        [
            'rute'    => 'uang.transaksi',
            'jalur'   => '/transaksi',              // relatif terhadap alamat dashboard
            'handler' => TransaksiHandler::class,
            'metode'  => ['GET', 'POST'],           // bawaan ['GET']
            'menu'    => ['label' => 'Transaksi', 'ikon' => 'arrow-left-right', 'kelompok' => 'Uang', 'urutan' => 10],
        ],
        [
            'rute'    => 'uang.transaksi.lihat',    // halaman tanpa 'menu' tidak tampil di menu samping
            'jalur'   => '/transaksi/{kode:[0-9A-Za-z]{22}}',
            'handler' => LihatTransaksiHandler::class,
        ],
        [
            'rute'    => 'uang.atur',
            'jalur'   => '/atur-uang',
            'handler' => AturHandler::class,
            'peran'   => 'admin',                   // selain admin mendapat 403; menu ikut tersembunyi
            'menu'    => ['label' => 'Atur Uang', 'ikon' => 'sliders', 'kelompok' => 'Pengaturan'],
        ],
    ],
],
```

- **`menu`** boleh diberi `'induk' => '<nama rute menu lain>'`: item itu tampil menjorok tepat di bawah menu induknya
  dan ikut kelompoknya (satu tingkat saja), misalnya Impor di bawah Aset. Induknya mendapat panah untuk menutup dan
  membuka isinya seperti folder (diingat di browser; menu yang isinya sedang dibuka selalu terbuka). Bila induknya
  tidak ada atau tidak boleh dilihat user itu, item tampil sebagai menu biasa.
- **`jalur`** relatif terhadap alamat dashboard. Bila dashboard website memakai `'alamat_dasar' => '/'`, halaman
  modul berada langsung di akar website (`/transaksi`). Jalur boleh memakai parameter rute
  ([FastRoute](https://docs.mezzio.dev/mezzio/v3/features/router/fast-route/)), misalnya `{kode:[0-9A-Za-z]{22}}`.
- **`jalur` kosong** menjadikan halaman itu beranda dashboard; halaman Ringkasan bawaan pindah ke `/ringkasan`
  dan tidak lagi tampil di menu (berandanya sudah menjadi ringkasan website itu; alamatnya tetap bisa dibuka). Hanya satu halaman yang boleh menjadi beranda.
- **`peran`**: `'admin'` (admin super atau admin website), atau nama peran tertentu (`admin_super`, `admin_web`,
  `anggota`). Tanpa kunci ini, semua user yang punya akses ke website boleh membuka halaman.
- **`izin`**: nama izin modul, misalnya `'kabel.aset.impor'`, atau daftar nama bila cukup memiliki salah satunya. User tanpa izin itu tidak melihat menunya, dan alamat
  halamannya dijawab 403. Dashboard tidak mengenal arti izin; ia bertanya ke layanan
  `AdeMS\Dapur\Dashboard\PenjagaIzin` di container, yang disediakan
  [adems/dapur-organisasi](https://github.com/AdeMS/dapur-organisasi). Tanpa layanan itu halamannya tertutup. Beranda
  dan halaman publik tidak boleh memakai `izin`. Handler yang mengubah data tetap perlu memeriksa haknya sendiri.
- **`urutan`** menu: angka lebih kecil tampil lebih dulu (bawaan 100). Menu dikelompokkan menurut `kelompok`,
  dengan urutan kelompok menurut kemunculan pertamanya.
  Menu **User** (dan Aset di dashboard utama) memakai urutan 110, jadi menu pengaturan dari modul dengan urutan bawaan
  tampil di atasnya.
- **`publik`** `=> true`: halaman bisa dibuka tanpa login dan tanpa session (misalnya alamat kalender `.ics` yang
  dibaca aplikasi kalender). Handler sendiri yang memeriksa hak, mis. lewat kode rahasia di alamat. Halaman publik
  tidak boleh menjadi beranda, memakai `peran`, atau tampil di menu.
- Halaman yang tidak sah (nama rute ganda, jalur salah, metode tidak dikenal) dilewati dan dicatat di log PHP,
  agar dashboard tetap berjalan.

Handler halaman modul merender isinya lewat interface `AdeMS\Dapur\User\PenyajiHalaman` (diambil dari container;
dashboard mengisinya dengan kerangka dashboard), jadi modul tidak perlu mengenal kelas dashboard:

```php
public function handle(ServerRequestInterface $request): ResponseInterface
{
    return $this->penyaji->halaman('uang::ringkasan', $request, ['saldo' => $saldo]);
}
```

User yang sedang masuk ada di atribut request `AdeMS\Dapur\User\User::class`, perannya di
`WajibMasukMiddleware::ATRIBUT_PERAN`, dan token CSRF untuk form di variabel template `tokenCsrf` dan `fieldCsrf`.

### Judul halaman di tab browser

Template halaman memasang judulnya dengan `$this->headTitle('Laporan')`, sama seperti halaman di luar dashboard. Dashboard
meneruskannya ke layout website, sehingga tab browser menulis "Judul Website - Laporan" (Dapur 2.19.2; pada inti yang
lebih lama urutannya terbalik).

### Kepala menu samping

Bagian paling atas menu samping, di atas kelompok menu pertama, bisa diisi satu modul yang punya konteks kerja sendiri.
Contohnya [adems/dapur-organisasi](https://github.com/AdeMS/dapur-organisasi), yang menampilkan organisasi yang sedang
dipakai dan pilihan menggantinya. Modul membuat kelas yang menerapkan `AdeMS\Dapur\Dashboard\KepalaMenu` dan
mendaftarkannya di container dengan nama interface itu:

```php
final class KepalaContoh implements KepalaMenu
{
    public function kepala(ServerRequestInterface $request): ?array
    {
        // null = tidak ada yang ditampilkan
        return ['template' => 'contoh::kepala', 'data' => ['nama' => 'Gudang Utara']];
    }
}
```

Template itu juga menerima `tokenCsrf` dan `fieldCsrf` untuk formnya. Beri kelas `dashboard-menu-kepala-teks` pada
teksnya, supaya halaman yang mengecilkan menu menjadi ikon bisa menyembunyikannya. Tanpa layanan itu, menu samping tidak
berubah; bila kelasnya gagal, halaman tetap tampil dan sebabnya masuk log server.

### Kartu beranda

Beranda dashboard (halaman Ringkasan, atau beranda halaman modul seperti Uang AdeMS) tersusun dari **kartu**. Setiap
modul boleh menambahkan kartunya sendiri, dan setiap akun memilih kartu mana yang tampil serta urutannya lewat tombol
**Atur beranda** (sakelar tampil/sembunyi, tombol ↑↓, Simpan, dan Bawaan). Pilihan disimpan per akun dan per website di
tabel pengaturan user, jadi sama di semua perangkat. Kartu baru dari modul yang dipasang kemudian muncul di akhir.

Mendaftarkan kartu di `ConfigProvider` modul:

```php
'dashboard' => [
    'kartu' => [
        [
            'nama'   => 'uang.saldo',          // unik, huruf kecil bertitik (paling panjang 40)
            'judul'  => 'Saldo',               // tampil di mode Atur beranda
            'kelas'  => KartuSaldo::class,     // layanan di container, menerapkan KartuBeranda
            'lebar'  => 'penuh',               // penuh, atau setengah (dua kolom di layar lebar)
            'urutan' => 10,                    // bawaan 100; angka kecil tampil lebih dulu
            'peran'  => null,                  // syarat peran seperti menu ('admin', 'admin_super', ...)
            'bawaan' => true,                  // tampil bila akun belum mengatur berandanya
            'ikon'   => 'wallet2',             // Bootstrap Icons
        ],
    ],
],
```

Kelasnya menerapkan `AdeMS\Dapur\Dashboard\Beranda\KartuBeranda`: method `isi($request)` mengembalikan
`['template' => 'modul::kartu/saldo', 'data' => [...]]`, atau `null` bila kartu tidak perlu tampil untuk user itu
(misalnya tidak ada yang perlu diberitahukan). Template kartu merender kotaknya sendiri, biasanya
`<div class="card h-100">`. Kartu yang gagal hanya menampilkan pesan kecil dan galatnya tercatat; beranda tetap tampil.

**Kartu berganda.** Kartu yang menerapkan `AdeMS\Dapur\Dashboard\Beranda\KartuBerganda` dan didaftarkan dengan
`'ganda' => <jumlah paling banyak>` bisa ditambahkan user lebih dari sekali lewat **Atur beranda** (tombol Tambah),
masing-masing dengan satu pilihan dari method `pilihan($request)` (nilai => label, mis. kode akun => nama akun).
Salinannya bernama `<nama>:<nilai>`, dan saat dirender nilainya ada di atribut request `Beranda::ATRIBUT_NILAI`.
Kartu berganda tidak tampil sebelum ditambahkan. Susunan beranda disimpan bersambung di beberapa kunci pengaturan user,
jadi tidak terbatas 255 byte.

Kartu bisa memuat ulang dirinya sendiri tanpa memuat ulang halaman, misalnya untuk pemilih bulan di kartu itu: beri
tautan atau form GET di dalam kartu atribut `data-kartu-muat`. Query tautan itu dikirim ke `GET /beranda/kartu?nama=<kartu>&...`
(rute `dashboard.beranda.kartu`), dan isi kartu diganti hasilnya; sesudahnya dikirim event `dapur:kartu-dimuat` di
`document`. Tanpa JavaScript tautan itu membuka halaman seperti biasa.

Halaman modul yang menjadi beranda menampilkan kartu dengan layanan `Beranda`:
`$container->get(Beranda::class)->render($request)` menghasilkan HTML kartu-kartu itu.

Dashboard sendiri tidak membawa kartu: Pesan Error sudah ada di lonceng notifikasi navbar, dan peringatan database
berupa [pemberitahuan](#pemberitahuan-beranda).

### Pemberitahuan beranda

Hal yang perlu segera diketahui user, misalnya **Database perlu diperbarui**, tidak dibuat kartu tetapi
**pemberitahuan**: kotak berikon di bagian paling atas beranda, di atas semua kartu. Pemberitahuan tidak ikut
**Atur beranda**, jadi tidak bisa dipindah, dan hilang sendiri bila tidak ada lagi yang perlu diberitahukan
(misalnya sesudah `php dapur pasang` dijalankan). Setiap kotak punya tombol **Kecilkan** (tinggal satu baris judul) dan
**X** (tutup); keduanya hanya sampai halaman dimuat ulang.

Mendaftarkan pemberitahuan di `ConfigProvider` modul:

```php
'dashboard' => [
    'pemberitahuan' => [
        [
            'nama'   => 'uang.tagihan',             // unik, huruf kecil dengan titik
            'kelas'  => PemberitahuanTagihan::class, // layanan di container, menerapkan PemberitahuanBeranda
            'urutan' => 50,                         // makin kecil makin atas (bawaan 100)
            'peran'  => null,                       // syarat peran seperti menu; null = semua user
        ],
    ],
],
```

Kelasnya menerapkan `AdeMS\Dapur\Dashboard\Beranda\PemberitahuanBeranda`: method `isi($request)` mengembalikan satu
`Pemberitahuan`, daftar `Pemberitahuan`, atau `null` bila tidak ada yang perlu diberitahukan. `Pemberitahuan` berisi
tingkat (`info`, `sukses`, `peringatan`, `kritis`; menentukan warna dan ikon), judul, pesan (teks biasa), perintah
opsional (tampil sebagai kode), tautan opsional, dan ikon pengganti opsional. Sumber yang gagal dilewati dan galatnya
tercatat; beranda tetap tampil.

Pemberitahuan bawaan dashboard: **Database perlu diperbarui** (admin super, hanya bila `php dapur pasang` perlu
dijalankan).

### Notifikasi

Ikon **lonceng** di navbar menggabungkan notifikasi dari semua modul yang berlaku untuk user itu: setiap baris berlabel
modulnya (mis. **Uang**, **Sistem**), yang paling mendesak di atas. Kejadian yang sudah dibaca (mis. error) turun ke
bawah, sedangkan tugas yang tetap ada sampai ditangani (mis. pengingat, `tugas: true`) tidak pindah tempat. Angka merah = jumlah yang
belum dibaca. Bila ada lebih dari satu modul, dropdown punya saringan per modul. Mengetuk satu notifikasi
menandainya dibaca lalu membuka tujuannya. **Lihat semua** membuka halaman **Notifikasi** (`/notifikasi`, atau
`/dashboard/notifikasi` di dashboard website): saringan modul, sakelar **Belum dibaca**, **Tandai semua dibaca**, tombol
aksi dari modul (mis. Catat dan Lewati), dan **Tandai belum dibaca** per notifikasi. Lonceng hanya tampil bila ada sumber
notifikasi untuk user itu.

Sumber bawaan: **Pesan Error** berlabel **Sistem**, hanya untuk admin (sama dengan halaman Pesan Error). Modul
mendaftarkan sumbernya di `ConfigProvider`:

```php
'dashboard' => [
    'notifikasi' => [
        [
            'nama'   => 'uang.pengingat',         // unik, huruf kecil dengan titik
            'label'  => 'Uang',                   // label modul di setiap baris dan saringan
            'ikon'   => 'wallet2',                // ikon Bootstrap Icons bawaan
            'kelas'  => SumberPengingat::class,   // layanan di container, menerapkan SumberNotifikasi
            'urutan' => 10,                       // urutan sumber (bawaan 100)
            'peran'  => null,                     // syarat peran seperti menu; null = semua user
        ],
    ],
],
```

Kelasnya menerapkan `AdeMS\Dapur\Dashboard\Notifikasi\SumberNotifikasi`: method `daftar($request, $maks)`
mengembalikan daftar `Notifikasi` (kunci unik, judul, keterangan, waktu, tautan tujuan di website ini, tingkat, ikon,
nilai di kanan judul, dan tombol aksi opsional; aksi `post` dikirim bersama token CSRF). Tanda "sudah dibaca" disimpan
dashboard per akun dan per website di tabel pengaturan user, hanya untuk notifikasi yang masih ada: notifikasi yang
tidak lagi dikembalikan sumbernya (mis. pengingat yang sudah dicatat) hilang sendiri. Sumber yang menyimpan tanda
dibaca sendiri menerapkan `PenandaNotifikasi`. Tautan dan aksi hanya boleh berupa jalur di website ini.

### Kelola user

Menu **User** di dashboard, `/user` (dashboard utama) atau `/dashboard/user` (dashboard website), hanya tampil
untuk admin super dan admin website. Di sana admin menambah user, mengubah peran (admin super atau anggota di
dashboard utama; admin website atau anggota di website), mencabut akses, dan melihat aktivitas terakhir. Admin super
otomatis menjadi admin di dashboard semua website, tanpa perlu diberi akses satu per satu. Mengaktifkan dan menonaktifkan akun hanya ada di dashboard utama, karena akun berlaku di semua
website. Rinciannya ada di [README dapur-user](https://github.com/AdeMS/dapur-user#kelola-user).

Item menu bisa dibatasi untuk peran tertentu dengan kunci `'peran'`. Nilai `'admin'` berarti admin mana pun
(admin super atau admin website); nilai lain, misalnya `'admin_super'` atau `'anggota'`, harus sama persis:

```php
'dashboard' => [
    'menu' => [
        ['label' => 'Laporan', 'rute' => 'laporan', 'ikon' => 'graph-up', 'peran' => 'admin'],
    ],
],
```

Menu samping dibagi menjadi kelompok berjudul. Bawaannya **Dashboard** (Ringkasan), **Alat** (Berkas), dan
**Pengaturan** (Website di dashboard utama, lalu User). Kunci `'kelompok'` menentukan judul kelompok sebuah item; tanpa kunci itu item masuk
kelompok Dashboard. Item dengan kelompok yang sama selalu tampil bersama, urut menurut kemunculan pertama
kelompoknya, dan judul kelompok yang tidak berisi item untuk user itu tidak ditampilkan:

```php
['label' => 'Tampilan', 'rute' => 'tampilan', 'ikon' => 'palette', 'kelompok' => 'Pengaturan'],
```

### Pesan Error

Admin super dan admin website melihat ikon lonceng di navbar, di antara tombol layar penuh dan avatar. Angkanya menunjukkan jumlah error yang
belum dibaca oleh admin itu (lebih dari 99 ditampilkan "99+"). Dropdown-nya menampilkan 5 error terakhir, dengan
label **belum dibaca**, dan tautan **Lihat semua**.

Halaman Pesan Error berada di `/error` (dashboard utama) atau `/dashboard/error` (dashboard website):

- di dashboard utama, berisi log error inti dan **semua** website (dengan adems/dapur-multiwebsite 1.2);
- di dashboard website, berisi log error website itu saja.

Halaman ini menampilkan 50 error terbaru; tombol **Tampilkan lebih banyak** menambah 50 berikutnya. Setiap error
bisa dibuka untuk melihat penyebab dan jejak pemanggilannya, dan kode kesalahan dari halaman error bisa dicari.

Tanda "sudah dibaca" berlaku per error, seperti kotak masuk email: membuka satu error dari dropdown atau membuka
detailnya di halaman ini menandai error itu saja, dan tombol **Tandai semua sudah dibaca** menandai semuanya. Tanda
ini disimpan per admin dan per dashboard di tabel `user_pengaturan` dari adems/dapur-user 2.0, sebagai batas waktu
ditambah daftar kode yang dibaca sesudahnya (paling banyak sekitar 25 kode; bila lebih, yang tertua tampil baru
lagi).

Membaca tidak menghapus error. Error dihapus otomatis oleh log error inti setelah 90 hari (bisa diatur dengan
`'log' => ['error_hari' => ...]`) atau bila file log melewati batas ukurannya. Sumber datanya adalah log error
Dapur AdeMS 2.9 atau lebih baru (lihat [Log Error](https://github.com/AdeMS/dapur#log-error)); pada inti yang lebih
lama, lonceng tidak tampil.

### Berkas

Menu **Berkas** (`/berkas`, atau `/dashboard/berkas` di dashboard website) ada untuk semua user yang login. Isinya
memakai modul [adems/dapur-berkas](https://github.com/AdeMS/dapur-berkas): Berkas Saya (dengan kuota), lokasi tambahan
milik akun, Dibagikan dengan saya, Tempat sampah, pencarian, tampilan daftar atau ikon, pratinjau, unggah bertahap,
pindah, ganti nama, berbagi ke akun atau ke semua anggota website ini, dan tautan publik (`/b/<token>`, tanpa login).

Berkas dibuka lewat `/berkas/<kode>/<nama>` dengan pemeriksaan akses setiap kali. Folder `data/berkas/` di inti harus
bisa ditulis web server.

### Aset

Halaman **Aset** (`/aset`, kelompok menu Pengaturan) hanya ada di dashboard utama dan hanya untuk admin super. Isinya
memakai modul [adems/dapur-aset](https://github.com/AdeMS/dapur-aset) (lihat README-nya untuk konsep sumber, versi,
dan akses):

- daftar semua aset: dari Composer (Bootstrap, aset bawaan inti dan modul), dari file konfigurasi, dan dari dashboard.
  Di bawah nama tiap aset tertulis **folder tempat berkasnya berada di server** (mis. `vendor/adems/kabel/aset`), dan
  kotak cari juga mencari nama folder itu;
- **Tambah aset** `vendor/aplikasi`, berversi atau tanpa versi, publik atau wajib login;
- **Versi**: buat versi baru (kosong atau salinan versi lain), unggah filenya, lalu **Terbitkan**. Isi versi yang sudah
  terbit dikunci; **Jadikan bawaan** memilih versi bawaan aset;
- **Versi per website**: tiap website (dan dashboard utama) bisa memakai versi lain; peringatan tampil bila versi
  mayornya berbeda dari versi bawaan (mis. Bootstrap 6 untuk tampilan yang dibuat dengan Bootstrap 5);
- **File**: jelajahi folder, buat folder, ganti nama, hapus, dan unggah file atau satu folder sekaligus (pilih atau
  tarik ke kotak unggah). File dikirim bertahap per 1 MB, sehingga file besar tidak terhalang batas unggah PHP.
  File ZIP bisa langsung dibongkar;
- **Riwayat** perubahan aset.

Aset ber-akses **wajib login** dilayani bila pengunjung sedang login di dashboard website yang sama dan punya akses
ke website itu.

Agar route `/asset/...` juga berlaku untuk website yang tidak memakai dashboard, cantumkan
`AdeMS\Dapur\Asset\ConfigProvider::class` di `config/modul.local.php` inti. Folder `data/asset/` di inti harus bisa
ditulis web server agar file bisa diunggah.

## Pengaturan

Tulis di `config/autoload/*.php`, milik inti atau milik website. Contoh lengkap dengan penjelasan tiap kunci ada di
[`config/dashboard.local.php.dist`](config/dashboard.local.php.dist):

```bash
cp vendor/adems/dapur-dashboard/config/dashboard.local.php.dist config/autoload/dashboard.local.php
```

Ringkasnya:

```php
return [
    'dashboard' => [
        'alamat_dasar' => '/admin',          // alamat dashboard
        'batas_diam'   => 3600,              // detik tanpa aktivitas sebelum dikeluarkan
        'layout'       => 'layout::default', // template tata letak
        'menu'         => [                  // ditambahkan ke menu bawaan
            ['label' => 'Laporan', 'rute' => 'laporan', 'ikon' => 'bar-chart'],
        ],
    ],
    'templates' => [
        'paths' => [
            'dashboard' => [__DIR__ . '/../../templates/dashboard'], // menimpa template bawaan
        ],
    ],
];
```

Website bisa memakai database sendiri lewat `config/autoload/*.local.php` miliknya. Untuk dashboard yang sama
sekali berbeda, buat modul sendiri di folder `module/` website tanpa paket ini.

## Memperbarui dari 2.20

Butuh [adems/dapur-user](https://github.com/AdeMS/dapur-user) 2.19, yang membawa **verifikasi dua langkah**: tab
Keamanan di Pengaturan & Privasi, halaman kode sesudah kata sandi (`/masuk/kode`, atau `/dashboard/masuk/kode` di
dashboard website), tanda perisai di daftar User, dan tindakan **Atur ulang verifikasi dua langkah** bagi Admin Super
di dashboard utama.

Jalankan `php dapur pasang`. Fiturnya baru tampil sesudah kuncinya diisi di `config/autoload/keamanan.local.php`; lihat
README dapur-user. Tanpa kunci, tidak ada yang berubah bagi pemakai.

## Memperbarui dari 2.19

Modul bisa mengisi bagian atas menu samping lewat interface `KepalaMenu` (lihat
[Kepala menu samping](#kepala-menu-samping)). Tidak ada perubahan tabel maupun pengaturan.

## Memperbarui dari 2.18

Halaman modul dan item menu boleh memakai kunci `'izin'` (lihat
[Menambahkan halaman dari modul lain](#menambahkan-halaman-dari-modul-lain)). Halaman tanpa kunci itu tidak berubah, dan
tidak perlu `php dapur pasang`.

## Memperbarui dari 2.16.0

Dashboard 2.16.1 memakai modul aset dengan nama barunya, `adems/dapur-aset` 1.4 (dulu `adems/dapur-asset`; isi dan
cara kerjanya sama). Jalankan `composer update "adems/*"` dari folder inti, lalu hapus cache konfigurasi. Composer
mengganti `vendor/adems/dapur-asset/` dengan `vendor/adems/dapur-aset/`. Tidak ada perubahan tabel.

## Memperbarui dari 2.15

Dashboard 2.16 meneruskan pemeriksaan `php dapur periksa` dari modul yang dimuatnya (User dan Email, Aset, Berkas),
sehingga bagian-bagian itu ikut tampil di laporan pemeriksaan inti dan website. Butuh adems/dapur-database 1.3,
dapur-user 2.12, dapur-asset 1.3, dan dapur-berkas 1.4. Ubah `composer.local.json` menjadi
`"adems/dapur-dashboard": "^2.16"`, jalankan `composer update "adems/*"` dari folder inti, lalu hapus cache
konfigurasi. Tidak ada perubahan tabel.

## Memperbarui dari 2.13

Dashboard 2.14 menambah kunci `'publik'` untuk halaman modul (tanpa login; dipakai alamat kalender Uang AdeMS 1.3)
dan memakai adems/dapur-user 2.10 ("Ingat saya" di halaman masuk, tab **Perangkat diingat** di Pengaturan & Privasi;
jalankan `php dapur pasang` untuk tabel `user_ingat`). Ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.14"`, jalankan
`composer update` dari folder inti, lalu hapus cache konfigurasi.

## Memperbarui dari 2.12

Dashboard 2.13 mengganti lonceng Pesan Error menjadi [lonceng gabungan](#notifikasi) untuk notifikasi semua modul,
menambah halaman `/notifikasi`, dan tombol Kecilkan dan X pada [pemberitahuan beranda](#pemberitahuan-beranda). Tidak
ada perubahan tabel. Ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.13"`, jalankan `composer update`
dari folder inti, lalu hapus cache konfigurasi. Kerangka pengganti yang membungkus `dashboard::kerangka` tidak perlu
diubah; yang menulis lonceng sendiri dari variabel `notifikasi` perlu menyesuaikan bentuk barunya (lihat
`templates/kerangka.phtml`).

## Memperbarui dari 2.10

Dashboard 2.11 menambahkan pendaftaran halaman dari modul lain (lihat
[Menambahkan halaman dari modul lain](#menambahkan-halaman-dari-modul-lain)), kunci menu `'urutan'`,
[kartu beranda](#kartu-beranda) yang bisa diatur tiap akun, dan pengaturan `'kerangka'` (modul boleh membungkus
kerangka dashboard dengan susunan halamannya sendiri). Peringatan "Database perlu diperbarui" di Ringkasan kini berupa
[pemberitahuan](#pemberitahuan-beranda) yang selalu tampil paling atas beranda. Tidak ada perubahan tabel. Ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.11"`, jalankan `composer update`
dari folder inti, lalu hapus cache konfigurasi.

## Memperbarui dari 2.9

Dashboard 2.10 memakai adems/dapur-user 2.7 dan adems/dapur-berkas 1.1: foto profil kini disimpan sebagai berkas di
folder **Foto Profil** milik akun (foto asli ikut disimpan), dan tab Profil di Pengaturan & Privasi mendapat pilihan
**Pilih dari foto sebelumnya**. Alamat `/foto/<kode>` kini juga menerima kode berkas (22 huruf dan angka).

Ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.10"`, jalankan `composer update` dari folder inti,
hapus cache konfigurasi, lalu jalankan sekali:

```bash
php dapur pasang
```

Langkah `1.1-foto-profil` memindah foto profil lama dari `data/upload/avatar` ke folder **Foto Profil** tiap akun.
Sesudahnya folder `data/upload/avatar` boleh dihapus.

## Memperbarui dari 2.8

Dashboard 2.9 membawa dua modul baru: [adems/dapur-asset](https://github.com/AdeMS/dapur-asset) (halaman **Aset**
untuk admin super) dan [adems/dapur-berkas](https://github.com/AdeMS/dapur-berkas) (halaman **Berkas** untuk semua
user). Ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.9"`, jalankan `composer update`
dari folder inti, hapus cache konfigurasi, lalu jalankan sekali:

```bash
php dapur pasang
```

Perintah itu membuat empat tabel aset (`asset`, `asset_versi`, `asset_website`, `asset_riwayat`) dan empat tabel berkas
(`berkas`, `berkas_bagi`, `berkas_kuota`, `berkas_riwayat`). Lalu buat folder `data/asset/` dan `data/berkas/` di inti
yang bisa ditulis web server (grup web server, izin 2770). Disarankan juga menambahkan
`AdeMS\Dapur\Asset\ConfigProvider::class` di `config/modul.local.php` inti (lihat [Aset](#aset)).

Dashboard 2.9 memakai adems/dapur-user 2.6: setiap akun mendapat kode acak, dan alamat serta form memakai kode itu
alih-alih nomor akun (mis. profil rekan `/profil?u=<kode akun>`). `php dapur pasang` di atas sekaligus membuat kode
untuk akun yang sudah ada.

Perubahan lain: popup notifikasi di layar kecil kini selebar layar di bawah navbar dan bisa digulir.

## Memperbarui dari 2.7

Dashboard 2.8 memakai adems/dapur-user 2.5, yang memasang tabelnya lewat paket baru
[adems/dapur-database](https://github.com/AdeMS/dapur-database) (ikut terpasang otomatis). Ubah `composer.local.json`
menjadi `"adems/dapur-dashboard": "^2.8"`, jalankan `composer update` dari folder inti, hapus cache konfigurasi, lalu
jalankan sekali:

```bash
php dapur pasang
```

Untuk ini inti perlu Dapur AdeMS 2.10. Perintah itu hanya membuat tabel catatan `dapur_skema`; data tidak berubah.

Halaman **Ringkasan** kini memeriksa database untuk admin super. Bila ada tabel, kolom, atau langkah data modul yang
belum dipasang, tampil peringatan **Database perlu diperbarui** beserta perintah yang perlu dijalankan
(`php dapur pasang`, atau `php dapur pasang --website=<domain>` di dashboard website). User lain tidak melihat
peringatan ini, dan pemeriksaannya hanya dijalankan untuk admin super.

## Memperbarui dari 2.6

Dashboard 2.7 memakai adems/dapur-user 2.4: di Pengaturan & Privasi > Akun Saya ada bagian **Gabungkan akun**, untuk
menyatukan akun lain milik orang yang sama (lihat
[README dapur-user](https://github.com/AdeMS/dapur-user#gabungkan-akun)). Tidak ada tabel baru. Ubah
`composer.local.json` menjadi `"adems/dapur-dashboard": "^2.7"`, lalu jalankan `composer update` dari folder inti dan
hapus cache konfigurasi.

## Memperbarui dari 2.5

Dashboard 2.6 memakai adems/dapur-user 2.3: profil dengan **foto**, nama depan/tengah/belakang, bagian **Tentang**
yang bisa dilihat rekan, dan **profil di website ini** (nama dan foto khusus website itu). Nama di daftar user membuka
profil rekan. Ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.6"`, lalu jalankan dari folder inti:

```bash
composer update
vendor/bin/dapur-user pasang
```

lalu hapus cache konfigurasi. `pasang` membuat tabel `user_profil` dan menambah kolom nama dan foto di tabel `user`.
Foto disimpan di `data/upload/avatar` folder inti, yang harus bisa ditulis web server; caranya dijelaskan di
[README dapur-user](https://github.com/AdeMS/dapur-user#memperbarui-dari-22-ke-23).

Isian Lokasi bisa menampilkan saran kota dari tabel kota milik Anda (pilihan); pengaturannya dijelaskan di
[README dapur-user](https://github.com/AdeMS/dapur-user#saran-kota-untuk-lokasi).

## Memperbarui dari 2.4

Dashboard 2.5 memakai adems/dapur-user 2.2: satu akun bisa punya beberapa email, dan website bisa mewajibkan email
domain tertentu (misalnya email kantor). Halaman Pengaturan & Privasi kini punya bagian **Email saya** dan pilihan
**email untuk website ini**, dan halaman User di dashboard utama menampilkan **semua akun** kepada admin super, dengan aktivitas terakhir di tab tersendiri; admin super juga bisa memberi, mengubah, dan mencabut akses **website** dari sana (website terdaftar di adems/dapur-multiwebsite, dengan batasan domain email website itu). Ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.5"`, lalu jalankan dari
folder inti:

```bash
composer update
vendor/bin/dapur-user pasang
```

lalu hapus cache konfigurasi. `pasang` membuat tabel `user_email` dan menambah kolom `user_akses.email_id`.
Pengaturan batasan domain dijelaskan di [README dapur-user](https://github.com/AdeMS/dapur-user#batasan-domain-email).

## Memperbarui dari 2.3

Langkah dari 2.4 di atas juga berlaku. Perubahan dari 2.3 ke 2.4:

Dashboard 2.4 memakai adems/dapur-user 2.1, yang menambah undangan, lupa kata sandi, dan ganti email lewat email.
Ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.5"`, lalu jalankan dari folder inti:

```bash
composer update
vendor/bin/dapur-user pasang
```

lalu hapus cache konfigurasi. `pasang` membuat tabel `user_token`; sebelum itu fitur email belum bisa dipakai.
Fitur email aktif setelah pengiriman email diatur; tanpa itu dashboard berjalan seperti 2.3.

Ubah nama, ganti kata sandi, aktivitas, dan riwayat masuk pindah dari Profil ke halaman baru **Pengaturan &
Privasi** (`/pengaturan`);
tautan lama `/profil?tab=...` dialihkan ke sana. Halaman dashboard tampil paling bagus dengan inti Dapur 2.9.1
(navbar dan menu samping selebar isi halaman).

## Memperbarui dari 2.2

Langkah dari 2.3 di atas juga berlaku (satu kali `composer update` dan `pasang` cukup). Perubahan dari 2.2 ke 2.3:

Dashboard 2.3 memakai adems/dapur-user 2.0, yang mengganti peran `admin` dengan admin super dan admin website. Ubah
`composer.local.json` menjadi `"adems/dapur-dashboard": "^2.5"`, lalu jalankan dari folder inti:

```bash
composer update
vendor/bin/dapur-user pasang
```

lalu hapus cache konfigurasi. `pasang` membuat tabel `user_pengaturan` dan mengubah peran lama: admin di dashboard
utama menjadi admin super, admin di website menjadi admin website. Perbarui juga inti ke Dapur AdeMS 2.9: tombol layar penuh dan lonceng
memakai placeholder `menu-alat` dari layout 2.9, dan lonceng memakai log error 2.9. Pengaturan menu `'peran' => 'admin'` tetap berlaku untuk admin super dan admin
web.

## Memperbarui dari 2.1

Ikuti langkah dari 2.2 di atas, lalu langkah di bawah.

Dari 2.1 ke 2.2, ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.2"`, lalu jalankan dari folder inti:

```bash
composer update
vendor/bin/dapur-user pasang
```

lalu hapus cache konfigurasi. `pasang` membuat tabel riwayat akun dari adems/dapur-user 1.2; sebelum itu halaman
User akan gagal.

Dashboard 2.2 membutuhkan Dapur AdeMS 2.7, karena menu dashboard pindah dari navbar ke menu samping milik layout
Dapur 2.7. Template `dashboard::menu` diganti `dashboard::kerangka`, yang membungkus setiap halaman secara otomatis. Bila template halaman dashboard ditimpa sendiri, hapus pemanggilan
`$this->partial('dashboard::menu', ...)` di dalamnya; bila tidak, template akan gagal karena `dashboard::menu`
sudah tidak ada.

## Memperbarui dari 2.0

Ikuti langkah dari 2.2 dan 2.1 di atas.

## Memperbarui dari 1.x

Login, user, dan perintahnya pindah ke paket [adems/dapur-user](https://github.com/AdeMS/dapur-user), yang
ikut terpasang otomatis.

1. Ubah `composer.local.json` menjadi `"adems/dapur-dashboard": "^2.5"`, lalu jalankan `composer update`.
2. Versi 1.x selalu memakai tabel `adems_user`, `adems_user_akses`, dan `adems_percobaan_masuk`. Untuk tetap
   memakai tabel itu, atur awalan `adems_` di `config/autoload/*.php` milik inti:

   ```php
   return ['user' => ['awalan_tabel' => 'adems_']];
   ```

3. Ganti nama satu tabel yang nama dasarnya berubah:

   ```sql
   RENAME TABLE adems_percobaan_masuk TO adems_user_percobaan_masuk;
   ```

   Tabel itu hanya berisi catatan login gagal 15 menit terakhir, jadi boleh juga dihapus.
4. Jalankan `vendor/bin/dapur-user pasang` untuk membuat tabel yang belum ada, termasuk tabel riwayat login
   `adems_user_riwayat_masuk`.
5. Hapus cache konfigurasi.

Perubahan lain yang perlu diperhatikan:

- Perintah `vendor/bin/dapur-dashboard` diganti `vendor/bin/dapur-user`, dengan perintah yang sama ditambah
  `riwayat`.
- Semua user perlu login ulang satu kali, karena kunci session berubah.
- Template halaman login pindah dari `dashboard::masuk` ke `user::masuk`, dan menu user ke `user::menu-user`.
  Template yang ditimpa sendiri perlu dipindahkan ke `'templates' => ['paths' => ['user' => [...]]]`. Kelas CSS
  `dashboard-avatar` dan `dashboard-masuk-*` menjadi `user-avatar` dan `user-masuk-*`.

## Keamanan

Login, session, token CSRF, dan pembatasan percobaan diatur oleh paket dapur-user; lihat
[README dapur-user](https://github.com/AdeMS/dapur-user#keamanan). Halaman dashboard selalu memeriksa ulang
status user dan hak aksesnya ke lingkup dashboard pada setiap request.

## Uji

```bash
composer test
```

## Lisensi

BSD-3-Clause. Lihat [LICENSE.md](LICENSE.md).
