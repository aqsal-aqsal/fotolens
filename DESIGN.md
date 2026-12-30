# System Architecture & UI/UX Design Document — FotoLens

## 1. Arsitektur Aplikasi

FotoLens menerapkan pemisahan tanggung jawab (*Separation of Concerns*) berbasis **Service Layer** agar controller tetap ramping, mudah diuji (*testable*), dan mudah dirawat.

```text
HTTP Request (Browser)
   │
   ▼
StoreImageScanRequest        ──► Validasi tipe file (JPG/PNG/WEBP), integritas gambar, ukuran <= 10 MB
   │
   ▼
ImageScanController          ──► Orkestrasi alur upload, analisis, penyimpanan DB, & redirect/error UX
   ├──► ImageUploadService   ──► Simpan file ke storage publik, hitung hash SHA-256, dimensi, & payload base64
   ├──► ExifExtractorService ──► Ekstraksi aman metadata EXIF/IFD0/Computed & deteksi jejak software editing/AI
   └──► GeminiForensicService──► Panggil Gemini API (temperature 0.1 + system_instruction + JSON Schema)
           │
           ▼
      ImageScan (Eloquent)   ──► Persistensi hasil analisis ke tabel `image_scans`
```

---

## 2. Desain Komponen Backend

### 2.1 Skema Tabel `image_scans`
| Kolom | Tipe | Keterangan |
|---|---|---|
| `id` | `BIGINT PK` | Primary key auto-increment |
| `original_filename` | `VARCHAR(255)` | Nama asli file yang diunggah pengguna |
| `image_path` | `VARCHAR(255)` | Path penyimpanan relatif pada disk `public` (`scans/...`) |
| `mime_type` | `VARCHAR(64)` | MIME type terverifikasi (`image/jpeg`, `image/png`, `image/webp`) |
| `file_size` | `UNSIGNED INT` | Ukuran file dalam byte |
| `image_width` | `UNSIGNED INT NULL` | Lebar gambar dalam piksel |
| `image_height` | `UNSIGNED INT NULL` | Tinggi gambar dalam piksel |
| `file_hash` | `VARCHAR(64) NULL` | Hash SHA-256 file untuk audit integritas |
| `exif_data` | `JSON NULL` | Ringkasan terstruktur metadata EXIF (kamera, tanggal, software, parameter eksposur) |
| `ai_probability_score` | `UNSIGNED TINYINT` | Skor indikasi hasil generate AI (`0` – `100`) |
| `edit_probability_score` | `UNSIGNED TINYINT` | Skor indikasi hasil editan manual (`0` – `100`) |
| `verdict` | `VARCHAR(32) INDEX` | `LIKELY_AUTHENTIC`, `LIKELY_EDITED`, `LIKELY_AI_GENERATED`, atau `INCONCLUSIVE` |
| `rubric_breakdown` | `JSON` | Penilaian 4 dimensi: `lighting_and_shadows`, `texture_and_noise`, `anatomy_and_geometry`, `edge_blending` |
| `detected_anomalies` | `JSON` | Array string daftar temuan anomali spesifik (Bahasa Indonesia) |
| `confidence_note` | `TEXT` | Catatan tingkat keyakinan dan keterbatasan analisis |
| `model_used` | `VARCHAR(100)` | Nama model Gemini yang memproses analisis (mis. `gemini-4-neon`) |
| `created_at` / `updated_at` | `TIMESTAMP` | Waktu pemindaian dibuat & diperbarui |

### 2.2 Kontrak Layanan (`app/Services`)
1. **`ImageUploadService`**
   - Menyimpan file unggahan ke disk `public` di direktori `scans/YYYY/MM` menggunakan UUID aman.
   - Membaca dimensi gambar (`getimagesize`), hash SHA-256, serta menyediakan pembacaan konten biner/base64 dan penghapusan file (*cleanup*) apabila panggilan API gagal sebelum data tersimpan.
2. **`ExifExtractorService`**
   - Mengekstrak metadata dari file JPEG/WEBP/PNG secara defensif tanpa memicu warning/error fatal bila header EXIF kosong atau rusak.
   - Menormalisasi field penting: `camera_make`, `camera_model`, `software`, `captured_at`, `exposure_time`, `aperture`, `iso`, `focal_length`, `color_space`, `has_gps`, dan `has_exif`.
   - Mendeteksi kata kunci perangkat lunak penyunting/AI populer pada tag `Software` (mis. Adobe Photoshop, Lightroom, GIMP, Canva, Midjourney, Stable Diffusion, ComfyUI, DALL-E, Firefly) sebagai sinyal awal bagi analis AI.
   - Menghasilkan ringkasan teks ringkas (`toPromptContext()`) untuk disertakan ke prompt Gemini API.
