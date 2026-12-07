# Analisis LMS (Linguana): bug, potensi bug, migration, upgrade Laravel 12

Tanggal: 6 Desember 2026. Kondisi kode: branch `master`, commit `393737f` ditambah perubahan sesi ini (belum di-commit).

Cara membaca: **[FIXED]** sudah diperbaiki di sesi ini. Selain itu masih terbuka, diurutkan dari yang paling berbahaya.

---

## 1. Dua bug yang kamu laporkan

### 1.1 Dark/light mode tidak bisa diganti (terkunci di dark) [FIXED]

Ada dua penyebab di `public/frontend/js/main.js`:

1. Saat tombol diklik, kode mengecek `prefers-color-scheme`. Kalau Windows atau browser memakai mode gelap, kode hanya men-toggle class `light-theme`. Class itu tidak punya CSS sama sekali, dan class `dark-theme` yang dipasang dari `localStorage` tidak pernah dilepas. Hasilnya, sekali `theme=dark` tersimpan, tampilan terkunci di dark.
2. Semua logika tema baru dijalankan di event `window.load`, yaitu setelah semua gambar dan CDN selesai dimuat. Selama halaman masih loading, tombolnya tidak merespons.

Perbaikannya:
- Partial baru `resources/views/frontend/body/theme-init.blade.php` memasang tema tersimpan tepat setelah `<body>`, jadi tidak ada kedipan. Partial ini di-include di 7 layout frontend.
- Toggle sekarang cukup membalik `dark-theme`, menyimpan pilihannya, langsung aktif tanpa menunggu `load`, dan ada guard supaya tidak terpasang dua kali.
- Panel admin dan instruktur (`public/backend/assets/js/app.js`) sebelumnya bisa di-toggle, tapi pilihannya hilang setiap pindah halaman. Sekarang disimpan di `localStorage` (`panel-theme`).

### 1.2 Loading lama [FIXED sebagian besar]

Hasil pengukuran sebelum diperbaiki:

| Penyebab | Dampak |
|---|---|
| Gambar course memakai `data-src="images/img8.jpg"`, file yang tidak ada. Plugin lazy-load menukar gambar asli dengan path ini. | Gambar course **rusak** begitu kartunya terlihat, dan setiap gambar memicu request 404 yang harus diproses penuh oleh Laravel (sekitar 0,64 detik per request). Ada 14 di homepage, dan karena `php artisan serve` di Windows melayani satu request per waktu, totalnya sekitar 9 detik. |
| Preloader baru hilang setelah `window.load` (menunggu semua gambar/CDN), ditambah delay 0,5 detik dan fade 2 detik. | Minimal sekitar 2,5 detik layar spinner di setiap halaman. |
| jQuery dimuat 3 kali (3.7.1, 3.6.0, 3.4.1) di `frontend/master.blade.php`, dan CSS toastr dimuat 2 kali. | Unduhan dobel. jQuery terakhir menimpa yang sebelumnya, jadi plugin select2 yang terpasang ke instance lain hilang. |
| Query dijalankan di dalam loop Blade (N+1): rating 2 query per kartu, course per kategori, tooltip untuk **semua** course di DB (termasuk yang nonaktif) plus 1 query goal per course. | Homepage butuh 76 query untuk 8 course, dan jumlahnya naik linear seiring bertambahnya course. |
| Middleware `Role` melakukan `UPDATE users SET last_seen` di **setiap** request. | Ada write ke DB di setiap klik user yang login. |
| `AppServiceProvider` menjalankan `Schema::hasTable()` plus `SELECT smtp_settings` di setiap request. | Overhead tetap di semua request. |

Hasil setelah diperbaiki (data lokal kamu):

| Halaman | Sebelum | Sesudah |
|---|---|---|
| `/` | 76 query | 21 query (tidak bertambah walau course bertambah) |
| `/course/all` | 41 query, sekitar 650 ms | 8 query, sekitar 55 ms |
| `/course/details/...` | 39 query | 33 query |

Yang masih perlu kamu perhatikan untuk loading:
- **Jangan menilai kecepatan dari `php artisan serve` di folder OneDrive.** Server bawaan PHP di Windows melayani satu request per waktu, dan OneDrive memperlambat akses file (view, session, cache). Untuk development, pindahkan proyek ke luar OneDrive (misalnya `C:\dev\lms`) dan pakai Laragon/Herd/XAMPP Apache. Di production pakai Nginx atau Apache plus PHP-FPM.
- Foto upload tidak di-resize. Contohnya `upload/user_images/20241227150120240130_050807.jpg` berukuran 1,1 MB tapi ditampilkan sebagai avatar kecil. Upload foto sebaiknya di-resize seperti thumbnail course (Intervention Image sudah terpasang).
- Halaman `course_view` dan `user_dashboard` masih memuat 2 versi jQuery (3.6.4 dari CDN dan 3.4.1 lokal), dan setiap halaman admin memuat ulang jQuery 3.6.4 dari CDN.
- Saat deploy wajib menjalankan `npm run build` dan **tidak** mengunggah `public/hot`. Kalau file itu ikut terunggah, semua halaman mencoba memuat JS dari `http://[::1]:5173`.
- Jalankan `php artisan config:cache route:cache view:cache` di production.

