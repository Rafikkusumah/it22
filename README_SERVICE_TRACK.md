# 📋 Service Track - Dokumentasi Fitur

## Gambaran Umum

Service Track adalah modul baru dalam IT Loan System yang memungkinkan admin untuk melacak status layanan perbaikan dan pemeliharaan perangkat IT. Sistem ini mencatat setiap tahap proses service dari input data awal hingga penyelesaian.

---

## 🚀 Fitur Utama

### 1. **Input Service Ticket**

- Admin dapat membuat tiket service baru dengan informasi:
  - Nama user
  - Divisi/departemen
  - Kode inventory
  - Jenis barang
  - Serial Number (SN)
  - Detail keluhan/masalah

### 2. **Tracking Status Bertahap**

Service ticket akan melalui beberapa tahap status:

- **Input Data** - Data baru diinput oleh admin
- **Waiting TISA** - Menunggu proses TISA
- **Waiting ITRF** - Menunggu proses ITRF
- **Waiting Courier Pickup** - Menunggu kurir mengambil barang
- **In Service** - Barang sedang di-service oleh vendor
- **Closed** - Tiket selesai dan ditutup

### 3. **Management Dashboard**

Halaman dashboard menampilkan:

- Statistik keseluruhan (total, active, closed tickets)
- List semua service tickets dengan filter dan search
- Tombol untuk membuat ticket baru
- Quick access ke detail ticket

### 4. **Detail & Update Status**

Setiap ticket memiliki halaman detail yang menampilkan:

- Informasi lengkap ticket
- Timeline history semua perubahan status
- Tombol untuk update status ke tahap berikutnya
- Input field untuk nama vendor (saat service dimulai)

### 5. **Reporting**

Fitur report yang komprehensif:

- Statistik keseluruhan service
- Breakdown per status
- Breakdown per divisi
- Detailed report dengan data lengkap
- Export ke CSV untuk analisis lebih lanjut

---

## 📂 File-File yang Ditambahkan

```
├── service_form.php            # Form input service ticket baru
├── service_management.php      # Dashboard service tracking
├── service_detail.php          # Halaman detail dan update status
├── service_report.php          # Halaman report dan statistik
├── setup_service_db.php        # Script setup database
├── service_schema.sql          # Schema SQL (untuk referensi)
└── README_SERVICE_TRACK.md     # Dokumentasi ini
```

### File yang Dimodifikasi:

- `index.php` - Tambahan section Service Track dengan link
- `admin_dashboard.php` - Tambahan menu Service Track di sidebar dan widget statistik

---

## 🔧 Setup & Instalasi

### Step 1: Jalankan Database Setup

1. Buka browser dan akses: `http://your-domain/it2/setup_service_db.php`
2. Klik tombol "Setup Database"
3. Tunggu hingga proses selesai
4. Sistem akan otomatis redirect ke dashboard

### Step 2: Verifikasi

1. Login ke Admin Dashboard
2. Di sidebar, akan muncul menu baru:
   - **Service Track** - Untuk manage service tickets
   - **Service Report** - Untuk melihat laporan
3. Selesai!

---

## 💡 Cara Penggunaan

### Membuat Service Ticket Baru

1. **Via Admin Dashboard**
   - Pilih "Service Track" di sidebar
   - Klik "Buat Service Ticket"
   - Isi form dengan data lengkap dan klik submit

2. **Via Homepage**
   - Pada halaman utama (index.php), ada section "Service Track"
   - Klik "Buka Service Track"
   - Sama seperti di atas

### Update Status Service

1. Buka "Service Track" > "Service Management"
2. Cari ticket yang ingin diupdate
3. Klik "Detail"
4. Di bagian "Aksi Berikutnya", klik tombol sesuai status berikutnya:
   - **Mark: TISA Completed** - Jika TISA selesai
   - **Mark: ITRF Completed** - Jika ITRF selesai
   - **Mark: Courier Pickup** - Jika kurir sudah pickup
   - **Start Service** - Input nama vendor lalu mulai service
   - **Mark: Service Completed & Close Ticket** - Selesaikan service dan tutup ticket

### Melihat Report

