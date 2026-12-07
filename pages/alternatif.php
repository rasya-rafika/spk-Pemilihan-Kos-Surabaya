<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

$pdo = db();
$error = '';
$success = '';

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Kolom informasi alternatif yang sudah digunakan aplikasi.
$kolom = [
    'nama_kos',
    'jenis_kos',
    'harga_sewa',
    'jarak_kampus_meter',
    'luas_kamar',
    'toilet',
    'dapur',
    'keamanan'
];

// Ambil daftar komponen fasilitas dari tabel master.
$komponenFasilitas = $pdo->query(
    "SELECT id, nama_komponen FROM komponen_fasilitas ORDER BY id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Mengambil ID komponen yang sudah dipilih untuk setiap alternatif.
$pilihanKomponen = [];
$stmtPilihan = $pdo->query(
    "SELECT alternatif_id, komponen_fasilitas_id FROM alternatif_komponen_fasilitas"
);
foreach ($stmtPilihan->fetchAll(PDO::FETCH_ASSOC) as $pilihan) {
    $pilihanKomponen[(int)$pilihan['alternatif_id']][] = (int)$pilihan['komponen_fasilitas_id'];
}

/**
 * Normalisasi teks agar pilihan pada form dapat dicocokkan dengan
 * nilai_teks/nama_subkriteria di database meskipun istilahnya sedikit berbeda.
 */
function normalisasiTeks($teks) {
    $teks = mb_strtolower(trim((string)$teks), 'UTF-8');
    $teks = str_replace(['-', '_'], ' ', $teks);
    $teks = preg_replace('/\s+/', ' ', $teks);
    return $teks;
}

// Samakan label jenis kos yang ditampilkan, termasuk data lama yang masih memakai "Khusus".
function labelJenisKos($teks) {
    $jenis = normalisasiTeks($teks);

    if (in_array($jenis, ['khusus putra', 'kos putra', 'kost putra'], true)) {
        return 'Kos Putra';
    }
    if (in_array($jenis, ['khusus putri', 'kos putri', 'kost putri'], true)) {
        return 'Kos Putri';
    }
    if (in_array($jenis, ['kos campur', 'kost campur', 'campuran'], true)) {
        return 'Kos Campur';
    }

    return trim((string)$teks);
}

/**
 * Mengambil nilai subkriteria kategori berdasarkan teks yang cocok.
 */
function cariNilaiKategori(PDO $pdo, int $kriteriaId, array $kataKunci) {
    $stmt = $pdo->prepare(
        "SELECT nilai, nama_subkriteria, nilai_teks
         FROM subkriteria
         WHERE kriteria_id = ? AND tipe_penilaian = 'kategori'
         ORDER BY urutan ASC"
    );
    $stmt->execute([$kriteriaId]);
    $daftar = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $kataKunciNormal = array_map('normalisasiTeks', $kataKunci);

    foreach ($daftar as $baris) {
        $teksDatabase = [
            normalisasiTeks($baris['nama_subkriteria'] ?? ''),
            normalisasiTeks($baris['nilai_teks'] ?? '')
        ];

        foreach ($teksDatabase as $teks) {
            if ($teks !== '' && in_array($teks, $kataKunciNormal, true)) {
                return (float)$baris['nilai'];
            }
        }
    }

    return null;
}

/**
 * Mengambil nilai subkriteria rentang/jumlah berdasarkan batas_min dan batas_max.
 */
function cariNilaiRentang(PDO $pdo, int $kriteriaId, string $tipe, float $angka) {
    $stmt = $pdo->prepare(
        "SELECT nilai
         FROM subkriteria
         WHERE kriteria_id = ?
           AND tipe_penilaian = ?
           AND (batas_min IS NULL OR batas_min <= ?)
           AND (batas_max IS NULL OR batas_max >= ?)
         ORDER BY urutan ASC
         LIMIT 1"
    );
    $stmt->execute([$kriteriaId, $tipe, $angka, $angka]);
    $nilai = $stmt->fetchColumn();

    return $nilai === false ? null : (float)$nilai;
}

/**
 * Mengubah jarak menjadi meter. Jika satuan km ditulis, angka dikali 1.000.
 * Angka tanpa satuan dianggap meter sesuai nama kolom jarak_kampus_meter.
 */
function ubahJarakKeMeter($teks) {
    $teks = trim((string)$teks);
    if (!preg_match('/(\d+(?:[.,]\d+)?)/', $teks, $match)) {
        return null;
    }

    $angka = (float)str_replace(',', '.', $match[1]);
    if (preg_match('/\b(km|kilometer)\b/i', $teks)) {
        $angka *= 1000;
    }

    return $angka;
}

/**
 * Mengubah luas kamar menjadi m2. Format "3 x 4 meter" dihitung 12 m2.
 * Jika pengguna memasukkan luas langsung, misalnya "12 m2", digunakan angka 12.
 */
function ubahLuasKeMeterPersegi($teks) {
    $teks = trim((string)$teks);

    if (preg_match('/(\d+(?:[.,]\d+)?)\s*[x×]\s*(\d+(?:[.,]\d+)?)/i', $teks, $match)) {
        $panjang = (float)str_replace(',', '.', $match[1]);
        $lebar = (float)str_replace(',', '.', $match[2]);
        return $panjang * $lebar;
    }

    if (!preg_match('/(\d+(?:[.,]\d+)?)/', $teks, $match)) {
        return null;
    }

    return (float)str_replace(',', '.', $match[1]);
}

// Tambah dan edit alternatif beserta sinkronisasi komponen fasilitas dan nilai C1-C8.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [];
    foreach ($kolom as $field) {
        $data[$field] = trim($_POST[$field] ?? '');
    }

    $hargaValid = filter_var($data['harga_sewa'], FILTER_VALIDATE_INT);
    $komponenDipilih = array_values(array_unique(array_filter(
        array_map('intval', $_POST['komponen_fasilitas'] ?? []),
        fn($id) => $id > 0
    )));
    $idKomponenValid = array_map('intval', array_column($komponenFasilitas, 'id'));
    $semuaKomponenValid = count(array_diff($komponenDipilih, $idKomponenValid)) === 0;

    $semuaTerisi = true;
    foreach ($data as $value) {
        if ($value === '') {
            $semuaTerisi = false;
            break;
        }
    }

    if (!$semuaTerisi) {
        $error = 'Semua informasi kos wajib diisi.';
    } elseif ($hargaValid === false || $hargaValid <= 0) {
        $error = 'Harga sewa harus berupa angka lebih dari nol.';
    } elseif (!$semuaKomponenValid) {
        $error = 'Pilihan komponen fasilitas tidak valid. Muat ulang halaman dan coba lagi.';
    } elseif (count($komponenDipilih) === 0) {
        $error = 'Pilih minimal satu komponen fasilitas agar sistem dapat menentukan skala C5 sesuai data subkriteria.';
    } else {
        $jumlahKomponen = count($komponenDipilih);
        $jumlahJarak = ubahJarakKeMeter($data['jarak_kampus_meter']);
        $luasMeterPersegi = ubahLuasKeMeterPersegi($data['luas_kamar']);

        if ($jumlahJarak === null || $jumlahJarak < 0) {
            $error = 'Format jarak tidak dapat dibaca. Contoh yang benar: 806 meter atau 1.5 Km.';
        } elseif ($luasMeterPersegi === null || $luasMeterPersegi <= 0) {
            $error = 'Format luas kamar tidak dapat dibaca. Contoh yang benar: 3 x 4 meter atau 12 m2.';
        } else {
            // Pemetaan kategori form ke istilah pada tabel subkriteria.
            $jenisKos = normalisasiTeks($data['jenis_kos']);
            if (in_array($jenisKos, ['khusus putra', 'kos putra', 'kost putra'], true)) {
                $kataJenisKos = ['Khusus laki-laki'];
            } elseif (in_array($jenisKos, ['khusus putri', 'kos putri', 'kost putri'], true)) {
                $kataJenisKos = ['Khusus wanita'];
            } else {
                $kataJenisKos = ['Campuran'];
            }

            $kataToilet = normalisasiTeks($data['toilet']) === 'dalam'
                ? ['Toilet dalam'] : ['Toilet luar'];

            $kataDapur = normalisasiTeks($data['dapur']) === 'bersama'
                ? ['Dapur bersama'] : ['Tidak ada dapur'];

            $kataKeamanan = normalisasiTeks($data['keamanan']) === 'pagar'
                ? ['Ada pagar'] : ['Tidak ada pagar'];

            // Hitung seluruh nilai berdasarkan skala yang tersimpan di tabel subkriteria.
            $nilaiKriteria = [
                1 => cariNilaiKategori($pdo, 1, $kataJenisKos),
                2 => cariNilaiRentang($pdo, 2, 'rentang', (float)$hargaValid),
                3 => cariNilaiRentang($pdo, 3, 'rentang', $jumlahJarak),
                4 => cariNilaiRentang($pdo, 4, 'rentang', $luasMeterPersegi),
                5 => cariNilaiRentang($pdo, 5, 'jumlah', (float)$jumlahKomponen),
                6 => cariNilaiKategori($pdo, 6, $kataToilet),
                7 => cariNilaiKategori($pdo, 7, $kataDapur),
                8 => cariNilaiKategori($pdo, 8, $kataKeamanan)
            ];

            $kriteriaBelumAda = [];
            foreach ($nilaiKriteria as $idKriteria => $nilai) {
                if ($nilai === null) {
                    $kriteriaBelumAda[] = 'C' . $idKriteria;
                }
            }

            if (count($kriteriaBelumAda) > 0) {
                $error = 'Skala subkriteria belum ditemukan untuk ' .
                    implode(', ', $kriteriaBelumAda) .
                    '. Periksa kembali Data Subkriteria; data kos belum disimpan.';
            } else {
                $data['harga_sewa'] = $hargaValid;
                // Kolom fasilitas lama tetap dipertahankan sebagai ringkasan jumlah komponen.
                $data['fasilitas'] = $jumlahKomponen . ' dari ' . count($komponenFasilitas) . ' komponen';

                try {
                    $pdo->beginTransaction();

                    if (isset($_POST['edit_id'])) {
                        $id = (int)$_POST['edit_id'];
                        $stmt = $pdo->prepare(
                            "UPDATE alternatif SET
                                nama_kos = ?, jenis_kos = ?, harga_sewa = ?,
                                jarak_kampus_meter = ?, luas_kamar = ?, fasilitas = ?,
                                toilet = ?, dapur = ?, keamanan = ?
                             WHERE id = ?"
                        );
                        $stmt->execute([
                            $data['nama_kos'], $data['jenis_kos'], $data['harga_sewa'],
                            $data['jarak_kampus_meter'], $data['luas_kamar'], $data['fasilitas'],
                            $data['toilet'], $data['dapur'], $data['keamanan'], $id
                        ]);
                        $idAlternatif = $id;
                        $statusSukses = 'edit';
                    } else {
                        $stmt = $pdo->prepare(
                            "INSERT INTO alternatif (
                                nama_kos, jenis_kos, harga_sewa, jarak_kampus_meter,
                                luas_kamar, fasilitas, toilet, dapur, keamanan
                             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->execute([
                            $data['nama_kos'], $data['jenis_kos'], $data['harga_sewa'],
                            $data['jarak_kampus_meter'], $data['luas_kamar'], $data['fasilitas'],
                            $data['toilet'], $data['dapur'], $data['keamanan']
                        ]);
                        $idAlternatif = (int)$pdo->lastInsertId();
                        $statusSukses = 'tambah';
                    }

                    // Sinkronkan pilihan komponen fasilitas.
                    $pdo->prepare(
                        "DELETE FROM alternatif_komponen_fasilitas WHERE alternatif_id = ?"
                    )->execute([$idAlternatif]);

                    $stmtRelasi = $pdo->prepare(
                        "INSERT INTO alternatif_komponen_fasilitas
                            (alternatif_id, komponen_fasilitas_id)
                         VALUES (?, ?)"
                    );
                    foreach ($komponenDipilih as $idKomponen) {
                        $stmtRelasi->execute([$idAlternatif, $idKomponen]);
                    }

                    // Simpan atau perbarui nilai untuk seluruh kriteria C1 sampai C8.
                    foreach ($nilaiKriteria as $idKriteria => $nilai) {
                        $stmtCek = $pdo->prepare(
                            "SELECT id FROM penilaian
                             WHERE alternatif_id = ? AND kriteria_id = ?
                             LIMIT 1"
                        );
                        $stmtCek->execute([$idAlternatif, $idKriteria]);
                        $idPenilaian = $stmtCek->fetchColumn();

                        if ($idPenilaian) {
                            $pdo->prepare(
                                "UPDATE penilaian SET nilai = ?
                                 WHERE alternatif_id = ? AND kriteria_id = ?"
                            )->execute([$nilai, $idAlternatif, $idKriteria]);
                        } else {
                            $pdo->prepare(
                                "INSERT INTO penilaian (alternatif_id, kriteria_id, nilai)
                                 VALUES (?, ?, ?)"
                            )->execute([$idAlternatif, $idKriteria, $nilai]);
                        }
                    }

                    $pdo->commit();
                    header('Location: alternatif.php?status=' . $statusSukses);
                    exit;
                } catch (Throwable $exception) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    $error = 'Data kos belum berhasil disimpan. Periksa struktur tabel dan relasi fasilitas. Detail: ' . $exception->getMessage();
                }
            }
        }
    }
}


