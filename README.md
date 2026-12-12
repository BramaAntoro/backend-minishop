# MiniShop Backend (Laravel REST API)

## 1. Overview

MiniShop Backend adalah layanan REST API berbasis Laravel untuk aplikasi e-commerce sederhana. API ini menyediakan fitur katalog produk publik (pencarian, filter kategori, dan detail produk) dengan pengelolaan keranjang belanja (*cart*) di sisi client. Pada proses *checkout*, server memvalidasi stok secara atomik, membuat data *order* beserta *snapshot* item, dan mengurangi stok produk secara otomatis. Selain itu, tersedia endpoint khusus admin untuk mengelola kategori, produk, serta memantau daftar dan detail *order*.

---

## 2. Tech Stack & Alasan

| Layer | Teknologi | Alasan |
| --- | --- | --- |
| Backend Runtime | PHP `^8.3` | Mendukung fitur bahasa modern dan performa yang stabil untuk Laravel 13. |
| Web Framework | Laravel Framework `^13.17` | Menyediakan routing API, Eloquent ORM, Form Request validation, dan transaksi database yang rapi. |
| API | Laravel HTTP API | Menyediakan katalog, checkout, dan endpoint pengelolaan admin. |
| Database | PostgreSQL | Mendukung `SELECT ... FOR UPDATE` untuk penguncian stok saat checkout, `CHECK` constraint, dan pencarian `ILIKE`. |
| Object Storage | Supabase Storage | Menyimpan foto produk yang diunggah melalui endpoint admin. |
| Frontend | Next.js *(repo terpisah)* | Menangani antarmuka toko dan *cart* di sisi client; diizinkan mengakses API melalui konfigurasi CORS (`FRONTEND_URL`). |

---

## 3. Cara Menjalankan Lokal

### Prasyarat
- PHP `>= 8.3` (beserta ekstensi `pdo_pgsql`)
- Composer
- PostgreSQL

### Langkah Instalasi

1. **Clone repository dan masuk ke direktori project**
   ```bash
   git clone https://github.com/BramaAntoro/backend-minishop.git
   cd backend-minishop
   ```

2. **Install dependensi PHP**
   ```bash
   composer install
   ```

3. **Salin file environment dan buat application key**
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi database PostgreSQL pada `.env`**  
   *(Catatan: `.env.example` secara default menggunakan `sqlite`, ubah ke `pgsql` karena query pencarian memakai `ILIKE` dan migrasi memakai `CHECK` constraint PostgreSQL.)*
   ```env
   DB_CONNECTION=pgsql
   DB_HOST=127.0.0.1
   DB_PORT=5432
   DB_DATABASE=minishop
   DB_USERNAME=postgres
   DB_PASSWORD=your_password
   ```

5. **Konfigurasi Supabase Storage**

   Buat bucket baru pada Supabase Dashboard melalui **Storage → New bucket** dengan nama yang sama seperti `SUPABASE_BUCKET`, lalu jadikan bucket tersebut **public** agar URL foto dapat ditampilkan oleh frontend.

   Tambahkan konfigurasi berikut ke `.env`:
   ```env
   SUPABASE_URL=https://your-project-ref.supabase.co
   SUPABASE_SECRET_KEY=your-server-only-secret-key
   SUPABASE_BUCKET=product-images
   ```

   `SUPABASE_SECRET_KEY` hanya boleh disimpan di backend dan tidak boleh dikirim ke frontend atau di-commit ke repository. Implementasi saat ini menggunakan Storage REST API Supabase, sehingga tidak memerlukan `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, atau dependency S3 tambahan.

6. **Jalankan migrasi dan seeder utama**
   ```bash
   php artisan migrate:fresh --seed
   ```

7. **Jalankan server pengembangan**
   ```bash
   php artisan serve
   ```

### Variabel `.env` Penting

| Variabel | Default (`.env.example`) | Keterangan |
| --- | --- | --- |
| `APP_URL` | `http://localhost:8000` | Base URL aplikasi backend. |
| `FRONTEND_URL` | `http://localhost:3000` | Origin frontend yang diizinkan pada `config/cors.php`. |
| `DB_CONNECTION` | `sqlite` | Driver database; ubah ke `pgsql` untuk PostgreSQL. |
| `DB_HOST` | `127.0.0.1` *(komentar)* | Host server database PostgreSQL. |
| `DB_PORT` | `3306` *(komentar)* | Port database (gunakan `5432` untuk PostgreSQL). |
| `DB_DATABASE` | `laravel` *(komentar)* | Nama database PostgreSQL. |
| `DB_USERNAME` | `root` *(komentar)* | Username database PostgreSQL. |
| `DB_PASSWORD` | *(kosong, komentar)* | Password database PostgreSQL. |
| `SUPABASE_URL` | *(kosong)* | URL project Supabase, misalnya `https://your-project-ref.supabase.co`. |
| `SUPABASE_SECRET_KEY` | *(kosong)* | Secret key server-only untuk upload dan penghapusan object. Jangan expose ke frontend. |
| `SUPABASE_BUCKET` | `product-images` | Nama bucket Supabase Storage untuk foto produk. Bucket harus public agar URL foto bisa diakses. |

