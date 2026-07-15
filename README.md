# Sistem Pengajuan Transaksi Pengeluaran

Aplikasi web **workflow approval** multi-level untuk pengajuan transaksi pengeluaran.  
Dibangun dengan **Laravel 13**, **MySQL**, **Bootstrap 5**, dan **Laravel Breeze** (authentication).

## Fitur Utama

- Role Based Access Control (Staff, SPV, Manager, Direktur, Finance)
- Workflow approval sesuai business rules (PO Produk, threshold 5jt / 10jt)
- Upload dokumen (PDF / JPG / PNG, max 5 MB) via Laravel Storage
- Validasi budget kategori & saldo perusahaan (Finance)
- Dashboard statistik + activity log / audit trail
- Clean MVC structure dengan `WorkflowService` terpusat

## Tech Stack

| Layer | Teknologi |
|-------|-----------|
| Framework | Laravel 13 |
| Database | MySQL / MariaDB |
| Auth | Laravel Breeze (Blade) |
| Frontend | Bootstrap 5.3 + Bootstrap Icons |
| Storage | Laravel Storage (public disk) |

## Instalasi

### Prasyarat

- PHP 8.2+ (disarankan 8.3 / 8.4 / 8.5)
- Composer
- MySQL / MariaDB
- Node.js & npm (opsional, UI memakai Bootstrap CDN)

### Langkah

```bash
# 1. Clone repository
git clone <url-repo-anda>
cd expense-approval

# 2. Install dependency PHP
composer install

# 3. Environment
cp .env.example .env
php artisan key:generate

# 4. Sesuaikan koneksi database di .env
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=expense_approval
# DB_USERNAME=root
# DB_PASSWORD=secret

# 5. Buat database
mysql -u root -p -e "CREATE DATABASE expense_approval CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 6. Migrasi + seeder
php artisan migrate --seed

# 7. Storage link (untuk lampiran)
php artisan storage:link

# 8. Jalankan server
php artisan serve
```

Buka: [http://127.0.0.1:8000](http://127.0.0.1:8000)

## Akun Login Testing

| Role | Email | Password |
|------|-------|----------|
| Staff | staff@test.com | password |
| SPV | spv@test.com | password |
| Manager | manager@test.com | password |
| Direktur | direktur@test.com | password |
| Finance | finance@test.com | password |

## Workflow Approval

```
Staff submit
    │
    ├─ Kategori = PO Produk ──────────────────► Direktur ──► Finance ──► Paid
    │
    └─ Bukan PO Produk
           │
           ▼
         SPV
           │
           ├─ Nilai ≤ Rp 5.000.000 ───────────► Finance ──► Paid
           │
           └─ Nilai > Rp 5.000.000
                  │
                  ▼
               Manager
                  │
                  ├─ Nilai ≤ Rp 10.000.000 ───► Finance ──► Paid
                  │
                  └─ Nilai > Rp 10.000.000 ───► Direktur ──► Finance ──► Paid
```

**Rules tambahan:**

1. Budget kategori tidak mencukupi → **Rejected**
2. Salah satu approver reject → **Rejected**
3. Seluruh approval selesai → **Waiting Finance**
4. Finance: saldo cukup → **Paid**; tidak cukup → **Rejected**

### Status Pengajuan

`draft` · `submitted` · `waiting_spv` · `waiting_manager` · `waiting_director` · `waiting_finance` · `paid` · `rejected`

## Struktur Database

| Tabel | Keterangan |
|-------|------------|
| `roles` | Master role (staff, spv, manager, director, finance) |
| `users` | User login + `role_id` |
| `categories` | Kategori pengajuan (`is_po_product`) |
| `budgets` | Budget per kategori per tahun (`amount`, `used_amount`) |
| `submissions` | Data pengajuan + status workflow |
| `approvals` | Riwayat approve/reject per level |
| `payments` | Catatan pembayaran Finance |
| `company_balances` | Saldo kas perusahaan |
| `activity_logs` | Audit trail aksi user |

### Relasi

```
Role 1──* User 1──* Submission *──1 Category 1──* Budget
                    │
                    ├──* Approval *──1 User
                    ├──1 Payment *──1 User
                    └──* ActivityLog
```

## Struktur Project (penting)

```
app/
  Enums/SubmissionStatus.php
  Http/Controllers/{Dashboard,Submission,Approval,Finance}Controller.php
  Http/Middleware/EnsureUserHasRole.php
  Http/Requests/...
  Models/...
  Policies/SubmissionPolicy.php
  Services/WorkflowService.php   ← inti logika routing approval
resources/views/
  layouts/app.blade.php          ← Bootstrap 5 sidebar layout
  submissions|approvals|finance/
database/migrations|seeders/
```

## Keamanan

- Auth middleware pada seluruh halaman aplikasi
- RBAC middleware `role:spv,manager,director` / `role:finance`
- Policy untuk create/update/approve/pay
- Validasi file MIME + max 5 MB
- CSRF protection Laravel

## Cara Uji Cepat

1. Login sebagai **staff@test.com**
2. Buat pengajuan Operasional Rp 2.000.000 → Ajukan
3. Login **spv@test.com** → Approve
4. Login **finance@test.com** → Proses pembayaran → **Paid**

Uji path lain:

- PO Produk → langsung ke Direktur
- Rp 6.000.000 → SPV → Manager → Finance
- Rp 12.000.000 → SPV → Manager → Direktur → Finance

## Author

Tes IT Web Application Developer — Laravel Workflow Approval
