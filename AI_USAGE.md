# AI Usage — MiniShop API

## AI Tools yang Digunakan
- **Codex** 

## Contoh Prompt Krusial

### 1. Integritas Skema Database & Relasi

Buat migration, model + relasi, factory, dan seeder untuk Laravel 13 dengan database PostgreSQL.

Tabel:
- users (pakai migration bawaan Laravel, tambahkan role): role (enum: admin/customer, default customer)
- categories: id, name, slug (unique). Tanpa soft delete.
- products: id, category_id (FK ke categories, NOT NULL, restrictOnDelete), name, slug (unique), description (text), price (decimal 12,2), image_url (nullable), stock (unsignedInteger, default 0), deleted_at (soft delete). Index pada name dan category_id.
- orders: id, order_number (unique), customer_name, customer_email, total_amount (decimal 12,2), status (enum: pending/completed/cancelled)
- order_items: id, order_id (FK ke orders, cascadeOnDelete), product_id (FK ke products, nullable, nullOnDelete), product_name (snapshot), price (snapshot, decimal 12,2), quantity (unsignedInteger), subtotal (decimal 12,2)

Aturan:
- stock dan quantity tidak boleh negatif (unsigned di migration).
- Kategori yang masih punya produk tidak boleh dihapus (dijamin oleh restrictOnDelete).
- Model: $fillable, $casts, relasi lengkap. Product pakai trait SoftDeletes.


Seeder:
- 1 admin: name "Admin", email admin@minishop.com, password "password" (di-hash), role admin
- 4-5 kategori
- 10 produk dummy (1 stok 0, 1 stok kecil), gambar pakai picsum.photos

Pastikan `php artisan migrate:fresh --seed` jalan tanpa error dan tampilkan ringkasan file yang dibuat.

### 2. Logika Checkout, Validasi Stok & Konkurensi 
TUGAS (hanya checkout, JANGAN ubah endpoint lain, JANGAN buat payment gateway atau endpoint publik untuk melihat order):
- POST /api/checkout → publik (tanpa login), throttle 10 request/menit per IP. Return 201 jika berhasil.

REQUEST BODY:
{
  "customer_name": "Budi",
  "customer_email": "budi@mail.com",
  "items": [ { "product_id": 1, "quantity": 2 }, { "product_id": 5, "quantity": 1 } ]
}

ATURAN VALIDASI (Form Request: CheckoutRequest, pesan per field dalam bahasa Indonesia):
- customer_name: wajib, string, maks 100 karakter (trim spasi).
- customer_email: wajib, email valid, maks 150 karakter (trim dan lowercase sebelum disimpan).
- items: wajib, array, minimal 1.
- items.*.product_id: wajib, integer, distinct (tidak boleh ada product_id sama dua kali; tolak 422, jangan digabung diam-diam).
- items.*.quantity: wajib, integer, min 1, maks 1000.
- Field lain dari client (price, total, status, subtotal, dll.) DIABAIKAN. Gunakan hanya $request->validated().
- JANGAN pakai rule exists untuk product_id; keberadaan produk dicek di dalam transaksi (lihat bawah).

LOGIKA CHECKOUT (satu class service, mis. App\Services\CheckoutService, controller tipis):
Semua langkah di dalam DB::transaction() dengan retry 3 kali untuk deadlock:
1) Urutkan product_id ascending, lalu ambil produk dengan lockForUpdate() (hanya produk aktif, yaitu yang belum soft delete). Pengurutan wajib agar dua checkout bersamaan tidak saling deadlock.
2) Validasi SEMUA item sebelum mengubah data apa pun, kumpulkan seluruh error, lalu tolak sekaligus:
   - Produk tidak ditemukan / sudah dihapus → 422, error pada items.{index}.product_id: "Produk tidak ditemukan atau sudah tidak tersedia."
   - Stok kurang (stock < quantity) → 422, error pada items.{index}.quantity: "Stok {nama produk} tidak mencukupi. Tersisa {stock}." (jika stok 0: "Stok {nama produk} habis.")
   Jika ada error, transaksi dibatalkan dan stok TIDAK berubah.
3) Hitung di server: subtotal = price (dari database) x quantity, total_amount = jumlah subtotal. Hindari float; gunakan bcmath atau hitung dalam satuan terkecil agar tidak ada error pembulatan (decimal 2 digit).
4) Buat record orders: order_number unik format ORD-YYYYMMDD-XXXXXX (XXXXXX = 6 karakter acak huruf besar/angka; jika tabrakan unique, ulangi generate maksimal 5 kali), customer_name, customer_email, total_amount, status "completed".
5) Buat record order_items per item dengan snapshot: product_id, product_name, price, quantity, subtotal.
6) Kurangi stok setiap produk sesuai quantity (decrement di dalam transaksi yang sama).
7) Return order beserta items.

RESPONSE SUKSES (201, lewat ApiResponse::created, message "Order berhasil dibuat."):
data: { id, order_number, customer_name, customer_email, total_amount, status, created_at, items: [ { product_id, product_name, price, quantity, subtotal } ] }
- Format angka (decimal) konsisten dengan ProductResource dan OrderResource. Gunakan Resource yang sudah ada jika cocok (OrderResource versi detail) agar tidak duplikat.

RESPONSE GAGAL:
- 422 validasi / stok: format ApiResponse::error dengan "errors" per field (key seperti items.0.quantity).
- 500: detail hanya di log server, response generik. Tidak ada detail internal, SQL, atau stack trace di response.

SETELAH SELESAI, tampilkan:
1) `php artisan route:list --path=api/checkout`
2) Contoh request & response: sukses (201), stok kurang (422), produk tidak ditemukan (422), item duplikat (422), body tidak valid (422)
3) Hasil feature test (otomatis, di tests/Feature/CheckoutTest.php):
   - checkout valid: order dan order_items terbentuk, total benar, stok berkurang, status completed
   - harga dari client diabaikan (kirim price palsu, total tetap dari database)
   - quantity melebihi stok → 422, stok tidak berubah, tidak ada order terbentuk
   - stok 0 → 422
   - satu item valid + satu item stok kurang → seluruh checkout gagal, stok item valid TIDAK berkurang (atomic)
   - quantity tepat sama dengan stok → berhasil, stok menjadi 0
   - produk soft delete → 422
   - product_id tidak ada → 422
   - product_id duplikat → 422
   - items kosong, quantity 0, negatif, desimal, atau teks → 422
   - email tidak valid, nama kosong → 422
   - order_number unik dan sesuai format
   - snapshot: ubah harga/nama produk setelah checkout, data order_items tidak berubah
   - order yang baru dibuat muncul di GET /api/admin/orders (dengan token admin)
   - bisa diakses tanpa token; throttle bekerja (request ke-11 dalam semenit → 429 JSON)
4) Tes konkurensi (jalankan di PostgreSQL, bukan SQLite karena lockForUpdate tidak berlaku di SQLite): produk stok 1, dua checkout bersamaan untuk qty 1 → tepat satu berhasil, satu 422, stok akhir 0 (tidak minus).

## Catatan Penggunaan
Seluruh hasil implementasi dan pengujian tetap diperiksa dan diverifikasi secara manual agar sesuai dengan kebutuhan *endpoint*, format respons, dan aturan bisnis aplikasi.