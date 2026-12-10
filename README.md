# 🏠 KOSREK Surabaya
### Smart Boarding House Recommendation System

**Temukan Kos Terbaik, Pilihan Lebih Tepat.**

KOSREK Surabaya merupakan Sistem Pendukung Keputusan (SPK) berbasis web yang dikembangkan untuk membantu pengguna menentukan rekomendasi kos terbaik di wilayah Surabaya. Sistem ini menggabungkan metode **Analytical Hierarchy Process (AHP)** untuk menentukan bobot prioritas kriteria dan **Weighted Product (WP)** untuk menghitung nilai preferensi serta menghasilkan perangkingan alternatif kos.

---

## ✨ Fitur Utama

- 📊 **Dashboard Interaktif** — Menampilkan ringkasan data kriteria, alternatif kos, dan rekomendasi kos terbaik.
- 📋 **Manajemen Data Kriteria** — Mengelola kriteria yang digunakan dalam proses pemilihan kos.
- 🏘️ **Manajemen Data Alternatif** — Mengelola data kos yang menjadi alternatif rekomendasi.
- ⚖️ **Perhitungan AHP** — Mengolah perbandingan berpasangan untuk menghasilkan bobot prioritas setiap kriteria.
- 🧮 **Uji Konsistensi AHP** — Menghitung nilai Lambda Max, Consistency Index (CI), dan Consistency Ratio (CR) untuk mengetahui konsistensi penilaian.
- 📈 **Perhitungan Weighted Product** — Menghitung nilai vektor S dan vektor V berdasarkan bobot kriteria dan nilai setiap alternatif.
- 🏆 **Perangkingan Kos** — Menampilkan urutan rekomendasi kos berdasarkan nilai preferensi tertinggi.
- 🔍 **Analisis Sensitivitas** — Menguji perubahan hasil perangkingan berdasarkan perubahan bobot kriteria dalam skenario pengujian.

---

## 🖼️ Preview Aplikasi

Berikut merupakan beberapa tampilan aplikasi KOSREK Surabaya.

> Tambahkan screenshot terbaru aplikasi KOSREK pada bagian ini apabila dokumentasi gambar sudah tersedia.

---

## 🛠️ Teknologi yang Digunakan

| Kategori | Teknologi |
|---|---|
| Backend | PHP Native |
| Database | MySQL |
| Database Management | phpMyAdmin |
| Local Development | Laragon |
| Frontend | HTML, CSS, JavaScript, Bootstrap |
| Metode SPK | Analytical Hierarchy Process (AHP) |
| Metode Perangkingan | Weighted Product (WP) |

---

## 🚀 Cara Menjalankan Aplikasi

Ikuti langkah-langkah berikut untuk menjalankan KOSREK Surabaya di komputer lokal.

### Prasyarat

Pastikan perangkat telah memiliki:

- PHP 8.0 atau versi yang sesuai dengan project.
- MySQL atau MariaDB.
- Laragon.
- Web browser seperti Google Chrome atau Microsoft Edge.

### 1. Clone Repository

Buka terminal atau PowerShell, kemudian jalankan:

```bash
git clone URL_REPOSITORY_KOSREK
```

Masuk ke folder project:

```bash
cd SPK-Pemilihan-Kos-Surabaya
```

### 2. Jalankan Laragon

1. Buka aplikasi Laragon.
2. Jalankan Apache dan MySQL.
3. Pastikan kedua layanan berjalan dengan baik.

### 3. Buat Database

1. Buka browser dan akses `http://localhost/phpmyadmin`.
2. Buat database dengan nama:

```sql
spk_kos_surabaya
```

3. Pilih database tersebut.
4. Import file database SQL yang tersedia di dalam repository project.

### 4. Konfigurasi Koneksi Database

Buka file konfigurasi database:

```text
config/database.php
```

Sesuaikan konfigurasi koneksi database dengan pengaturan MySQL lokal.

Pastikan nama database menggunakan:

```text
spk_kos_surabaya
```

Sesuaikan username dan password database apabila berbeda dengan konfigurasi lokal.

### 5. Jalankan Aplikasi

Pastikan Apache dan MySQL sudah aktif, kemudian buka browser dan akses:

```text
http://localhost/SPK-Pemilihan-Kos-Surabaya/
```

Aplikasi KOSREK Surabaya siap digunakan.

---