---

## 2. Bug lain yang ditemukan (aktual)

### 2.1 KRITIS: keamanan dan uang [FIXED, lihat 2.1a]

| # | Masalah | Lokasi | Dampak |
|---|---|---|---|
| K1 | **Upload foto profil tanpa validasi** dan disimpan di `public/` dengan nama asli file. | `UserController.php:37-43`, `AdminController.php:91-97`, `InstructorController.php:58-64` | User biasa bisa mengunggah `shell.php` lalu menjalankannya di `/upload/user_images/<tanggal>shell.php`. **Server bisa diambil alih (Remote Code Execution).** |
| K2 | **Hapus file sembarang:** `unlink($request->old_img)` dan `unlink($request->old_vid)` memakai path yang dikirim dari form. | `CourseController.php:178-180, 205-207` | Instruktur bisa menghapus file apa pun, termasuk `../.env`. |
| K3 | **Pembayaran Midtrans dipercaya dari browser.** `/midtrans_order` menandai payment `confirm` berdasarkan `result` yang dikirim client, tanpa verifikasi ke Midtrans dan tanpa login. | `CartController.php:443-498`, `web.php:361` | Siapa pun bisa mengirim `transaction_status=settlement` dan mendapat course gratis. Konfirmasi harus lewat webhook Midtrans (cek `signature_key`) atau `\Midtrans\Transaction::status()`. |
| K4 | **Secret key ditulis langsung di kode** (Stripe `sk_test_…`, Midtrans `SB-Mid-server-…`) dan ikut ter-commit ke git (`github.com/AzliaAfifah/lms`). | `CartController.php:342, 391` | Key harus dianggap bocor: **rotate di dashboard Stripe/Midtrans**, lalu pindahkan ke `.env` lewat `config/services.php`. `config/midtrans.php` sudah ada tapi tidak dipakai. |
| K5 | **Harga, course, dan instructor diambil dari form.** `$request->price[$key]`, `course_id[]`, `instructor_id[]`; nama course dan instruktur di cart juga dari request. | `CartController.php:292-313, 33-79` | Pembeli bisa mengubah harga di HTML. Harga harus selalu diambil ulang dari tabel `courses`. |
| K6 | **Course bisa ditonton tanpa membeli.** `/course/view/{id}` hanya mengecek login, tidak mengecek pembelian. | `OrderController.php:289-303` | Semua materi berbayar terbuka untuk user mana pun yang sudah login. Video juga tersimpan di `public/upload/lecture_videos/` dan bisa diunduh langsung lewat URL. |
| K7 | **IDOR instruktur:** edit, update, dan hapus course, section, lecture, quiz, kupon, dan sosial media tidak mengecek kepemilikan. Detail dan invoice order juga bisa dibuka untuk `payment_id` siapa saja. | `CourseController` (hampir semua method), `CouponController::Instructor*`, `InstructorController::InstructorSocialMedia*`, `OrderController::InstructorOrder*`, `QuestionController::QuestionDetails` | Instruktur A bisa mengubah atau menghapus course instruktur B dan melihat nama, email, telepon, dan alamat pembeli lain. |
| K8 | **XSS tersimpan.** Komentar dan balasan blog dirender mentah `{!! nl2br($comment->comment) !!}`; deskripsi course juga mentah. Nama course disisipkan ke `onclick="addToCart(…,'{{ $course->course_name }}',…)"`. Browser men-decode `&#039;` sebelum JS dijalankan, jadi tanda kutip bisa lolos. Template JS wishlist dan cart memasukkan `${course_name}` ke `innerHTML`. | `blog_details.blade.php:101,122`, `course_details.blade.php:135`, `course_view.blade.php:612`, 4 view dengan `addToCart({{` , `frontend/body/script.blade.php` | Pengunjung atau instruktur bisa menjalankan JS di browser admin, misalnya untuk mencuri sesi. |
| K9 | **Route yang seharusnya butuh login tidak dilindungi `auth`:** `/send-message`, `/user-all`, `/user-message/{id}`, `/instructor/live/chat`, `/mark-notification-as-read`, `/store/review`, `/store/testimonial`, `/store/comment`, `/payment`, `/stripe_order`, `/midtrans_order`, `/quiz/*`. | `web.php:329-384` | Error 500 (misalnya `Auth::user()->id` bernilai null), atau insert dengan `user_id` NULL yang gagal karena kolomnya `NOT NULL`. `/user-message/{id}` juga mengembalikan data lengkap user mana pun. |
| K10 | **Aksi hapus/ubah memakai GET** (`/delete/...`, `/pending-confirm/{id}`, `/wishlist-remove`, `/logout`). | `web.php` | Rentan CSRF: cukup `<img src="/delete/category/1">` di halaman lain yang dibuka admin, datanya langsung terhapus. |
| K11 | **Hak akses admin (Spatie) hampir tidak dipakai.** Hanya `all.category` yang memakai `permission:`. Semua route admin lain terbuka untuk semua user `role=admin`. `User::roleHasPermission()` juga sudah `return` di iterasi pertama. | `web.php:68-236`, `User.php` | Pembagian role admin tidak berfungsi. |
| K12 | **Kunci jawaban quiz terbuka tanpa login:** `GET /api/questions` mengembalikan semua quiz dari semua course lengkap dengan `correct_answer`. `QuizCourse` mengabaikan ID course dan menampilkan semua quiz plus `Course::first()`. | `api.php`, `IndexController.php:236-242, 264-275` | Jawaban bisa dicontek dan quiz tidak terpisah per course. |
| K13 | **Hasil quiz tersimpan tertukar:** `correct_answers = score`, `wrong_answers = correct`, `score = wrong`. Skor juga dikirim dari client. | `web.php:396-404` | Riwayat quiz semua user salah. |
| K14 | **Instruktur yang belum disetujui (status 0) tetap bisa login**, membuat course, dan course-nya langsung aktif (`status = 1`). Menonaktifkan user di admin juga tidak memblokir login. | `LoginRequest`, middleware `Role`, `CourseController.php:81` | Alur persetujuan admin bisa dilewati. |