1. Navigasi ke "Service Report" di sidebar
2. Pilih range tanggal yang ingin dilaporkan
3. Lihat statistik dan breakdown:
   - Total tickets, closed, active
   - Status breakdown dengan percentage
   - Division breakdown
   - Detailed report table
4. Klik "Export CSV" untuk download data

---

## 📊 Database Schema

### Tabel: `service_tickets`

```sql
- id (INT PRIMARY KEY)
- ticket_number (VARCHAR 50, UNIQUE)
- user_name (VARCHAR 100)
- division (VARCHAR 100)
- inventory_code (VARCHAR 50)
- item_type (VARCHAR 100)
- serial_number (VARCHAR 100)
- complaint (TEXT)
- status (ENUM: 'Input Data', 'Waiting TISA', 'Waiting ITRF', 'Waiting Courier Pickup', 'In Service', 'Closed')
- vendor_name (VARCHAR 100)
- created_by (INT)
- created_at (TIMESTAMP)
- closed_at (TIMESTAMP)
- updated_at (TIMESTAMP)
```

### Tabel: `service_logs`

```sql
- id (INT PRIMARY KEY)
- service_ticket_id (INT, FOREIGN KEY)
- stage (VARCHAR 50)
- stage_name (VARCHAR 100)
- completed_date (TIMESTAMP)
- notes (TEXT)
- updated_by (INT)
- created_at (TIMESTAMP)
```

---

## 🎯 Workflow Umum

```
┌─────────────────┐
│   Input Data    │ ← Admin membuat ticket baru
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│ Waiting TISA    │ ← TISA melakukan pengecekan
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│ Waiting ITRF    │ ← ITRF melakukan pengecekan
└────────┬────────┘
         │
         ▼
┌────────────────────────┐
│ Waiting Courier Pickup │ ← Kurir pickup barang
└────────┬───────────────┘
         │
         ▼
┌──────────────────┐
│  In Service      │ ← Vendor melakukan service
└────────┬─────────┘
         │
         ▼
┌────────────────┐
│    Closed      │ ← Admin menutup tiket setelah service selesai
└────────────────┘
```

---

## 📈 Statistik & Monitoring

Dashboard menampilkan:

- **Total Tickets** - Jumlah seluruh service tickets
- **Active Tickets** - Ticket yang masih dalam proses
- **Closed Tickets** - Ticket yang sudah selesai
- **Avg Days to Close** - Rata-rata waktu penyelesaian (dari report)

---

## 🔐 Keamanan

- Hanya admin yang dapat mengakses fitur ini
- Session checking diterapkan pada semua halaman
- Input sanitization untuk mencegah SQL injection
- Prepared statements untuk query database

---

## 🐛 Troubleshooting

### Setup Database Gagal

- Pastikan user MySQL memiliki privilege `CREATE TABLE`
- Cek koneksi database di config.php
- Pastikan database `it_loan_system` sudah ada

### Tidak bisa mengakses Service Track

- Login sebagai admin terlebih dahulu
- Restart browser jika perlu
- Clear cache browser

### Data tidak tampil

- Verifikasi setup database sudah dijalankan
- Check browser console untuk error messages
- Periksa database connection

---

## 📝 Catatan Tambahan

- **Ticket Number** otomatis generate dengan format: `SVC-YYYYMMDDHHmmss-XXXX`
- **Timeline** mencatat semua perubahan status dengan timestamp dan notes
- **Export CSV** dapat digunakan untuk reporting dan analisis lebih lanjut
- **Search** mendukung pencarian berdasarkan: ticket number, nama user, inventory code

---

## 🎓 Tips & Best Practice

1. **Rutin Monitor Dashboard** - Cek statistik service tickets secara berkala
2. **Update Status Tepat Waktu** - Segera update status saat tahap selesai
3. **Gunakan Vendor Name** - Input nama vendor untuk tracking lebih baik
4. **Regular Reports** - Generate report bulanan untuk analisis
5. **Bersihkan Data Lama** - Archive ticket lama jika sudah tidak diperlukan

---

## 📞 Support

Jika ada pertanyaan atau masalah, hubungi administrator sistem.

---

**Versi:** 1.0  
**Dibuat:** Maret 2026  
**Status:** Active