### Data Seed

Seeder utama (`DatabaseSeeder`) menghasilkan:
- **5 kategori:** `Adventure`, `Camping`, `Climbing`, `Cycling`, `Travel`.
- **10 produk:** `Outdoor Gear 1` sampai `Outdoor Gear 10` (termasuk variasi stok `0` pada item ke-1 dan stok `2` pada item ke-2).

`OrderSeeder` bersifat **opsional** untuk keperluan development (membuat 15 data order dummy beserta item-nya) dan tidak dijalankan pada seed utama:
```bash
php artisan db:seed --class=OrderSeeder
```

### Menjalankan Test

```bash
php artisan test
```
> **Catatan:** Konfigurasi `phpunit.xml` saat ini menggunakan `sqlite` (`:memory:`) dan hanya berisi 2 test bawaan (`ExampleTest`). Pengujian fitur API serta tes konkurensi checkout (`lockForUpdate()` dan `ILIKE`) belum tersedia secara otomatis dan memerlukan database PostgreSQL jika dijalankan.

---

## 4. Daftar Endpoint API

### Format Response Seragam

Semua endpoint `/api/*` mengembalikan JSON (termasuk error validasi dan error server):
- **Sukses:** `{ "success": true, "message": "...", "data": ... }`
- **Sukses (Paginated):** `{ "success": true, "message": "...", "data": [...], "meta": { "current_page", "limit", "total", "last_page" }, "links": { "next", "prev" } }`
- **Gagal (`401`, `403`, `404`, `405`, `429`, `500`):** `{ "message": "..." }`
- **Gagal Validasi (`422`):** `{ "message": "...", "errors": { "field": ["pesan error"] } }`
- **Conflict (`409`):** `{ "success": false, "message": "...", "data": ... }` *(opsional `data`)*

### Rate Limit

- Endpoint admin: `120` request/menit per IP.
- Katalog publik (`GET /api/categories`, `GET /api/products`, `GET /api/products/{slug}`): `60` request/menit.
- `POST /api/checkout`: `10` request/menit.
- **Batas Pagination:** Parameter `limit` pada seluruh endpoint list maksimal `100` (nilai di atas 100 otomatis dibatasi menjadi 100).

---

### Grup Endpoint

#### 1. Katalog Publik
| Method | Endpoint | Auth | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/api/categories` | Publik | Daftar semua kategori terurut nama beserta jumlah produk aktif (`products_count`). |
| `GET` | `/api/products` | Publik | Daftar produk aktif (paginated) dengan filter pencarian, kategori, dan pengurutan. |
| `GET` | `/api/products/{slug}` | Publik | Detail produk aktif berdasarkan `slug` beserta data kategorinya. |

#### 2. Checkout
| Method | Endpoint | Auth | Deskripsi |
| --- | --- | --- | --- |
| `POST` | `/api/checkout` | Publik | Membuat order baru, mengunci stok dengan `lockForUpdate()`, dan mengurangi stok produk. |

#### 3. Admin Kategori
| Method | Endpoint | Auth | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/api/admin/categories` | Admin | Daftar kategori (paginated) beserta `products_count`. |
| `POST` | `/api/admin/categories` | Admin | Membuat kategori baru (slug dibuat otomatis dari `name`). |
| `GET` | `/api/admin/categories/{category}` | Admin | Detail kategori berdasarkan ID. |
| `PATCH` | `/api/admin/categories/{category}` | Admin | Memperbarui nama dan slug kategori. |
| `DELETE` | `/api/admin/categories/{category}` | Admin | Menghapus kategori (dengan mekanisme konfirmasi jika masih ada produk *soft-deleted*). |

