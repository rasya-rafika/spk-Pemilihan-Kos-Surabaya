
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

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function kembali($pesan, $jenis = 'success') {
    $_SESSION['flash'] = [
        'pesan' => $pesan,
        'jenis' => $jenis
    ];

    header('Location: subkriteria.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';

    try {
        // TAMBAH SUBKRITERIA
        if ($aksi === 'tambah_sub') {
            $kriteriaId = (int)($_POST['kriteria_id'] ?? 0);
            $nama = trim($_POST['nama_subkriteria'] ?? '');
            $tipe = $_POST['tipe_penilaian'] ?? '';
            $nilaiTeks = trim($_POST['nilai_teks'] ?? '');
            $nilai = $_POST['nilai'] ?? '';
            $batasMin = $_POST['batas_min'] ?? '';
            $batasMax = $_POST['batas_max'] ?? '';
            $urutan = (int)($_POST['urutan'] ?? 1);

            if ($kriteriaId <= 0 || $nama === '' || !is_numeric($nilai)) {
                kembali('Data subkriteria belum lengkap.', 'danger');
            }

            if (!in_array($tipe, ['kategori', 'rentang', 'jumlah'], true)) {
                kembali('Jenis penilaian tidak valid.', 'danger');
            }

            $cek = $pdo->prepare("SELECT id FROM kriteria WHERE id = ?");
            $cek->execute([$kriteriaId]);

            if (!$cek->fetch()) {
                kembali('Kriteria tidak ditemukan.', 'danger');
            }

            $stmt = $pdo->prepare("
                INSERT INTO subkriteria
                (kriteria_id, nama_subkriteria, tipe_penilaian,
                 nilai_teks, batas_min, batas_max, nilai, urutan)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $kriteriaId,
                $nama,
                $tipe,
                $nilaiTeks !== '' ? $nilaiTeks : null,
                $batasMin !== '' ? $batasMin : null,
                $batasMax !== '' ? $batasMax : null,
                $nilai,
                $urutan
            ]);

            kembali('Subkriteria berhasil ditambahkan.');
        }

        // EDIT SUBKRITERIA
        if ($aksi === 'edit_sub') {
            $id = (int)($_POST['id'] ?? 0);
            $kriteriaId = (int)($_POST['kriteria_id'] ?? 0);
            $nama = trim($_POST['nama_subkriteria'] ?? '');
            $tipe = $_POST['tipe_penilaian'] ?? '';
            $nilaiTeks = trim($_POST['nilai_teks'] ?? '');
            $nilai = $_POST['nilai'] ?? '';
            $batasMin = $_POST['batas_min'] ?? '';
            $batasMax = $_POST['batas_max'] ?? '';
            $urutan = (int)($_POST['urutan'] ?? 1);

            if ($id <= 0 || $kriteriaId <= 0 || $nama === '' || !is_numeric($nilai)) {
                kembali('Data edit belum lengkap.', 'danger');
            }

            if (!in_array($tipe, ['kategori', 'rentang', 'jumlah'], true)) {
                kembali('Jenis penilaian tidak valid.', 'danger');
            }

            $stmt = $pdo->prepare("
                UPDATE subkriteria
                SET kriteria_id = ?,
                    nama_subkriteria = ?,
                    tipe_penilaian = ?,
                    nilai_teks = ?,
                    batas_min = ?,
                    batas_max = ?,
                    nilai = ?,
                    urutan = ?
                WHERE id = ?
            ");

            $stmt->execute([
                $kriteriaId,
                $nama,
                $tipe,
                $nilaiTeks !== '' ? $nilaiTeks : null,
                $batasMin !== '' ? $batasMin : null,
                $batasMax !== '' ? $batasMax : null,
                $nilai,
                $urutan,
                $id
            ]);

            kembali('Subkriteria berhasil diperbarui.');
        }

        // HAPUS SUBKRITERIA
        if ($aksi === 'hapus_sub') {
            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare("DELETE FROM subkriteria WHERE id = ?");
            $stmt->execute([$id]);

            kembali('Subkriteria berhasil dihapus.');
        }

        // TAMBAH KOMPONEN FASILITAS
        if ($aksi === 'tambah_komponen') {
            $nama = trim($_POST['nama_komponen'] ?? '');
            $nilaiAda = (int)($_POST['nilai_ada'] ?? 1);
            $nilaiTidakAda = (int)($_POST['nilai_tidak_ada'] ?? 0);

            if ($nama === '') {
                kembali('Nama komponen harus diisi.', 'danger');
            }

            $stmt = $pdo->prepare("
                INSERT INTO komponen_fasilitas
                (nama_komponen, nilai_ada, nilai_tidak_ada)
                VALUES (?, ?, ?)
            ");

            $stmt->execute([$nama, $nilaiAda, $nilaiTidakAda]);

            kembali('Komponen fasilitas berhasil ditambahkan.');
        }

        // EDIT KOMPONEN FASILITAS
        if ($aksi === 'edit_komponen') {
            $id = (int)($_POST['id'] ?? 0);
            $nama = trim($_POST['nama_komponen'] ?? '');
            $nilaiAda = (int)($_POST['nilai_ada'] ?? 1);
            $nilaiTidakAda = (int)($_POST['nilai_tidak_ada'] ?? 0);

            if ($id <= 0 || $nama === '') {
                kembali('Data komponen belum lengkap.', 'danger');
            }

            $stmt = $pdo->prepare("
                UPDATE komponen_fasilitas
                SET nama_komponen = ?,
                    nilai_ada = ?,
                    nilai_tidak_ada = ?
                WHERE id = ?
            ");

            $stmt->execute([$nama, $nilaiAda, $nilaiTidakAda, $id]);

            kembali('Komponen fasilitas berhasil diperbarui.');
        }

        // HAPUS KOMPONEN FASILITAS
        if ($aksi === 'hapus_komponen') {
            $id = (int)($_POST['id'] ?? 0);

            $stmt = $pdo->prepare("
                DELETE FROM komponen_fasilitas WHERE id = ?
            ");
            $stmt->execute([$id]);

            kembali('Komponen fasilitas berhasil dihapus.');
        }

    } catch (PDOException $err) {
        if ($err->getCode() === '23000') {
            kembali('Data tersebut sudah ada atau masih digunakan.', 'danger');
        }

        kembali('Terjadi kesalahan database: ' . $err->getMessage(), 'danger');
    }
}

// AMBIL DATA KRITERIA
$kriteria = $pdo->query("
    SELECT id, kode, nama_kriteria, kategori
    FROM kriteria
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// AMBIL DATA SUBKRITERIA
$subkriteria = $pdo->query("
    SELECT s.*, k.kode, k.nama_kriteria, k.kategori
    FROM subkriteria s
    JOIN kriteria k ON s.kriteria_id = k.id
    ORDER BY k.id ASC, s.urutan ASC, s.id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// KELOMPOKKAN SUBKRITERIA
$kelompokSub = [];

foreach ($subkriteria as $item) {
    $kelompokSub[$item['kriteria_id']][] = $item;
}

// AMBIL KOMPONEN FASILITAS
$komponen = $pdo->query("
    SELECT * FROM komponen_fasilitas
    ORDER BY id ASC
")->fetchAll(PDO::FETCH_ASSOC);

// DATA EDIT
$editSub = null;
$editKomponen = null;

if (isset($_GET['edit_sub'])) {
    $stmt = $pdo->prepare("SELECT * FROM subkriteria WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_sub']]);
    $editSub = $stmt->fetch(PDO::FETCH_ASSOC);
}

if (isset($_GET['edit_komponen'])) {
    $stmt = $pdo->prepare("SELECT * FROM komponen_fasilitas WHERE id = ?");
    $stmt->execute([(int)$_GET['edit_komponen']]);
    $editKomponen = $stmt->fetch(PDO::FETCH_ASSOC);
}

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Subkriteria | SPK Kos Surabaya</title>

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
            z-index: 10;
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
            margin-bottom: 25px;
        }

        .table th {
            background: #f1f5f9;
            color: #334155;
            font-size: 13px;
            padding: 14px;
            white-space: nowrap;
        }

        .table td {
            padding: 13px;
            vertical-align: middle;
        }

        .code-badge {
            background: #e0e7ff;
            color: #4338ca;
            padding: 6px 10px;
            border-radius: 7px;
            font-weight: bold;
        }

        .benefit {
            background: #dcfce7;
            color: #166534;
        }

        .cost {
            background: #fee2e2;
            color: #991b1b;
        }

        .section-title {
            font-weight: bold;
            margin-bottom: 18px;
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

    <a href="subkriteria.php" class="active">
        <i class="bi bi-diagram-3"></i>
        <span class="menu-text"> Data Subkriteria</span>
    </a>

    <a href="alternatif.php">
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
        <h3 class="fw-bold mb-1">Data Subkriteria</h3>
        <p class="text-secondary mb-0">
            Pengelolaan rincian dan skala penilaian setiap kriteria kos
        </p>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= e($flash['jenis']) ?> alert-dismissible fade show">
            <?= e($flash['pesan']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- FORM TAMBAH / EDIT SUBKRITERIA -->
    <div class="content-card">
        <h5 class="section-title">
            <?= $editSub ? 'Edit Subkriteria' : 'Tambah Subkriteria' ?>
        </h5>

        <form method="POST">
            <input type="hidden" name="aksi"
                   value="<?= $editSub ? 'edit_sub' : 'tambah_sub' ?>">

            <?php if ($editSub): ?>
                <input type="hidden" name="id" value="<?= (int)$editSub['id'] ?>">
            <?php endif; ?>

            <div class="row g-3">

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Kriteria</label>
                    <select name="kriteria_id" class="form-select" required>
                        <option value="">Pilih kriteria</option>
                        <?php foreach ($kriteria as $k): ?>
                            <option value="<?= (int)$k['id'] ?>"
                                <?= $editSub && $editSub['kriteria_id'] == $k['id'] ? 'selected' : '' ?>>
                                <?= e($k['kode'] . ' - ' . $k['nama_kriteria']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label fw-semibold">Nama Subkriteria</label>
                    <input type="text" name="nama_subkriteria"
                           class="form-control" required
                           value="<?= e($editSub['nama_subkriteria'] ?? '') ?>"
                           placeholder="Contoh: Toilet dalam">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Jenis Penilaian</label>
                    <select name="tipe_penilaian" class="form-select" required>
                        <?php
                        $tipeAktif = $editSub['tipe_penilaian'] ?? '';
                        ?>
                        <option value="kategori" <?= $tipeAktif === 'kategori' ? 'selected' : '' ?>>Kategori</option>
                        <option value="rentang" <?= $tipeAktif === 'rentang' ? 'selected' : '' ?>>Rentang</option>
                        <option value="jumlah" <?= $tipeAktif === 'jumlah' ? 'selected' : '' ?>>Jumlah</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nilai Teks</label>
                    <input type="text" name="nilai_teks"
                           class="form-control"
                           value="<?= e($editSub['nilai_teks'] ?? '') ?>"
                           placeholder="Opsional">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nilai Konversi</label>
                    <input type="number" name="nilai" step="0.01"
                           class="form-control" required
                           value="<?= e($editSub['nilai'] ?? '') ?>"
                           placeholder="Contoh: 2">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Batas Minimum</label>
                    <input type="number" name="batas_min" step="0.01"
                           class="form-control"
                           value="<?= e($editSub['batas_min'] ?? '') ?>"
                           placeholder="Kosongkan jika tidak digunakan">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Batas Maksimum</label>
                    <input type="number" name="batas_max" step="0.01"
                           class="form-control"
                           value="<?= e($editSub['batas_max'] ?? '') ?>"
                           placeholder="Kosongkan jika tidak digunakan">
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Urutan</label>
                    <input type="number" name="urutan" min="1"
                           class="form-control"
                           value="<?= e($editSub['urutan'] ?? 1) ?>">
                </div>

            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save"></i>
                    <?= $editSub ? 'Simpan Perubahan' : 'Tambah Subkriteria' ?>
                </button>

                <?php if ($editSub): ?>
                    <a href="subkriteria.php" class="btn btn-secondary">
                        Batal
                    </a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- TABEL SUBKRITERIA -->
    <?php foreach ($kriteria as $k): ?>
        <div class="content-card">

            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h5 class="section-title mb-1">
                        <?= e($k['nama_kriteria']) ?>
                        (<?= e($k['kode']) ?>)
                    </h5>

                    <span class="badge <?= $k['kategori'] === 'Cost' ? 'cost' : 'benefit' ?>">
                        <?= e($k['kategori']) ?>
                    </span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover table-bordered">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Subkriteria</th>
                            <th>Jenis</th>
                            <th>Batas Minimum</th>
                            <th>Batas Maksimum</th>
                            <th>Nilai</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $daftar = $kelompokSub[$k['id']] ?? [];
                    ?>

                    <?php if (empty($daftar)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary">
                                Belum ada subkriteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftar as $i => $s): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td class="fw-semibold"><?= e($s['nama_subkriteria']) ?></td>
                                <td><?= e(ucfirst($s['tipe_penilaian'])) ?></td>
                                <td><?= $s['batas_min'] !== null ? e($s['batas_min']) : '-' ?></td>
                                <td><?= $s['batas_max'] !== null ? e($s['batas_max']) : '-' ?></td>
                                <td>
                                    <span class="badge text-bg-primary">
                                        <?= e($s['nilai']) ?>
                                    </span>
                                </td>
                                <td class="text-nowrap">
                                    <a href="?edit_sub=<?= (int)$s['id'] ?>"
                                       class="btn btn-warning btn-sm">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>

                                    <form method="POST" class="d-inline"
                                          onsubmit="return confirm('Yakin ingin menghapus subkriteria ini?')">
                                        <input type="hidden" name="aksi" value="hapus_sub">
                                        <input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">
                                            <i class="bi bi-trash"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; ?>


    <!-- KOMPONEN FASILITAS -->
    <div class="content-card">
        <h5 class="section-title">Komponen Fasilitas (C5)</h5>

        <p class="text-secondary">
            Setiap komponen memiliki nilai Ada = 1 dan Tidak Ada = 0.
            Jumlah komponen akan digunakan untuk menentukan nilai fasilitas.
        </p>

        <form method="POST" class="row g-3 mb-4">
            <input type="hidden" name="aksi" value="tambah_komponen">

            <div class="col-md-6">
                <label class="form-label fw-semibold">Nama Komponen</label>
                <input type="text" name="nama_komponen"
                       class="form-control" required
                       placeholder="Contoh: Wi-Fi">
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold">Nilai Ada</label>
                <input type="number" name="nilai_ada"
                       class="form-control" value="1" min="0" required>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold">Nilai Tidak Ada</label>
                <input type="number" name="nilai_tidak_ada"
                       class="form-control" value="0" min="0" required>
            </div>

            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-plus-circle"></i> Tambah
                </button>
            </div>
        </form>

        <?php if ($editKomponen): ?>
            <div class="alert alert-warning">
                <strong>Edit komponen:</strong> <?= e($editKomponen['nama_komponen']) ?>

                <form method="POST" class="row g-3 mt-1">
                    <input type="hidden" name="aksi" value="edit_komponen">
                    <input type="hidden" name="id" value="<?= (int)$editKomponen['id'] ?>">

                    <div class="col-md-6">
                        <label class="form-label">Nama Komponen</label>
                        <input type="text" name="nama_komponen"
                               class="form-control" required
                               value="<?= e($editKomponen['nama_komponen']) ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Nilai Ada</label>
                        <input type="number" name="nilai_ada"
                               class="form-control" min="0"
                               value="<?= e($editKomponen['nilai_ada']) ?>">
                    </div>

                    <div class="col-md-2">
                        <label class="form-label">Nilai Tidak Ada</label>
                        <input type="number" name="nilai_tidak_ada"
                               class="form-control" min="0"
                               value="<?= e($editKomponen['nilai_tidak_ada']) ?>">
                    </div>

                    <div class="col-md-2 d-flex align-items-end gap-2">
                        <button class="btn btn-success" type="submit">Simpan</button>
                        <a href="subkriteria.php" class="btn btn-secondary">Batal</a>
                    </div>
                </form>
            </div>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-hover table-bordered">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Komponen</th>
                        <th>Nilai Ada</th>
                        <th>Nilai Tidak Ada</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($komponen as $i => $item): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td class="fw-semibold"><?= e($item['nama_komponen']) ?></td>
                            <td><?= e($item['nilai_ada']) ?></td>
                            <td><?= e($item['nilai_tidak_ada']) ?></td>
                            <td class="text-nowrap">
                                <a href="?edit_komponen=<?= (int)$item['id'] ?>"
                                   class="btn btn-warning btn-sm">
                                    <i class="bi bi-pencil"></i> Edit
                                </a>

                                <form method="POST" class="d-inline"
                                      onsubmit="return confirm('Yakin ingin menghapus komponen ini?')">
                                    <input type="hidden" name="aksi" value="hapus_komponen">
                                    <input type="hidden" name="id" value="<?= (int)$item['id'] ?>">
                                    <button type="submit" class="btn btn-danger btn-sm">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>


    <!-- SKALA FASILITAS -->
    <div class="content-card">
        <h5 class="section-title">Skala Penilaian Fasilitas (C5)</h5>

        <div class="table-responsive">
            <table class="table table-bordered">
                <thead>
                    <tr>
                        <th>Total Komponen</th>
                        <th>Keterangan</th>
                        <th>Nilai C5</th>
                    </tr>
                </thead>

                <tbody>
                    <tr>
                        <td>1</td>
                        <td>Sangat Kurang Lengkap</td>
                        <td>1</td>
                    </tr>
                    <tr>
                        <td>2</td>
                        <td>Kurang Lengkap</td>
                        <td>2</td>
                    </tr>
                    <tr>
                        <td>3</td>
                        <td>Cukup</td>
                        <td>3</td>
                    </tr>
                    <tr>
                        <td>4</td>
                        <td>Lengkap</td>
                        <td>4</td>
                    </tr>
                    <tr>
                        <td>5</td>
                        <td>Sangat Lengkap</td>
                        <td>5</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="alert alert-info mb-0">
            Nilai fasilitas dihitung dari jumlah komponen yang tersedia.
            Dokumen penelitian belum menetapkan nilai untuk total komponen 0.
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
