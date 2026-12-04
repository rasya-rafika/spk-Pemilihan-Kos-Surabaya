
<?php

require_once __DIR__ . '/../config/database.php';

/**
 * Menghitung AHP berdasarkan penilaian seluruh responden.
 * Penggabungan penilaian menggunakan rata-rata geometrik.
 */
function hitungAHP(): array
{
    $pdo = db();

    // Ambil seluruh kriteria
    $stmt = $pdo->query("
        SELECT id, kode, nama_kriteria
        FROM kriteria
        ORDER BY id ASC
    ");

    $kriteria = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $n = count($kriteria);

    if ($n < 2) {
        throw new Exception('Data kriteria tidak mencukupi.');
    }

    // Ambil seluruh responden
    $responden = $pdo->query("
        SELECT id, nama_responden
        FROM responden_ahp
        ORDER BY id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (count($responden) === 0) {
        throw new Exception('Data responden belum tersedia.');
    }

    // Ambil seluruh perbandingan
    $stmt = $pdo->query("
        SELECT responden_id, kriteria_a_id,
               kriteria_b_id, nilai
        FROM perbandingan_ahp
    ");

    $data = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Siapkan penampung nilai perbandingan
    $kelompok = [];

    foreach ($data as $item) {
        $key = $item['kriteria_a_id'] . '-' .
               $item['kriteria_b_id'];

        $kelompok[$key][] = (float) $item['nilai'];
    }

    // Bentuk matriks gabungan
    $matriks = array_fill(
        0,
        $n,
        array_fill(0, $n, 0)
    );

    for ($i = 0; $i < $n; $i++) {
        $matriks[$i][$i] = 1;

        for ($j = $i + 1; $j < $n; $j++) {
            $idA = $kriteria[$i]['id'];
            $idB = $kriteria[$j]['id'];

            $key = $idA . '-' . $idB;

            if (!isset($kelompok[$key]) ||
                count($kelompok[$key]) !== count($responden)) {
                throw new Exception(
                    "Perbandingan {$kriteria[$i]['kode']} dan " .
                    "{$kriteria[$j]['kode']} belum lengkap."
                );
            }

            // Rata-rata geometrik
            $produk = 1;

            foreach ($kelompok[$key] as $nilai) {
                if ($nilai <= 0) {
                    throw new Exception(
                        'Nilai perbandingan harus lebih dari nol.'
                    );
                }

                $produk *= $nilai;
            }

            $jumlahResponden = count($responden);
            $gabungan = pow($produk, 1 / $jumlahResponden);

            $matriks[$i][$j] = $gabungan;
            $matriks[$j][$i] = 1 / $gabungan;
        }
    }

    // Hitung jumlah setiap kolom
    $jumlahKolom = array_fill(0, $n, 0);

    for ($j = 0; $j < $n; $j++) {
        for ($i = 0; $i < $n; $i++) {
            $jumlahKolom[$j] += $matriks[$i][$j];
        }
    }

    // Normalisasi matriks
    $normalisasi = array_fill(
        0,
        $n,
        array_fill(0, $n, 0)
    );

    for ($i = 0; $i < $n; $i++) {
        for ($j = 0; $j < $n; $j++) {
            $normalisasi[$i][$j] =
                $matriks[$i][$j] / $jumlahKolom[$j];
        }
    }

    // Bobot prioritas: rata-rata setiap baris normalisasi
    $bobot = [];

    for ($i = 0; $i < $n; $i++) {
        $bobot[$i] = array_sum($normalisasi[$i]) / $n;
    }

    // Hitung lambda maksimum
    $lambdaValues = [];

    for ($i = 0; $i < $n; $i++) {
        $hasilKali = 0;

        for ($j = 0; $j < $n; $j++) {
            $hasilKali += $matriks[$i][$j] * $bobot[$j];
        }

        $lambdaValues[$i] = $hasilKali / $bobot[$i];
    }

    $lambdaMax = array_sum($lambdaValues) / $n;

    // Consistency Index
    $ci = ($lambdaMax - $n) / ($n - 1);

    // Random Index untuk 8 kriteria
    $riTable = [
        1 => 0,
        2 => 0,
        3 => 0.58,
        4 => 0.90,
        5 => 1.12,
        6 => 1.24,
        7 => 1.32,
        8 => 1.41,
        9 => 1.45,
        10 => 1.49
    ];

    $ri = $riTable[$n] ?? null;

    if ($ri === null || $ri == 0) {
        throw new Exception('Nilai RI tidak tersedia.');
    }

    // Consistency Ratio
    $cr = $ci / $ri;

    // Susun hasil bobot
    $hasilBobot = [];

    foreach ($kriteria as $i => $item) {
        $hasilBobot[] = [
            'id' => $item['id'],
            'kode' => $item['kode'],
            'nama_kriteria' => $item['nama_kriteria'],
            'bobot' => $bobot[$i]
        ];
    }

    return [
        'kriteria' => $kriteria,
        'matriks' => $matriks,
        'jumlah_kolom' => $jumlahKolom,
        'normalisasi' => $normalisasi,
        'bobot' => $hasilBobot,
        'lambda_max' => $lambdaMax,
        'ci' => $ci,
        'ri' => $ri,
        'cr' => $cr,
        'konsisten' => $cr <= 0.10
    ];
}
