# Aturan Proyek: `lvp-tml-system`

Dokumen ini adalah aturan wajib untuk setiap pengembangan, perubahan kode, dan prompt pada proyek Laravel 12 `lvp-tml-system`.

## 1. Aturan Alur Kerja (Wajib Rancangan Dulu)
- **Pahami struktur dan tata letak proyek terlebih dahulu** (cek folder `app/Models`, `app/Http/Controllers`, `resources/views`, `routes`, dan `database/migrations`) sebelum menyusun rancangan atau mengubah file.
- **Jangan langsung mengubah kode** pada setiap prompt baru.
- **Berikan rancangan terlebih dahulu**: jelaskan daftar file yang akan dibuat/diubah, struktur folder, skema database/relasi, alur autentikasi/keamanan, dan dampak perubahan.
- Eksekusi perubahan kode **hanya setelah pengguna menyetujui** rancangan tersebut.

## 2. Aturan Penamaan (Naming Convention)
- **Model**: wajib berawalan `M_` (PascalCase setelah prefix), contoh: `M_User`, `M_Role`, `M_Supplier`. Lokasi: `app/Models/`.
- **Controller**: wajib berawalan `C_` (PascalCase setelah prefix), contoh: `C_Auth`, `C_Dashboard`, `C_User`. Lokasi: `app/Http/Controllers/` (boleh dikelompokkan per role jika perlu, misal `Superadmin/`, `Admin/`, `Supplier/`).
- **View (Blade)**: wajib berawalan `V_`, contoh: `V_login.blade.php`, `V_dashboard.blade.php`, `V_nav.blade.php`.
- **Middleware / Request / Migration**: ikuti standar Laravel yang jelas dan konsisten (misal `RoleMiddleware`, `StoreUserRequest`).

## 3. Aturan Struktur View & Templating
- Seluruh aset dan layout template berada mandiri di dalam proyek Laravel (`public/template/`, `resources/views/layouts/`, dan `resources/views/partials/`). Tidak bergantung pada folder eksternal.
- Setiap halaman/tampilan baru wajib menggunakan layout dan komponen template internal (`@extends('layouts.V_master')` untuk halaman terautentikasi atau `@extends('layouts.V_auth')` untuk halaman autentikasi) agar desain tetap konsisten.
- Pisahkan tampilan view berdasarkan **role** dalam folder terpisah di `resources/views/`:
  - `resources/views/layouts/` — layout utama (master template, header, footer, scripts)
  - `resources/views/auth/` — halaman autentikasi (`V_login.blade.php`, dll.)
  - `resources/views/superadmin/` — view khusus role `superadmin` (termasuk `V_nav.blade.php`, `V_dashboard.blade.php`, dll.)
  - `resources/views/admin/` — view khusus role `admin` (termasuk `V_nav.blade.php`, `V_dashboard.blade.php`, dll.)
  - `resources/views/mitrakerja/` — view khusus role `mitrakerja` / Mitra Kerja (termasuk `V_nav.blade.php`, `V_dashboard.blade.php`, dll.)
- **Navbar terpisah per role**: setiap role memiliki file `V_nav.blade.php` masing-masing di dalam foldernya (`superadmin/V_nav.blade.php`, `admin/V_nav.blade.php`, `mitrakerja/V_nav.blade.php`), yang dipanggil secara dinamis oleh layout utama berdasarkan role user yang login.

## 4. Aturan Database & Keamanan
- Setiap tabel inti harus dirancang **saling berelasi** menggunakan foreign key (`constrained()->cascadeOnDelete()` / `restrictOnDelete()` sesuai kebutuhan bisnis).
- Gunakan `Hash::make()` / cast `hashed` untuk password, CSRF protection pada seluruh form, validasi input via Form Request, dan middleware role (`role:superadmin`, `role:admin`, `role:mitrakerja`) pada setiap route terproteksi.
- **Setiap pembuatan modul baru** wajib dilengkapi middleware `permission:<slug>` dan didaftarkan ke tabel `permissions` agar hak aksesnya dapat diatur ON/OFF oleh Superadmin pada menu Kelola User.
- Regenerate session saat login (`$request->session()->regenerate()`) dan invalidate session saat logout.
