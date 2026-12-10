<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/ahp.php';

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

$error = null;
$hasil = null;

try {
    $hasil = hitungAHP();
} catch (Throwable $ex) {
    $error = $ex->getMessage();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Perhitungan AHP | KOSREK</title>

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
    min-height: 100vh;
    height: 100vh;
    overflow-y: auto;
    position: fixed;
    top: 0;
    left: 0;
    background: #172554;
    color: white;
    padding: 25px 18px;
    z-index: 1000;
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

.table th {
    background: #eef2ff;
    white-space: nowrap;
    text-align: center;
    vertical-align: middle;
}

.table td {
    white-space: nowrap;
    text-align: center;
    vertical-align: middle;
}

.table-responsive {
    border-radius: 9px;
}

.metric {
    background: white;
    border-radius: 12px;
    padding: 20px;
    height: 100%;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.metric h4 {
    font-weight: bold;
    margin-top: 10px;
}

.formula-hint {
    color: #64748b;
    font-size: 13px;
    margin-top: -10px;
    margin-bottom: 12px;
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
        padding: 16px;
    }
}
</style>
</head>

<body>

<?php
$basePath = '../';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">Perhitungan AHP</h3>
            <p class="text-secondary mb-0">
                Analisis bobot prioritas kriteria menggunakan metode Analytical Hierarchy Process.
            </p>
        </div>

        <a href="../dashboard.php" class="btn btn-outline-primary">
            <i class="bi bi-arrow-left"></i> Kembali ke Dashboard
        </a>
    </div>

    <?php if ($error !== null): ?>

        <div class="alert alert-danger">
            <h5 class="fw-bold">
                <i class="bi bi-exclamation-triangle"></i>
                Perhitungan AHP belum dapat dilakukan
            </h5>
            <?= e($error) ?>
            <p class="mb-0 mt-2">
                Periksa kembali data responden dan perbandingan kriteria di database.
            </p>
        </div>

    <?php else: ?>

        <div class="panel">
            <h5 class="fw-bold mb-3">Informasi Perhitungan</h5>
            <p class="mb-1">Jumlah kriteria: <strong><?= count($hasil['kriteria']) ?></strong></p>
            <p class="mb-1">Metode penggabungan penilaian: <strong>Rata-rata Geometrik</strong></p>
            <p class="mb-0">Metode penentuan bobot: <strong>Rata-rata baris normalisasi</strong></p>
        </div>

        <h5 class="fw-bold mb-2">1. Matriks Perbandingan Berpasangan</h5>
<p class="formula-hint">Rumus: nilai gabungan = rata-rata geometrik penilaian responden; nilai kebalikan = 1 ÷ nilai perbandingan.</p>

        <div class="panel">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>Kriteria</th>
                            <?php foreach ($hasil['kriteria'] as $k): ?>
                                <th><?= e($k['kode']) ?></th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil['matriks'] as $i => $baris): ?>
                            <tr>
                                <th><?= e($hasil['kriteria'][$i]['kode']) ?></th>
                                <?php foreach ($baris as $nilai): ?>
                                    <td><?= number_format($nilai, 4, ',', '.') ?></td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr class="fw-bold">
                            <th>Jumlah Kolom</th>
                            <?php foreach ($hasil['jumlah_kolom'] as $jumlah): ?>
                                <td><?= number_format($jumlah, 4, ',', '.') ?></td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <h5 class="fw-bold mb-2">2. Matriks Normalisasi</h5>
<p class="formula-hint">Rumus: nilai normalisasi = nilai pada matriks ÷ jumlah kolom.</p>

        <div class="panel">
            <div class="table-responsive">
                <table class="table table-bordered table-sm">
                    <thead>
                        <tr>
                            <th>Kriteria</th>
                            <?php foreach ($hasil['kriteria'] as $k): ?>
                                <th><?= e($k['kode']) ?></th>
                            <?php endforeach; ?>
                            <th>Bobot Prioritas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil['normalisasi'] as $i => $baris): ?>
                            <tr>
                                <th><?= e($hasil['kriteria'][$i]['kode']) ?></th>
                                <?php foreach ($baris as $nilai): ?>
                                    <td><?= number_format($nilai, 4, ',', '.') ?></td>
                                <?php endforeach; ?>
                                <td class="fw-bold text-primary">
                                    <?= number_format($hasil['bobot'][$i]['bobot'], 4, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <h5 class="fw-bold mb-2">3. Bobot Prioritas Kriteria</h5>
<p class="formula-hint">Rumus: bobot kriteria = jumlah nilai normalisasi pada satu baris ÷ jumlah kriteria.</p>

        <div class="panel">
            <div class="table-responsive">
                <table class="table table-bordered table-hover">
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode</th>
                            <th>Nama Kriteria</th>
                            <th>Bobot AHP</th>
                            <th>Persentase</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasil['bobot'] as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= e($item['kode']) ?></td>
                                <td class="text-start"><?= e($item['nama_kriteria']) ?></td>
                                <td><?= number_format($item['bobot'], 4, ',', '.') ?></td>
                                <td><?= number_format($item['bobot'] * 100, 2, ',', '.') ?>%</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <h5 class="fw-bold mb-2">4. Uji Konsistensi AHP</h5>
<p class="formula-hint">Rumus: CI = (λmaks − n) ÷ (n − 1), sedangkan CR = CI ÷ RI. Penilaian konsisten jika CR ≤ 0,10.</p>

        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <div class="metric">
                    <span class="text-secondary">Lambda Maksimum</span>
                    <h4><?= number_format($hasil['lambda_max'], 4, ',', '.') ?></h4>
                    <small class="text-secondary">Rata-rata hasil (A × bobot) ÷ bobot</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric">
                    <span class="text-secondary">Consistency Index (CI)</span>
                    <h4><?= number_format($hasil['ci'], 4, ',', '.') ?></h4>
                    <small class="text-secondary">(λmaks − n) ÷ (n − 1)</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric">
                    <span class="text-secondary">Random Index (RI)</span>
                    <h4><?= number_format($hasil['ri'], 4, ',', '.') ?></h4>
                    <small class="text-secondary">Nilai acuan berdasarkan jumlah kriteria</small>
                </div>
            </div>
            <div class="col-md-3">
                <div class="metric">
                    <span class="text-secondary">Consistency Ratio (CR)</span>
                    <h4><?= number_format($hasil['cr'], 4, ',', '.') ?></h4>
                    <small class="text-secondary">CI ÷ RI</small>
                </div>
            </div>
        </div>

        <div class="alert <?= $hasil['konsisten'] ? 'alert-success' : 'alert-danger' ?>">
            <h5 class="fw-bold">
                <?= $hasil['konsisten'] ? '<i class="bi bi-check-circle"></i> Penilaian Konsisten' : '<i class="bi bi-exclamation-circle"></i> Penilaian Tidak Konsisten' ?>
            </h5>
            <p class="mb-0">
                Nilai CR = <strong><?= number_format($hasil['cr'], 4, ',', '.') ?></strong>.
                <?php if ($hasil['konsisten']): ?>
                    Karena CR ≤ 0,10, penilaian dinyatakan konsisten dan bobot dapat digunakan dalam perhitungan WP.
                <?php else: ?>
                    Karena CR > 0,10, penilaian perlu ditinjau kembali sebelum bobot digunakan dalam perhitungan WP.
                <?php endif; ?>
            </p>
        </div>

    <?php endif; ?>

</main>
</body>
</html>
0
<div class="

























































































































































































































































































































































































































































































































































































































































































































































































































































































































































































































































































































































































































































"></div>