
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

// Tambah alternatif
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaKos = trim($_POST['nama_kos'] ?? '');

    if ($namaKos === '') {
        $error = 'Nama kos wajib diisi.';
    } else {
        $stmt = $pdo->prepare(
            "INSERT INTO alternatif (nama_kos) VALUES (?)"
        );
        $stmt->execute([$namaKos]);

        header('Location: alternatif.php?status=tambah');
        exit;
    }
}

// Edit alternatif
if (isset($_POST['edit_id'])) {
    $id = (int) $_POST['edit_id'];
    $namaKos = trim($_POST['edit_nama_kos'] ?? '');

    if ($namaKos !== '') {
        $stmt = $pdo->prepare(
            "UPDATE alternatif SET nama_kos = ? WHERE id = ?"
        );
        $stmt->execute([$namaKos, $id]);

        header('Location: alternatif.php?status=edit');
        exit;
    }
}

// Hapus alternatif
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM penilaian WHERE alternatif_id = ?"
    );
    $stmt->execute([$id]);

    if ((int) $stmt->fetchColumn() > 0) {
        header('Location: alternatif.php?status=terpakai');
        exit;
    }

    $stmt = $pdo->prepare(
        "DELETE FROM alternatif WHERE id = ?"
    );
    $stmt->execute([$id]);

    header('Location: alternatif.php?status=hapus');
    exit;
}

if (isset($_GET['status'])) {
    $status = $_GET['status'];

    if ($status === 'tambah') $success = 'Alternatif berhasil ditambahkan.';
    if ($status === 'edit') $success = 'Alternatif berhasil diperbarui.';
    if ($status === 'hapus') $success = 'Alternatif berhasil dihapus.';
    if ($status === 'terpakai') $error = 'Alternatif tidak dapat dihapus karena masih memiliki data penilaian.';
}

// Ambil data alternatif
$stmt = $pdo->query(
    "SELECT id, nama_kos FROM alternatif ORDER BY id ASC"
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
    padding: 14px;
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
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <div class="content-card mb-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold mb-0">Tambah Alternatif Kos</h5>
            <span class="badge text-bg-primary">
                <?= count($alternatif) ?> Kos
            </span>
        </div>

        <form method="POST" class="row g-3">
            <div class="col-md-9">
                <input
                    type="text"
                    name="nama_kos"
                    class="form-control"
                    placeholder="Masukkan nama kos"
                    maxlength="150"
                    required
                >
            </div>

            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-plus-circle"></i> Tambah Kos
                </button>
            </div>
        </form>
    </div>

    <div class="content-card">
        <h5 class="fw-bold mb-3">Daftar Alternatif Kos</h5>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kos</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php foreach ($alternatif as $index => $item): ?>
                    <tr>
                        <td><?= $index + 1 ?></td>
                        <td class="fw-semibold">
                            <?= htmlspecialchars($item['nama_kos']) ?>
                        </td>
                        <td>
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

                    <div class="modal fade" id="edit<?= $item['id'] ?>" tabindex="-1">
                        <div class="modal-dialog">
                            <div class="modal-content">
                                <form method="POST">
                                    <div class="modal-header">
                                        <h5 class="modal-title">Edit Nama Kos</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>

                                    <div class="modal-body">
                                        <input type="hidden" name="edit_id" value="<?= $item['id'] ?>">

                                        <label class="form-label">Nama Kos</label>
                                        <input
                                            type="text"
                                            name="edit_nama_kos"
                                            class="form-control"
                                            maxlength="150"
                                            value="<?= htmlspecialchars($item['nama_kos']) ?>"
                                            required
                                        >
                                    </div>

                                    <div class="modal-footer">
                                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
