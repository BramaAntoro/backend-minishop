# Functional Requirements — MiniShop Backend (Laravel REST API)

Dokumen ini digunakan sebagai daftar periksa (*checklist*) implementasi REST API pada backend Laravel. Ubah tanda `[ ]` menjadi `[x]` setelah fitur, validasi, dan pengujiannya selesai dikerjakan.

---

## 0. Database, Model & Seed Data (Fondasi)
- [x] Tabel `users` memiliki kolom `role` (`admin` / `customer`, default `customer`).
- [x] Tabel `categories` (`id`, `name`, `slug` unique, `timestamps`).
- [x] Tabel `products` (`id`, `category_id` FK `restrictOnDelete`, `name`, `slug` unique, `description`, `price`, `image_url`, `stock`, `timestamps`, `deleted_at` soft delete) beserta index pada `name` dan `category_id`.
- [x] Tabel `orders` (`id`, `order_number` unique, `customer_name`, `customer_email`, `total_amount`, `status`, `timestamps`).
- [x] Tabel `order_items` (`id`, `order_id` FK `cascadeOnDelete`, `product_id` FK `nullOnDelete`, `product_name` snapshot, `price` snapshot, `quantity`, `subtotal`, `timestamps`).
- [x] *Constraint* PostgreSQL aktif (`price >= 0`, `stock >= 0`, `quantity > 0`).
- [x] Model Eloquent (`User`, `Category`, `Product`, `Order`, `OrderItem`) lengkap dengan `$fillable`, `$casts`, relasi, dan `SoftDeletes` pada `Product`.
- [x] Seeder menghasilkan 1 akun admin, 4–5 kategori, dan minimal 10 produk dummy (termasuk variasi stok 0 dan stok kecil).

---

## 1. Product Catalog & Categories (Public API)
- [ ] **Endpoint Daftar Kategori (`GET /api/categories`):** Mengembalikan seluruh daftar kategori (`id`, `name`, `slug`) untuk kebutuhan filter di katalog dan pilihan di form produk.
- [ ] **Endpoint Daftar Produk (`GET /api/products`):** Mengembalikan list produk lengkap dengan relasi kategori, `name`, `slug`, `price`, `description`, `image_url`, dan `stock`.
- [ ] **Search Produk (`GET /api/products?search=...`):** Mendukung pencarian produk berdasarkan `name` (*case-insensitive* menggunakan `ILIKE` pada PostgreSQL).
- [ ] **Filter Produk per Kategori (`GET /api/products?category=...`):** Mendukung filter berdasarkan `category_id` atau `slug` kategori (dapat dikombinasikan dengan parameter `search`).
- [ ] **Endpoint Detail Produk (`GET /api/products/{id}` atau `{slug}`):** Mengembalikan detail lengkap satu produk beserta data kategorinya, dan merespons `404` jika produk tidak ditemukan / sudah terhapus.

---

## 2. Admin — Kelola Produk (CRUD API)
*(Catatan: Sesuai technical requirements, state cart dikelola di client-side hingga checkout; sementara endpoint admin berikut mengelola data master produk dan riwayat order).*

- [ ] **Tambah Produk (`POST /api/products`):**
  - [ ] Validasi input: `category_id` (wajib, `exists:categories,id`), `name` (wajib, string), `description` (nullable/string), `price` (wajib, numeric, `min:0`), `stock` (wajib, integer, `min:0`), `image_url` (nullable, valid URL).
  - [ ] Generate `slug` unik otomatis dari `name`.
  - [ ] Mengembalikan response JSON produk yang baru dibuat dengan HTTP status `201 Created`.
- [ ] **Edit Produk (`PUT/PATCH /api/products/{id}`):**
  - [ ] Validasi input pembaruan (termasuk memastikan `price >= 0` dan `stock >= 0`).
  - [ ] Memperbarui `slug` unik secara aman jika `name` diubah.
  - [ ] Mengembalikan response JSON produk terbaru (`200 OK`) atau `404` jika tidak ditemukan.
- [ ] **Hapus Produk (`DELETE /api/products/{id}`):**
  - [ ] Melakukan *soft delete* pada produk sehingga tidak muncul lagi di katalog, tetapi riwayat transaksi pada `order_items` tetap terjaga.
  - [ ] Mengembalikan response konfirmasi berhasil (`200 OK` / `204 No Content`).