// Hapus alternatif beserta seluruh data yang terhubung melalui ON DELETE CASCADE.
if (isset($_GET['hapus'])) {
    $id = filter_input(INPUT_GET, 'hapus', FILTER_VALIDATE_INT);

    if (!$id || $id <= 0) {
        header('Location: alternatif.php');
        exit;
    }

    try {
        $pdo->beginTransaction();

        // Hapus alternatif.
        // Data penilaian, hasil WP, dan komponen fasilitas
        // akan terhapus otomatis melalui ON DELETE CASCADE.
        $stmt = $pdo->prepare(
            "DELETE FROM alternatif WHERE id = ?"
        );
        $stmt->execute([$id]);

        if ($stmt->rowCount() === 0) {
            throw new Exception('Data alternatif tidak ditemukan.');
        }

        $pdo->commit();

        header('Location: alternatif.php?status=hapus');
        exit;

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $error = 'Alternatif gagal dihapus. Detail: ' . $exception->getMessage();
    }
}

// Pesan notifikasi.
if (isset($_GET['status'])) {
    $status = $_GET['status'];
    if ($status === 'tambah') $success = 'Alternatif berhasil ditambahkan dan nilai C1-C8 dihitung otomatis.';
    if ($status === 'edit') $success = 'Informasi alternatif, komponen fasilitas, dan nilai C1-C8 berhasil diperbarui.';
    if ($status === 'hapus') $success = 'Alternatif berhasil dihapus.';
    if ($status === 'terpakai') $error = 'Alternatif tidak dapat dihapus karena masih memiliki data penilaian.';
}

