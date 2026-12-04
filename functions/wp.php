
<?php

require_once __DIR__ . '/ahp.php';

/**
 * Menghitung metode Weighted Product (WP).
 * Bobot diperoleh langsung dari hasil perhitungan AHP.
 */
function hitungWP(): array
{
    $pdo = db();

    // Ambil hasil bobot AHP
    $hasilAHP = hitungAHP();

    $bobotAHP = [];

    foreach ($hasilAHP['bobot'] as $item) {
        $bobotAHP[(int) $item['id']] = (float) $item['bobot'];
    }

    // Ambil kriteria beserta kategori benefit/cost
    $kriteria = $pdo->query("
        SELECT id, kode, nama_kriteria, kategori
        FROM kriteria
        ORDER BY id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (count($kriteria) === 0) {
        throw new Exception('Data kriteria belum tersedia.');
    }

    // Ambil seluruh alternatif
    $alternatif = $pdo->query("
        SELECT id, nama_kos
        FROM alternatif
        ORDER BY id ASC
    ")->fetchAll(PDO::FETCH_ASSOC);

    if (count($alternatif) === 0) {
        throw new Exception('Data alternatif belum tersedia.');
    }

    // Ambil seluruh nilai penilaian
    $penilaian = $pdo->query("
        SELECT alternatif_id, kriteria_id, nilai
        FROM penilaian
        ORDER BY alternatif_id, kriteria_id
    ")->fetchAll(PDO::FETCH_ASSOC);

    // Susun nilai penilaian berdasarkan alternatif dan kriteria
    $matriksNilai = [];

    foreach ($penilaian as $item) {
        $alternatifId = (int) $item['alternatif_id'];
        $kriteriaId = (int) $item['kriteria_id'];

        $matriksNilai[$alternatifId][$kriteriaId] =
            (float) $item['nilai'];
    }

    // Pastikan bobot AHP tersedia dan jumlah penilaian lengkap
    $jumlahWajib = count($alternatif) * count($kriteria);

    if (count($penilaian) !== $jumlahWajib) {
        throw new Exception(
            'Jumlah data penilaian belum lengkap. Ditemukan ' .
            count($penilaian) . ' dari ' . $jumlahWajib . ' data.'
        );
    }

    foreach ($kriteria as $k) {
        $idKriteria = (int) $k['id'];

        if (!isset($bobotAHP[$idKriteria])) {
            throw new Exception(
                'Bobot AHP untuk ' . $k['kode'] . ' tidak ditemukan.'
            );
        }

        if ($bobotAHP[$idKriteria] <= 0) {
            throw new Exception(
                'Bobot AHP harus lebih besar dari nol.'
            );
        }
    }

    // Hitung Vektor S setiap alternatif
    $hasilS = [];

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

            $nilai = $matriksNilai[$alternatifId][$kriteriaId];

            if ($nilai <= 0) {
                throw new Exception(
                    'Nilai WP harus lebih besar dari nol. Periksa ' .
                    $a['nama_kos'] . ' pada ' . $k['kode'] . '.'
                );
            }

            $pangkat = $bobotAHP[$kriteriaId];

            // Kriteria cost menggunakan pangkat negatif
            if (strtolower(trim($k['kategori'])) === 'cost') {
                $pangkat *= -1;
            } elseif (strtolower(trim($k['kategori'])) !== 'benefit') {
                throw new Exception(
                    'Kategori kriteria ' . $k['kode'] .
                    ' harus Benefit atau Cost.'
                );
            }

            $nilaiS *= pow($nilai, $pangkat);
        }

        $hasilS[] = [
            'alternatif_id' => $alternatifId,
            'nama_kos' => $a['nama_kos'],
            'nilai_s' => $nilaiS
        ];
    }

    // Jumlah seluruh Vektor S
    $totalS = array_sum(array_column($hasilS, 'nilai_s'));

    if ($totalS <= 0) {
        throw new Exception('Total Vektor S tidak valid.');
    }

    // Hitung Vektor V
    foreach ($hasilS as &$item) {
        $item['nilai_v'] = $item['nilai_s'] / $totalS;
    }
    unset($item);

    // Urutkan berdasarkan V terbesar
    usort($hasilS, function ($a, $b) {
        return $b['nilai_v'] <=> $a['nilai_v'];
    });

    // Simpan hasil ke database
    $pdo->beginTransaction();

    try {
        $pdo->exec("DELETE FROM hasil_wp");

        $stmt = $pdo->prepare("
            INSERT INTO hasil_wp
                (alternatif_id, nilai_s, nilai_v, ranking)
            VALUES
                (:alternatif_id, :nilai_s, :nilai_v, :ranking)
        ");

        foreach ($hasilS as $index => $item) {
            $stmt->execute([
                ':alternatif_id' => $item['alternatif_id'],
                ':nilai_s' => $item['nilai_s'],
                ':nilai_v' => $item['nilai_v'],
                ':ranking' => $index + 1
            ]);

            $hasilS[$index]['ranking'] = $index + 1;
        }

        $pdo->commit();

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $ex;
    }

    return [
        'hasil' => $hasilS,
        'total_s' => $totalS,
        'total_v' => array_sum(array_column($hasilS, 'nilai_v')),
        'jumlah_alternatif' => count($alternatif),
        'jumlah_kriteria' => count($kriteria),
        'bobot' => $hasilAHP['bobot']
    ];
}
