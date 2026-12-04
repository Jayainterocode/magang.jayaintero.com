# Handoff: tes, build, dan deploy PR #1 — magang.jayaintero.com

Dokumen ini untuk melanjutkan pekerjaan dari sesi cloud ke **sesi Claude Code lokal**, di komputer yang punya Herd (PHP 8.4), npm, dan kunci SSH "supermaterial".

**Cara pakai:** file ini ada di branch `claude/great-cray-nic379`, jadi akan ikut terambil saat checkout. Buka Claude Code di folder proyek lokal, lalu tempel bagian **"Prompt untuk sesi lokal"** di bawah. Sisanya adalah konteks yang dibaca Claude.

---

## Prompt untuk sesi lokal

> Lanjutkan PR https://github.com/Jayainterocode/magang.jayaintero.com/pull/1 (branch `claude/great-cray-nic379`). Baca file `HANDOFF-deploy-magang.md` untuk konteks. Kerjakan bagian "Langkah" 1 sampai 4 berurutan. Berhenti dan tanya saya sebelum merge ke `main` dan sebelum menjalankan perintah apa pun di server produksi.

---

## Konteks

| | |
|---|---|
| Repo | `Jayainterocode/magang.jayaintero.com` |
| Branch | `claude/great-cray-nic379` (11 commit di atas `main`) |
| PR | https://github.com/Jayainterocode/magang.jayaintero.com/pull/1 (draft) |
| Stack | Laravel 13, PHP 8.4, Inertia v3 + Svelte 5, Tailwind 4, Pest 5 |
| Hosting | Hostinger, Git deploy ke `public_html`, **tidak menjalankan npm**: `public/build` harus di-commit |
| SSH | `ssh -p 65002 u279435021@62.72.48.68` (kunci "supermaterial") |

### Isi PR

1. **Role Peserta magang (`intern`)**
   - Admin membuat akun peserta di menu **Pengguna**, lengkap dengan program dan tanggal selesai magang.
   - Peserta menulis artikel dari template, lalu mengirimnya untuk review. Admin atau editor menerbitkan, atau meminta revisi dengan catatan.
   - `PostPolicy` membatasi peserta ke artikel miliknya yang belum terbit. Gate `manage-content` menutup FAQ, Galeri, dan Halaman untuk peserta.
   - Dashboard punya tabel "Dokumentasi peserta magang".
   - Artikel publik menampilkan byline penulis.
   - Admin terakhir tidak bisa diturunkan perannya.
2. **SEO**
   - Meta tag, canonical, robots, Open Graph, dan JSON-LD dirender di server lewat `app/Http/Seo/SeoMeta.php` dan `resources/views/partials/seo.blade.php`.
   - `/sitemap.xml` dan `/robots.txt` dinamis. File `public/robots.txt` lama dihapus.
   - Halaman admin dikirim dengan header `X-Robots-Tag: noindex`.
3. **Program tanpa batas waktu**: form program punya pilihan "Tanpa batas waktu" atau "Ada tanggal tutup".

### Migrasi baru
- `2026_12_04_000001_add_internship_fields_to_users_table`
- `2026_12_04_000002_add_review_fields_to_posts_table`

### Yang BELUM terverifikasi (alasan handoff)
- **Suite Pest belum pernah dijalankan.** Container cloud hanya punya PHP 8.3.
- **`npm run build` belum dijalankan.** `fonts.bunny.net` diblokir di cloud, jadi `public/build` masih versi lama. Tanpa build ulang, halaman baru (Pengguna, form artikel peserta, dan lainnya) error di produksi.
- **Lighthouse / Core Web Vitals belum dicek.**

---

## Langkah

### 1. Siapkan branch
```bash
git fetch origin && git checkout claude/great-cray-nic379 && git pull
```
```bash
composer install && npm ci
```
```bash
php artisan migrate
```

### 2. Jalankan tes
```bash
php artisan test --compact
```
- Kalau ada yang gagal, perbaiki **kodenya**, bukan tesnya, kecuali tesnya yang terbukti salah. Tes baru yang paling mungkin perlu penyesuaian: `tests/Feature/Public/SeoTest.php`, karena mencocokkan string HTML persis.
- Setelah selesai, jalankan `vendor/bin/pint --dirty --format agent`.

