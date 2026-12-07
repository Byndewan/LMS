# Rencana: konsep full dinamis (gamified, mode Multi/Single kategori)

Status: **F0–F5 selesai** (7 Des 2026). Gambaran tampilan: canvas desain "Linguana – Konsep Tampilan Gamified" (link ada di chat).

## Keputusan yang sudah disepakati

| # | Keputusan |
|---|---|
| 1a | Mode dipilih **admin** di Pengaturan Situs. Satu website = satu mode, bisa diganti kapan saja tanpa kehilangan data. |
| 2a | Mode menyangkut **kategori**, bukan jumlah course. **Single kategori** = hanya satu kategori yang tampil (misalnya Bahasa), isinya tetap boleh banyak course (Inggris, Jepang, …). **Multi kategori** = banyak kategori (Bahasa, Piano, …) masing-masing dengan banyak course, seperti sekarang. Di UI selalu disebut "Multi kategori" / "Single kategori". |
| 3b | Gaya belajar ala aplikasi belajar bahasa yang gamified: jalur belajar yang terbuka bertahap, XP, streak harian, target harian, leaderboard mingguan, badge. Desain, warna, maskot, dan ikon milik Linguana sendiri (tidak menyalin aset atau merek aplikasi lain). |
| 4a | Yang dirombak: **halaman publik dan dashboard siswa**. Dashboard admin dan instruktur tetap tampilan lama; hanya ditambah form yang dibutuhkan fitur baru. |

Konsep inti tetap: course → section → lecture (video/materi) → quiz, pembayaran, instruktur, admin.

## Desain teknis

### 1. Mode situs

- `site_settings`: kolom baru `course_mode` (`multi`|`single`, default `multi`) dan `single_category_id` (FK ke `categories`, wajib jika single).
- Helper `App\Support\SiteMode` (di-cache, di-reset saat setting disimpan): `isSingle()`, `category()`.
- Scope `Course::scopeVisibleOnSite()` dipakai semua controller frontend: di mode single hanya course dari kategori itu.
- Di mode single: menu Kategori disembunyikan, halaman kategori lain 404, beranda memakai versi single, form course instruktur mengunci kategori. Admin tetap melihat semua data.

### 2. Jalur belajar

- Section = **unit**, lecture = **pelajaran** (satu node di jalur).
- Kolom baru: `course_sections.sort_order`, `course_lectures.sort_order`, `course_sections.level` (opsional, label level seperti "Pemula").
- `quizzes.section_id` (nullable): quiz di akhir unit. `null` = quiz akhir course (perilaku sekarang tetap jalan).
- Aturan buka-kunci (service `App\Services\LearningPath`):
  - Pelajaran terbuka jika pelajaran sebelumnya selesai (`lecture_checklists`).
  - Quiz unit terbuka jika semua pelajaran unit selesai.
  - Unit berikutnya terbuka jika quiz unit lulus (nilai minimum default 75, bisa diatur per course).
  - Admin dan instruktur pemilik tidak terkunci. Per course bisa dimatikan ("urutan bebas").

### 3. Gamifikasi

- `xp_events` (user_id, source_type, source_id, xp, created_at), unik per (user, source_type, source_id) agar XP tidak bisa di-farm dengan mengulang.
- `users`: `xp_total`, `current_streak`, `longest_streak`, `last_activity_date`, `daily_goal_xp` (default 20).
- Streak: aktivitas pertama hari ini → jika kemarin aktif +1, jika tidak mulai dari 1. Zona waktu `Asia/Jakarta`.
- XP (di `config/gamification.php`): selesai pelajaran +10, lulus quiz unit +20 (+10 jika 100%), selesai course +50.
- `badges` (seed: streak 3/7/30 hari, unit pertama, quiz sempurna, course pertama selesai, dll.) dan `user_badges`.
- Leaderboard mingguan dari `xp_events` minggu ini: top 10 + posisi sendiri. Nama ditampilkan "Nama depan + inisial"; siswa bisa memilih tidak tampil.
- Tidak memakai "nyawa/hearts": course berbayar tidak boleh terkunci karena salah jawab.

### 4. Quiz

- Pemain quiz baru: satu soal per layar, progress bar, umpan balik langsung (benar/salah + jawaban benar), suara/animasi ringan.
- Penilaian tetap di server (perbaikan K12/K13). Endpoint baru untuk cek satu soal; nilai akhir tetap dihitung server saat submit.
- Soal esai: tidak ada benar/salah langsung, ditandai "dinilai instruktur".

### 5. Frontend

- Tailwind CSS + Alpine.js lewat Vite (sudah ada di `package.json`), Blade components: tombol, kartu, progress bar, node jalur, panel statistik.
- Layout baru terpisah dari template lama (supaya CSS Bootstrap lama tidak bentrok): `layouts/site` (publik) dan `layouts/learn` (dashboard siswa).
- Di HP: menu siswa jadi bottom navigation, panel kanan pindah ke bawah.
- Light/dark mode dibangun ulang di layout baru.

