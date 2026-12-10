<?php
require_once __DIR__ . '/config/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Proteksi halaman: wajib login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Mengambil jumlah data
$jumlahKriteria = db()->query(
    "SELECT COUNT(*) FROM kriteria"
)->fetchColumn();

$jumlahAlternatif = db()->query(
    "SELECT COUNT(*) FROM alternatif"
)->fetchColumn();

$jumlahPenilaian = db()->query(
    "SELECT COUNT(*) FROM penilaian"
)->fetchColumn();

// Mengambil 3 hasil ranking WP teratas yang sudah tersimpan
// Hasil ini mengikuti perhitungan terbaru pada halaman Hasil Ranking WP.
$topKos = [];
$errorRanking = null;

try {
    $stmtTopKos = db()->query("
    SELECT
        a.id AS alternatif_id,
        a.nama_kos,
        a.harga_sewa,
        a.jarak_kampus_meter,
        a.luas_kamar,
        a.fasilitas,
        a.toilet,
        a.dapur,
        a.keamanan,
        h.nilai_v,
        h.ranking
    FROM hasil_wp h
    INNER JOIN alternatif a
        ON a.id = h.alternatif_id
    ORDER BY h.ranking ASC
    LIMIT 3
");

    $topKos = $stmtTopKos->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $ex) {
    // Dashboard tetap dapat dibuka meskipun hasil WP belum tersedia.
    $errorRanking = $ex->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard | SPK Kos Surabaya</title>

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
    overflow-y: auto;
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

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    border-radius: 14px;
    padding: 23px;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
    height: 100%;
}

.stat-icon {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #e0e7ff;
    color: #4338ca;
    font-size: 23px;
    margin-bottom: 17px;
}

.welcome {
    background: linear-gradient(120deg, #312e81, #4f46e5);
    color: white;
    padding: 30px;
    border-radius: 16px;
    margin-bottom: 28px;
}

.quick-card {
    background: white;
    padding: 22px;
    border-radius: 14px;
    text-decoration: none;
    color: #1e293b;
    display: block;
    height: 100%;
    border: 1px solid #e5e7eb;
    transition: .2s;
}

.quick-card:hover {
    border-color: #6366f1;
    transform: translateY(-3px);
    color: #4338ca;
}

.recommendation-card {
    background: white;
    border: 1px solid #e5e7eb;
    border-radius: 14px;
    padding: 20px;
    height: 100%;
    box-shadow: 0 3px 15px rgba(0,0,0,.04);
}

.rank-number {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #eef2ff;
    color: #4338ca;
    font-size: 20px;
    font-weight: bold;
    flex-shrink: 0;
}

.rank-number.first {
    background: #fef3c7;
    color: #92400e;
}

.rank-number.second {
    background: #e2e8f0;
    color: #334155;
}

.rank-number.third {
    background: #ffedd5;
    color: #9a3412;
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

<?php
// Memanggil sidebar bersama untuk seluruh halaman
$basePath = '';
require_once __DIR__ . '/includes/sidebar.php';
?>

<main class="main">

    <div class="topbar">
        <div>
            <h4 class="fw-bold mb-1">Dashboard</h4>
            <small class="text-secondary">
                Sistem Pendukung Keputusan Pemilihan Kos Terbaik
            </small>
        </div>

        <div class="fw-semibold">
            <i class="bi bi-person-circle"></i>
            <?= htmlspecialchars($_SESSION['username']) ?>
        </div>
    </div>

    <section class="welcome">
    <h3 class="fw-bold">
        Selamat Datang di KOSREK!
    </h3>
    <p class="mb-2">
        Temukan kos terbaik di Surabaya dengan lebih mudah dan tepat.
    </p>
    <small>
        KOSREK membantu kamu menentukan pilihan kos berdasarkan
        berbagai kriteria melalui metode AHP dan Weighted Product (WP).
    </small>
</section>

    <h5 class="fw-bold mb-3">Ringkasan Data</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-list-check"></i>
                </div>
                <h3 class="fw-bold"><?= $jumlahKriteria ?></h3>
                <p class="text-secondary mb-0">Jumlah Kriteria</p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-houses"></i>
                </div>
                <h3 class="fw-bold"><?= $jumlahAlternatif ?></h3>
                <p class="text-secondary mb-0">Jumlah Alternatif Kos</p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-clipboard-data"></i>
                </div>
                <h3 class="fw-bold"><?= $jumlahPenilaian ?></h3>
                <p class="text-secondary mb-0">Total Data Penilaian</p>
            </div>
        </div>

    </div>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h5 class="fw-bold mb-1">3 Kos Paling Direkomendasikan</h5>
            <small class="text-secondary">
                Berdasarkan urutan hasil perhitungan Weighted Product (WP).
            </small>
        </div>

        <a href="pages/ranking.php" class="btn btn-outline-primary btn-sm">
            Lihat Semua Ranking <i class="bi bi-arrow-right"></i>
        </a>
    </div>

    <?php if ($errorRanking !== null): ?>

        <div class="alert alert-warning">
            Hasil ranking belum dapat ditampilkan. Pastikan tabel
            <strong>hasil_wp</strong> tersedia di database.
            <a href="pages/ranking.php" class="alert-link">
                Buka halaman Hasil Ranking WP
            </a>
            untuk menjalankan perhitungan.
        </div>

    <?php elseif (count($topKos) === 0): ?>

        <div class="alert alert-info mb-4">
            Belum ada hasil ranking yang tersimpan.
            Silakan buka halaman
            <a href="pages/ranking.php" class="alert-link">Hasil Ranking WP</a>
            untuk menghitung dan menyimpan peringkat kos terlebih dahulu.
        </div>

    <?php else: ?>

        <div class="row g-3 mb-4">
            <?php foreach ($topKos as $item): ?>
                <?php
                $rankClass = '';
                if ((int) $item['ranking'] === 1) {
                    $rankClass = 'first';
                } elseif ((int) $item['ranking'] === 2) {
                    $rankClass = 'second';
                } elseif ((int) $item['ranking'] === 3) {
                    $rankClass = 'third';
                }
                ?>
                <div class="col-md-4">
                    <div class="recommendation-card">
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <div class="rank-number <?= $rankClass ?>">
                                <?= (int) $item['ranking'] ?>
                            </div>
                            <div>
                                <small class="text-secondary">Peringkat <?= (int) $item['ranking'] ?></small>
                                <div class="fw-bold">
                                    <?= (int) $item['ranking'] === 1 ? 'Rekomendasi Terbaik' : 'Rekomendasi Kos' ?>
                                </div>
                            </div>
                        </div>

                        <h6 class="fw-bold mb-3">
    <?= htmlspecialchars($item['nama_kos'], ENT_QUOTES, 'UTF-8') ?>
</h6>

<div class="mb-3">

    <?php if ($item['harga_sewa'] !== null): ?>
        <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-wallet2 text-primary"></i>
            <span class="small text-secondary">Harga:</span>
            <strong class="small">
                Rp<?= number_format((float)$item['harga_sewa'], 0, ',', '.') ?>/bulan
            </strong>
        </div>
    <?php endif; ?>

    <?php if (!empty($item['jarak_kampus_meter'])): ?>
        <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-geo-alt text-primary"></i>
            <span class="small text-secondary">Jarak:</span>
            <strong class="small">
                <?= htmlspecialchars($item['jarak_kampus_meter'], ENT_QUOTES, 'UTF-8') ?>
            </strong>
        </div>
    <?php endif; ?>

    <?php if (!empty($item['luas_kamar'])): ?>
        <div class="d-flex align-items-center gap-2 mb-2">
            <i class="bi bi-aspect-ratio text-primary"></i>
            <span class="small text-secondary">Luas kamar:</span>
            <strong class="small">
                <?= htmlspecialchars($item['luas_kamar'], ENT_QUOTES, 'UTF-8') ?>
            </strong>
        </div>
    <?php endif; ?>

    
<?php
$jumlahKomponen = 0;

if (preg_match('/(\d+)\s*dari\s*\d+/i', (string) $item['fasilitas'], $matches)) {
    $jumlahKomponen = (int) $matches[1];
}

$kategoriFasilitas = [
    1 => 'Sangat Kurang Lengkap',
    2 => 'Kurang Lengkap',
    3 => 'Cukup',
    4 => 'Lengkap',
    5 => 'Sangat Lengkap'
];

$labelFasilitas = $kategoriFasilitas[$jumlahKomponen] ?? 'Belum dinilai';
?>

<div class="d-flex align-items-start gap-2 mb-2">
    <i class="bi bi-stars text-primary"></i>
    <span class="small text-secondary">Fasilitas:</span>
    <strong class="small">
        <?= htmlspecialchars($labelFasilitas, ENT_QUOTES, 'UTF-8') ?>
    </strong>
</div>


</div>

<hr>

                        <div class="text-secondary small mb-1">Nilai Preferensi (Vektor V)</div>
                        <div class="fs-5 fw-bold text-primary">
                            <?= number_format((float) $item['nilai_v'], 4, ',', '.') ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php endif; ?>

    <h5 class="fw-bold mb-3">Menu Utama</h5>

    <div class="row g-3">

        <div class="col-md-4">
            <a href="pages/kriteria.php" class="quick-card">
                <i class="bi bi-list-check fs-2 text-primary"></i>
                <h6 class="fw-bold mt-3">Data Kriteria</h6>
                <small class="text-secondary">
                    Kelola delapan kriteria pemilihan kos.
                </small>
            </a>
        </div>

        <div class="col-md-4">
            <a href="pages/alternatif.php" class="quick-card">
                <i class="bi bi-houses fs-2 text-primary"></i>
                <h6 class="fw-bold mt-3">Data Alternatif</h6>
                <small class="text-secondary">
                    Kelola data alternatif kos.
                </small>
            </a>
        </div>

        <div class="col-md-4">
            <a href="pages/hasil_ahp.php" class="quick-card">
                <i class="bi bi-calculator fs-2 text-primary"></i>
                <h6 class="fw-bold mt-3">Perhitungan AHP</h6>
                <small class="text-secondary">
                    Pengolahan bobot prioritas kriteria.
                </small>
            </a>
        </div>

        <div class="col-md-4">
            <a href="pages/ranking.php" class="quick-card">
                <i class="bi bi-trophy fs-2 text-primary"></i>
                <h6 class="fw-bold mt-3">Hasil Ranking WP</h6>
                <small class="text-secondary">
                    Lihat peringkat rekomendasi kos terbaik.
                </small>
            </a>
        </div>

        <div class="col-md-4">
            <a href="pages/analisis_sensitivitas.php" class="quick-card">
                <i class="bi bi-sliders fs-2 text-primary"></i>
                <h6 class="fw-bold mt-3">Analisis Sensitivitas</h6>
                <small class="text-secondary">
                    Analisis perubahan bobot terhadap hasil perangkingan.
                </small>
            </a>
        </div>

    </div>

</main>

</body>
</html>