### 3. Build aset dan cek tampilan
```bash
npm run build
```
```bash
git add public/build && git commit -m "Build assets" && git push
```
Cek manual di `https://magang-jayaintero-com.test` (Herd), lalu `php artisan db:seed` bila perlu data contoh. Akun seeder memakai password `password`:
- **admin@magang.test**: menu Pengguna, buat akun peserta, review artikel, cek tabel dokumentasi di dashboard.
- **peserta@magang.test**: tulis artikel dari template, kirim untuk review. Pastikan menu FAQ, Galeri, dan Halaman tidak muncul.
- **Halaman publik**: lihat source sebuah artikel. Harus ada `<link rel="canonical">`, `<meta name="description">`, dan `<script type="application/ld+json">`. Cek juga `/sitemap.xml` dan `/robots.txt`.
- **Form program**: pilih "Tanpa batas waktu". Halaman program harus menampilkan "Tanpa batas waktu" atau "Buka terus".

### 4. Merge dan deploy (**minta konfirmasi user dulu**)
1. Hapus file handoff ini dari branch (`git rm HANDOFF-deploy-magang.md`, commit, push) agar tidak ikut ke `main`. Setelah itu tandai PR siap review dan merge ke `main`.
2. Tunggu Git deploy Hostinger menarik `main`, atau klik deploy di hPanel.
3. SSH ke server, lalu cek path situsnya dulu:
   ```bash
   ssh -p 65002 u279435021@62.72.48.68
   ```
   ```bash
   ls ~/domains
   ```
4. Di folder situs (kemungkinan `~/domains/magang.jayaintero.com/public_html`), **backup database dulu** lewat hPanel → Database, lalu jalankan:
   ```bash
   composer install --no-dev -o && php artisan migrate --force && php artisan optimize:clear && php artisan optimize
   ```
5. Verifikasi produksi:
   - `https://magang.jayaintero.com/sitemap.xml` dan `/robots.txt` tampil, bukan 404. Server memakai LiteSpeed dengan `.htaccess`, jadi seharusnya aman.
   - Sebuah artikel memuat meta tag di "View source".
   - Login admin, lalu buka menu Pengguna.

---

## Setelah deploy (SEO operasional)
1. **Google Search Console**: tambahkan properti *Domain* `magang.jayaintero.com` dan verifikasi lewat DNS TXT di Hostinger.
2. Kirim `https://magang.jayaintero.com/sitemap.xml` di menu Sitemaps.
3. **URL Inspection**: uji satu artikel dan satu program dengan "Test live URL".
4. **Rich Results Test**: cek `BlogPosting` dan `JobPosting`. Pastikan `employmentType: INTERN` diterima.
5. **PageSpeed Insights**: target CLS < 0.1, LCP < 2.5 s.
6. Bagikan pedoman menulis ke peserta: pengalaman sendiri, judul spesifik, foto asli dengan teks alternatif, sekitar 600 kata atau lebih.

## Keputusan yang masih terbuka (tanyakan ke user)
- **Nama di byline:** artikel menampilkan **nama lengkap** peserta, padahal banyak yang siswa SMK. Cukup nama depan saja?
- **Akun setelah magang selesai:** akun peserta tetap aktif. Perlu dinonaktifkan otomatis?
- **Domain kanonis:** canonical dan sitemap mengikuti domain dari request. Pertimbangkan `URL::forceRootUrl(config('app.url'))` di produksi agar www/non-www dan http/https tidak terduplikasi.
- **Tabel dokumentasi:** tabel di dashboard memuat semua peserta yang pernah ada. Lama-lama perlu dibatasi.
- **Link media sosial:** data organisasi belum punya `sameAs`, karena isian Instagram/YouTube di Pengaturan bukan URL lengkap.

## Keputusan yang sudah diambil di sesi cloud
- Kelas SEO diletakkan di `app/Http/Seo`, bukan `app/Support`, supaya tidak menambah folder dasar baru.
- FAQ tidak diberi structured data `FAQPage`, karena Google menghentikan rich result FAQ.
- `<title>` tetap ditulis di `<svelte:head>`, karena Svelte 5 mengubahnya menjadi `document.title` sehingga tidak dobel.
- Catatan revisi dihapus saat peserta mengirim ulang artikelnya.
- Gambar di kartu artikel tetap `alt=""`, karena gambar itu dekoratif di dalam link yang `aria-hidden`.
