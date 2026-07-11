**Sistem Peringatan Dini Banjir Berbasis IoT (EWS Banjir)**
**Sistem Peringatan Dini Banjir (Early Warning System) berbasis Internet of Things (IoT) yang mengimplementasikan algoritma Decision Tree pada mikrokontroler (Edge Computing) dan menggunakan metode Threshold Ketinggian Air. Proyek ini dikembangkan dengan studi kasus di Desa Sitiarjo, Kabupaten Malang, untuk memberikan informasi peringatan dini secara real-time kepada masyarakat dan aparat desa dengan rata-rata latensi pengiriman data sebesar 1,44 detik.**

**Fitur Utama**
Edge Intelligence Decision Tree: Pemrosesan logika klasifikasi status sungai (Aman, Waspada, Siaga, Bahaya) dilakukan secara lokal di dalam ESP32 tanpa harus menunggu respons dari server.
Real-time Monitoring: Sinkronisasi data sensor secara instan menggunakan Firebase Realtime Database (RTDB).
Dashboard Interaktif: Antarmuka web responsif yang menampilkan grafik fluktuasi air live dan status cuaca menggunakan Laravel dan Chart.js.
Notifikasi Fisik Otomatis: Pemicu indikator LED dan sirine (Buzzer) secara mandiri di lokasi saat sistem mendeteksi status "BAHAYA".
Ekspor Laporan Data: Fasilitas pengunduhan riwayat log data ke dalam format CSV, Excel, atau PDF untuk keperluan pelaporan mitigasi bencana.

**Spesifikasi Teknologi**
Hardware (Perangkat Keras)
Mikrokontroler: NodeMCU ESP32 (WiFi Built-in).
Sensor Utama: Modul Ultrasonik HC-SR04 (Maksimal jarak 300 cm).
Sensor Pendukung: Sensor Hujan FC-37 / YL-83 & Sensor Suhu/Kelembapan DHT11.
Aktuator: LED Indikator (Hijau, Kuning, Merah), Buzzer Aktif, dan LCD I2C.

**Software (Perangkat Lunak)**
Firmware: C++ / Arduino IDE.
Database: Firebase Realtime Database (NoSQL JSON).
Web Frontend/Backend: Laravel (PHP), Bootstrap 5, Chart.js.

**Logika Klasifikasi (Decision Tree)**
Sistem ini menggunakan aturan logika berikut untuk menentukan status peringatan:
Status AMAN: Ketinggian Air < 100 cm.
Status WASPADA: Ketinggian Air 100 cm - 200 cm DAN Tidak Hujan (Kelembapan < 80%).
Status SIAGA: Ketinggian Air 100 cm - 200 cm DAN Hujan (Kelembapan ≥ 80%).
Status BAHAYA: Ketinggian Air > 200 cm (Memicu Alarm).

**Panduan Penggunaan & Instalasi**
1. Persiapan Mikrokontroler (ESP32)
Buka folder /firmware dan buka file berekstensi .ino menggunakan Arduino IDE.
Pastikan Anda telah menginstal library Firebase_ESP_Client, DHT sensor library, dan LiquidCrystal_I2C.
Ubah kredensial WiFi (SSID & Password) serta konfigurasi URL Firebase dan API Key pada file konfigurasi (secrets.h).
Lakukan Upload kode ke board ESP32.

**2. Menjalankan Web Dashboard Menggunakan Docker**
Prasyarat: Pastikan Docker dan Docker Compose telah terinstal di sistem Anda.
**Salin file konfigurasi dan sesuaikan kredensial Firebase Anda.**
**a. Clone Repository:** 
_git clone https://github.com/username-anda/ews-banjir-iot.git_
_cd ews-banjir-iot_

**b. Konfigurasi Environment:**
_```bash_
_cp .env.example .env_

**Buka file .env dan masukkan konfigurasi koneksi Firebase Realtime Database Anda.**
**1. Build dan Jalankan Container Docker:**
Jalankan perintah berikut untuk menginisialisasi image PHP, Nginx, dan dependencies Composer: _docker-compose up -d --build_

**2. Inisialisasi Laravel:**
Masuk ke dalam container aplikasi untuk mengatur key Laravel (hanya dilakukan sekali saat instalasi awal): d_ocker-compose exec app php artisan key:generate_

Buka browser dan akses dashboard melalui: http://localhost:8000
Menghentikan Aplikasi: docker-compose down

Struktur Repository
/ews-banjir-iot
├── /firmware           # Source code C++ (Arduino IDE) untuk ESP32
├── /src                # Source code aplikasi Web Dashboard (Laravel)
├── /public             # Assets publik (CSS, JS, Images)
├── docker-compose.yml  # Konfigurasi multi-container Docker untuk web
├── Dockerfile          # Instruksi build image PHP/Laravel
├── .env.example        # Template environment variables
└── README.md           # Dokumentasi proyek

Pengembang
Nama: Moch. Fadholi
NRP: 221111035
Program Studi: Informatika, Fakultas Sains dan Teknologi
Institusi: Universitas Bhinneka Nusantara
Tahun: 2026
Proyek ini dikembangkan sebagai bagian dari pemenuhan syarat Tugas Akhir Strata 1 (S1) di bawah bimbingan Bapak Jozua F. Palandi, S.Kom., M.Kom.
_Aplikasi dashboard Laravel ini telah mendukung lingkungan Docker untuk mempermudah proses deployment.

Prasyarat: Pastikan Docker dan Docker Compose telah terinstal di sistem Anda.
