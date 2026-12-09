# REKBERLY

> **"Transaksi Nyaman, Semua Jadi Aman."**

REKBERLY adalah platform rekening bersama (rekber) berbasis web yang dibangun dengan Laravel untuk membantu penjual dan pembeli bertransaksi secara terstruktur, transparan, dan terdokumentasi.

> **Peringatan Penting (Versi 1.0):**
> Versi pertama REKBERLY berjalan pada **mode development dan simulasi pembayaran (sandbox)**. Aplikasi ini **belum** mengaktifkan penerimaan uang sungguhan, QRIS nyata, ataupun pencairan dana otomatis. Integrasi pembayaran nyata hanya boleh diaktifkan setelah memperoleh persetujuan tertulis dari penyedia payment gateway terkait dan memenuhi ketentuan hukum yang berlaku.

---

## 1. Persyaratan Sistem & Teknologi

- **PHP**: `^8.3` (diuji pada PHP 8.5.11)
- **Laravel Framework**: `^13.17`
- **Database**: MySQL (`rekberly`) — pengujian otomatis menggunakan SQLite `:memory:`
- **Frontend**: Laravel Blade + Tailwind CSS v4 + Vite 8
- **Testing**: Pest PHP v5 (`pestphp/pest`, `pestphp/pest-plugin-laravel`)
- **Code Style**: Laravel Pint

---

## 2. Instalasi & Konfigurasi

1. **Pasang dependency PHP & JavaScript**
   ```bash
   composer install
   npm install
   ```

2. **Buat database MySQL `rekberly`**
   ```sql
   CREATE DATABASE rekberly CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

3. **Salin dan sesuaikan file `.env`**
   Pastikan konfigurasi berikut sesuai dengan environment lokal Anda (jangan pernah menyimpan secret asli di repository):
   ```env
   APP_NAME=REKBERLY
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=rekberly
   DB_USERNAME=root
   DB_PASSWORD=your_mysql_password

   REKBERLY_PAYMENT_GATEWAY=sandbox
   REKBERLY_PAYMENT_SIMULATION=true
   REKBERLY_WEBHOOK_SECRET=change-this-webhook-secret
   ```

4. **Generate key, buat symlink storage publik, jalankan migration & seeder, lalu build aset frontend**
   ```bash
   php artisan key:generate
   php artisan storage:link
   php artisan migrate --seed
   npm run build
   ```
   > **Catatan QRIS & Storage:** `php artisan storage:link` memastikan gambar QRIS Merchant di `storage/app/public` tersaji melalui `public/storage`. Selain itu, aplikasi menyediakan endpoint terautentikasi `/qris/merchant-image` sebagai fallback yang aman.

5. **Jalankan server lokal**
   ```bash
   php artisan serve
   ```
   Akses melalui `http://localhost:8000` (atau melalui Laravel Herd jika tersedia).

---

## 3. Akun Demo (Hanya untuk Development)

> **Catatan:** Jangan gunakan akun dan kata sandi demo ini di environment production.

| Role | Email | Kata Sandi |
| :--- | :--- | :--- |
| **Admin** | `admin@rekberly.local` | `Password123!` |
| **Penjual** | `penjual@rekberly.local` | `Password123!` |
| **Pembeli** | `pembeli@rekberly.local` | `Password123!` |

---

## 4. Pengujian Otomatis

Jalankan seluruh test suite menggunakan Pest / Artisan:
```bash
php artisan test --compact
```

---

## 5. Mode Simulasi & Arsitektur Payment Gateway

- Mode simulasi hanya aktif jika `APP_ENV` bernilai `local` atau `testing` **dan** `REKBERLY_PAYMENT_SIMULATION=true`.
- Pada environment `production`, endpoint simulasi otomatis ditolak oleh backend (`403 Forbidden`).
- Arsitektur pembayaran menggunakan kontrak `App\Contracts\PaymentGatewayInterface` dengan implementasi saat ini `App\Services\Payment\SandboxPaymentGateway`.
- Endpoint webhook (`/webhooks/payment/{provider}`) dilengkapi verifikasi HMAC SHA-256 (`X-Rekberly-Signature`), validasi nominal & mata uang, serta penanganan idempotent berdasarkan `(provider, event_id)`.

### Kebutuhan Integrasi Payment Gateway Nyata (Masa Depan)
1. Implementasikan `PaymentGatewayInterface` untuk penyedia pembayaran berlisensi (misalnya QRIS).
2. Konfigurasikan kredensial API & webhook secret penyedia melalui environment variable (`.env`).
3. Pastikan model bisnis escrow, penahanan dana, refund, dan payout telah mendapat persetujuan tertulis dari penyedia terkait serta memenuhi regulasi yang berlaku sebelum menonaktifkan mode sandbox.

---

## 6. Konfigurasi & Hardening Production

Sebelum men-deploy REKBERLY ke environment produksi, pastikan hal-hal berikut telah diterapkan:

1. **Environment & Debug**
   - Atur `APP_ENV=production` dan `APP_DEBUG=false` (serta `LOG_LEVEL=warning`) agar stack trace dan informasi sensitif tidak pernah bocor ke pengguna.
   - Pastikan `expose_php = Off` pada konfigurasi `php.ini` (dan header `X-Powered-By` dinonaktifkan di Nginx/Apache).
2. **Keamanan Sesi, HTTPS & HTTP Security Headers**
   - Jalankan di balik HTTPS dan atur `SESSION_SECURE_COOKIE=true`, `SESSION_HTTP_ONLY=true`, serta `SESSION_ENCRYPT=true`.
   - Middleware `App\Http\Middleware\SecurityHeaders` secara otomatis menambahkan `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, `Permissions-Policy`, `Content-Security-Policy` (dapat dikonfigurasi via `REKBERLY_CSP_ENABLED`), serta `Strict-Transport-Security` pada request HTTPS production (`REKBERLY_HSTS_ENABLED`).
3. **Storage, Gateway, Email & WhatsApp Production**
   - Jalankan `php artisan storage:link` di server target agar file publik di `storage/app/public` dapat diakses.
   - Gunakan driver produksi: `MAIL_MAILER=smtp` (dengan kredensial SMTP valid), `WHATSAPP_DRIVER=fonnte` (dengan `FONNTE_TOKEN`), `REKBERLY_PAYMENT_GATEWAY=midtrans`, `MIDTRANS_IS_PRODUCTION=true`, dan `REKBERLY_PAYMENT_SIMULATION=false`.
   - Jalankan optimasi cache Laravel setelah konfigurasi `.env` produksi:
     ```bash
     php artisan config:cache
     php artisan route:cache
     php artisan view:cache
     ```

---

## 7. Struktur Proyek Utama

- `app/Enums/` — Enum `UserRole`, `TransactionStatus`, `PaymentStatus`, `DisputeStatus`
- `app/Contracts/` — `PaymentGatewayInterface`
- `app/Services/` — `TransactionStatusService`, `NotificationService`, `AuditLogService`, dan `Payment/*`
- `app/Policies/` — `TransactionPolicy`, `DisputePolicy`, `AppNotificationPolicy`
- `app/Http/Controllers/` — Controller Public, Auth, Seller, Buyer, Admin, Dispute, Notification, Profile, Webhook
- `database/migrations/` — 15 tabel inti REKBERLY
- `resources/views/` — Layout, komponen, dan halaman Blade responsif
- `tests/Feature/` — Pengujian alur transaksi, pembayaran, pengiriman, konfirmasi, sengketa, dan keamanan
