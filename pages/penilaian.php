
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

$pesan = '';
$jenisPesan = '';

// Proses hapus seluruh penilaian berdasarkan alternatif
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_penilaian'])) {
    $alternatifId = filter_input(INPUT_POST, 'alternatif_id', FILTER_VALIDATE_INT);

    if (!$alternatifId || $alternatifId <= 0) {
        $pesan = 'ID alternatif tidak valid.';
        $jenisPesan = 'danger';
    } else {
        try {
            $pdo->beginTransaction();

            // Pastikan alternatif tersedia
            $cekAlternatif = $pdo->prepare(
                "SELECT id FROM alternatif WHERE id = ?"
            );
            $cekAlternatif->execute([$alternatifId]);

            if (!$cekAlternatif->fetch()) {
                throw new Exception('Data alternatif tidak ditemukan.');
            }

            // Hapus seluruh penilaian C1-C8 milik alternatif tersebut
            $hapus = $pdo->prepare(
                "DELETE FROM penilaian WHERE alternatif_id = ?"
            );
            $hapus->execute([$alternatifId]);

            $jumlahTerhapus = $hapus->rowCount();

            $pdo->commit();

            if ($jumlahTerhapus > 0) {
                $pesan = "Berhasil menghapus {$jumlahTerhapus} data penilaian. Data alternatif tetap tersimpan.";
                $jenisPesan = 'success';
            } else {
                $pesan = 'Alternatif ini belum memiliki data penilaian.';
                $jenisPesan = 'warning';
            }

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $pesan = 'Gagal menghapus penilaian. ' . $e->getMessage();
            $jenisPesan = 'danger';
        }
    }
}

// Ambil seluruh kriteria
$kriteria = $pdo->query(
    "SELECT id, kode, nama_kriteria, kategori
     FROM kriteria
     ORDER BY id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Ambil seluruh alternatif
$alternatif = $pdo->query(
    "SELECT id, nama_kos
     FROM alternatif
     ORDER BY id ASC"
)->fetchAll(PDO::FETCH_ASSOC);

// Ambil seluruh penilaian
$dataNilai = $pdo->query(
    "SELECT alternatif_id, kriteria_id, nilai
     FROM penilaian"
)->fetchAll(PDO::FETCH_ASSOC);

// Susun penilaian menjadi matriks
$matriks = [];

foreach ($dataNilai as $item) {
    $matriks[$item['alternatif_id']][$item['kriteria_id']] = $item['nilai'];
}

$totalPenilaian = count($dataNilai);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Data Penilaian | SPK Kos Surabaya</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

<style>
body {
    background: #f5f6fa;
    font-family: Arial, sans-serif;
    color: #1e293b;
    margin: 0;
}

/* Styling sidebar bersama dari includes/sidebar.php */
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
    text-align: center;
    white-space: nowrap;
    padding: 13px;
}

.table td {
    padding: 13px;
    vertical-align: middle;
    text-align: center;
    white-space: nowrap;
}

.table td:nth-child(2) {
    text-align: left;
    font-weight: 600;
}

.score {
    display: inline-block;
    min-width: 32px;
    padding: 5px 8px;
    background: #e0e7ff;
    color: #3730a3;
    border-radius: 6px;
    font-weight: bold;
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
$basePath = '../';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<main class="main">

    <div class="mb-4">
        <h3 class="fw-bold mb-1">Data Penilaian</h3>
        <p class="text-secondary mb-0">
            Matriks nilai setiap alternatif berdasarkan delapan kriteria
        </p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($jenisPesan) ?> alert-dismissible fade show">
            <?= htmlspecialchars($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="content-card">
                <small class="text-secondary">Jumlah Alternatif</small>
                <h3 class="fw-bold mb-0"><?= count($alternatif) ?></h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="content-card">
                <small class="text-secondary">Jumlah Kriteria</small>
                <h3 class="fw-bold mb-0"><?= count($kriteria) ?></h3>
            </div>
        </div>

        <div class="col-md-4">
            <div class="content-card">
                <small class="text-secondary">Total Penilaian</small>
                <h3 class="fw-bold mb-0"><?= $totalPenilaian ?></h3>
            </div>
        </div>
    </div>

    <div class="content-card">
        <h5 class="fw-bold mb-3">Matriks Penilaian Alternatif</h5>

        <div class="table-responsive">
            <table class="table table-bordered table-hover">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kos</th>

                        <?php foreach ($kriteria as $k): ?>
                            <th>
                                <?= htmlspecialchars($k['kode']) ?>
                                <br>
                                <small><?= htmlspecialchars($k['kategori']) ?></small>
                            </th>
                        <?php endforeach; ?>

                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($alternatif as $index => $a): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td><?= htmlspecialchars($a['nama_kos']) ?></td>

                        <?php foreach ($kriteria as $k): ?>
                            <td>
                                <?php $nilai = $matriks[$a['id']][$k['id']] ?? null; ?>

                                <?php if ($nilai !== null): ?>
                                    <span class="score">
                                        <?= number_format((float)$nilai, 0) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-danger">Belum ada</span>
                                <?php endif; ?>
                            </td>
                        <?php endforeach; ?>

                        <td>
                            <?php
                            $adaPenilaian = isset($matriks[$a['id']])
                                && count($matriks[$a['id']]) > 0;
                            ?>

                            <?php if ($adaPenilaian): ?>
                                <form method="POST"
                                      onsubmit="return confirm('Yakin ingin menghapus seluruh penilaian C1-C8 untuk <?= htmlspecialchars($a['nama_kos'], ENT_QUOTES) ?>? Data alternatif kos tetap tersimpan.');">

                                    <input type="hidden"
                                           name="alternatif_id"
                                           value="<?= (int)$a['id'] ?>">

                                    <button type="submit"
                                            name="hapus_penilaian"
                                            value="1"
                                            class="btn btn-danger btn-sm">
                                        <i class="bi bi-trash"></i> Hapus
                                    </button>
                                </form>
                            <?php else: ?>
                                <span class="text-secondary">Tidak ada penilaian</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>

                    <?php if (empty($alternatif)): ?>
                        <tr>
                            <td colspan="<?= count($kriteria) + 3 ?>"
                                class="text-center text-secondary">
                                Belum ada data alternatif.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="alert alert-info mb-0">
            <i class="bi bi-info-circle"></i>
            Matriks menampilkan nilai penilaian setiap kos pada kriteria C1 sampai C8.
            Tombol hapus digunakan untuk menghapus seluruh data penilaian
            milik satu alternatif tanpa menghapus data alternatif kosnya.
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
