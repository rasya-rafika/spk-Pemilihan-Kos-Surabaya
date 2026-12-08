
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

function sens_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Menghitung WP berdasarkan bobot yang diberikan.
 * Fungsi ini hanya menghitung dan tidak menulis ke database.
 */
function hitungWPSensitivitas(array $kriteria, array $alternatif, array $matriksNilai, array $bobot): array
{
    $hasil = [];

    foreach ($alternatif as $a) {
        $alternatifId = (int) $a['id'];
        $nilaiS = 1;

        foreach ($kriteria as $k) {
            $kriteriaId = (int) $k['id'];

            if (!isset($matriksNilai[$alternatifId][$kriteriaId])) {
                throw new Exception(
                    'Penilaian ' . $a['nama_kos'] .
                    ' untuk ' . $k['kode'] . ' belum tersedia.'
                );
            }

            $nilai = (float) $matriksNilai[$alternatifId][$kriteriaId];

            if ($nilai <= 0) {
                throw new Exception(
                    'Nilai penilaian harus lebih besar dari nol. Periksa ' .
                    $a['nama_kos'] . ' pada ' . $k['kode'] . '.'
                );
            }

            if (!isset($bobot[$kriteriaId]) || $bobot[$kriteriaId] <= 0) {
                throw new Exception('Bobot ' . $k['kode'] . ' tidak valid.');
            }

            $pangkat = $bobot[$kriteriaId];
            $kategori = strtolower(trim($k['kategori']));

            if ($kategori === 'cost') {
                $pangkat *= -1;
            } elseif ($kategori !== 'benefit') {
                throw new Exception(
                    'Kategori kriteria ' . $k['kode'] .
                    ' harus Benefit atau Cost.'
                );
            }

            $nilaiS *= pow($nilai, $pangkat);
        }

        $hasil[] = [
            'alternatif_id' => $alternatifId,
            'nama_kos' => $a['nama_kos'],
            'nilai_s' => $nilaiS
        ];
    }

    $totalS = array_sum(array_column($hasil, 'nilai_s'));

    if ($totalS <= 0) {
        throw new Exception('Total nilai S tidak valid.');
    }

    foreach ($hasil as &$item) {
        $item['nilai_v'] = $item['nilai_s'] / $totalS;
    }
    unset($item);

    usort($hasil, function ($a, $b) {
        return $b['nilai_v'] <=> $a['nilai_v'];
    });

    foreach ($hasil as $index => &$item) {
        $item['ranking'] = $index + 1;
    }
    unset($item);

    return [
        'hasil' => $hasil,
        'total_s' => $totalS
    ];
}

$hasilAwal = [];
$hasilSkenario = [];
$perbandingan = [];
$perubahanBobot = [];
$error = null;

