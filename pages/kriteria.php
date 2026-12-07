<?php
require_once __DIR__ . '/../config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

// Menentukan halaman aktif untuk sidebar
$currentPage = basename($_SERVER['PHP_SELF']);

// Ambil data kriteria dari database
$stmt = db()->query(
    "SELECT id, kode, nama_kriteria, kategori, bobot
     FROM kriteria
     ORDER BY id ASC"
);

$kriteria = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total bobot teoritis AHP adalah 1 atau 100%
$totalBobot = 1.0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kriteria | SPK Kos Surabaya</title>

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
        }

        .table td {
            padding: 15px;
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

        .summary {
            background: #eef2ff;
            padding: 18px;
            border-radius: 12px;
            margin-bottom: 20px;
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

    <a href="../dashboard.php"
       class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">
        <i class="bi bi-grid"></i>
        <span class="menu-text"> Dashboard</span>
    </a>

    <a href="kriteria.php"
       class="<?= $currentPage === 'kriteria.php' ? 'active' : '' ?>">
        <i class="bi bi-list-check"></i>
        <span class="menu-text"> Data Kriteria</span>
    </a>

    <!-- Menu Data Subkriteria ditambahkan agar tetap tampil di sidebar -->
    <a href="subkriteria.php"
       class="<?= $currentPage === 'subkriteria.php' ? 'active' : '' ?>">
        <i class="bi bi-diagram-3"></i>
        <span class="menu-text"> Data Subkriteria</span>
    </a>

    <a href="alternatif.php"
       class="<?= $currentPage === 'alternatif.php' ? 'active' : '' ?>">
        <i class="bi bi-houses"></i>
        <span class="menu-text"> Data Alternatif</span>
    </a>

    <a href="penilaian.php"
       class="<?= $currentPage === 'penilaian.php' ? 'active' : '' ?>">
        <i class="bi bi-clipboard-data"></i>
        <span class="menu-text"> Penilaian</span>
    </a>

    <a href="hasil_ahp.php"
       class="<?= $currentPage === 'hasil_ahp.php' ? 'active' : '' ?>">
        <i class="bi bi-calculator"></i>
        <span class="menu-text"> Perhitungan AHP</span>
    </a>

    <a href="ranking.php"
       class="<?= $currentPage === 'ranking.php' ? 'active' : '' ?>">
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

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Data Kriteria</h3>
            <p class="text-secondary mb-0">
                Daftar kriteria penilaian pemilihan kos terbaik
            </p>
        </div>
    </div>

    <div class="summary">
        <div class="row">
            <div class="col-md-6">
                <small class="text-secondary">Total Kriteria</small>
                <h3 class="fw-bold mb-0"><?= count($kriteria) ?></h3>
            </div>

            <div class="col-md-6">
                <small class="text-secondary">Total Bobot</small>
                <h3 class="fw-bold mb-0">
                    <?= number_format($totalBobot, 4, ',', '.') ?>
                </h3>
            </div>
        </div>
    </div>

    <div class="content-card">

        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Tabel Kriteria</h5>
            <span class="badge text-bg-primary">
                <?= count($kriteria) ?> Kriteria
            </span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode</th>
                        <th>Nama Kriteria</th>
                        <th>Kategori</th>
                        <th>Bobot AHP</th>
                        <th>Persentase</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($kriteria as $index => $item): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>

                        <td>
                            <span class="code-badge">
                                <?= htmlspecialchars($item['kode']) ?>
                            </span>
                        </td>

                        <td class="fw-semibold">
                            <?= htmlspecialchars($item['nama_kriteria']) ?>
                        </td>

                        <td>
                            <span class="badge <?= $item['kategori'] === 'Cost' ? 'cost' : 'benefit' ?>">
                                <?= htmlspecialchars($item['kategori']) ?>
                            </span>
                        </td>

                        <td>
                            <?= number_format((float)$item['bobot'], 4, ',', '.') ?>
                        </td>

                        <td>
                            <?= number_format((float)$item['bobot'] * 100, 2, ',', '.') ?>%
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>

                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="4" class="text-end">Total Bobot</td>
                        <td><?= number_format($totalBobot, 4, ',', '.') ?></td>
                        <td><?= number_format($totalBobot * 100, 2, ',', '.') ?>%</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="alert alert-info mb-0">
            <i class="bi bi-info-circle"></i>
            Bobot kriteria berasal dari hasil perhitungan metode AHP.
            Total bobot secara teoritis adalah 1 atau 100%.
            Perbedaan kecil pada penjumlahan bobot yang ditampilkan dapat
            terjadi akibat pembulatan angka desimal.
            Kategori Cost akan menggunakan pangkat negatif pada perhitungan WP.
        </div>

    </div>

</main>

</body>
</html>
