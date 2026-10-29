# Poin member dan sponsor

## Alur admin
- Admin full access membuka **Poin & Ranking** untuk mengatur rupiah per poin dan batas tier. Default Rp25.000, Bronze 0?100, Silver 101?200, Gold 201 ke atas (termasuk di atas 500). Ranking sepanjang waktu.
- Konfirmasi pembayaran event, membership, atau merchandise melalui menu Payments. Hanya nominal uang yang benar-benar dikonfirmasi menjadi poin member; pembayaran nol tidak menghasilkan poin. Akun participant diperlukan; tamu tanpa akun tidak mendapatkan poin.
- Admin full access, bendahara, atau sponsor mencatat kontribusi uang/barang di **Poin & Ranking**. Pilih sponsor, event opsional, profil member penerima opsional, nilai rupiah, referensi unik, dan keterangan. Nilai barang ditetapkan admin. Pencatatan berarti kontribusi telah diterima/diverifikasi.
- Kontribusi adalah transaksi terpisah dari data master logo sponsor dan tier sponsorship acara. Mengedit logo/nilai master tidak mengkreditkan poin lagi.
- Salah input kontribusi: batalkan dengan alasan, lalu buat catatan pengganti dengan referensi berbeda. Tidak menghapus riwayat.
- Harga penukaran merchandise: isi poin per unit dan tambahan uang per unit. Tambahan uang 0 memungkinkan pembayaran penuh dengan poin. Pengaturan penukaran berbeda dari kurs perolehan poin.

## Perhitungan
Sisa rupiah diakumulasi: Rp60.000 menghasilkan 2 poin + sisa Rp10.000; pembayaran berikut Rp15.000 menghasilkan 1 poin. Akumulasi uang disimpan dalam integer sen. Bucket member dan sponsor terpisah. Ranking sponsor mengakumulasi kontribusi per sponsor; profil member mengakumulasi kontribusi sponsor yang ditujukan kepadanya. Saldo yang dapat dibelanjakan digabung.

Kurs dicatat pada setiap transaksi. Mengubah kurs tidak mengubah poin lama. Sisa nominal uang mengikuti kurs yang berlaku saat transaksi berikutnya. Tier memakai puncak perolehan poin member + sponsor dan tidak menurun karena belanja. Ranking member memakai perolehan member bersih, ranking sponsor memakai kontribusi sponsor bersih, tanpa pengurangan belanja. Nilai sama mendapat peringkat sama.

Poin dipotong atomik saat membuat pesanan. Pembatalan/penolakan/refund mengembalikan poin penukaran satu kali. Refund pembayaran mengoreksi poin perolehan dan sisa nominalnya; jika poin sudah dipakai, kekurangan disimpan sebagai koreksi yang ditutup oleh perolehan berikutnya, sehingga saldo belanja tidak negatif. Tier pencapaian dipertahankan. Setelah koreksi, sisa nominal dapat negatif sementara karena sebagian sisa telah digunakan pada transaksi berikutnya.

## Batas peluncuran
Tidak ada pengkreditan massal transaksi lama secara otomatis. Fitur berlaku untuk konfirmasi pembayaran baru dan kontribusi yang dicatat setelah migrasi. Jangan mengonfirmasi ulang pembayaran lama untuk membuat poin; jika kelak diperlukan backfill, gunakan proses terpisah yang diaudit.

API autentikasi: GET /api/v1/rewards (ringkasan + riwayat sendiri), GET /api/v1/rewards/rankings?category=member|sponsor, POST /api/v1/merchandise/order dengan use_points boolean. Nilai harga/poin dihitung server; klien tidak mengirim jumlah poin untuk dikreditkan.


## Pengajuan sponsor oleh member
- Buka halaman major event, bagian **Sponsor**, lalu **Jadi Sponsor Acara Ini**. Login dapat dilakukan langsung di bagian tersebut.
- Nama sponsor/usaha, WhatsApp, jenis kontribusi, nominal uang atau taksiran barang opsional, rincian, logo opsional, dan bukti opsional. Event serta pemilik akun ditentukan server. Bukti disimpan privat dan hanya petugas verifikasi dapat membukanya.
- Hanya satu pengajuan pending per member per event. UUID request mencegah retry jaringan membuat duplikat. Pengajuan baru ditutup setelah acara selesai; riwayat tetap bisa dibaca pemiliknya.
- Menu admin **Pengajuan Sponsor** tersedia untuk admin full access, bendahara, dan admin sponsor. Pengajuan pending belum menghasilkan poin atau sponsor publik.
- Persetujuan bertahap: tahap 1 oleh Admin Sponsor menetapkan tier acara (Platinum/Gold/Silver/Mitra) dan data sponsor; tahap 2 oleh Bendahara menetapkan nilai rupiah terverifikasi serta memastikan uang/barang telah diterima. Untuk sponsor lama, pilih data sponsor yang sama agar ranking tidak terpecah. Default membuat sponsor baru menggunakan nama/logo pengajuan, hanya untuk event terkait.
- Hanya persetujuan akhir Bendahara yang membuat satu kontribusi berreferensi SPONSOR-APPLICATION-{id}, menghubungkan sponsor ke event, dan mengkreditkan poin ke akun pengaju. Pengulangan persetujuan tidak menambah kontribusi/poin lagi.
- Penolakan wajib memiliki alasan dan mengikuti petugas tahap aktif: Admin Sponsor saat pending, Bendahara saat pending_finance. Member melihat status dan alasan melalui **Pengajuan sponsor saya**, lalu dapat mengajukan ulang.
- Koreksi pengajuan yang sudah disetujui dilakukan dengan membatalkan kontribusi di Poin & Ranking. Status member menjadi Kontribusi dibatalkan; sponsor disembunyikan dari event jika tidak ada lagi kontribusi aktif pada event tersebut.
- Koordinasi penyerahan uang/barang menggunakan kontak panitia pada bagian Info. Bukti pada formulir bersifat opsional; admin tetap wajib memeriksa penerimaan sebelum menyetujui.

### Persetujuan bertahap
Status: pending (Admin Sponsor) -> pending_finance (Bendahara) -> approved. Penolakan pada kedua tahap menghasilkan rejected. Admin Full Access dapat menjalankan kedua tahap, tetapi tidak dapat langsung memberikan persetujuan akhir pada pengajuan pending.

Tahap pertama menyimpan sponsor_reviewed_by, sponsor_reviewed_at, sponsor_review_note, tier, dan pilihan sponsor. Belum ada sponsor baru, publikasi, kontribusi, atau poin. Bendahara tidak dapat mengubah tier/data sponsor hasil tahap pertama melalui payload persetujuan akhir. Tahap akhir menyimpan reviewed_by, reviewed_at, review_note, dan verified_value. Status dan catatan tiap tahap dapat dilihat member.

Pengajuan lama yang sudah approved dipertahankan sebagai riwayat alur lama. Migrasi tidak menciptakan tinjauan tahap pertama palsu dan tidak mengkreditkan poin ulang. Pengajuan pending lama masuk antrean Admin Sponsor.