---

## 3. Admin — List Order & Detail Order (API)
- [ ] **Endpoint Daftar Order (`GET /api/orders`):** Mengembalikan daftar seluruh order (diurutkan dari yang terbaru) berisi `id`, `order_number`, `customer_name`, `customer_email`, `total_amount`, `status`, jumlah item, dan `created_at`.
- [ ] **Endpoint Detail Order (`GET /api/orders/{id}` atau `{order_number}`):** Mengembalikan detail lengkap satu order beserta daftar `order_items` (snapshot `product_name`, `price`, `quantity`, `subtotal`), dan merespons `404` jika order tidak ditemukan.

---

## 4. Checkout & Validasi Stok (API)
*(Cart state dikelola di frontend/localStorage; backend memvalidasi payload cart saat proses checkout).*

- [ ] **Endpoint Checkout (`POST /api/checkout`):**
  - [ ] Validasi input dasar: `customer_name` (wajib, string), `customer_email` (wajib, email valid), dan `items` (wajib, array minimal 1 item berisi `product_id` dan `quantity` integer `min:1`).
  - [ ] Membungkus seluruh proses dalam `DB::transaction()` agar bersifat *atomic*.
  - [ ] Mengunci baris produk yang dibeli menggunakan `lockForUpdate()` untuk mencegah *race condition* / stok minus.
  - [ ] Validasi keberadaan produk (belum di-*soft delete*) dan validasi stok (`product.stock >= item.quantity`). Jika stok tidak mencukupi, batalkan transaksi dan kembalikan error validasi (`422 Unprocessable Entity`) dengan pesan produk mana yang stoknya kurang.
  - [ ] Menghitung `subtotal` (`product.price * quantity`) dan `total_amount` langsung di server (tidak mempercayai kalkulasi harga dari client).
  - [ ] Membuat record di tabel `orders` dengan `order_number` unik dan status awal `pending` (atau `completed`).
  - [ ] Membuat record di tabel `order_items` dengan menyimpan *snapshot* `product_name`, `price`, `quantity`, dan `subtotal`.
  - [ ] Mengurangi kolom `stock` pada setiap produk di tabel `products` sesuai `quantity` yang dibeli.
  - [ ] Mengembalikan response `201 Created` berisi ringkasan lengkap order yang baru dibuat untuk ditampilkan di halaman konfirmasi frontend.

---

## 5. Kualitas API, Keamanan Dasar & Verifikasi
- [ ] Konfigurasi CORS (`config/cors.php`) mengizinkan request dari origin frontend (React / Next.js).
- [ ] Seluruh error validasi dan error server pada route `/api/*` selalu mengembalikan format JSON yang konsisten (bukan halaman HTML).
- [ ] Seluruh endpoint telah diuji (via Postman / Insomnia / automated feature test) meliputi skenario sukses maupun gagal (stok habis, quantity melebihi stok, input tidak valid, produk tidak ditemukan).

## 6. Autentikasi Admin (API)
- [ ] Install Laravel Sanctum (token-based).
- [ ] `POST /api/login` (email + password) → mengembalikan token; `401` jika kredensial salah.
- [ ] `POST /api/logout` → menghapus token aktif.
- [ ] Middleware `admin` (cek `role === 'admin'`) → `403` jika bukan admin.
- [ ] Proteksi route: `POST/PUT/PATCH/DELETE /api/products`, `GET /api/orders`, `GET /api/orders/{id}` hanya untuk admin.
- [ ] Route publik tetap terbuka: `GET /api/categories`, `GET /api/products`, `GET /api/products/{id}`, `POST /api/checkout`.

## 7. Penyempurnaan
- [ ] Pagination pada `GET /api/products` dan `GET /api/orders` (`?page=`, `?per_page=`).
- [ ] Checkout: gabungkan/tolak `product_id` duplikat di `items` (rule `distinct`).
- [ ] Checkout: urutkan produk berdasarkan `id` sebelum `lockForUpdate()`.
- [ ] Status order setelah checkout ditetapkan: `completed`.