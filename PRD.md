# Product Requirements Document (PRD) — FotoLens

## 1. Ringkasan Produk
**FotoLens** adalah aplikasi web analisis forensik citra digital berbasis AI yang membantu pengguna mendeteksi indikasi apakah sebuah foto merupakan **foto asli kamera**, **hasil editan manual** (manipulasi/retouching perangkat lunak), atau **hasil generate AI** (generative image synthesis).

Aplikasi mengombinasikan **ekstraksi metadata teknis EXIF** di sisi server dengan **analisis visual multimodal terstruktur melalui Google Gemini API** untuk menghasilkan skor probabilitas, status penilaian (*verdict*), evaluasi empat rubrik forensik utama, serta daftar temuan anomali dalam Bahasa Indonesia.

> **Catatan Penting (Disclaimer):** Seluruh skor dan status yang dihasilkan FotoLens merupakan estimasi indikasi forensik berbasis sinyal visual dan metadata, bukan bukti hukum atau kepastian mutlak 100%.

---

## 2. Spesifikasi Teknis (Tech Stack)
- **Backend Framework:** Laravel Terbaru (PHP 8.2+)
- **Frontend Styling:** Blade Templates + Tailwind CSS + Font utama **Inter**
- **Database:** SQLite (default siap pakai lokal) atau MySQL (mudah dikonfigurasi via `.env`)
- **AI Engine:** Google Gemini REST API (`generateContent` dengan *Structured Outputs / JSON Schema*)
  - Konfigurasi fleksibel via `.env`: `GEMINI_API_KEY`, `GEMINI_MODEL` (default: `gemini-4-neon`), `GEMINI_BASE_URL`, dan `GEMINI_TIMEOUT`.

---

## 3. Fitur Utama & Kebutuhan Fungsional

### 3.1 Halaman Upload & Analisis (`GET /`, `POST /scans`)
- **Area Drag-and-Drop Interaktif:** Mendukung klik pilih file maupun seret-dan-lepas (*drag & drop*).
- **Format & Batas Ukuran:** Menerima `JPG/JPEG`, `PNG`, dan `WEBP` dengan ukuran maksimum **10 MB**.
- **Pratinjau Gambar Instan:** Menampilkan pratinjau foto, nama file, tipe format, dan ukuran file sebelum dikirim, beserta tombol ganti/hapus gambar.
- **Validasi Backend Ketat:** Memvalidasi keberadaan file, tipe MIME/ekstensi gambar (`jpg,jpeg,png,webp`), integritas citra, dan batas ukuran `max:10240` KB melalui Form Request khusus.
- **Ekstraksi Metadata EXIF:** Mengekstrak metadata dasar sebelum pengiriman ke Gemini API (merek/model kamera, perangkat lunak/software editing, tanggal pengambilan gambar, dimensi resolusi, bukaan/ISO/shutter jika tersedia).
- **Indikator Proses Analisis:** Tombol **"Analisis Foto"** menonaktifkan pengiriman ganda dan menampilkan status loading tahapan analisis selama permintaan diproses.

### 3.2 Integrasi Gemini Forensic Service (`App\Services\GeminiForensicService`)
- Membaca konfigurasi dari `config('services.gemini')` yang bersumber dari `.env` tanpa hardcode kredensial.
- Mengirim payload gambar dalam format **base64 (`inline_data`)** bersama ringkasan metadata EXIF ke endpoint Gemini API.
- Menggunakan **`system_instruction`** khusus berperan sebagai analis forensik citra digital senior dan **`temperature: 0.1`** untuk menjaga konsistensi serta objektivitas analisis.
- Menggunakan **Structured Outputs (`responseMimeType: application/json` + `responseSchema`)** dengan kontrak JSON wajib:
  - `ai_probability_score` (`integer`, 0–100)
  - `edit_probability_score` (`integer`, 0–100)
  - `verdict` (`enum`: `LIKELY_AUTHENTIC`, `LIKELY_EDITED`, `LIKELY_AI_GENERATED`, `INCONCLUSIVE`)
  - `rubric_breakdown` (`object`):
    - `lighting_and_shadows` (evaluasi pencahayaan, arah bayangan, pantulan)
    - `texture_and_noise` (evaluasi tekstur permukaan, pola noise sensor vs artefak difusi/smoothing)
    - `anatomy_and_geometry` (evaluasi proporsi anatomi, perspektif garis, teks/simetri objek)
    - `edge_blending` (evaluasi batas objek, halo compositing, konsistensi kedalaman bidang/DOF)
  - `detected_anomalies` (`array of string` temuan spesifik dalam Bahasa Indonesia)
  - `confidence_note` (`string` catatan keterbatasan analisis dalam Bahasa Indonesia)