3. **`GeminiForensicService`**
   - Mengambil `api_key`, `model` (default `gemini-4-neon`), `base_url` (default `https://generativelanguage.googleapis.com/v1beta`), dan `timeout` dari `config('services.gemini')`.
   - Mengirim `POST {base_url}/models/{model}:generateContent` dengan header `x-goog-api-key`.
   - Mengatur `system_instruction` sebagai analis forensik citra digital objektif dan `generationConfig`:
     - `temperature: 0.1`
     - `responseMimeType: "application/json"`
     - `responseSchema`: skema ketat untuk seluruh field wajib.
   - Memvalidasi dan menormalisasi struktur JSON respons (memastikan rentang skor `0-100`, validitas enum `verdict`, kelengkapan ke-4 kunci `rubric_breakdown`, array `detected_anomalies`, serta `confidence_note`).
   - Melempar `App\Exceptions\GeminiForensicException` dengan pesan Bahasa Indonesia yang jelas ketika terjadi timeout, rate limit/kuota habis, API key tidak valid, atau format respons rusak.

---

## 3. Panduan Desain UI/UX

### 3.1 Prinsip Visual
- **Bersih, Editorial, & Kontras Tinggi:** Mengutamakan keterbacaan data forensik tanpa distraksi gradien mencolok atau dekorasi berlebihan.
- **Tipografi:**
  - Font Utama UI & Konten: **`Inter`** (`400`, `500`, `600`, `700`), tracking ketat pada judul (`tracking-tight`).
  - Font Data Teknis (skor persentase, dimensi, hash, EXIF): Monospace sistem/teknis (`tabular-nums`) agar perbandingan angka sejajar presisi.

### 3.2 Palet Warna & Semantik Status
- ** Permukaan Netral:**
  - Background Halaman: `slate-50` (`#F8FAFC`)
  - Permukaan Kartu/Panel: `white` (`#FFFFFF`) dengan garis tepi tegas `slate-200` (`#E2E8F0`)
  - Teks Utama: `slate-900` (`#0F172A`), Teks Sekunder: `slate-600` (`#475569`)
  - Aksi Utama (CTA): `slate-900` (`#0F172A`) hover `slate-800` dengan teks putih kontras tinggi.
- **Aksen Warna Status Verdict:**
  | Verdict | Label UI | Badge / Surface | Aksen Bar / Indikator |
  |---|---|---|---|
  | `LIKELY_AUTHENTIC` | Kemungkinan Asli | `bg-emerald-50 text-emerald-800 border-emerald-200` | `bg-emerald-600` (`#059669`) |
  | `LIKELY_EDITED` | Terindikasi Editan | `bg-amber-50 text-amber-900 border-amber-200` | `bg-amber-500` (`#F59E0B`) |
  | `LIKELY_AI_GENERATED` | Terindikasi AI | `bg-rose-50 text-rose-800 border-rose-200` | `bg-rose-600` (`#E11D48`) |
  | `INCONCLUSIVE` | Tidak Konklusif | `bg-slate-100 text-slate-700 border-slate-300` | `bg-slate-500` (`#64748B`) |

### 3.3 Tata Letak & Responsivitas
- **Navigasi Atas Sticky:** Menampilkan identitas **FotoLens**, navigasi cepat **Analisis Baru (`/`)** dan **Riwayat (`/history`)**, serta badge model aktif.
- **Halaman Upload (`/`):** Zona dropzone terpusat dengan state aktif saat file diseret, validasi instan ukuran/format di sisi klien untuk UX cepat (didampingi validasi wajib di backend), pratinjau gambar utuh, dan overlay/tombol loading saat analisis berjalan.
- **Halaman Hasil (`/scans/{scan}`):** Grid `lg:grid-cols-12` — 5 kolom kiri untuk pratinjau gambar resolusi penuh + tabel metadata EXIF, 7 kolom kanan untuk verdict banner, disclaimer, meter perbandingan skor AI vs Editan, grid 2x2 rubrik forensik, dan daftar anomali.
- **Halaman Riwayat (`/history`):** Filter pill status di bagian atas, diikuti tabel responsif (dengan tampilan adaptif pada layar mobile) dan navigasi halaman (*pagination*).
