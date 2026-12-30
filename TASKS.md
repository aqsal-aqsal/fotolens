# Daftar Tugas Implementasi (TASKS) — FotoLens

## Tahap 1: Setup Proyek & Dokumentasi Arsitektur
- [x] Inisialisasi proyek Laravel terbaru di workspace
- [x] Penyusunan dokumen kebutuhan produk (`PRD.md`)
- [x] Penyusunan dokumen arsitektur & sistem desain (`DESIGN.md`)
- [x] Penyusunan daftar tugas & panduan setup (`TASKS.md`)

## Tahap 2: Skema Database, Model, Enum, & Konfigurasi
- [x] Konfigurasi `.env.example` dan `.env` untuk database (SQLite/MySQL) serta parameter Gemini API (`GEMINI_API_KEY`, `GEMINI_MODEL=gemini-4-neon`, `GEMINI_BASE_URL`, `GEMINI_TIMEOUT`)
- [x] Registrasi konfigurasi `gemini` di `config/services.php`
- [x] Pembuatan Enum `App\Enums\ScanVerdict` lengkap dengan label Bahasa Indonesia, deskripsi, dan kelas warna status Tailwind
- [x] Pembuatan migration `create_image_scans_table` untuk tabel `image_scans`
- [x] Pembuatan model Eloquent `App\Models\ImageScan` dengan JSON casting, accessor URL gambar, dan helper format ukuran file

## Tahap 3: Service Layer (Upload, EXIF, & Gemini Forensic API)
- [x] Pembuatan `App\Services\ImageUploadService` untuk penyimpanan file, pembacaan dimensi & hash SHA-256, konversi base64, serta pembersihan file gagal
- [x] Pembuatan `App\Services\ExifExtractorService` untuk ekstraksi metadata kamera, tanggal, parameter eksposur, dan pendeteksian software editing
- [x] Pembuatan exception khusus `App\Exceptions\GeminiForensicException` untuk error handling yang terstruktur
- [x] Pembuatan `App\Services\GeminiForensicService` dengan `system_instruction` analis forensik citra digital, `temperature: 0.1`, Structured Outputs (JSON Schema), dan validasi respons

## Tahap 4: Controller, Form Request, Routes, & Antarmuka Blade + Tailwind CSS
- [x] Pembuatan `App\Http\Requests\StoreImageScanRequest` (validasi JPG, PNG, WEBP maks. 10 MB dengan pesan Bahasa Indonesia)
- [x] Pembuatan `App\Http\Controllers\ImageScanController` (`create`, `store`, `show`, `history`)
- [x] Pendaftaran route web (`/`, `POST /scans`, `/scans/{scan}`, `/history`)
- [x] Konfigurasi Tailwind CSS & font utama **Inter** pada layout utama `resources/views/layouts/app.blade.php`
- [x] Pembuatan halaman Upload & Analisis (`resources/views/scans/create.blade.php`) dengan drag-and-drop, preview gambar, dan indikator loading
- [x] Pembuatan halaman Hasil Analisis (`resources/views/scans/show.blade.php`) dengan badge verdict, disclaimer, gauge/progress bar skor AI vs Editan, 4 rubrik forensik, daftar anomali, dan ringkasan EXIF
- [x] Pembuatan halaman Riwayat Analisis (`resources/views/scans/history.blade.php`) dengan thumbnail, skor, badge verdict, filter status, dan pagination

## Tahap 5: Pengujian & Verifikasi Kualitas
- [x] Jalankan migrasi database & `storage:link`
- [x] Build aset frontend (`npm install && npm run build`)
- [x] Tulis dan jalankan Feature & Unit Tests menggunakan PHPUnit (`Http::fake()` untuk skenario sukses Gemini API, validasi file gagal, filter riwayat, ekstraksi EXIF, serta penanganan timeout/kuota habis/JSON tidak valid)