- **Penanganan Error Terstruktur:** Menangani kondisi API key belum diisi, request timeout, kuota/rate-limit habis (`HTTP 429`), kegagalan autentikasi (`HTTP 401/403`), gangguan jaringan, maupun respons JSON yang tidak sesuai skema, lalu menampilkan pesan ramah pengguna tanpa mengekspos stack trace sensitif.

### 3.3 Halaman Hasil Analisis (`GET /scans/{scan}`)
- Tata letak 2 kolom responsif (foto & metadata teknis di sisi kiri, panel hasil forensik di sisi kanan).
- **Badge Status Utama (`verdict`)** dengan kode warna kontras tinggi:
  - Hijau: **Kemungkinan Asli** (`LIKELY_AUTHENTIC`)
  - Kuning/Oranye: **Terindikasi Editan** (`LIKELY_EDITED`)
  - Merah: **Terindikasi Generate AI** (`LIKELY_AI_GENERATED`)
  - Abu-abu: **Tidak Konklusif** (`INCONCLUSIVE`)
- **Kotak Disclaimer** jelas bahwa hasil merupakan estimasi indikasi berbasis AI & metadata, bukan kepastian mutlak.
- **Visualisasi Skor Persentase:** Progress bar / gauge terkalibrasi untuk **Skor Indikasi AI (`0-100%`)** dan **Skor Indikasi Editan Manual (`0-100%`)**.
- **Rincian 4 Kategori Rubrik Forensik:** Kartu analisis detail untuk Pencahayaan & Bayangan, Tekstur & Noise, Anatomi & Geometri, serta Penyambungan Tepi (*Edge Blending*).
- **Daftar Temuan Anomali Spesifik** & **Catatan Kepercayaan Analisis (`confidence_note`)**.
- **Ringkasan Metadata EXIF & Informasi File:** Kamera, software editing (dengan penanda jika mendeteksi software penyunting/generator), waktu pemotretan, resolusi, ukuran file, dan hash SHA-256.

### 3.4 Halaman Riwayat Analisis (`GET /history`)
- Menampilkan tabel responsif seluruh riwayat pemindaian dari terbaru ke terlama.
- Setiap baris menampilkan: thumbnail foto, nama file & dimensi, waktu scan, visualisasi skor AI, skor Editan, status badge `verdict`, dan tautan ke detail hasil (`/scans/{id}`).
- Dilengkapi **filter cepat berdasarkan status `verdict`** (`Semua`, `Kemungkinan Asli`, `Terindikasi Editan`, `Terindikasi AI`, `Tidak Konklusif`) serta ringkasan statistik jumlah pemindaian.

---

## 4. Panduan Setup & Menjalankan Aplikasi

### Prasyarat
- PHP >= 8.2 (dengan ekstensi `pdo_sqlite` atau `pdo_mysql`, `exif`, `gd`, `fileinfo`, `curl`, `mbstring`)
- Composer 2.x
- Node.js >= 18 & NPM

### Langkah Instalasi Lokal
1. **Salin konfigurasi environment:**
   ```bash
   cp .env.example .env
   ```
2. **Konfigurasi Gemini API & Database di `.env`:**
   ```dotenv
   GEMINI_API_KEY=masukkan_api_key_gemini_anda
   GEMINI_MODEL=gemini-4-neon
   GEMINI_BASE_URL=https://generativelanguage.googleapis.com/v1beta
   GEMINI_TIMEOUT=45

   # Default menggunakan SQLite (mudah dijalankan lokal):
   DB_CONNECTION=sqlite
   # Jika ingin menggunakan MySQL, ubah menjadi:
   # DB_CONNECTION=mysql
   # DB_HOST=127.0.0.1
   # DB_PORT=3306
   # DB_DATABASE=fotolens
   # DB_USERNAME=root
   # DB_PASSWORD=
   ```
3. **Instal dependensi & siapkan aplikasi:**
   ```bash
   composer install
   php artisan key:generate
   php artisan storage:link
   php artisan migrate
   npm install
   npm run build
   ```
4. **Jalankan server pengembangan:**
   ```bash
   php artisan serve
   ```
   Buka `http://127.0.0.1:8000` di peramban.