### 2.1a Status perbaikan K1–K14

Semua sudah diperbaiki. Bukti: 50 skenario serangan/alur end-to-end lolos (lewat HTTP kernel, dalam transaksi yang di-rollback), smoke test 444 request (semua GET route × 4 peran) tanpa error, dan `php artisan test` 20 lolos.

| # | Perbaikan | File utama |
|---|---|---|
| K1 | Semua upload divalidasi (`image`, `mimes`, `max`), nama file acak dari Laravel (`hashName`), ekstensi dari isi file (bukan nama asli). CV instruktur divalidasi. `public/upload/.htaccess` dan `public/quizzes_audio/.htaccess` melarang eksekusi PHP. | `app/Support/Uploads.php`, Admin/User/Instructor/Category/Blog/Setting/CourseController |
| K2 | File lama diambil dari database, bukan dari form. `Uploads::delete()` hanya mau menghapus di dalam `public/upload`, `storage/app/private`, `public/quizzes_audio`. | `Uploads.php`, `CourseController`, `CategoryController`, `BlogController` |
| K3 | Midtrans: payment + order dibuat `pending` sebelum Snap. Status hanya berubah lewat `\Midtrans\Transaction::status()` (callback/polling, hanya invoice milik user) atau webhook `POST /midtrans/notification` dengan cek `signature_key` dan nominal. Status `confirm` tidak bisa diturunkan. | `CartController`, `midtrans.blade.php`, `VerifyCsrfToken` |
| K4 | Key dipindah ke `.env` (`STRIPE_KEY`, `STRIPE_SECRET`, `MIDTRANS_*`) lewat `config/services.php` dan `config/midtrans.php`. `.env.example` dikosongkan. **Key lama tetap ada di riwayat git: wajib di-rotate.** | `config/*.php`, `stripe.blade.php`, `midtrans.blade.php` |
| K5 | Nama, harga, dan instruktur selalu dari tabel `courses` (cart disinkron ulang saat checkout). Harga = `discount_price` jika ada. Kupon dihitung ulang dari DB (0–100%, kupon instruktur hanya memotong course-nya). Course yang sudah dibeli ditolak. Payment + order dalam `DB::transaction`. | `CartController` |
| K6 | `/course/view/{id}` dan quiz memakai `CourseAccess::canView` (pembeli dengan payment `confirm`, instruktur pemilik, admin). Video lecture baru disimpan di `storage/app/private` dan diputar lewat `GET /lecture/video/{id}` yang dicek aksesnya. | `CourseAccess.php`, `LectureVideoController`, `OrderController::CourseView` |
| K7 | Semua method instruktur memakai `where('instructor_id', auth()->id())->findOrFail()` (course, section, lecture, quiz, kupon, sosial media, pertanyaan, order/invoice). Chat hanya mengirim `id, name, photo, role`. Review hanya untuk pembeli; instructor_id dari course. | `CourseController`, `CouponController`, `InstructorController`, `QuestionController`, `OrderController`, `ChatController`, `ReviewController` |
| K8 | Komentar/balasan di-escape. Deskripsi course/blog lewat `Html::clean()` (symfony/html-sanitizer). `onclick` memakai `@js()`. Template JS memakai `escapeHtml()`. Textarea editor memakai `{{ }}`. | `app/Support/Html.php`, view terkait, `frontend/body/script.blade.php` |
| K9 | Chat, notifikasi, review, testimonial, komentar, pembayaran, quiz ada di grup `auth`. Live chat instruktur di grup `roles:instructor`. | `routes/web.php` |
| K10 | Semua hapus/konfirmasi jadi `POST` + CSRF. `code.js` mengirim form POST setelah konfirmasi SweetAlert. Hapus wishlist/cart via AJAX POST. | `routes/web.php`, `public/backend/assets/js/code.js` |
| K11 | Route admin dikelompokkan dengan `permission:*.menu` yang sama dengan sidebar. `Gate::before` meloloskan `Super Admin`. `User::roleHasPermission` diperbaiki. `PermissionSeeder` untuk instalasi baru. | `routes/web.php`, `AuthServiceProvider`, `database/seeders/PermissionSeeder.php` |
| K12 | `/api/questions` dihapus. Soal diambil dari `GET /quiz/course/{id}/questions` (per course, cek akses, tanpa `correct_answer`). | `QuizController`, `quiz/index.blade.php` |
| K13 | Penilaian di server (aturan kemiripan essay sama dengan versi lama). Kolom disimpan benar. Migration `2026_12_06_000001_fix_swapped_quiz_result_columns` memutar balik data lama (sudah dijalankan di `lmsaz`). | `QuizController`, `quiz_attempt.blade.php`, migration |
| K14 | Login ditolak jika `status != 1` (pesan khusus untuk instruktur yang menunggu persetujuan). Middleware `Role` mengeluarkan user yang dinonaktifkan. Course baru berstatus 0 sampai disetujui admin. Reject hanya untuk instruktur pending; toggle status tidak berlaku untuk admin. | `LoginRequest`, `Role`, `AdminController`, `CourseController` |

