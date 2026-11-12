# Rencana & Panduan Step-by-Step Deployment ke VPS Hostinger dari Repository GitHub Anda

Dokumen ini adalah panduan lengkap langkah-demi-langkah dari awal (*from scratch*) agar VPS Hostinger Anda langsung terhubung dan membaca data dari repository GitHub Anda sendiri:  
**`https://github.com/wendra08/Samarinda-Hash-House-Harriers.git`**

---

## 1. Konsep & Arsitektur

```mermaid
flowchart TD
    subgraph Komputer Lokal Anda
        LocalCode[Kode Hasil Revisi di Laptop] -->|git push| MyGitHub[GitHub: wendra08/Samarinda-Hash-House-Harriers]
    end

    subgraph VPS Hostinger
        MyGitHub -->|git pull| AppDir[Folder Proyek SH3 di VPS]
        AppDir --> BackendApp[Backend Laravel: server-sh3.cloud]
        AppDir --> FrontendApp[Frontend Next.js: samarindahashhouseharriers.com]
        
        BackendApp --> DB[(Database MySQL)]
        FrontendApp --> PM2[PM2 Process Manager]
    end
```

### Jawaban atas Pertanyaan Anda:
> **"Apakah bisa Hostinger langsung membaca file dari repo-ku aja?"**  
> **BISA SEKALI.** Kita hanya perlu mengganti alamat sumber Git di VPS dari repo teman Anda ke repo Anda (`wendra08/Samarinda-Hash-House-Harriers.git`). Setelah itu, setiap kali Anda membuat pembaruan, VPS akan selalu membaca dan mengambil kode dari repo Anda.

---

## 2. Rincian Langkah Step-by-Step (Dari Awal Sampai Selesai)

---

### TAHAP 1: Simpan & Unggah Kode Revisi Terbaru dari Komputer Lokal ke GitHub Anda

Jalankan perintah ini di **Terminal komputer Anda** (di folder `d:\GPE Wendra\sh3`):

```bash
# 1. Pastikan semua file revisi masuk ke staging
git add .

# 2. Buat commit catatan perubahan
git commit -m "feat: finalize organization structure, admin pagination, and clean dummy data"

# 3. Unggah ke repository GitHub Anda
git push origin main
```
*Pastikan proses push berhasil ke `https://github.com/wendra08/Samarinda-Hash-House-Harriers.git`.*

---

### TAHAP 2: Buka Terminal VPS Hostinger

Anda bisa membuka terminal VPS dengan salah satu cara berikut:

1. **Cara Paling Mudah (Lewat Web Browser Hostinger):**
   * Login ke [hpanel.hostinger.com](https://hpanel.hostinger.com).
   * Klik menu **VPS** -> Pilih VPS Anda.
   * Klik tombol **"Browser Terminal"** (layar hitam terminal akan langsung terbuka di browser).
2. **Atau Lewat PowerShell / CMD Windows:**
   ```bash
   ssh root@[IP_VPS_HOSTINGER]
   ```
   *(Masukkan password VPS Anda saat diminta).*

---

### TAHAP 3: Ubah Sumber Repository di VPS ke Repo GitHub Anda

Setelah layar hitam terminal VPS terbuka, jalankan perintah ini:

#### 1. Masuk ke folder proyek website di VPS
```bash
cd /var/www/sh3
```
*(Catatan: Jika teman Anda dulu menamainya dengan folder lain, Anda bisa ketik `ls /var/www` untuk melihat nama foldernya, misalnya `cd /var/www/samarinda-hash`).*

#### 2. Cek remote repository saat ini (milik teman Anda)
```bash
git remote -v
```
Output akan menampilkan URL repo teman Anda.

#### 3. Arahkan ke repository Anda
Ganti URL remote ke repository Anda dengan perintah:
```bash
git remote set-url origin https://github.com/wendra08/Samarinda-Hash-House-Harriers.git
```

Verifikasi bahwa sudah berubah:
```bash
git remote -v
```
*Output sekarang harus menampilkan `wendra08/Samarinda-Hash-House-Harriers.git`.*

#### 4. Tarik kode terbaru dari repo Anda
```bash
git fetch origin
git checkout main
git pull origin main
```

> **Tips Jika Repo Private:**  
> Jika repo disetel *Private* dan terminal meminta login:
> * **Username**: `wendra08`
> * **Password**: Masukkan **GitHub Personal Access Token (PAT)** Anda (bukan password login biasa).

---

### TAHAP 4: Update Backend Laravel (`server-sh3.cloud`)

Masih di dalam terminal VPS, masuk ke folder backend:

```bash
cd /var/www/sh3/backend

# 1. Update paket dependensi composer
composer install --no-dev --optimize-autoloader

# 2. Jalankan migrasi database (jika ada tabel baru)
php artisan migrate --force

# 3. Sinkronkan 19 pengurus organisasi ke database produksi
php artisan db:seed --class=OrganizationMemberSeeder --force

# 4. Bersihkan seluruh cache lama agar template pagination baru terbaca
php artisan view:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache

# 5. Pastikan hak akses folder storage aman
chown -R www-data:www-data storage bootstrap/cache
chmod -R 775 storage bootstrap/cache
```

---

### TAHAP 5: Update & Re-build Frontend Next.js (`samarindahashhouseharriers.com`)

Pindah ke folder frontend di VPS:

```bash
cd /var/www/sh3/frontend

# 1. Install dependensi frontend
npm install

# 2. Kompilasi build Next.js dengan kode terbaru
npm run build

# 3. Muat ulang proses Next.js di PM2
pm2 restart all
```

---

### TAHAP 6: Buat Script Auto-Deploy 1-Klik (Opsional tapi Sangat Berguna)

Agar di masa depan Anda tidak perlu mengetik banyak perintah lagi setiap kali ada revisi, kita buatkan satu file script otomatis di VPS.

Di terminal VPS, ketik:
```bash
nano /var/www/sh3/deploy.sh
```

Tempelkan script berikut:
```bash
#!/bin/bash
set -e

echo "=== 1. PULLING LATEST CODE FROM GITHUB ==="
cd /var/www/sh3
git pull origin main

echo "=== 2. UPDATING BACKEND ==="
cd /var/www/sh3/backend
composer install --no-dev --optimize-autoloader
php artisan migrate --force
php artisan db:seed --class=OrganizationMemberSeeder --force
php artisan view:clear
php artisan cache:clear
php artisan config:cache
php artisan route:cache

echo "=== 3. BUILDING FRONTEND ==="
cd /var/www/sh3/frontend
npm install
npm run build
pm2 restart all

echo "=== DEPLOYMENT COMPLETED SUCCESSFULLY ==="
```

Simpan file dengan menekan `Ctrl + O`, lalu `Enter`, lalu keluar dengan `Ctrl + X`.  
Beri izin eksekusi:
```bash
chmod +x /var/www/sh3/deploy.sh
```

**Mulai saat ini, setiap kali Anda selesai push revisi dari laptop, Anda cukup mengetik satu perintah ini di terminal VPS:**
```bash
/var/www/sh3/deploy.sh
```
Maka VPS akan otomatis menarik kode terbaru dari GitHub Anda, memperbarui database, me-rebuild frontend, dan me-restart server secara otomatis!

---

## 3. Rencana Verifikasi (Testing Pasca Deployment)

Setelah seluruh langkah di atas dijalankan:

1. **Uji Admin (`https://server-sh3.cloud/admin`)**:
   * Login ke dashboard.
   * Buka **Struktur Organisasi**: Pastikan ke-19 anggota pengurus tampil urut (1 s/d 19).
   * Buka **Peserta**: Pastikan tombol navigasi nomor halaman (1, 2, 3, Next) muncul dan berfungsi normal.
   * Buka **Daftar Pembayaran**: Pastikan riwayat pembayaran bersih dari invoice dummy merchandise.
   * Buka **Events**: Pastikan tabel event kosong dan siap diisi event baru.

2. **Uji User (`https://samarindahashhouseharriers.com`)**:
   * Buka halaman utama: Pastikan event section menampilkan empty state ramah tanpa error.
   * Buka menu `/about`: Buka tabel struktur organisasi dan coba klik **Page 2** — pastikan halaman tidak me-refresh dan tidak melompat ke atas website.
