
<?php

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/wp.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$hasilWP = null;
$error = null;

try {
    // Hitung ulang WP dan simpan hasil terbaru
    $hasilWP = hitungWP();
} catch (Throwable $ex) {
    $error = $ex->getMessage();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Hasil Ranking WP | SPK Kos Surabaya</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    margin: 0;
    background: #f5f6fa;
    font-family: Arial, sans-serif;
    color: #1e293b;
}

.sidebar {
    width: 250px;
    height: 100vh;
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

.panel {
    background: white;
    padding: 22px;
    border-radius: 14px;
    margin-bottom: 24px;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.stat-card {
    background: white;
    border-radius: 14px;
    padding: 22px;
    height: 100%;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.table th {
    background: #eef2ff;
    white-space: nowrap;
    text-align: center;
}

.table td {
    vertical-align: middle;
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

    <a href="ranking.php" class="active">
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

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Hasil Perankingan WP</h3>
            <p class="text-secondary mb-0">
                Pemeringkatan alternatif kos menggunakan metode Weighted Product.
            </p>
        </div>

        <a href="../dashboard.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i> Dashboard
        </a>
    </div>

    <?php if ($error !== null): ?>

        <div class="alert alert-danger">
            <h5 class="fw-bold">
                <i class="bi bi-exclamation-triangle"></i>
                Perhitungan WP belum dapat dilakukan
            </h5>
            <?= e($error) ?>
            <p class="mb-0 mt-2">
                Periksa data kriteria, alternatif, penilaian, dan bobot AHP.
            </p>
        </div>

    <?php else: ?>

        <?php
        $peringkatPertama = $hasilWP['hasil'][0];
        ?>

        <div class="row g-3 mb-4">

            <div class="col-md-4">
                <div class="stat-card">
                    <span class="text-secondary">Jumlah Alternatif</span>
                    <h3 class="fw-bold mt-2">
                        <?= $hasilWP['jumlah_alternatif'] ?>
                    </h3>
                    <small class="text-secondary">Data kos yang dihitung</small>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <span class="text-secondary">Jumlah Kriteria</span>
                    <h3 class="fw-bold mt-2">
                        <?= $hasilWP['jumlah_kriteria'] ?>
                    </h3>
                    <small class="text-secondary">Kriteria berbobot AHP</small>
                </div>
            </div>

            <div class="col-md-4">
                <div class="stat-card">
                    <span class="text-secondary">Total Vektor V</span>
                    <h3 class="fw-bold mt-2">
                        <?= number_format($hasilWP['total_v'], 4, ',', '.') ?>
                    </h3>
                    <small class="text-secondary">Target total = 1,0000</small>
                </div>
            </div>

        </div>

        <div class="panel">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <div class="fs-1 text-warning">
                    <i class="bi bi-trophy-fill"></i>
                </div>
                <div>
                    <span class="text-secondary">Alternatif dengan nilai tertinggi</span>
                    <h4 class="fw-bold mb-1">
                        <?= e($peringkatPertama['nama_kos']) ?>
                    </h4>
                    <span class="text-primary fw-bold">
                        Nilai Vektor V:
                        <?= number_format($peringkatPertama['nilai_v'], 4, ',', '.') ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="panel">
            <h5 class="fw-bold mb-3">Tabel Hasil Perhitungan Vektor S dan V</h5>

            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>Alternatif</th>
                            <th>Nama Kos</th>
                            <th>Vektor S</th>
                            <th>Vektor V</th>
                            <th>Ranking</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php foreach ($hasilWP['hasil'] as $item): ?>
                            <tr>
                                <td class="text-center">
                                    <?= e($item['alternatif_id']) ?>
                                </td>

                                <td>
                                    <?= e($item['nama_kos']) ?>
                                </td>

                                <td class="text-end">
                                    <?= number_format($item['nilai_s'], 4, ',', '.') ?>
                                </td>

                                <td class="text-end fw-semibold">
                                    <?= number_format($item['nilai_v'], 4, ',', '.') ?>
                                </td>

                                <td class="text-center">
                                    <?php if ($item['ranking'] <= 3): ?>
                                        <span class="badge text-bg-success">
                                            <?= $item['ranking'] ?>
                                        </span>
                                    <?php else: ?>
                                        <?= $item['ranking'] ?>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>

                    <tfoot>
                        <tr class="fw-bold">
                            <td colspan="2" class="text-end">Total</td>
                            <td class="text-end">
                                <?= number_format($hasilWP['total_s'], 4, ',', '.') ?>
                            </td>
                            <td class="text-end">
                                <?= number_format($hasilWP['total_v'], 4, ',', '.') ?>
                            </td>
                            <td class="text-center">-</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="panel">
            <h5 class="fw-bold mb-3">Keterangan Perhitungan</h5>
            <ul class="mb-0">
                <li>Bobot kriteria diperoleh dari hasil perhitungan AHP.</li>
                <li>Kriteria benefit menggunakan pangkat positif.</li>
                <li>Kriteria cost menggunakan pangkat negatif.</li>
                <li>Nilai Vektor V yang lebih besar menunjukkan alternatif yang lebih diutamakan.</li>
                <li>Hasil perhitungan disimpan otomatis ke tabel hasil_wp.</li>
            </ul>
        </div>

    <?php endif; ?>

</main>

</body>
</html>