**Yang harus kamu lakukan sendiri:**

1. Rotate key Stripe dan Midtrans di dashboard masing-masing, lalu isi `.env`.
2. Isi *Payment Notification URL* di dashboard Midtrans: `{APP_URL}/midtrans/notification`.
3. `php artisan lms:secure-lecture-videos --dry-run`, lalu tanpa `--dry-run`, untuk memindahkan video lama ke storage privat (di `lmsaz` ada 1 file).
4. Instalasi baru: `php artisan migrate --seed` (sekarang ikut membuat permission dan role Super Admin).

**Perubahan perilaku yang perlu diketahui:**

- Harga yang ditagih sekarang `discount_price` (harga yang tampil ke pembeli). Sebelumnya cart menagih `selling_price`.
- Course baru dari instruktur menunggu persetujuan admin.
- Instruktur yang belum disetujui dan user yang dinonaktifkan tidak bisa login.
- Admin dengan role selain Super Admin hanya bisa membuka menu sesuai permission-nya (sebelumnya semua).
- Hanya pembeli yang bisa memberi review.
- Kupon admin hanya bisa dipakai di form kupon cart; kupon instruktur hanya memotong harga course-nya.

### 2.2 TINGGI: fitur salah atau crash [FIXED, lihat 2.2a]

| # | Masalah | Lokasi |
|---|---|---|
| T1 | Stripe: payment tetap `pending` padahal kartu sudah ditagih; `course_title` diambil dari `$cart->options->name` yang tidak ada (jadi null); `metadata.order_id` di-hardcode `3434`; kartu ditagih sebelum order disimpan, tanpa transaksi DB. | `CartController.php:383-441` |
| T2 | Midtrans: `$orderId = Payment::first()` mengirim invoice payment **pertama** di DB ke view; `'first_name' => $data = $request->name` menimpa `$data`; `'EOS' . $result['transaction_id'] ?? null` salah precedence; order tetap dibuat walau statusnya `failed`, dan dobel kalau callback terpanggil dua kali; kurs di-hardcode `* 16850`. | `CartController.php:341-379, 443-498` |
| T3 | Cash payment: baris `payments` disimpan **sebelum** cek "sudah terdaftar", sehingga muncul payment yatim dan order setengah jadi. Kupon di session tidak dihapus. Email dikirim sinkron; kalau SMTP error, request crash setelah data tersimpan. | `CartController.php:271-340` |
| T4 | Notifikasi order dikirim ke **semua** instruktur, bukan hanya pemilik course. Nama pembeli ikut bocor. | `CartController.php:253, 333` |
| T5 | `find()` dipakai tanpa pengecekan di hampir semua controller, jadi ID yang tidak ada menghasilkan **500**, bukan 404. Contoh dari smoke test: `/category/{id}`, `/instructor/details/{id}`, `/blog/details/{slug}`, `/edit/*/{id}`, `/admin/order/details/{id}`. | Semua controller |
| T6 | `CourseDetails` dan `InstructorDetails`: `$student` dan `$review` memakai `where('user_id', $id)`, padahal `$id` adalah ID course/instruktur, jadi datanya salah. Course yang belum aktif tetap bisa dibuka. | `IndexController.php:165-166, 225-226` |
| T7 | Kupon: `CouponApply` menerima kupon khusus instruktur untuk **seluruh** cart. `coupon_discount` tidak divalidasi (lebih dari 100 membuat total negatif). `AdminStoreCouponAnnouncement` insert tanpa `coupon_name` sehingga SQL error. | `CartController.php:149-168`, `CouponController.php` |
| T8 | Hapus course atau kategori: `unlink()` crash kalau file tidak ada. Section, lecture, dan order tertinggal (yatim). Course yang kategorinya dihapus membuat halaman crash. | `CourseController.php:249-269`, `CategoryController::DeleteCategory`, `BlogController::DeleteBlogPost` |
| T9 | `StoreCourse`: hampir tanpa validasi; `count($request->course_goals)` saat null memicu TypeError di PHP 8. `StoreRolesPermission` insert duplikat dan tidak me-reset cache Spatie. `AdminRolesUpdate` dengan permission kosong menyebabkan error. | `CourseController.php:46-102`, `RoleController.php` |
| T10 | Quiz: `options` di-`json_encode` padahal model sudah `cast array`, jadi tersimpan sebagai string JSON di dalam JSON. Audio lama tidak pernah terhapus karena path-nya URL lengkap. | `CourseController.php:479, 511-531` |
| T11 | [FIXED] Route `GET /subcategory/ajax/{id}` mengarah ke method yang sudah di-comment, jadi selalu 500. `CourseController::GetSubCategory` dipulihkan. | `web.php:262` |
| T12 | `course_view`: `$allquestion = Question::latest()->get()` memuat **semua** pertanyaan dari semua course; `$instructor` diisi user yang sedang login, bukan instruktur course. | `OrderController.php:298-300` |
| T13 | `StoreComment` dan `/store/review` tanpa login menyebabkan SQL error (`user_id NOT NULL`). `InstructorRegister` tidak memvalidasi password maupun format email. | `BlogController.php:213`, `ReviewController.php:88`, `AdminController.php:209` |
| T14 | Slug dibuat dengan `strtolower(str_replace(' ','-',…))`, sehingga karakter `:` dan `?` ikut masuk dan slug bisa kembar. Sebaiknya pakai `Str::slug()` dan pastikan unik. | Course, category, dan blog controller |
| T15 | **[FIXED]** Instalasi baru (`migrate` + `db:seed`) membuat semua halaman frontend error 500 karena baris `site_settings` id=1 belum ada. Halaman Site/SMTP Setting di admin juga crash. | Ditambah `SettingsTableSeeder`, dan header/footer dibuat null-safe. |
| T16 | **[FIXED]** Halaman "All Courses" menampilkan course **nonaktif**. Jumlah course per kategori di homepage ikut menghitung course nonaktif. Tab kategori menampilkan rating palsu "4.4 (20,230)". Link judul di tooltip selalu mengarah ke course yang sama. Diskon error division by zero kalau harga 0 (di 7 view). | View homepage dan course |
| T17 | **[FIXED]** `AppServiceProvider` menimpa seluruh `config('mail')` dengan format lama Laravel 5. | `AppServiceProvider.php` |
| T18 | **[FIXED]** `phpunit.xml` tidak mengarahkan test ke DB terpisah, sehingga `php artisan test` (yang memakai `RefreshDatabase`) akan **menghapus database `lmsaz`**. Sekarang test memakai `lmsaz_testing`. | `phpunit.xml` |


