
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

$jumlahKriteria = db()->query(
    "SELECT COUNT(*) FROM kriteria"
)->fetchColumn();

$jumlahAlternatif = db()->query(
    "SELECT COUNT(*) FROM alternatif"
)->fetchColumn();

$jumlahPenilaian = db()->query(
    "SELECT COUNT(*) FROM penilaian"
)->fetchColumn();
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

    <a href="dashboard.php" class="active">
        <i class="bi bi-grid"></i>
        <span class="menu-text"> Dashboard</span>
    </a>

    <a href="pages/kriteria.php">
        <i class="bi bi-list-check"></i>
        <span class="menu-text"> Data Kriteria</span>
    </a>

    <a href="pages/subkriteria.php">
        <i class="bi bi-diagram-3"></i>
        <span class="menu-text"> Data Subkriteria</span>
    </a>

    <a href="pages/alternatif.php">
        <i class="bi bi-houses"></i>
        <span class="menu-text"> Data Alternatif</span>
    </a>

    <a href="pages/penilaian.php">
        <i class="bi bi-clipboard-data"></i>
        <span class="menu-text"> Penilaian</span>
    </a>

    <a href="pages/hasil_ahp.php">
        <i class="bi bi-calculator"></i>
        <span class="menu-text"> Perhitungan AHP</span>
    </a>

    <a href="pages/ranking.php">
        <i class="bi bi-trophy"></i>
        <span class="menu-text"> Hasil Ranking WP</span>
    </a>

    <hr>

    <a href="logout.php">
        <i class="bi bi-box-arrow-right"></i>
        <span class="menu-text"> Keluar</span>
    </a>
</aside>

<main class="main">

    <div class="topbar">
        <div>
            <h4 class="fw-bold mb-1">Dashboard</h4>
            <small class="text-secondary">Sistem Pendukung Keputusan Pemilihan Kos Terbaik</small>
        </div>

        <div class="fw-semibold">
            <i class="bi bi-person-circle"></i>
            <?= htmlspecialchars($_SESSION['username']) ?>
        </div>
    </div>

    <section class="welcome">
        <h3 class="fw-bold">Selamat Datang di SPK Kos Surabaya!</h3>
        <p class="mb-0">
            Sistem rekomendasi pemilihan kos terbaik menggunakan
            metode Analytical Hierarchy Process (AHP) dan Weighted Product (WP).
        </p>
    </section>

    <h5 class="fw-bold mb-3">Ringkasan Data</h5>

    <div class="row g-3 mb-4">

        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-list-check"></i></div>
                <h3 class="fw-bold"><?= $jumlahKriteria ?></h3>
                <p class="text-secondary mb-0">Jumlah Kriteria</p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-houses"></i></div>
                <h3 class="fw-bold"><?= $jumlahAlternatif ?></h3>
                <p class="text-secondary mb-0">Jumlah Alternatif Kos</p>
            </div>
        </div>

        <div class="col-md-4">
            <div class="stat-card">
                <div class="stat-icon"><i class="bi bi-clipboard-data"></i></div>
                <h3 class="fw-bold"><?= $jumlahPenilaian ?></h3>
                <p class="text-secondary mb-0">Total Data Penilaian</p>
            </div>
        </div>

    </div>

    <h5 class="fw-bold mb-3">Menu Utama</h5>

    <div class="row g-3">

        <div class="col-md-4">
            <a href="pages/kriteria.php" class="quick-card">
                <i class="bi bi-list-check fs-2 text-primary"></i>
                <h6 class="fw-bold mt-3">Data Kriteria</h6>
                <small class="text-secondary">Kelola delapan kriteria pemilihan kos.</small>
            </a>
        </div>

        <div class="col-md-4">
            <a href="pages/alternatif.php" class="quick-card">
                <i class="bi bi-houses fs-2 text-primary"></i>
                <h6 class="fw-bold mt-3">Data Alternatif</h6>
                <small class="text-secondary">Kelola data alternatif kos.</small>
            </a>
        </div>

        <div class="col-md-4">
            <a href="pages/hasil_ahp.php" class="quick-card">
                <i class="bi bi-calculator fs-2 text-primary"></i>
                <h6 class="fw-bold mt-3">Perhitungan AHP</h6>
                <small class="text-secondary">Pengolahan bobot prioritas kriteria.</small>
            </a>
        </div>

        <div class="col-md-4">
            <a href="pages/ranking.php" class="quick-card">
                <i class="bi bi-trophy fs-2 text-primary"></i>
                <h6 class="fw-bold mt-3">Hasil Ranking WP</h6>
                <small class="text-secondary">Lihat peringkat rekomendasi kos terbaik.</small>
            </a>
        </div>

    </div>

</main>

</body>
</html>