## Tahapan kerja

| Tahap | Isi | Hasil yang bisa dicek |
|---|---|---|
| F0 Fondasi | Vite + Tailwind + Alpine, token desain, Blade components, 2 layout baru. Setting mode di admin + `SiteMode` + scope course. | Admin bisa ganti mode; data course di frontend ikut terfilter. |
| F1 Halaman publik | Beranda multi & single, katalog/kategori, detail course, profil instruktur, blog, login/daftar/lupa password, cart, checkout, halaman status pembayaran. | Semua halaman publik bergaya baru, alur beli tetap jalan. |
| F2 Jalur belajar | Migration urutan + quiz unit, service `LearningPath`, dashboard jalur belajar, pemutar pelajaran (video + materi). Instruktur: atur urutan section/lecture, pilih quiz untuk unit, nilai lulus. | Siswa belajar lewat jalur, pelajaran terbuka bertahap. |
| F3 Gamifikasi | XP, streak, target harian, badge, leaderboard, notifikasi "+10 XP", halaman profil/badge. | Panel kanan hidup dengan data asli. |
| F4 Quiz baru | Pemain quiz satu-soal-per-layar dengan umpan balik langsung. | Quiz unit dan quiz akhir course memakai pemain baru. |
| F5 Rapikan | Halaman siswa lain (course saya, wishlist, riwayat pembelian, edit profil, live chat), tampilan HP, aksesibilitas, cache, hapus aset template lama yang tidak dipakai, tes. | Seluruh sisi siswa konsisten, tes lolos. |

Setiap tahap: smoke test semua route, tes end-to-end diperbarui, tidak ada perubahan perilaku di admin/instruktur selain yang disebut.

## Keputusan lanjutan (dikonfirmasi)

- Pelajaran **wajib berurutan** secara default; bisa dimatikan per course.
- Nilai lulus quiz unit: **75**.
- Leaderboard **digabung untuk semua course, per minggu**, dan **tidak boleh bisa dimanipulasi**: XP hanya dicatat server (tidak pernah dari angka yang dikirim browser), satu kali per sumber (`xp_events` unik), quiz dinilai server, pelajaran video hanya dihitung selesai setelah server mencatat tontonan yang cukup, batas XP per hari, dan admin bisa melihat/menghapus XP yang mencurigakan. Detail di F3.
- **Warna utama bisa diganti admin** (sudah jadi di F0).

## Status F0 (selesai)

- Admin › Site Setting: pilihan mode Multi/Single + kategori, warna brand dengan contoh tampilan, validasi semua field (link sosial hanya `https://` atau `#`). Kategori yang dipakai mode Single tidak bisa dihapus.
- `App\Support\SiteMode` (mode, kategori, warna; di-cache) dan scope `Course::visibleOnSite()` / `Category::visibleOnSite()` dipakai di semua halaman publik, pencarian, cart, wishlist, dan form course instruktur. Course yang sudah dibeli tetap bisa dibuka di mode apa pun; admin/instruktur pemilik tetap bisa membuka detail course di luar mode.
- `App\Support\BrandColor`: palet dari satu warna, kontras teks dijaga otomatis (terang/gelap).
- Frontend baru: `resources/css/site.css` + `tailwind.site.config.js` (token warna sebagai CSS variable, dark mode), `resources/js/site.js` (Alpine, tema terang/gelap tersimpan), font Nunito di-host sendiri, komponen `resources/views/components/ui/*` (button, icon, pill, progress, stat, logo, theme-toggle, brand-style), layout `layouts/site` dan `layouts/learn`.
- Pratinjau (hanya `APP_ENV=local`): `/dev/ui` dan `/dev/learn`.
- Migration `2026_12_07_000001_add_course_mode_and_brand_to_site_settings`.
- Catatan data: kategori sekarang berisi nama bahasa (English, Spanish, …). Untuk situs Single "Bahasa" yang berisi beberapa bahasa, buat kategori "Bahasa" lalu pindahkan course bahasa ke sana; atau pilih satu bahasa sebagai kategori Single.

## Status F1 (selesai): halaman publik

- Beranda (`HomeController`, versi Multi dan Single kategori), katalog + filter (`/course/all`, `/category/{id}/{slug}`), daftar kategori, detail course, profil instruktur, blog (daftar, kategori, detail + komentar/balasan), halaman error 403/404/419/500.
- Login, daftar, lupa password (form lama tidak punya `action`, sudah diperbaiki), reset password: `resources/views/site/auth/*`.
- Keranjang, checkout, halaman Stripe dan Midtrans: `resources/views/site/cart/*`. Total selalu dihitung server (`CartController::summary()`); kontrak form (`payment`, `stripe_order`, `midtrans_order`, `payment.status`) tidak berubah.
- Pendaftaran instruktur (2 langkah): `resources/views/site/instructor/*`. URL lama `/instructor/registration` diarahkan ke `/become/instructor`.