### 2.2a Status perbaikan T1–T18

Semua sudah diperbaiki. Bukti: 71 skenario end-to-end (50 untuk K, 21 untuk T) lolos dua kali berturut-turut, smoke test 444 request tanpa error, `php artisan test` 20 lolos.

| # | Perbaikan |
|---|---|
| T1–T4 | Selesai bersama K3–K5 (`CartController` ditulis ulang): Stripe `confirm` setelah charge berhasil, invoice yang benar ke Midtrans, kurs dari `MIDTRANS_USD_RATE`, payment + order dalam satu transaksi, email gagal tidak membatalkan order, notifikasi hanya ke instruktur pemilik course. |
| T5 | `find()` / `first()` untuk ID dari URL/form diganti `findOrFail()` / `firstOrFail()` di semua controller: ID yang tidak ada sekarang 404. |
| T6 | Statistik instruktur di halaman course/profil instruktur: jumlah siswa (pembeli terkonfirmasi, unik) dan review dari `instructor_id`. Course nonaktif hanya bisa dibuka pemilik/admin. Profil instruktur hanya untuk instruktur aktif, dan daftar course-nya hanya course miliknya (dulu menampilkan semua course). "Sudah terdaftar" memakai pembelian terkonfirmasi. |
| T7 | Kupon instruktur tidak bisa dipakai untuk seluruh cart; diskon divalidasi 1–100 (selesai di K). Form "Coupon Announcement" sekarang memilih kupon yang masih berlaku lalu mengisi judul + pengumumannya (dulu insert baris kosong yang SQL error). |
| T8 | Hapus course: ditolak jika sudah pernah dibeli; jika belum, section, lecture (dan videonya), quiz (dan audionya), goal, wishlist, kupon, dan pertanyaan ikut dihapus dalam satu transaksi. Kategori, subkategori, dan kategori blog yang masih dipakai tidak bisa dihapus. Data yatim lama (5 section, 5 lecture, 18 goal) dibersihkan lewat migration `2026_12_06_000004`. |
| T9 | `StoreCourse` divalidasi (selesai di K). `RoleController`: semua input divalidasi, permission role tidak dobel (`givePermissionTo`), centang kosong = hapus semua permission, cache Spatie di-reset setiap perubahan, role Super Admin tidak bisa dihapus/diganti nama. "Delete" di halaman Role Permission sekarang mengosongkan permission role (dulu menghapus role-nya). CRUD admin divalidasi; tidak bisa menghapus akun sendiri atau Super Admin terakhir. |
| T10 | Opsi quiz disimpan sebagai array JSON biasa; jawaban pilihan ganda wajib salah satu opsi; opsi kosong dibuang. Audio disimpan sebagai path relatif dan dihapus saat soal diganti/dihapus. Data lama dinormalkan lewat migration `2026_12_06_000002`. |
| T12 | Selesai bersama K6. |
| T13 | Komentar, balasan, review, dan testimonial wajib login (route `auth`) dan divalidasi; balasan hanya untuk komentar yang sudah disetujui. Registrasi instruktur divalidasi (selesai di K1). |
| T14 | Helper `App\Support\Slug::unique()` (`Str::slug` + akhiran `-2`, `-3` jika sudah dipakai) di course, kategori, subkategori, kategori blog, dan post. 12 slug lama yang berisi `:` `&` `?` `!` dinormalkan lewat migration `2026_12_06_000003`. |

