# Panduan Deployment & Update Website SH3 ke Server Live

Panduan langkah-demi-langkah untuk memperbarui (*deploy update*) seluruh revisi terbaru dari lokal ke VPS Hostinger yang sudah berjalan live dengan domain:
* **Backend / Admin**: `https://server-sh3.cloud`
* **Frontend / User**: `https://samarindahashhouseharriers.com`

---

## 1. Arsitektur Domain yang Sedang Berjalan

```mermaid
flowchart LR
    subgraph Live Domain
        AdminDomain[server-sh3.cloud] -->|Backend API & Admin Panel| Laravel[Laravel 11/12 Backend]
        UserDomain[samarindahashhouseharriers.com] -->|Next.js Frontend Publik| Next[Next.js Production via PM2]
    end
    
    subgraph Update Flow
        Local[Komputer Lokal SH3] -->|1. Git Commit & Push| GitHub[GitHub: wendra08/Samarinda-Hash-House-Harriers]
        GitHub -->|2. Git Pull di VPS| VPS[VPS Hostinger]
        VPS -->|3. Build & Restart| Laravel
        VPS -->|3. Build & Restart| Next
    end
```

---

## 2. Langkah-Langkah Deployment / Update ke Server Live

Karena server sudah aktif (*go-live*), proses pembaruan kode dilakukan dalam 3 tahap utama:

### Tahap 1: Simpan & Push Kode Terbaru dari Komputer Lokal ke GitHub

Di terminal komputer Anda (folder proyek `d:\GPE Wendra\sh3`):

```bash
# 1. Cek perubahan file
git status

# 2. Tambahkan semua perubahan revisi (organisasi, payment, event cleanup, pagination, seeder)
git add .

# 3. Buat commit
git commit -m "feat: sync 19 organization members, cleanup dummy events & payments, fix admin pagination"

# 4. Push ke GitHub repository
git push origin main
```

---

### Tahap 2: Masuk ke VPS Hostinger (SSH)

Buka terminal di komputer Anda dan login ke VPS Hostinger:

```bash
ssh root@[IP_VPS_HOSTINGER]
```
*(Atau Anda bisa menggunakan menu **Browser Terminal / Web SSH** langsung dari dashboard Hostinger VPS).*

---

### Tahap 3: Update & Refresh Backend (Laravel di `server-sh3.cloud`)

Masuk ke folder backend di VPS (biasanya di `/var/www/sh3/backend` atau sesuai folder yang sudah ada di VPS Anda):

```bash
# Masuk ke folder backend
cd /var/www/sh3/backend   # (sesuaikan jika nama foldernya berbeda)

# 1. Ambil kode terbaru dari GitHub
git pull origin main

# 2. Update dependensi PHP (jika ada perubahan)
composer install --no-dev --optimize-autoloader

# 3. Jalankan migrasi dan sinkronisasi struktur organisasi
php artisan migrate --force
php artisan db:seed --class=OrganizationMemberSeeder --force

# 4. Bersihkan dan perbarui cache view & konfigurasi
php artisan view:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache

# 5. Pastikan permission folder storage tetap aman
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

---

### Tahap 4: Update & Re-build Frontend (Next.js di `samarindahashhouseharriers.com`)

Masuk ke folder frontend di VPS:

```bash
# Masuk ke folder frontend
cd /var/www/sh3/frontend   # (sesuaikan path foldernya)

# 1. Ambil kode frontend terbaru
git pull origin main

# 2. Install dependensi (jika ada paket baru)
npm install

# 3. Pastikan file .env.production mengarah ke domain backend Anda
# NEXT_PUBLIC_API_URL=https://server-sh3.cloud/api/v1
# NEXT_PUBLIC_BASE_ASSET_URL=https://server-sh3.cloud/storage

# 4. Build ulang aplikasi Next.js
npm run build

# 5. Restart proses Next.js di PM2
pm2 restart all
# atau: pm2 restart sh3-frontend
```

---

## 3. Checklist Verifikasi Setelah Update di Server Live

Setelah langkah-langkah di atas selesai dijalankan:

1. [ ] **Cek Admin (`https://server-sh3.cloud/admin`)**:
   * Buka menu **Struktur Organisasi**: Pastikan ke-19 nama pengurus tampil urut (dari Hash Master Minardi Soetomo sampai Glen Mario).
   * Buka menu **Peserta**: Pastikan tombol pagination (Page 1, 2, 3 dan Next) sudah muncul dan bisa diklik.
   * Buka menu **Daftar Pembayaran**: Pastikan transaksi dummy merchandise (QRIS 30/10/2026) sudah bersih.
   * Buka menu **Events**: Pastikan tabel event bersih dan siap diisi.

2. [ ] **Cek User (`https://samarindahashhouseharriers.com`)**:
   * Buka halaman utama: Pastikan event section menampilkan empty state yang ramah tanpa error.
   * Buka halaman `/about`: Pastikan tabel struktur organisasi menampilkan 19 anggota dan pagination page 2 bisa diklik tanpa melompat ke atas website.