// Ambil seluruh data alternatif.
$stmt = $pdo->query(
    "SELECT id, nama_kos, jenis_kos, harga_sewa, jarak_kampus_meter,
            luas_kamar, fasilitas, toilet, dapur, keamanan
     FROM alternatif ORDER BY id ASC"
);
$alternatif = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Alternatif | SPK Kos Surabaya</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        body {
            background: #f5f6fa;
            font-family: Arial, sans-serif;
            color: #1e293b;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #172554;
            color: white;
            padding: 25px 18px;
            z-index: 100;
        }

        .brand {
            font-size: 19px;
            font-weight: bold;
            padding: 10px;
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: #cbd5e1;
            text-decoration: none;
            padding: 12px 14px;
            margin-bottom: 7px;
            border-radius: 9px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #3730a3;
            color: white;
        }

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .content-card {
            background: white;
            padding: 25px;
            border-radius: 14px;
            box-shadow: 0 3px 15px rgba(0,0,0,.04);
        }

        .table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 13px;
            padding: 15px;
            white-space: nowrap;
        }

        .table td {
            padding: 14px;
            vertical-align: middle;
            font-size: 13px;
        }

        .table .nama-kos {
            min-width: 180px;
            font-weight: 600;
        }

        .table .aksi {
            min-width: 130px;
            white-space: nowrap;
        }

        .form-label {
            font-weight: 600;
            font-size: 14px;
        }

        .form-control,
        .form-select {
            padding: 10px 12px;
        }

        @media(max-width: 768px) {
            .sidebar {
                width: 75px;
                padding: 15px 8px;
            }

            .sidebar .menu-text,
            .brand span {
                display: none;
            }

            .sidebar a {
                text-align: center;
                font-size: 20px;
            }

            .main {
                margin-left: 75px;
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">
        <i class="bi bi-houses"></i>
        <span>SPK KOS</span>
    </div>

    <a href="../dashboard.php">
        <i class="bi bi-grid"></i>
        <span class="menu-text"> Dashboard</span>
    </a>

    <a href="kriteria.php">
        <i class="bi bi-list-check"></i>
        <span class="menu-text"> Data Kriteria</span>
    </a>

    <a href="subkriteria.php">
        <i class="bi bi-diagram-3"></i>
        <span class="menu-text"> Data Subkriteria</span>
    </a>

    <a href="alternatif.php" class="active">
        <i class="bi bi-houses"></i>
        <span class="menu-text"> Data Alternatif</span>
    </a>

    <a href="penilaian.php">
        <i class="bi bi-clipboard-data"></i>
        <span class="menu-text"> Penilaian</span>
    </a>

    <a href="hasil_ahp.php">
        <i class="bi bi-calculator"></i>
        <span class="menu-text"> Perhitungan AHP</span>
    </a>

    <a href="ranking.php">
        <i class="bi bi-trophy"></i>
        <span class="menu-text"> Hasil Ranking WP</span>
    </a>

    <hr>

    <a href="../logout.php">
        <i class="bi bi-box-arrow-right"></i>
        <span class="menu-text"> Keluar</span>
    </a>
</aside>

<main class="main">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Data Alternatif</h3>
        <p class="text-secondary mb-0">
            Daftar alternatif kos dalam sistem pemilihan kos terbaik
        </p>
    </div>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle"></i>
            <?= e($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle"></i>
            <?= e($error) ?>
        </div>
    <?php endif; ?>

    <!-- FORM TAMBAH ALTERNATIF -->
    <div class="content-card mb-4">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Tambah Alternatif Kos</h5>

            <span class="badge text-bg-primary">
                <?= count($alternatif) ?> Kos
            </span>
        </div>

        <form method="POST" class="row g-3">

            <div class="col-md-6">
                <label class="form-label">Nama Kos</label>
                <input type="text" name="nama_kos" class="form-control"
                    placeholder="Masukkan nama kos" maxlength="150" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Jenis Kos</label>
                <select name="jenis_kos" class="form-select" required>
                    <option value="">Pilih jenis kos</option>
                    <option value="Kos Putri">Kos Putri</option>
                    <option value="Kos Putra">Kos Putra</option>
                    <option value="Kos Campur">Kos Campur</option>
                </select>
            </div>

            <div class="col-md-4">
                <label class="form-label">Harga Sewa per Bulan (Rp)</label>
                <input type="number" name="harga_sewa" class="form-control"
                    placeholder="Contoh: 800000" min="1" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Jarak ke Kampus</label>
                <input type="text" name="jarak_kampus_meter" class="form-control"
                    placeholder="Contoh: 806 meter / 1.5 Km" required>
            </div>

            <div class="col-md-4">
                <label class="form-label">Luas Kamar</label>
                <input type="text" name="luas_kamar" class="form-control"
                    placeholder="Contoh: 3 x 4 meter" required>
            </div>

            <div class="col-12">
                <label class="form-label">Komponen Fasilitas (C5)</label>
                <div class="border rounded p-3">
                    <p class="text-secondary small mb-2">Centang komponen yang tersedia di kos. Sistem menghitung jumlahnya dan mencocokkan dengan skala C5 secara otomatis.</p>
                    <div class="row g-2">
                        <?php foreach ($komponenFasilitas as $komponen): ?>
                            <div class="col-md-4 col-lg-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox"
                                        name="komponen_fasilitas[]"
                                        value="<?= (int)$komponen['id'] ?>"
                                        id="komponenTambah<?= (int)$komponen['id'] ?>">
                                    <label class="form-check-label" for="komponenTambah<?= (int)$komponen['id'] ?>">
                                        <?= e($komponen['nama_komponen']) ?>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="col-md-3">
                <label class="form-label">Toilet</label>
                <select name="toilet" class="form-select" required>
                    <option value="">Pilih toilet</option>
                    <option value="Dalam">Dalam</option>
                    <option value="Luar">Luar</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Dapur</label>
                <select name="dapur" class="form-select" required>
                    <option value="">Pilih dapur</option>
                    <option value="Bersama">Bersama</option>
                    <option value="Tidak Ada">Tidak Ada</option>
                </select>
            </div>

            <div class="col-md-3">
                <label class="form-label">Keamanan</label>
                <select name="keamanan" class="form-select" required>
                    <option value="">Pilih keamanan</option>
                    <option value="Pagar">Pagar</option>
                    <option value="Tidak Ada">Tidak Ada</option>
                </select>
            </div>

            <div class="col-12">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-plus-circle"></i> Tambah Kos
                </button>
            </div>

        </form>
    </div>

    <!-- TABEL ALTERNATIF -->
    <div class="content-card">

        <h5 class="fw-bold mb-3">Daftar Alternatif Kos</h5>

        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kos</th>
                        <th>Jenis Kos</th>
                        <th>Harga Sewa</th>
                        <th>Jarak ke Kampus</th>
                        <th>Luas Kamar</th>
                        <th>Komponen Fasilitas</th>
                        <th>Toilet</th>
                        <th>Dapur</th>
                        <th>Keamanan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                <?php foreach ($alternatif as $index => $item): ?>

                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td class="nama-kos">
                            <?= e($item['nama_kos']) ?>
                        </td>

                        <td><?= e(labelJenisKos($item['jenis_kos'])) ?></td>

                        <td>
                            Rp <?= number_format((float)$item['harga_sewa'], 0, ',', '.') ?>
                        </td>

                        <td><?= e($item['jarak_kampus_meter']) ?></td>

                        <td><?= e($item['luas_kamar']) ?></td>

                        <td><?= e($item['fasilitas']) ?></td>

                        <td><?= e($item['toilet']) ?></td>

                        <td><?= e($item['dapur']) ?></td>

                        <td><?= e($item['keamanan']) ?></td>

                        <td class="aksi">

                            <button
                                type="button"
                                class="btn btn-sm btn-warning"
                                data-bs-toggle="modal"
                                data-bs-target="#edit<?= $item['id'] ?>"
                            >
                                <i class="bi bi-pencil"></i> Edit
                            </button>

                            <a
                                href="alternatif.php?hapus=<?= $item['id'] ?>"
                                class="btn btn-sm btn-danger"
                                onclick="return confirm('Yakin ingin menghapus alternatif ini?')"
                            >
                                <i class="bi bi-trash"></i> Hapus
                            </a>

                        </td>
                    </tr>

                <?php endforeach; ?>

                <?php if (count($alternatif) === 0): ?>
                    <tr>
                        <td colspan="11" class="text-center text-secondary">
                            Belum ada data alternatif kos.
                        </td>
                    </tr>
                <?php endif; ?>

                </tbody>

            </table>
        </div>
    </div>

    <!-- MODAL EDIT ALTERNATIF -->
    <?php foreach ($alternatif as $item): ?>

        <div class="modal fade" id="edit<?= $item['id'] ?>" tabindex="-1">

            <div class="modal-dialog modal-lg modal-dialog-scrollable">

                <div class="modal-content">

                    <form method="POST">

                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">
                                Edit Informasi Kos
                            </h5>

                            <button type="button" class="btn-close"
                                data-bs-dismiss="modal"></button>
                        </div>

                        <div class="modal-body">

                            <input type="hidden" name="edit_id"
                                value="<?= $item['id'] ?>">

                            <div class="row g-3">

                                <div class="col-md-6">
                                    <label class="form-label">Nama Kos</label>
                                    <input type="text" name="nama_kos"
                                        class="form-control"
                                        value="<?= e($item['nama_kos']) ?>"
                                        required>
                                </div>

                                <div class="col-md-6">
                                    <label class="form-label">Jenis Kos</label>
                                    <select name="jenis_kos" class="form-select" required>
                                        <?php
                                        $jenisKos = [
                                            'Kos Putri',
                                            'Kos Putra',
                                            'Kos Campur'
                                        ];
                                        $jenisKosTerpilih = labelJenisKos($item['jenis_kos']);
                                        ?>

                                        <?php foreach ($jenisKos as $jenis): ?>
                                            <option value="<?= e($jenis) ?>"
                                                <?= $jenisKosTerpilih === $jenis ? 'selected' : '' ?>>
                                                <?= e($jenis) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Harga Sewa (Rp)</label>
                                    <input type="number" name="harga_sewa"
                                        class="form-control"
                                        value="<?= e($item['harga_sewa']) ?>"
                                        min="1" required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Jarak ke Kampus</label>
                                    <input type="text" name="jarak_kampus_meter"
                                        class="form-control"
                                        value="<?= e($item['jarak_kampus_meter']) ?>"
                                        required>
                                </div>

                                <div class="col-md-4">
                                    <label class="form-label">Luas Kamar</label>
                                    <input type="text" name="luas_kamar"
                                        class="form-control"
                                        value="<?= e($item['luas_kamar']) ?>"
                                        required>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Komponen Fasilitas (C5)</label>
                                    <div class="border rounded p-3">
                                        <p class="text-secondary small mb-2">Centang komponen yang tersedia. Nilai C5 akan dihitung ulang saat perubahan disimpan.</p>
                                        <div class="row g-2">
                                            <?php foreach ($komponenFasilitas as $komponen): ?>
                                                <div class="col-md-4 col-lg-3">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox"
                                                            name="komponen_fasilitas[]"
                                                            value="<?= (int)$komponen['id'] ?>"
                                                            id="komponenEdit<?= (int)$item['id'] ?>_<?= (int)$komponen['id'] ?>"
                                                            <?= in_array((int)$komponen['id'], $pilihanKomponen[(int)$item['id']] ?? [], true) ? 'checked' : '' ?>>
                                                        <label class="form-check-label" for="komponenEdit<?= (int)$item['id'] ?>_<?= (int)$komponen['id'] ?>">
                                                            <?= e($komponen['nama_komponen']) ?>
                                                        </label>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Toilet</label>
                                    <select name="toilet" class="form-select" required>
                                        <option value="Dalam"
                                            <?= $item['toilet'] === 'Dalam' ? 'selected' : '' ?>>
                                            Dalam
                                        </option>
                                        <option value="Luar"
                                            <?= $item['toilet'] === 'Luar' ? 'selected' : '' ?>>
                                            Luar
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Dapur</label>
                                    <select name="dapur" class="form-select" required>
                                        <option value="Bersama"
                                            <?= $item['dapur'] === 'Bersama' ? 'selected' : '' ?>>
                                            Bersama
                                        </option>
                                        <option value="Tidak Ada"
                                            <?= $item['dapur'] === 'Tidak Ada' ? 'selected' : '' ?>>
                                            Tidak Ada
                                        </option>
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label">Keamanan</label>
                                    <select name="keamanan" class="form-select" required>
                                        <option value="Pagar"
                                            <?= $item['keamanan'] === 'Pagar' ? 'selected' : '' ?>>
                                            Pagar
                                        </option>
                                        <option value="Tidak Ada"
                                            <?= $item['keamanan'] === 'Tidak Ada' ? 'selected' : '' ?>>
                                            Tidak Ada
                                        </option>
                                    </select>
                                </div>

                            </div>
                        </div>

                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary"
                                data-bs-dismiss="modal">
                                Batal
                            </button>

                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save"></i> Simpan Perubahan
                            </button>
                        </div>

                    </form>

                </div>
            </div>
        </div>

    <?php endforeach; ?>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