## 🧠 Metode yang Digunakan

KOSREK Surabaya menggunakan kombinasi dua metode Sistem Pendukung Keputusan, yaitu **Analytical Hierarchy Process (AHP)** dan **Weighted Product (WP)**.

### 1. Analytical Hierarchy Process (AHP)

AHP digunakan untuk menentukan bobot prioritas dari setiap kriteria berdasarkan penilaian perbandingan berpasangan.

Tahapan perhitungan AHP:

1. Menyusun matriks perbandingan berpasangan.
2. Menggabungkan penilaian responden menggunakan geometric mean.
3. Melakukan normalisasi matriks.
4. Menghitung bobot prioritas setiap kriteria.
5. Menghitung nilai Lambda Max.
6. Menghitung Consistency Index (CI).
7. Menghitung Consistency Ratio (CR).

Penilaian dinyatakan konsisten apabila nilai CR ≤ 0,10.

### 2. Weighted Product (WP)

WP digunakan untuk menghitung nilai preferensi setiap alternatif kos berdasarkan bobot kriteria yang diperoleh dari AHP.

Tahapan perhitungan WP:

**a. Normalisasi Bobot**

Bobot kriteria dinormalisasi agar jumlah seluruh bobot bernilai satu.

\[
W_j = \frac{w_j}{\sum_{j=1}^{n} w_j}
\]

**b. Menghitung Vektor S**

\[
S_i = \prod_{j=1}^{n} X_{ij}^{W_j}
\]

Pada kriteria bertipe cost, nilai bobot digunakan dengan pangkat negatif.

**c. Menghitung Vektor V**

\[
V_i = \frac{S_i}{\sum_{i=1}^{m} S_i}
\]

**d. Perangkingan**

Alternatif kos diurutkan berdasarkan nilai preferensi Vektor V dari yang terbesar hingga terkecil. Alternatif dengan nilai tertinggi menjadi rekomendasi kos terbaik berdasarkan kriteria dan bobot yang digunakan.

---

## 🔍 Analisis Sensitivitas

Analisis sensitivitas digunakan untuk mengetahui pengaruh perubahan bobot kriteria terhadap hasil perangkingan alternatif kos.

Pengujian dilakukan dengan menggunakan bobot dasar hasil AHP sebagai acuan, kemudian menerapkan skenario perubahan bobot untuk melihat apakah terjadi perubahan nilai preferensi dan urutan rekomendasi.

Hasil analisis dapat digunakan untuk mengetahui tingkat kestabilan rekomendasi yang dihasilkan oleh sistem.

---

## 📂 Struktur Project

Gambaran struktur utama project KOSREK Surabaya:

```text
SPK-Pemilihan-Kos-Surabaya/
│
├── config/
│   └── database.php
│
├── functions/
│   ├── ahp.php
│   └── wp.php
│
├── includes/
│   └── sidebar.php
│
├── pages/
│   ├── alternatif.php
│   ├── kriteria.php
│   ├── subkriteria.php
│   ├── hasil_ahp.php
│   ├── analisis_sensitivitas.php
│   └── ranking.php
│
├── dashboard.php
├── index.php
├── login.php
└── README.md
```

*Catatan: Struktur di atas merupakan gambaran file utama yang sudah diketahui. Sesuaikan kembali apabila terdapat file tambahan atau perubahan struktur pada repository.*

---

## 🎯 Tujuan Pengembangan

KOSREK Surabaya dikembangkan untuk:

- Membantu pengguna memperoleh rekomendasi kos berdasarkan kriteria yang telah ditentukan.
- Mempermudah proses penilaian dan perbandingan alternatif kos.
- Menghasilkan perhitungan bobot kriteria secara sistematis menggunakan AHP.
- Menghasilkan perangkingan alternatif menggunakan metode WP.
- Menyediakan hasil rekomendasi yang lebih terstruktur sebagai bahan pertimbangan dalam memilih kos.

---

## 👥 Pengembang

**KOSREK Surabaya — Smart Boarding House Recommendation System**

Dikembangkan sebagai proyek Sistem Pendukung Keputusan (SPK) menggunakan metode Analytical Hierarchy Process (AHP) dan Weighted Product (WP).

---

## 📄 Lisensi

Project ini dikembangkan untuk keperluan pembelajaran dan pengembangan Sistem Pendukung Keputusan.