Tambahan: form backend yang punya validasi baru sekarang menampilkan pesan error (`resources/views/partials/form-errors.blade.php`).

---

## 3. Potensi bug (belum meledak, tapi akan) [FIXED, lihat 3a]

- **Mass assignment:** semua model memakai `$guarded = []`, termasuk `User` (kolom `role`). Saat ini aman karena controller mengisi field satu per satu. Tapi begitu ada yang menulis `User::create($request->all())`, siapa pun bisa mendaftar sebagai admin. Gunakan `$fillable`, dan pastikan `role` serta `status` tidak termasuk di dalamnya.
- **Tidak ada validasi input** di sebagian besar form (tanpa FormRequest). Data kosong atau salah tipe langsung masuk DB atau menyebabkan error 500.
- **Tidak ada DB transaction** di alur pembayaran dan order, sehingga error di tengah proses meninggalkan data setengah jadi.
- **Race condition:** dua klik "bayar" bisa membuat dua payment, karena tidak ada unique index pada `orders(user_id, course_id)`.
- **Cart di session,** tidak terikat ke user. Harga dikunci saat course ditambahkan, dan cart tidak mengecek course yang sudah dibeli (kecuali di jalur cash).
- **Mata uang campur aduk:** ditampilkan `$`, Stripe memakai USD, Midtrans IDR dengan kurs hardcode 16850, dan laporan menjumlah semuanya jadi satu.
- **Tanggal disimpan sebagai string** (`order_date 'd F Y'`, `coupon_validity`, `users.last_seen` bertipe varchar). Filter laporan dan perbandingan tanggal jadi rapuh.
- **Kolom relasi tanpa foreign key** (`courses.category_id`, `orders.*`, `coupons.course_id` bertipe `int`, bukan `bigint unsigned`). Tidak ada integritas data dan tidak ada index untuk join.
- **Password SMTP** disimpan dalam bentuk plain text di tabel `smtp_settings`.
- **Email dikirim sinkron** (`QUEUE_CONNECTION=sync`). Sebaiknya pakai queue supaya request pembayaran tidak menunggu SMTP.
- **File berbayar di `public/`:** video lecture dan CV instruktur bisa diakses publik. Pindahkan ke `storage/app/private` dan sajikan lewat route yang mengecek pembelian.
- **CDN `toastr/latest`** tidak di-pin versinya, jadi bisa berubah sendiri.
- File sampah: `code.txt`, `resources/views/index.html`, `resources/views/frontend/blog/Untitled-1.html`, model kosong `Admin` dan `Instructor`.
- `.env`: `APP_DEBUG=true` dan `APP_ENV=local`. Di production wajib `APP_DEBUG=false`, karena kalau tidak, pesan error menampilkan isi `.env`.

### 3a. Status perbaikan bagian 3

Semua sudah diperbaiki. Bukti: 100 skenario end-to-end (50 K, 21 T, 29 bagian 3) lolos dua kali berturut-turut, smoke test 448 request tanpa error, `php artisan test` 20 lolos. Migration skema diuji dulu di salinan DB (migrate → rollback → migrate → `migrate:fresh --seed`) sebelum dijalankan di `lmsaz`.

