# Kasir Cerdas - Smart POS & Attendance System

Backend system untuk aplikasi kasir cerdas dengan fitur absensi karyawan.

## Fitur Utama

### 1. Point of Sale (POS)
- Manajemen Produk (CRUD)
- Manajemen Kategori
- Transaksi Penjualan
- Manajemen Pelanggan
- Loyalty Points
- Laporan Penjualan
- Dashboard Analytics

### 2. Attendance System
- Check-in/Check-out dengan foto
- Manajemen Shift Kerja
- Penjadwalan Shift Karyawan
- Tracking waktu kerja & lembur
- Perhitungan keterlambatan otomatis
- Laporan kehadiran
- Pengajuan cuti/izin
- Approval cuti

## Database Schema

### Tables POS:
- `users` - Data pengguna (admin, cashier)
- `categories` - Kategori produk
- `products` - Data produk
- `customers` - Data pelanggan
- `transactions` - Transaksi penjualan
- `transaction_details` - Detail item transaksi

### Tables Attendance:
- `shifts` - Master shift kerja
- `user_shifts` - Penjadwalan shift per karyawan
- `attendances` - Record check-in/check-out
- `leaves` - Pengajuan cuti/izin

## API Endpoints

### Authentication
- `POST /api/register` - Register user baru
- `POST /api/login` - Login
- `POST /api/logout` - Logout
- `GET /api/me` - Get user info

### Dashboard
- `GET /api/dashboard` - Dashboard data

### Categories
- `GET /api/categories` - List kategori
- `POST /api/categories` - Create kategori
- `GET /api/categories/{id}` - Detail kategori
- `PUT /api/categories/{id}` - Update kategori
- `DELETE /api/categories/{id}` - Delete kategori

### Products
- `GET /api/products` - List produk
- `POST /api/products` - Create produk
- `GET /api/products/{id}` - Detail produk
- `PUT /api/products/{id}` - Update produk
- `DELETE /api/products/{id}` - Delete produk
- `GET /api/products/barcode/{barcode}` - Cari by barcode
- `GET /api/products/low-stock` - Produk stok rendah

### Customers
- `GET /api/customers` - List pelanggan
- `POST /api/customers` - Create pelanggan
- `GET /api/customers/{id}` - Detail pelanggan
- `PUT /api/customers/{id}` - Update pelanggan
- `DELETE /api/customers/{id}` - Delete pelanggan
- `GET /api/customers/phone/{phone}` - Cari by phone

### Transactions
- `GET /api/transactions` - List transaksi
- `POST /api/transactions` - Create transaksi
- `GET /api/transactions/{id}` - Detail transaksi
- `GET /api/transactions/today-sales` - Penjualan hari ini
- `POST /api/transactions/sales-report` - Laporan penjualan

### Shifts
- `GET /api/shifts` - List shift
- `POST /api/shifts` - Create shift
- `GET /api/shifts/{id}` - Detail shift
- `PUT /api/shifts/{id}` - Update shift
- `DELETE /api/shifts/{id}` - Delete shift

### User Shifts
- `GET /api/user-shifts` - List jadwal shift
- `POST /api/user-shifts` - Assign shift
- `POST /api/user-shifts/bulk-assign` - Assign shift bulk
- `GET /api/user-shifts/my-schedule` - Jadwal saya
- `PUT /api/user-shifts/{id}` - Update jadwal
- `DELETE /api/user-shifts/{id}` - Delete jadwal

### Attendances
- `GET /api/attendances` - List absensi
- `POST /api/attendances/check-in` - Check-in
- `POST /api/attendances/{id}/check-out` - Check-out
- `GET /api/attendances/my-attendance` - Absensi saya
- `GET /api/attendances/today` - Absensi hari ini
- `POST /api/attendances/report` - Laporan absensi
- `PUT /api/attendances/{id}` - Update absensi
- `DELETE /api/attendances/{id}` - Delete absensi

### Leaves
- `GET /api/leaves` - List cuti
- `POST /api/leaves` - Ajukan cuti
- `GET /api/leaves/my-leaves` - Cuti saya
- `GET /api/leaves/{id}` - Detail cuti
- `POST /api/leaves/{id}/approve` - Approve cuti
- `POST /api/leaves/{id}/reject` - Reject cuti
- `POST /api/leaves/{id}/cancel` - Cancel cuti
- `DELETE /api/leaves/{id}` - Delete cuti

## Setup Instructions

1. Install dependencies:
```bash
composer install
```

2. Copy environment file:
```bash
copy .env.example .env
```

3. Generate application key:
```bash
php artisan key:generate
```

4. Configure database di `.env`:
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=kasir_cerdas
DB_USERNAME=root
DB_PASSWORD=
```

5. Run migrations:
```bash
php artisan migrate
```

6. Seed database:
```bash
php artisan db:seed
```

7. Start server:
```bash
php artisan serve
```

## Default Users

Admin:
- Email: admin@kasircerdas.com
- Password: password

Cashier 1:
- Email: kasir1@kasircerdas.com
- Password: password

Cashier 2:
- Email: kasir2@kasircerdas.com
- Password: password

## Default Shifts

- Shift Pagi: 08:00 - 16:00
- Shift Siang: 14:00 - 22:00
- Shift Malam: 22:00 - 06:00

Tolerance keterlambatan: 15 menit

## Tech Stack

- Laravel 11
- MySQL
- Laravel Sanctum (Authentication)
- RESTful API

## Integration dengan Flutter (bakmi)

Backend ini dapat diintegrasikan dengan aplikasi Flutter untuk:
- Mobile POS application
- Mobile attendance tracking
- Barcode scanner untuk produk
- Photo capture untuk check-in/check-out
- Real-time notifications

## Features Highlights

### Smart Attendance:
- ✅ Face photo verification pada check-in/out
- ✅ GPS location tracking
- ✅ Automatic late calculation
- ✅ Overtime tracking
- ✅ Shift scheduling
- ✅ Leave management
- ✅ Comprehensive reports

### Smart POS:
- ✅ Fast barcode scanning
- ✅ Customer loyalty points
- ✅ Low stock alerts
- ✅ Sales analytics
- ✅ Multi-payment methods
- ✅ Invoice generation
- ✅ Discount management
