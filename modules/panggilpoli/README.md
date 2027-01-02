# Panggil Poli — uji SIMGoS Dev

## Isi PR manual

Dari repositori Plus, sertakan `config/web.php`, `config/params.php` dan seluruh `modules/panggilpoli/`. Jangan sertakan `params_local.php`, kredensial, data pasien, atau perubahan lain. Submodul tidak membutuhkan berkas dari aplikasi mandiri. Menu `803003` tetap memakai `/panggil-poli`; tidak perlu mendaftarkan ulang atau menjalankan migrasi.

## Sebelum mengaktifkan aksi

1. Pastikan lingkungan yang dipasang **Dev terisolasi**, termasuk layanan autentikasi, database dan monitor. Modul memakai `db_simgos` (konfigurasi `simgosDb`) untuk semua operasi, **bukan** `db_simgos_read`. Pastikan hak menu di halaman utama dan di database ini konsisten. Hentikan jika database atau konsumen panggilan tersambung ke layanan operasional.
2. Gunakan sesi SIMGoS asli dengan akses menu dan poli rawat jalan yang terpetakan HFIS. `localSession` ditolak (403). Buka dari Plus. Cek akses ruangan, jadwal dan antrean hari ini (WIB) dalam mode hanya baca. Jangan aktifkan debug di lingkungan yang memuat data pasien.
3. Periksa skema SIMGoS dan dukungan transaksi/row lock InnoDB. Akun aplikasi memerlukan baca tabel terkait di `aplikasi`, `master`, `regonline` dan `pendaftaran`, izin penguncian baris sesuai versi DB, UPDATE jam/status `regonline.hfis_ruangan_cokro`, INSERT dan UPDATE status `pendaftaran.panggilan_antrian_ruangan`. Batasi hak sesuai kebutuhan. Status dan jam tersimpan pada **baris jadwal HFIS**, bukan salinan per tanggal. Catat nilai semula agar bisa dipulihkan.
4. Hanya setelah verifikasi, tambahkan `'panggilPoliAllowWrites' => true,` ke array konfigurasi lokal server Dev (`config/params_local.php`, jangan commit). Gunakan boolean, bukan string. Muat ulang petugas dan TV. Tanpa opsi ini semua POST, termasuk konfirmasi suara, ditolak.

## Uji penerimaan

- Gunakan poli dan antrean uji khusus, bukan pasien aktif. Verifikasi filter nomor/RM/nama, tab dan jumlah, jam, status 1–5, serta penolakan saat jadwal kosong, dokter belum hadir, kunjungan selesai atau ruangan tidak berhak.
- Pilih jadwal, simpan **Sudah Hadir**, muat ulang dan cek jam/status. Tombol **Buka Display Poli** membuka `http://194.169.46.193/gos2_plus/web/site/display-antrian-poli?dokter=…` dengan `KD_DOKTER` jadwal terpilih. Pastikan display eksternal memakai data Dev sebelum uji. Gunakan **Win + P → Extend** dan izinkan popup serta pengelolaan jendela. Plus memprioritaskan monitor non-utama dan mengisi area kerjanya. Jika deteksi layar tidak tersedia (umumnya pada HTTP selain localhost), izin ditolak atau belum diberikan setelah 5 detik, popup memakai layar saat ini. Pindahkan jendela aktif dengan **Win + Shift + ←/→** bila perlu. Untuk layar penuh sesungguhnya gunakan **F11** atau kontrol halaman tujuan; Plus tidak dapat memaksa fullscreen halaman eksternal.
- Display internal terpisah tetap tersedia di `/panggil-poli/display?ruangan=…` dengan sesi SIMGoS dan izin ruangan. Gunakan satu monitor bersuara per poli dan matikan konsumen panggilan lain selama uji. Untuk display internal, aktifkan suara lokal bahasa Indonesia pada perangkat dan klik tombol suara.
- Uji panggil per baris, berikutnya, lalu panggil ulang setelah suara selesai. Periksa urutan nomor, prioritas yang belum dipanggil dan penolakan duplikasi saat masih menunggu. Display memperbarui panggilan dari status 1 ke 2 **setelah** suara selesai; itu bukan status selesai dilayani. Panggilan terkait dengan ruangan, bukan ID dokter; jika beberapa dokter hadir, monitor menampilkan jadwal hadir pertama berdasarkan jam. Tidak ada jaminan suara hanya sekali antarperangkat.
- Periksa kembali setelah sesi habis. Setelah uji, pulihkan jam/status jadwal uji, matikan opsi tulis dan muat ulang kedua layar. Menonaktifkan opsi tidak membatalkan panggilan yang sudah dicatat.