| Potensi bug | Perbaikan |
|---|---|
| Mass assignment | `User::$fillable` hanya `name, username, email, password, photo, phone, address`. `role` dan `status` diisi eksplisit dengan `forceFill()` (registrasi dan approve instruktur). Diuji: registrasi instruktur dengan `role=admin&status=1` tetap jadi instruktur nonaktif. |
| Validasi input | Semua handler yang tersisa sekarang divalidasi: toggle status (course, komentar, balasan, review, testimonial: `is_checked` harus 0/1), kategori blog, subkategori, course goal, status lecture, laporan, SMTP. Form terkait menampilkan pesan error. |
| DB transaction | Payment + order dibuat dalam satu transaksi (sejak K3), dan sekarang mengunci baris user (`lockForUpdate`) selama proses. |
| Race condition / klik ganda | Checkout ditolak jika ada payment pending untuk course yang sama dalam 30 detik terakhir, atau order tunai (Direct Payment) yang masih pending. Payment Midtrans pending yang lama dibatalkan dan diganti yang baru. Tombol bayar dinonaktifkan setelah diklik. Index `orders(user_id, course_id)`. |
| Cart di session | Harga, nama, dan instruktur diambil ulang dari DB saat checkout (sejak K3); course yang sudah dibeli ditolak. Cart tetap di session (cukup untuk saat ini; bisa dipindah ke DB saat perombakan full dinamis). |
| Mata uang | Kolom `payments.currency` (Midtrans = IDR, lainnya USD); harga di `orders` selalu USD. Order Midtrans lama yang tersimpan dalam IDR dikonversi balik ke USD. Helper `App\Support\Money` dan `Payment::formattedTotal()` dipakai di semua halaman order, invoice PDF, email, dan laporan. Laporan menampilkan total per mata uang plus total setara USD. |
| Tanggal sebagai string | `users.last_seen` → `timestamp`, `coupons.coupon_validity` → `date`. Laporan memfilter `payments.created_at` (ber-index), tidak lagi kolom teks `order_date/order_month/order_year`. Daftar tahun di form laporan dinamis. |
| Foreign key | 25 kolom relasi diubah ke `BIGINT UNSIGNED` dan diberi foreign key: `restrict` untuk data uang/riwayat (course yang sudah dibeli tidak bisa dihapus dari DB sekalipun), `cascade` untuk data turunan. Wishlist unik per user + course. Data yatim dibersihkan dulu (termasuk 3 profil instruktur milik akun yang sudah dihapus, beserta CV-nya). Migration `2026_12_06_000005_harden_schema`. |
| Password SMTP | Disimpan terenkripsi (`APP_KEY`) lewat accessor `SmtpSetting::password()`, disembunyikan dari `toArray()`. Form tidak lagi menampilkan password; dikosongkan = password lama tetap dipakai. Password lama di DB sudah dienkripsi oleh migration. Catatan: jika `APP_KEY` diganti, password SMTP harus diisi ulang. |
| Email sinkron | `ApprovedMail`, `RejectedMail`, `Orderconfirm` memakai `ShouldQueue`; tabel `jobs` sudah dibuat. Di production set `QUEUE_CONNECTION=database` dan jalankan worker (lihat checklist). Dengan `sync` (lokal) email tetap terkirim langsung. |
| File privat di `public/` | CV sekarang disimpan di `storage/app/private/cv` dan hanya bisa dibuka admin lewat route `admin.instructor.cv` (video lecture sudah sejak K). Command `php artisan lms:secure-private-files` memindahkan file lama dari `public/` (video lecture, CV yang dirujuk DB, dan CV/video yatim yang tidak dirujuk siapa pun → `private/*/unreferenced`). |
| CDN tidak di-pin | toastr `2.1.4`, axios `1.7.9`, Tailwind `3.4.16`. jQuery yang dimuat dua kali (di layout admin/instruktur dan lagi di 49 halaman; juga di halaman course dan reset password) sekarang dimuat sekali sebelum konten halaman, jadi plugin (DataTables, validate, select) tidak hilang karena jQuery tertimpa. |
| File sampah | `code.txt`, `resources/views/index.html`, `resources/views/frontend/blog/Untitled-1.html`, `app/Models/Admin.php`, `app/Models/Instructor.php` dihapus. Method mati `IndexController::SubCategoryCourse` (query ke kolom `courses.subcategory_id` yang tidak ada) dihapus. |
| `APP_DEBUG` di production | `AppServiceProvider` mematikan debug secara paksa dan menulis log `critical` jika `APP_ENV=production` tapi `APP_DEBUG=true`. Lihat checklist di bawah. |

Ditemukan dan diperbaiki saat mengerjakan bagian ini: `EditSubCategory` ikut tergabung dengan kode hapus (membuka halaman edit subkategori malah menghapusnya) dan `UpdateSubCategory` hilang. Keduanya dikembalikan, divalidasi, dan diuji.

### Checklist deploy (production)

1. `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `LOG_LEVEL=warning`, `APP_URL=https://domain-kamu`, `APP_KEY` baru (`php artisan key:generate` hanya saat pertama kali; mengganti key membuat password SMTP dan session lama tidak terbaca).
2. Key Midtrans dan Stripe baru (yang lama ada di riwayat git), `MIDTRANS_IS_PRODUCTION=true` jika live, URL notifikasi Midtrans → `https://domain-kamu/midtrans/notification`.
3. `QUEUE_CONNECTION=database`, lalu jalankan worker yang hidup terus (Supervisor/systemd): `php artisan queue:work --tries=3`.
4. `composer install --no-dev --optimize-autoloader`, `npm ci && npm run build`, `php artisan migrate --force`.
5. Sekali saja per server: `php artisan lms:secure-private-files --dry-run`, cek daftarnya, lalu jalankan tanpa `--dry-run`.
6. `php artisan config:cache`, `route:cache`, `view:cache`, `event:cache`, `permission:cache-reset`.
7. Web server mengarah ke folder `public/`; `storage/` dan `bootstrap/cache/` bisa ditulis oleh web server; HTTPS aktif.