#### 4. Admin Produk
| Method | Endpoint | Auth | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/api/admin/products` | Admin | Daftar produk (paginated), mendukung filter produk aktif/terhapus. |
| `POST` | `/api/admin/products` | Admin | Menambah produk baru (`price` minimal `1000`, `stock` minimal `0`). |
| `GET` | `/api/admin/products/{product}` | Admin | Detail produk aktif berdasarkan ID. |
| `PUT` / `PATCH` | `/api/admin/products/{product}` | Admin | Memperbarui data produk (penuh via `PUT` atau parsial via `PATCH`). |
| `DELETE` | `/api/admin/products/{product}` | Admin | Melakukan *soft delete* pada produk. |

Upload foto produk menggunakan `multipart/form-data` pada field `image` (JPG/JPEG/PNG/WEBP, maksimal 2 MB). Field `image_url` tetap dapat digunakan sebagai alternatif, tetapi tidak boleh dikirim bersamaan dengan `image`.

Contoh:
```bash
curl -X POST http://localhost:8000/api/admin/products \
  -F category_id=1 \
  -F name="Tenda Adventure" \
  -F description="Tenda untuk perjalanan outdoor" \
  -F price=1500000 \
  -F stock=10 \
  -F image=@/path/to/tenda.jpg
```

Foto yang berhasil diunggah akan disimpan di bucket Supabase dan URL publiknya dikembalikan pada field `image_url`. Untuk update parsial, gunakan `PATCH /api/admin/products/{product}` dengan format yang sama.

#### 5. Admin Order
| Method | Endpoint | Auth | Deskripsi |
| --- | --- | --- | --- |
| `GET` | `/api/admin/orders` | Admin | Daftar order (paginated) beserta `items_count`. |
| `GET` | `/api/admin/orders/{order}` | Admin | Detail order berdasarkan ID beserta daftar `items` (*snapshot*). |

---

### Query Parameter yang Didukung

| Endpoint | Parameter | Nilai / Keterangan |
| --- | --- | --- |
| `GET /api/products` | `search`, `category`, `page`, `limit`, `sort`, `direction` | `category`: slug kategori; `limit`: default `12`, maks `100`; `sort`: `name`, `price`, `created_at` (default `created_at`); `direction`: `asc`, `desc` (default `desc`). |
| `GET /api/admin/categories` | `search`, `page`, `limit`, `sort`, `direction` | `limit`: default `10`, maks `100`; `sort`: `name`, `created_at` (default `created_at`); `direction`: `asc`, `desc` (default `desc`). |
| `GET /api/admin/products` | `search`, `category_id`, `status`, `page`, `limit`, `sort`, `direction` | `status`: `active`, `trashed`, `all` (default `all`); `limit`: default `10`, maks `100`; `sort`: `name`, `price`, `stock`, `created_at` (default `created_at`); `direction`: `asc`, `desc` (default `desc`). |
| `GET /api/admin/orders` | `search`, `status`, `date_from`, `date_to`, `page`, `limit`, `sort`, `direction` | `search`: cari di `order_number`, `customer_name`, `customer_email`; `status`: `pending`, `completed`, `cancelled`; `date_from`/`date_to`: format `YYYY-MM-DD`; `limit`: default `10`, maks `100`; `sort`: `created_at`, `total_amount` (default `created_at`); `direction`: `asc`, `desc` (default `desc`). |

---

### Contoh Request & Response

#### `GET /api/products?search=Outdoor&category=adventure&page=1&limit=12`
Response (`200 OK`):
```json
{
  "success": true,
  "message": "Daftar produk berhasil diambil.",
  "data": [
    {
      "id": 6,
      "name": "Outdoor Gear 6",
      "slug": "outdoor-gear-6",
      "price": "115000.00",
      "image_url": "https://picsum.photos/seed/minishop-6/800/600",
      "stock": 16,
      "created_at": "2026-12-11T07:09:43.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "limit": 12,
    "total": 2,
    "last_page": 1
  },
  "links": {
    "next": null,
    "prev": null
  }
}
```

#### `GET /api/products/{slug}`
Response (`200 OK`):
```json
{
  "success": true,
  "message": "Detail produk berhasil diambil.",
  "data": {
    "id": 6,
    "name": "Outdoor Gear 6",
    "slug": "outdoor-gear-6",
    "price": "115000.00",
    "description": "Dummy product 6 for the minishop.",
    "image_url": "https://picsum.photos/seed/minishop-6/800/600",
    "stock": 16,
    "category": {
      "id": 1,
      "name": "Adventure",
      "slug": "adventure"
    },
    "created_at": "2026-12-11T07:09:43.000000Z"
  }
}
```

#### `POST /api/checkout`
Request:
```json
{
  "customer_name": "Budi Santoso",
  "customer_email": "budi@example.com",
  "items": [
    {
      "product_id": 6,
      "quantity": 2
    }
  ]
}
```
Response Sukses (`201 Created`):
```json
{
  "success": true,
  "message": "Order berhasil dibuat.",
  "data": {
    "id": 1,
    "order_number": "ORD-20261211-ABC123",
    "customer_name": "Budi Santoso",
    "customer_email": "budi@example.com",
    "total_amount": "230000.00",
    "status": "completed",
    "created_at": "2026-12-11T14:00:00.000000Z",
    "items": [
      {
        "product_id": 6,
        "product_name": "Outdoor Gear 6",
        "price": "115000.00",
        "quantity": 2,
        "subtotal": "230000.00"
      }
    ]
  }
}
```
Response Gagal Stok Tidak Cukup (`422 Unprocessable Entity`):
```json
{
  "message": "Data yang diberikan tidak valid.",
  "errors": {
    "items.0.quantity": [
      "Stok Outdoor Gear 1 habis."
    ]
  }
}
```

#### `DELETE /api/admin/categories/{category}` (Alur `?confirm=true`)
- Jika kategori masih memiliki produk aktif (`409 Conflict`):
  ```json
  {
    "success": false,
    "message": "Kategori tidak dapat dihapus karena masih memiliki produk. Pindahkan atau hapus produk tersebut terlebih dahulu."
  }
  ```
- Jika kategori tidak punya produk aktif tetapi masih dipakai produk yang sudah di-*soft delete* (`409 Conflict`):
  ```json
  {
    "success": false,
    "message": "Kategori ini masih dipakai oleh produk yang sudah dihapus (soft delete). Jika dilanjutkan, produk tersebut akan dihapus permanen. Lanjutkan?",
    "data": {
      "requires_confirmation": true,
      "trashed_products_count": 2
    }
  }
  ```
- Untuk melanjutkan penghapusan kategori sekaligus menghapus permanen produk *trashed* tersebut, kirim ulang request dengan query `?confirm=true`:
  `DELETE /api/admin/categories/{category}?confirm=true` → `200 OK`:
  ```json
  {
    "success": true,
    "message": "Kategori berhasil dihapus.",
    "data": null
  }
  ```

---

## 5. Known Limitations

- **Tidak ada payment gateway:** Pembayaran belum terintegrasi; status order langsung ditetapkan `completed` setelah checkout berhasil.
- **Penyimpanan gambar bergantung pada Supabase Storage:** Upload foto produk memerlukan bucket Supabase yang public dan konfigurasi `SUPABASE_URL`, `SUPABASE_SECRET_KEY`, serta `SUPABASE_BUCKET`.
- **Tidak ada restore produk:** Produk yang dihapus (*soft delete*) belum memiliki endpoint untuk dipulihkan kembali.
- **Tidak ada ubah status atau hapus order:** Admin hanya dapat melihat daftar dan detail order.
- **Tidak ada endpoint publik untuk melihat order:** Ringkasan order hanya dikembalikan pada respons `POST /api/checkout`.
- **Tidak ada `Idempotency-Key` pada checkout:** Klik ganda pada `POST /api/checkout` dapat membuat dua order terpisah selama stok masih mencukupi.
- **Tidak ada autentikasi/otorisasi bawaan:** Endpoint admin dapat dipanggil tanpa token; letakkan API di jaringan tepercaya atau tambahkan gateway sebelum produksi.
- **Rate limit sederhana:** Pembatasan request masih menggunakan konfigurasi dasar Laravel per IP/rute.
- **Automated feature test belum lengkap:** `tests/Feature` saat ini hanya berisi `ExampleTest.php`, dan `phpunit.xml` menggunakan `sqlite :memory:` yang tidak kompatibel dengan sintaks `ILIKE` PostgreSQL.