## Status F2 (selesai): jalur belajar

- Migration `2026_12_07_000002_add_learning_path_columns`: `sort_order` + `level` di unit, `sort_order` + `duration_seconds` di pelajaran, `courses.sequential` (default wajib berurutan) dan `courses.pass_mark` (default 75), `quizzes.section_id` (soal quiz unit; kosong = quiz akhir), `quiz_results.section_id`, dan kolom waktu belajar di `lecture_checklists` (unik per siswa + pelajaran).
- `App\Services\LearningPath`: status setiap node (selesai / berikutnya / terbuka / terkunci). Admin, instruktur pemilik, dan course "urutan bebas" tidak terkunci.
- `App\Services\LessonProgress`: waktu di pelajaran diukur server. Halaman melapor tiap 10 detik selama terlihat (dan video upload sedang diputar); tiap laporan dihitung dengan waktu nyata sejak laporan sebelumnya (maks. 15 detik; semua tab berbagi satu hitungan waktu). Tombol Selesai baru aktif setelah 80% durasi video (jika instruktur mengisi durasi), 30 detik untuk video tanpa durasi, 10 detik untuk materi teks (maks. 15 menit).
- Halaman siswa: `/dashboard` dan `/course/view/{id}` (jalur belajar), `/learn/lesson/{id}` (pemutar pelajaran + tanya instruktur). Endpoint lama `update.lecture.status` memakai aturan yang sama.
- Instruktur (tampilan lama, field baru): tombol naik/turun untuk unit dan pelajaran, judul + label level unit, durasi video, pilihan "Bagian dari" (quiz unit / quiz akhir) di form quiz, dan "Aturan jalur belajar" (urutan + nilai lulus) di Edit Course.

## Status F3 (selesai): gamifikasi

- Migration `2026_12_07_000003_create_gamification_tables`: kolom XP/streak/target di `users`, tabel `xp_events` (unik per siswa + sumber), `badges` (9 badge awal), `user_badges`.
- `config/gamification.php` + `App\Services\Gamification`: pelajaran +10, quiz unit +20, quiz akhir +20, bonus nilai 100 di percobaan pertama +10, course tamat +50; batas 300 XP per hari; hanya siswa yang dapat XP; streak dan minggu leaderboard memakai zona Asia/Jakarta (minggu mulai Senin).
- Halaman `/learn/leaderboard` (gabungan semua course, per minggu, nama depan + inisial, bisa disembunyikan) dan `/learn/goals` (target harian, badge, riwayat XP). Panel kanan semua halaman siswa memakai data asli.
- Admin › Manage All User › **Monitor XP**: XP minggu ini per siswa, tanda "Periksa" (sering mencapai batas harian atau terlalu banyak XP dalam satu jam), detail per siswa, batalkan satu XP atau semua XP minggu ini.

## Status F4 (selesai): pemain quiz

- Migration `2026_12_07_000004_create_quiz_attempts_table`.
- `/learn/course/{id}/quiz/{unit?}`: satu soal per layar, progress bar, umpan balik langsung, suara ringan (bisa dimatikan). Jawaban pertama tiap soal dikunci di server, jadi "cek jawaban" tidak bisa dipakai untuk mengumpulkan kunci lalu mengganti jawaban. Esai disimpan dan dinilai di akhir. Nilai dihitung server (`App\Support\QuizGrader`).
- Halaman quiz lama diarahkan ke pemain baru; endpoint JSON lama hanya untuk quiz akhir dan ikut kunci jalur belajar.

## Status F5 (selesai): halaman siswa lain + rapikan

- Layout siswa: Course saya (dengan progres), Wishlist, Riwayat pembelian (baru, `/user/orders`), Riwayat quiz, Profil (sekarang divalidasi: email/username unik), Ganti password (min. 8 karakter), Chat instruktur (Alpine, endpoint chat yang sama). Menu "Lainnya" juga ada di bar bawah HP.
- View lama `resources/views/frontend/*` dan aset template `public/frontend/*` (± 9 MB) dihapus karena tidak dipakai lagi (tetap bisa dikembalikan dari git).
- Tes end-to-end (rollback): 248 cek lolos, termasuk anti-manipulasi XP (waktu tonton, XP sekali per sumber, batas harian, jawaban quiz terkunci, pembatalan oleh admin).

## Setelah update (server)

1. `php artisan migrate` (3 migration baru F2–F4).
2. `npm run build` (atau restart `npm run dev`).
3. `php artisan view:clear && php artisan cache:clear`.
4. Instruktur: cek urutan unit/pelajaran, isi durasi video, dan pindahkan soal quiz ke unit yang sesuai (semua soal lama otomatis jadi quiz akhir).
