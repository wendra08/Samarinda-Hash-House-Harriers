# 🏃‍♂️ SH3 (Samarinda Hash House Harriers) — Event & Community Management System

[![Laravel](https://img.shields.io/badge/Laravel-13.x-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![Next.js](https://img.shields.io/badge/Next.js-16.x-000000?style=for-the-badge&logo=next.js&logoColor=white)](https://nextjs.org/)
[![React](https://img.shields.io/badge/React-19.x-61DAFB?style=for-the-badge&logo=react&logoColor=black)](https://react.dev/)
[![Tailwind CSS](https://img.shields.io/badge/Tailwind_CSS-v4-38B2AC?style=for-the-badge&logo=tailwind-css&logoColor=white)](https://tailwindcss.com/)
[![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=for-the-badge&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![Redis](https://img.shields.io/badge/Redis-7.x-DC382D?style=for-the-badge&logo=redis&logoColor=white)](https://redis.io/)
[![Docker](https://img.shields.io/badge/Docker-Enabled-2496ED?style=for-the-badge&logo=docker&logoColor=white)](https://www.docker.com/)

Platform terpadu untuk manajemen kegiatan, keanggotaan, tiket, dan operasional komunitas lari **Samarinda Hash House Harriers (SH3)**. Sistem ini menggabungkan portal publik berbasis **Next.js 16** dan sistem backend/administrasi berbasis **Laravel 13** dengan panel AdminLTE, REST API Sanctum, serta komunikasi data real-time via Laravel Reverb.

---

## 📑 Daftar Isi

- [Arsitektur Proyek](#-arsitektur-proyek)
- [Fitur Utama](#-fitur-utama)
- [Role-Based Access Control (RBAC)](#-role-based-access-control-rbac)
- [Tech Stack](#-tech-stack)
- [Struktur Direktori](#-struktur-direktori)
- [Panduan Instalasi & Menjalankan](#-panduan-instalasi--menjalankan)
  - [Opsi A: Docker Compose (Disarankan)](#opsi-a-docker-compose-backend--database)
  - [Opsi B: Development Manual (Lokal)](#opsi-b-development-manual-lokal)
- [Akun Default (Seeder)](#-akun-default-seeder)
- [Testing](#-testing)
- [Lisensi](#-lisensi)

---

## 🏛 Arsitektur Proyek

Repository ini mengadopsi struktur monorepo terpisah antara client portal dan server API/admin:

```mermaid
flowchart LR
    subgraph Client ["Client Tier (Port 3000)"]
        FE["Next.js 16 Web Portal\n(Public & Members)"]
    end

    subgraph Server ["Server Tier (Port 8000)"]
        BE["Laravel 13 Application"]
        Admin["AdminLTE 3 Dashboard"]
        API["RESTful API (v1 / Sanctum)"]
        Reverb["Laravel Reverb (WebSockets :8080)"]
    end

    subgraph Data ["Data & Cache Tier"]
        DB[("MySQL 8.0")]
        Cache[("Redis 7.x (Cache/Queue/Session)")]
    end

    FE -->|HTTP / Axios REST API| API
    FE -->|WebSockets| Reverb
    BE --> DB
    BE --> Cache
```

---

## ✨ Fitur Utama

### 1. 🌐 Portal Publik & Member (`frontend/`)
- **Event Discovery & Major Events**: Katalog event lari mingguan dan event besar (*Major Events*) lengkap dengan countdown, rute, dan kuota.
- **Pendaftaran Peserta**: Registrasi peserta member maupun guest runner dengan validasi identitas instan.
- **E-Ticket & QR Code**: Tiket digital dengan unduhan PDF otomatis (`jsPDF` / `@react-pdf/renderer`) dan barcode/QR code unik untuk check-in.
- **Portal Guest & Sponsor**: Area khusus pengelolaan kontribusi sponsor dan pelacakan event.
- **Galeri Dokumentasi**: Album foto kegiatan komunitas dengan antarmuka karusel yang responsif.
- **Katalog Merchandise**: Informasi dan pemesanan atribut/merchandise resmi SH3.
- **Profil & Riwayat Anggota**: Dashboard keanggotaan dan riwayat lari/kehadiran.

### 2. ⚙️ Dashboard Admin & Backend (`backend/`)
- **AdminLTE 3 Control Panel**: Panel administrasi lengkap dengan kontrol otorisasi granular.
- **Sistem Presensi QR Code & Sync Offline**:
  - Scanning QR code peserta di lokasi event.
  - Dukungan sinkronisasi data presensi dua arah (*sync-up* dan *sync-down*) untuk area dengan kendala sinyal.
- **Manajemen Keanggotaan & Paket Membership**: Pengaturan status member, masa aktif, dan tier membership plan.
- **Manajemen Keuangan & Konfirmasi Pembayaran**: Verifikasi bukti transfer tiket/event oleh bendahara.
- **Notifikasi Real-time**: Didukung oleh Laravel Reverb untuk pembaruan kuota, pendaftaran baru, dan status pembayaran langsung tanpa refresh.
- **Ekspor & Pelaporan**: Ekspor data peserta dan registrasi ke spreadsheet/PDF menggunakan OpenSpout & DomPDF.

---

## 👥 Role-Based Access Control (RBAC)

Sistem membagi wewenang ke dalam 9 role spesifik:

| Role | Deskripsi Tanggung Jawab | Akses Utama |
|---|---|---|
| `admin_full_access` | Super Administrator | Akses penuh seluruh sistem, user management, membership plan |
| `admin_laman` | Pengelola Konten Web | Kategori, sponsor, merchandise, galeri, struktur organisasi |
| `admin_member` | Manajemen Anggota | Pendaftaran peserta, master data member, verifikasi profil |
| `admin_bnh` | Divisi BNH | Monitoring event dan rekap data operasional |
| `organizer` | Panitia Pelaksana Event | Manajemen event, registrasi peserta, monitoring kuota |
| `bendahara` | Pengelola Keuangan | Konfirmasi pembayaran tiket, membership, dan rekap mutasi |
| `sponsor` | Manajemen Sponsor | Pemasangan banner dan pendataan kerja sama sponsor |
| `merchandise` | Divisi Merchandise | Manajemen katalog merchandise dan status pesanan |
| `gallery` | Dokumentasi & Media | Upload album foto dan liputan kegiatan lari |

---

## 🛠 Tech Stack

### Frontend
- **Framework**: Next.js 16.2 (React 19)
- **Styling**: Tailwind CSS v4
- **Komponen & UI**: `@base-ui/react`, `@heroicons/react`, `sweetalert2`
- **Media & PDF**: `jspdf`, `@react-pdf/renderer`, `embla-carousel-react`, `qrcode`
- **HTTP Client**: Axios

### Backend
- **Framework**: Laravel 13.8 (PHP ^8.3)
- **Authentication**: Laravel Sanctum (Token-based API) & Session-based Admin
- **Real-Time**: Laravel Reverb 1.11
- **Database & Cache**: MySQL 8.0 & Redis 7
- **Dokumentasi & Ekspor**: `barryvdh/laravel-dompdf`, `openspout/openspout`, `simplesoftwareio/simple-qrcode`
- **Background Worker**: Laravel Queue (Redis) & Task Scheduler

---

## 📁 Struktur Direktori

```text
sh3/
├── backend/                  # Laravel 13 Backend Application
│   ├── app/
│   │   ├── Http/Controllers/ # Admin Controllers & API Controllers (v1)
│   │   ├── Models/           # Eloquent Models (User, Event, Attendance, dll.)
│   │   └── Services/         # Business logic services
│   ├── config/               # Konfigurasi aplikasi, database, dan reverb
│   ├── database/             # Migrasi, factory, dan seeder sistem
│   ├── docker-compose.yml    # Konfigurasi container development & production
│   ├── routes/               # api.php, web.php, channels.php, console.php
│   └── tests/                # Unit & Feature Test Suite (PHPUnit)
│
├── frontend/                 # Next.js 16 Frontend Web Application
│   ├── public/               # Static assets & public icons
│   └── src/
│       ├── app/              # App Router Pages (events, major-events, members, etc.)
│       ├── components/       # Reusable UI Components
│       ├── contexts/         # React Contexts (Auth, State)
│       └── services/         # Axios API service integrations
│
├── .gitignore                # Global git ignore
└── README.md                 # Dokumentasi utama proyek
```

---

## 🚀 Panduan Instalasi & Menjalankan

### Opsi A: Docker Compose (Backend & Database)

Paling cepat dan disarankan untuk menyamakan environment:

```bash
# 1. Masuk ke direktori backend
cd backend

# 2. Build image aplikasi
docker compose build app

# 3. Jalankan container di background
docker compose up -d

# 4. Cek status container
docker compose ps
```

> **Catatan**: `docker-entrypoint.sh` akan secara otomatis menjalankan `migrate`, `db:seed` (idempotent), `storage:link`, queue worker, dan menjalankan server di port `8000`.

---

### Opsi B: Development Manual (Lokal)

#### 1. Setup Backend (Laravel)

```bash
cd backend

# Install dependensi PHP & Node
composer install
npm install

# Setup environment
cp .env.example .env
php artisan key:generate

# Konfigurasi koneksi MySQL & Redis di .env, kemudian jalankan:
php artisan migrate --seed
php artisan storage:link

# Jalankan server development
php artisan serve --port=8000
```

#### 2. Setup Frontend (Next.js)

Buka terminal baru:

```bash
cd frontend

# Install dependensi
npm install

# Buat file konfigurasi environment
cp .env.example .env.local
```

Pastikan `.env.local` mengarah ke URL backend:
```env
NEXT_PUBLIC_API_URL=http://localhost:8000/api/v1
NEXT_PUBLIC_STORAGE_URL=http://localhost:8000/storage
```

Jalankan server Next.js:
```bash
npm run dev
```

Buka browser:
- **Frontend Portal**: [http://localhost:3000](http://localhost:3000)
- **Backend Admin Panel**: [http://localhost:8000/login](http://localhost:8000/login)

---

## 🔑 Akun Default (Seeder)

Password default untuk semua akun seeder adalah: **`password`**

| Role | Email | Username |
|---|---|---|
| Admin Full Access | `admin.full@sh3.com` | `admin_full` |
| Admin Laman | `admin.laman@sh3.com` | `admin_laman` |
| Admin Member | `admin.member@sh3.com` | `admin_member` |
| Admin BNH | `admin.bnh@sh3.com` | `admin_bnh` |
| Organizer | `organizer@sh3.com` | `organizer` |
| Bendahara | `bendahara@sh3.com` | `bendahara` |
| Sponsor | `sponsor@sh3.com` | `sponsor` |
| Merchandise | `merchandise@sh3.com` | `merchandise` |
| Admin Gallery | `admin.gallery@sh3.com` | `gallery` |

---

## 🧪 Testing

Untuk menjalankan pengujian otomatis di backend:

```bash
cd backend
php artisan test
```

Atau di dalam Docker container:
```bash
docker exec -it sh3-app php artisan test
```

---

## 📄 Lisensi

Proyek ini dikembangkan khusus untuk komunitas **Samarinda Hash House Harriers (SH3)** di bawah lisensi [MIT](LICENSE).