try {
    $pdo = db();

    // Ambil bobot AHP asli
    $hasilAHP = hitungAHP();

    $bobotAwal = [];

    foreach ($hasilAHP['bobot'] as $item) {
        $bobotAwal[(int) $item['id']] = (float) $item['bobot'];
    }

    // Ambil data kriteria
    $kriteria = $pdo->query("
        SELECT id, kode, nama_kriteria, kategori
        FROM kriteria
        ORDER BY id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Ambil seluruh alternatif
    $alternatif = $pdo->query("
        SELECT id, nama_kos
        FROM alternatif
        ORDER BY id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Ambil seluruh penilaian
    $penilaian = $pdo->query("
        SELECT alternatif_id, kriteria_id, nilai
        FROM penilaian
        ORDER BY alternatif_id, kriteria_id
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (count($kriteria) === 0 || count($alternatif) === 0) {
        throw new Exception('Data kriteria atau alternatif belum tersedia.');
    }

    // Bentuk matriks penilaian
    $matriksNilai = [];

    foreach ($penilaian as $item) {
        $alternatifId = (int) $item['alternatif_id'];
        $kriteriaId = (int) $item['kriteria_id'];

        $matriksNilai[$alternatifId][$kriteriaId] = (float) $item['nilai'];
    }

    // Pastikan seluruh penilaian lengkap
    $jumlahWajib = count($alternatif) * count($kriteria);

    if (count($penilaian) !== $jumlahWajib) {
        throw new Exception(
            'Data penilaian belum lengkap. Ditemukan ' .
            count($penilaian) . ' dari ' . $jumlahWajib . ' data.'
        );
    }

    // Bobot skenario dimulai dari bobot AHP asli
    $bobotSkenario = $bobotAwal;

    $idC7 = null;
    $idC8 = null;

    foreach ($kriteria as $k) {
        if ($k['kode'] === 'C7') {
            $idC7 = (int) $k['id'];
        }

        if ($k['kode'] === 'C8') {
            $idC8 = (int) $k['id'];
        }
    }

    if ($idC7 === null || $idC8 === null) {
        throw new Exception('Kriteria C7 atau C8 tidak ditemukan.');
    }

    // Perubahan bobot sesuai skenario spreadsheet
    $bobotSkenario[$idC7] += 0.10;
    $bobotSkenario[$idC8] -= 0.10;

    if ($bobotSkenario[$idC8] <= 0) {
        throw new Exception('Bobot skenario C8 tidak valid.');
    }

    // Hitung WP awal dan WP skenario tanpa mengubah database
    $hasilAwal = hitungWPSensitivitas(
        $kriteria,
        $alternatif,
        $matriksNilai,
        $bobotAwal
    );

    $hasilSkenario = hitungWPSensitivitas(
        $kriteria,
        $alternatif,
        $matriksNilai,
        $bobotSkenario
    );

    // Siapkan data perbandingan berdasarkan ID alternatif
    $dataAwal = [];
    foreach ($hasilAwal['hasil'] as $item) {
        $dataAwal[$item['alternatif_id']] = $item;
    }

    $dataSkenario = [];
    foreach ($hasilSkenario['hasil'] as $item) {
        $dataSkenario[$item['alternatif_id']] = $item;
    }

    foreach ($alternatif as $a) {
        $id = (int) $a['id'];

        $awal = $dataAwal[$id];
        $skenario = $dataSkenario[$id];

        $perbandingan[] = [
            'nama_kos' => $a['nama_kos'],
            'nilai_v_awal' => $awal['nilai_v'],
            'ranking_awal' => $awal['ranking'],
            'nilai_v_skenario' => $skenario['nilai_v'],
            'ranking_skenario' => $skenario['ranking'],
            'perubahan' => $awal['ranking'] - $skenario['ranking']
        ];
    }

    // Urutkan tabel perbandingan berdasarkan ranking skenario
    usort($perbandingan, function ($a, $b) {
        return $a['ranking_skenario'] <=> $b['ranking_skenario'];
    });

    // Susun tabel perubahan bobot
    foreach ($kriteria as $k) {
        $id = (int) $k['id'];

        $perubahanBobot[] = [
            'kode' => $k['kode'],
            'nama' => $k['nama_kriteria'],
            'awal' => $bobotAwal[$id],
            'skenario' => $bobotSkenario[$id]
        ];
    }

} catch (Throwable $e) {
    $error = $e->getMessage();
}

$basePath = '../';
require_once __DIR__ . '/../includes/sidebar.php';
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analisis Sensitivitas - SPK Kos</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f5f7fb;
            color: #263238;
        }

        .sidebar {
            width: 250px;
            min-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #173b57;
            padding: 22px 15px;
            color: white;
        }

        .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 20px;
            font-weight: bold;
            margin: 0 10px 30px;
        }

        .sidebar a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 14px;
            margin-bottom: 7px;
            color: #dce6ed;
            text-decoration: none;
            border-radius: 8px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #2d5875;
            color: white;
        }

        .sidebar hr {
            border-color: #49677d;
            margin: 20px 0;
        }

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .page-title {
            margin: 0 0 8px;
            font-size: 26px;
        }

        .subtitle {
            color: #718096;
            margin-bottom: 25px;
        }

        .panel {
            background: white;
            padding: 22px;
            border-radius: 12px;
            margin-bottom: 22px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }

        .panel h3 {
            margin-top: 0;
            margin-bottom: 16px;
            font-size: 18px;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-bottom: 22px;
        }

        .info-card {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,.04);
        }

        .info-card small {
            color: #718096;
            display: block;
            margin-bottom: 8px;
        }

        .info-card strong {
            font-size: 22px;
            color: #173b57;
        }

        .table-wrap {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th, td {
            padding: 12px 13px;
            border-bottom: 1px solid #e8edf2;
            text-align: left;
            font-size: 14px;
        }

        th {
            background: #edf3f7;
            color: #29485e;
            font-weight: 700;
        }

        .number {
            text-align: center;
            white-space: nowrap;
        }

        .up {
            color: #16834a;
            font-weight: bold;
        }

        .down {
            color: #c0392b;
            font-weight: bold;
        }

        .same {
            color: #718096;
        }

        .note {
            background: #f0f5f8;
            border-left: 4px solid #3b718f;
            padding: 14px 16px;
            border-radius: 7px;
            line-height: 1.6;
            color: #405463;
        }

        .error {
            background: #fff0f0;
            border: 1px solid #f1caca;
            color: #a12b2b;
            padding: 16px;
            border-radius: 8px;
        }

        @media (max-width: 900px) {
            .main {
                margin-left: 0;
                padding: 20px;
            }

            .sidebar {
                position: relative;
                width: 100%;
                min-height: auto;
            }

            .info-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
<main class="main">

    <h1 class="page-title">Analisis Sensitivitas</h1>
    <p class="subtitle">
        Pengujian perubahan bobot kriteria terhadap hasil perangkingan metode Weighted Product (WP).
    </p>

    <?php if ($error): ?>

        <div class="error">
            <strong><i class="bi bi-exclamation-triangle"></i> Perhitungan belum dapat ditampilkan.</strong>
            <p><?= sens_e($error) ?></p>
        </div>

    <?php else: ?>

        <div class="info-grid">
            <div class="info-card">
                <small>Jumlah Alternatif yang Diuji</small>
                <strong><?= count($alternatif) ?></strong>
            </div>

            <div class="info-card">
                <small>Peringkat 1 Sebelum Perubahan</small>
                <strong><?= sens_e($hasilAwal['hasil'][0]['nama_kos']) ?></strong>
            </div>

            <div class="info-card">
                <small>Peringkat 1 Setelah Perubahan</small>
                <strong><?= sens_e($hasilSkenario['hasil'][0]['nama_kos']) ?></strong>
            </div>
        </div>

        <section class="panel">
            <h3><i class="bi bi-sliders"></i> Skenario Perubahan Bobot</h3>

            <div class="note">
                Analisis sensitivitas dilakukan dengan menaikkan bobot kriteria
                C7 (Dapur) sebesar 0,10 dan menurunkan bobot kriteria C8
                (Keamanan) sebesar 0,10. Bobot kriteria lainnya tetap
                menggunakan bobot AHP awal. Total perubahan kedua bobot
                tersebut saling mengimbangi.
            </div>

            <br>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Kriteria</th>
                            <th class="number">Bobot Awal</th>
                            <th class="number">Bobot Skenario</th>
                            <th class="number">Perubahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($perubahanBobot as $b): ?>
                            <tr>
                                <td><?= sens_e($b['kode']) ?></td>
                                <td><?= sens_e($b['nama']) ?></td>
                                <td class="number"><?= number_format($b['awal'], 4, ',', '.') ?></td>
                                <td class="number"><?= number_format($b['skenario'], 4, ',', '.') ?></td>
                                <td class="number">
                                    <?= number_format($b['skenario'] - $b['awal'], 4, ',', '.') ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <h3><i class="bi bi-arrow-left-right"></i> Perbandingan Hasil Perangkingan</h3>

            <p>
                Tabel berikut memperlihatkan perbandingan nilai preferensi dan
                posisi ranking setiap alternatif sebelum dan sesudah perubahan bobot.
            </p>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Kos</th>
                            <th class="number">V Awal</th>
                            <th class="number">Ranking Awal</th>
                            <th class="number">V Skenario</th>
                            <th class="number">Ranking Skenario</th>
                            <th class="number">Perubahan Posisi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($perbandingan as $index => $p): ?>
                            <tr>
                                <td><?= $index + 1 ?></td>
                                <td><?= sens_e($p['nama_kos']) ?></td>
                                <td class="number"><?= number_format($p['nilai_v_awal'], 4, ',', '.') ?></td>
                                <td class="number"><?= $p['ranking_awal'] ?></td>
                                <td class="number"><?= number_format($p['nilai_v_skenario'], 4, ',', '.') ?></td>
                                <td class="number"><?= $p['ranking_skenario'] ?></td>
                                <td class="number">
                                    <?php if ($p['perubahan'] > 0): ?>
                                        <span class="up">
                                            <i class="bi bi-arrow-up"></i>
                                            Naik <?= $p['perubahan'] ?>
                                        </span>
                                    <?php elseif ($p['perubahan'] < 0): ?>
                                        <span class="down">
                                            <i class="bi bi-arrow-down"></i>
                                            Turun <?= abs($p['perubahan']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="same">Tetap</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <h3><i class="bi bi-trophy"></i> Hasil Ranking Sebelum Perubahan</h3>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Ranking</th>
                            <th>Nama Kos</th>
                            <th class="number">Nilai S</th>
                            <th class="number">Nilai V</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasilAwal['hasil'] as $item): ?>
                            <tr>
                                <td><?= $item['ranking'] ?></td>
                                <td><?= sens_e($item['nama_kos']) ?></td>
                                <td class="number"><?= number_format($item['nilai_s'], 4, ',', '.') ?></td>
                                <td class="number"><?= number_format($item['nilai_v'], 4, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <h3><i class="bi bi-trophy-fill"></i> Hasil Ranking Setelah Perubahan</h3>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Ranking</th>
                            <th>Nama Kos</th>
                            <th class="number">Nilai S</th>
                            <th class="number">Nilai V</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($hasilSkenario['hasil'] as $item): ?>
                            <tr>
                                <td><?= $item['ranking'] ?></td>
                                <td><?= sens_e($item['nama_kos']) ?></td>
                                <td class="number"><?= number_format($item['nilai_s'], 4, ',', '.') ?></td>
                                <td class="number"><?= number_format($item['nilai_v'], 4, ',', '.') ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel">
            <h3><i class="bi bi-info-circle"></i> Keterangan Analisis</h3>

            <div class="note">
                Analisis sensitivitas digunakan untuk mengetahui apakah perubahan
                bobot kriteria dapat memengaruhi nilai preferensi dan urutan
                perangkingan alternatif. Apabila terjadi perubahan peringkat,
                hal tersebut menunjukkan bahwa hasil perangkingan dipengaruhi
                oleh perubahan bobot kriteria yang diuji.
                <br><br>
                Perhitungan pada halaman ini merupakan simulasi dan tidak
                mengubah hasil WP utama yang tersimpan di database.
            </div>
        </section>

    <?php endif; ?>

</main>
</body>
</html>
