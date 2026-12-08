
<?php
// Tentukan lokasi relatif berdasarkan halaman yang memanggil sidebar
$basePath = $basePath ?? '';

$currentPage = basename($_SERVER['PHP_SELF']);

$menu = [
    [
        'file' => 'dashboard.php',
        'label' => 'Dashboard',
        'icon' => 'bi-grid',
        'url' => $basePath . 'dashboard.php'
    ],
    [
        'file' => 'kriteria.php',
        'label' => 'Data Kriteria',
        'icon' => 'bi-list-check',
        'url' => $basePath . 'pages/kriteria.php'
    ],
    [
        'file' => 'subkriteria.php',
        'label' => 'Data Subkriteria',
        'icon' => 'bi-diagram-3',
        'url' => $basePath . 'pages/subkriteria.php'
    ],
    [
        'file' => 'alternatif.php',
        'label' => 'Data Alternatif',
        'icon' => 'bi-houses',
        'url' => $basePath . 'pages/alternatif.php'
    ],
    [
        'file' => 'penilaian.php',
        'label' => 'Penilaian',
        'icon' => 'bi-clipboard-data',
        'url' => $basePath . 'pages/penilaian.php'
    ],
    [
        'file' => 'hasil_ahp.php',
        'label' => 'Perhitungan AHP',
        'icon' => 'bi-calculator',
        'url' => $basePath . 'pages/hasil_ahp.php'
    ],
    [
        'file' => 'ranking.php',
        'label' => 'Hasil Ranking WP',
        'icon' => 'bi-trophy',
        'url' => $basePath . 'pages/ranking.php'
    ],
    [
    'file' => 'analisis_sensitivitas.php',
    'label' => 'Analisis Sensitivitas',
    'icon' => 'bi-sliders',
    'url' => $basePath . 'pages/analisis_sensitivitas.php'
]
];
?>

<aside class="sidebar">
    <div class="brand">
        <i class="bi bi-houses"></i>
        <span>SPK KOS</span>
    </div>

    <?php foreach ($menu as $item): ?>
        <a
            href="<?= htmlspecialchars($item['url']) ?>"
            class="<?= $currentPage === $item['file'] ? 'active' : '' ?>"
        >
            <i class="bi <?= htmlspecialchars($item['icon']) ?>"></i>
            <span class="menu-text">
                <?= htmlspecialchars($item['label']) ?>
            </span>
        </a>
    <?php endforeach; ?>

    <hr>

    <a href="<?= htmlspecialchars($basePath . 'logout.php') ?>">
        <i class="bi bi-box-arrow-right"></i>
        <span class="menu-text">Keluar</span>
    </a>
</aside>