---

## 4. Perbaikan file migration [FIXED]

Acuan: `lms.sql` (27 Mei 2025). `lms (8).sql` adalah versi lebih lama (30 April 2025); selisihnya hanya `coupons.coupon_title` dan `coupon_announcement`, yang memang sudah ada di migration.

Metode: semua migration dijalankan ke DB kosong, `lms.sql` di-import ke DB kosong lain, lalu `information_schema` keduanya dibandingkan (kolom, tipe, nullable, default, index, foreign key). DB lokal `lmsaz` ternyata hasil import SQL (tabel `migrations` ikut dari dump). Karena itu yang diperbaiki adalah migration `create_*` aslinya, bukan migration `alter` baru: migration baru akan gagal di DB yang sudah di-import karena kolomnya sudah ada.

| Tabel | Perbaikan |
|---|---|
| `users` | tambah `last_seen` varchar nullable |
| `courses` | `prerequisites` diganti `prerequisite` (nama yang dipakai kode dan view) |
| `coupons` | tambah `instructor_id` dan `course_id` (int nullable) |
| `permissions` | tambah `group_name` nullable |
| `quiz_results` | `correct_answers` dan `wrong_answers` jadi decimal(11,5); hapus `correctids` dan `wrongids`; tambah `correct_answer_data` dan `wrong_answer_data` (json) |
| `lecture_checklists` | `course_lecture_id` diganti `lecture_id` (FK ke `course_lectures`, cascade) |

Hasil verifikasi: `migrate:fresh` sekarang menghasilkan skema yang **identik** dengan `lms.sql` (0 perbedaan kolom, index, dan FK). `migrate:fresh --seed` di DB kosong juga sudah dicoba, dan semua halaman publik tampil normal.

Untuk DB yang sudah ada (hasil import `lms.sql`), tidak perlu menjalankan apa pun.

---

## 5. Upgrade ke Laravel 12 [FIXED]

- `laravel/framework` 10.48 naik ke **12.75**, PHP minimal 8.2 (lokal 8.4), Carbon 2 ke 3, Sanctum 3 ke 4, PHPUnit 10 ke 11, Collision 7 ke 8, spatie/laravel-permission ke 6.25, shoppingcart ke 4.2.5 (versi yang mendukung Laravel 12).
- Dihapus: `php-flasher` (tidak dipakai di kode mana pun, beserta `config/flasher*.php`) dan `laravel/breeze` (hanya scaffolding saat instalasi).
- Struktur aplikasi gaya Laravel 10 (`app/Http/Kernel.php`, `RouteServiceProvider`, dan seterusnya) **sengaja dipertahankan**. Laravel 11/12 mendukungnya penuh, dan panduan resmi tidak menyarankan migrasi struktur saat upgrade. Migrasi ke struktur baru (`bootstrap/app.php` dengan `withRouting`/`withMiddleware`) bisa dilakukan saat perombakan konsep di poin 5.
- Verifikasi:
  - `php artisan route:list`: 225 route termuat.
  - `view:cache`: semua Blade terkompilasi.
  - Smoke test 440 request (semua GET route × guest, user, instructor, admin, dalam transaksi yang di-rollback): tidak ada error baru akibat upgrade. Yang tersisa hanya bug lama T11, K9 (`/instructor/live/chat` tanpa login), dan 2 artefak data uji.
  - `php artisan test`: 20 lolos, 5 dilewati. `ProfileTest` bawaan Breeze di-skip karena route `/profile` memang tidak dipakai aplikasi ini; test logout disesuaikan ke `GET /logout`.
- Backup `composer.json` dan `composer.lock` versi Laravel 10 ada di git (`git show HEAD:composer.json`).

---

## 6. Urutan kerja yang disarankan sebelum poin 5 (konsep full dinamis)

1. [SELESAI] **Keamanan kritis K1–K14.** Paling mendesak: K1 (RCE upload), K2 (hapus file), K3/K5 (pembayaran), K4 (rotate key), K6/K7 (akses course dan IDOR). Pola perbaikannya sama di semua tempat: Policy atau `where('instructor_id', auth()->id())->findOrFail()`, FormRequest untuk validasi, harga dari DB, dan webhook Midtrans.
2. [SELESAI] Rapikan route: grup `auth` untuk semua aksi user, ubah aksi hapus/ubah jadi POST/DELETE, dan pasang `permission:` Spatie di route admin.
3. [SELESAI] Bug fitur T1–T18.
4. [SELESAI] Potensi bug bagian 3 (lihat 3a dan checklist deploy).
5. Baru setelah itu perombakan ke konsep full dinamis. Karena akan ada perombakan tampilan, perbaikan visual kecil di view lama sebaiknya tidak dikerjakan terlalu dalam.
