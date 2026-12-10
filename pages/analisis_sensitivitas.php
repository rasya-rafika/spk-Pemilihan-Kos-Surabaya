<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../functions/ahp.php';

if (session_status() === PHP_SESSION_NONE) session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: ../login.php');
    exit;
}

function sens_e($v): string {
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

/* Perhitungan simulasi hanya di memori, tidak menulis ke hasil_wp. */
function hitungWPSensitivitas(array $kriteria, array $alternatif, array $matriks, array $bobot): array {
    $hasil = [];
    foreach ($alternatif as $a) {
        $idA = (int)$a['id'];
        $nilaiS = 1;
        foreach ($kriteria as $k) {
            $idK = (int)$k['id'];
            if (!isset($matriks[$idA][$idK])) {
                throw new Exception('Penilaian ' . $a['nama_kos'] . ' untuk ' . $k['kode'] . ' belum tersedia.');
            }
            $nilai = (float)$matriks[$idA][$idK];
            if ($nilai <= 0 || !isset($bobot[$idK]) || $bobot[$idK] <= 0) {
                throw new Exception('Nilai penilaian atau bobot ' . $k['kode'] . ' tidak valid.');
            }
            $pangkat = $bobot[$idK];
            $kategori = strtolower(trim($k['kategori']));
            if ($kategori === 'cost') $pangkat *= -1;
            elseif ($kategori !== 'benefit') throw new Exception('Kategori ' . $k['kode'] . ' harus Benefit atau Cost.');
            $nilaiS *= pow($nilai, $pangkat);
        }
        $hasil[] = ['alternatif_id'=>$idA, 'nama_kos'=>$a['nama_kos'], 'nilai_s'=>$nilaiS];
    }
    $totalS = array_sum(array_column($hasil, 'nilai_s'));
    if ($totalS <= 0) throw new Exception('Total nilai S tidak valid.');
    foreach ($hasil as &$item) $item['nilai_v'] = $item['nilai_s'] / $totalS;
    unset($item);
    usort($hasil, fn($a,$b) => $b['nilai_v'] <=> $a['nilai_v']);
    foreach ($hasil as $i => &$item) $item['ranking'] = $i + 1;
    unset($item);
    return ['hasil'=>$hasil, 'total_s'=>$totalS];
}

$error = null;
$kriteria = $alternatif = $matriksNilai = $bobotAwal = $hasilAwal = [];
try {
    $pdo = db();
    $hasilAHP = hitungAHP();
    foreach ($hasilAHP['bobot'] as $item) $bobotAwal[(int)$item['id']] = (float)$item['bobot'];

    $kriteria = $pdo->query("SELECT id, kode, nama_kriteria, kategori FROM kriteria ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $alternatif = $pdo->query("SELECT id, nama_kos FROM alternatif ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $penilaian = $pdo->query("SELECT alternatif_id, kriteria_id, nilai FROM penilaian ORDER BY alternatif_id, kriteria_id")->fetchAll(PDO::FETCH_ASSOC);

    if (!$kriteria || !$alternatif) throw new Exception('Data kriteria atau alternatif belum tersedia.');
    foreach ($penilaian as $item) {
        $matriksNilai[(int)$item['alternatif_id']][(int)$item['kriteria_id']] = (float)$item['nilai'];
    }
    $wajib = count($kriteria) * count($alternatif);
    if (count($penilaian) !== $wajib) {
        throw new Exception('Data penilaian belum lengkap. Ditemukan ' . count($penilaian) . ' dari ' . $wajib . ' data.');
    }
    foreach ($kriteria as $k) {
        $id = (int)$k['id'];
        if (!isset($bobotAwal[$id]) || $bobotAwal[$id] <= 0) throw new Exception('Bobot AHP ' . $k['kode'] . ' tidak valid.');
    }
    $hasilAwal = hitungWPSensitivitas($kriteria, $alternatif, $matriksNilai, $bobotAwal);
} catch (Throwable $e) {
    $error = $e->getMessage();
}

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Analisis Sensitivitas | KOSREK</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
*{box-sizing:border-box}body{margin:0;background:#f5f6fa;font-family:Arial,sans-serif;color:#1e293b}
.sidebar{width:250px;min-height:100vh;height:100vh;overflow-y:auto;position:fixed;top:0;left:0;background:#172554;color:#fff;padding:25px 18px;z-index:1000}
.brand{font-size:19px;font-weight:bold;padding:10px;margin-bottom:35px}
.sidebar a{display:block;color:#cbd5e1;text-decoration:none;padding:12px 14px;margin-bottom:7px;border-radius:9px}
.sidebar a:hover,.sidebar a.active{background:#3730a3;color:#fff}
.sidebar hr{border-color:#475569;margin:20px 0}
.sidebar .menu-text{display:inline}
.main{margin-left:250px;padding:30px}.muted{color:#64748b}
.panel,.summary-card{background:#fff;border:1px solid #e5e7eb;border-radius:14px;box-shadow:0 3px 15px rgba(0,0,0,.035)}
.panel{padding:22px;margin-bottom:20px}.summary-card{padding:18px;height:100%}
.summary-label{font-size:13px;color:#64748b;margin-bottom:8px}.summary-value{font-size:21px;font-weight:700}
.sim-layout{display:grid;grid-template-columns:minmax(280px,.85fr) minmax(0,1.5fr);gap:20px;align-items:start}
.weight-row{margin:18px 0 22px}.weight-head{display:flex;justify-content:space-between;gap:10px;margin-bottom:8px;font-size:14px;font-weight:600}
.weight-value{color:#4338ca;white-space:nowrap}input[type=range]{width:100%;accent-color:#4f46e5;cursor:pointer}
.total-weight{display:flex;justify-content:space-between;padding:12px 14px;border-radius:9px;background:#eef2ff;font-weight:700}
.table-wrap{overflow-x:auto}.table{margin-bottom:0}.table th{background:#f1f5f9;color:#334155;white-space:nowrap;font-size:13px}
.table td,.table th{padding:12px;vertical-align:middle}.rank-pill{display:inline-block;min-width:34px;padding:5px 9px;text-align:center;border-radius:20px;background:#eef2ff;color:#3730a3;font-weight:700}
.change-up{color:#15803d;font-weight:700}.change-down{color:#b91c1c;font-weight:700}.change-same{color:#64748b}
.note{background:#f8fafc;border-left:4px solid #6366f1;padding:14px 16px;border-radius:8px;color:#475569;line-height:1.6}
@media(max-width:1000px){.sim-layout{grid-template-columns:1fr}}@media(max-width:768px){
.sidebar{width:75px;padding:15px 8px}
.sidebar .menu-text,.brand span{display:none}
.sidebar a{text-align:center;font-size:20px}
.main{margin-left:75px;padding:18px}
}
</style>
</head>
<body>
<?php
$basePath = '../';
require_once __DIR__ . '/../includes/sidebar.php';
?>
<main class="main">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div><h3 class="fw-bold mb-1">Analisis Sensitivitas</h3>
        <p class="muted mb-0">Simulasi perubahan bobot kriteria dan dampaknya terhadap peringkat rekomendasi kos.</p></div>
        <a href="ranking.php" class="btn btn-outline-primary btn-sm"><i class="bi bi-trophy"></i> Lihat Ranking Utama</a>
    </div>

    <?php if ($error !== null): ?>
        <div class="alert alert-danger"><strong><i class="bi bi-exclamation-triangle"></i> Analisis belum dapat ditampilkan.</strong><br><?= sens_e($error) ?></div>
    <?php else: ?>
        <div class="row g-3 mb-4">
            <div class="col-md-4"><div class="summary-card"><div class="summary-label">Jumlah Alternatif</div><div class="summary-value"><?= count($alternatif) ?> Kos</div></div></div>
            <div class="col-md-4"><div class="summary-card"><div class="summary-label">Jumlah Kriteria</div><div class="summary-value"><?= count($kriteria) ?> Aspek</div></div></div>
            <div class="col-md-4"><div class="summary-card"><div class="summary-label">Peringkat 1 Berdasarkan AHP</div><div class="summary-value fs-5"><?= sens_e($hasilAwal['hasil'][0]['nama_kos']) ?></div></div></div>
        </div>

        <div class="sim-layout">
            <section class="panel">
                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                    <div><h5 class="fw-bold mb-1">Simulator Bobot Kriteria</h5><small class="muted">Geser slider untuk mencoba skenario bobot.</small></div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="resetWeights"><i class="bi bi-arrow-counterclockwise"></i> Reset</button>
                </div>
                <div class="note small mb-3">Bobot AHP asli menjadi titik awal. Perubahan slider hanya untuk simulasi, dan total bobot otomatis dinormalisasi menjadi 100%. Simulasi tidak mengubah AHP atau ranking utama.</div>
                <div id="sliders">
                <?php foreach ($kriteria as $k): $id=(int)$k['id']; ?>
                    <div class="weight-row">
                        <div class="weight-head"><label for="weight-<?= $id ?>"><?= sens_e($k['kode']) ?> - <?= sens_e($k['nama_kriteria']) ?></label>
                        <span class="weight-value" id="weight-label-<?= $id ?>"><?= number_format($bobotAwal[$id]*100,2,',','.') ?>%</span></div>
                        <input type="range" class="weight-slider" id="weight-<?= $id ?>" min="0.001" max="1" step="0.001" value="<?= sens_e($bobotAwal[$id]) ?>" data-id="<?= $id ?>">
                    </div>
                <?php endforeach; ?>
                </div>
                <div class="total-weight"><span>Total Bobot Simulasi</span><span id="totalWeight">100,00%</span></div>
            </section>

            <section class="panel">
                <h5 class="fw-bold mb-1">Perbandingan Peringkat</h5>
                <p class="muted small mb-3">Urutan kos diperbarui langsung saat slider digeser.</p>
                <div class="table-wrap"><table class="table table-hover">
                    <thead><tr><th>Nama Kos</th><th class="text-center">Ranking AHP</th><th class="text-center">Ranking Simulasi</th><th class="text-end">Nilai V Simulasi</th><th class="text-center">Perubahan</th></tr></thead>
                    <tbody id="comparisonBody"><tr><td colspan="5" class="text-center text-secondary">Memuat simulasi...</td></tr></tbody>
                </table></div>
            </section>
        </div>

        <section class="panel mt-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-lightbulb"></i> Cara Membaca Analisis</h5>
            <div class="note">Ranking AHP adalah hasil awal berdasarkan bobot AHP asli. Ranking simulasi dihitung ulang menggunakan bobot yang sedang dicoba pada slider. Jika posisi kos berubah, berarti urutan rekomendasi sensitif terhadap perubahan bobot kriteria. Jika posisi tetap, urutan rekomendasi relatif stabil pada skenario tersebut.<br><br><strong>Catatan:</strong> Simulasi ini tidak menyimpan perubahan ke database dan tidak mengubah bobot AHP asli maupun hasil ranking WP utama.</div>
        </section>
    <?php endif; ?>
</main>

<?php if ($error === null): ?>
<script>
const criteria = <?= json_encode(array_map(function($k) use ($bobotAwal) {
    $id=(int)$k['id'];
    return ['id'=>$id,'code'=>$k['kode'],'name'=>$k['nama_kriteria'],'category'=>strtolower(trim($k['kategori'])),'weight'=>(float)$bobotAwal[$id]];
},$kriteria), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
const alternatives = <?= json_encode(array_map(fn($a)=>['id'=>(int)$a['id'],'name'=>$a['nama_kos']],$alternatif), JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
const matrix = <?= json_encode($matriksNilai, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_AMP|JSON_HEX_QUOT) ?>;
const originalRanking = <?= json_encode(array_map(fn($x)=>['id'=>(int)$x['alternatif_id'],'rank'=>(int)$x['ranking']],$hasilAwal['hasil'])) ?>;
const originalWeights = {};
criteria.forEach(c=>originalWeights[c.id]=c.weight);

function fmt(n,d=4){return Number(n).toLocaleString('id-ID',{minimumFractionDigits:d,maximumFractionDigits:d});}
function esc(s){return String(s).replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]));}
function getWeights(){
    const raw={};let total=0;
    document.querySelectorAll('.weight-slider').forEach(el=>{raw[Number(el.dataset.id)]=Number(el.value);total+=Number(el.value);});
    const normalized={};criteria.forEach(c=>normalized[c.id]=raw[c.id]/total);
    return normalized;
}
function calculate(weights){
    const result=alternatives.map(a=>{
        let s=1;
        criteria.forEach(c=>{
            let exponent=weights[c.id];
            if(c.category==='cost') exponent*=-1;
            s*=Math.pow(Number(matrix[a.id][c.id]),exponent);
        });
        return {id:a.id,name:a.name,s:s};
    });
    const totalS=result.reduce((sum,x)=>sum+x.s,0);
    result.forEach(x=>x.v=x.s/totalS);
    result.sort((a,b)=>b.v-a.v);
    result.forEach((x,i)=>x.rank=i+1);
    return result;
}
function render(){
    const weights=getWeights();let total=0;
    criteria.forEach(c=>{
        const pct=weights[c.id]*100;total+=pct;
        document.getElementById('weight-label-'+c.id).textContent=fmt(pct,2)+'%';
    });
    document.getElementById('totalWeight').textContent=fmt(total,2)+'%';
    const original={};originalRanking.forEach(x=>original[x.id]=x.rank);
    const rows=calculate(weights);const body=document.getElementById('comparisonBody');body.innerHTML='';
    rows.forEach(x=>{
        const diff=original[x.id]-x.rank;
        let change='<span class="change-same">= Tetap</span>';
        if(diff>0) change='<span class="change-up"><i class="bi bi-arrow-up"></i> Naik '+diff+'</span>';
        if(diff<0) change='<span class="change-down"><i class="bi bi-arrow-down"></i> Turun '+Math.abs(diff)+'</span>';
        const tr=document.createElement('tr');
        tr.innerHTML='<td class="fw-semibold">'+esc(x.name)+'</td><td class="text-center"><span class="rank-pill">#'+original[x.id]+'</span></td><td class="text-center fw-bold">#'+x.rank+'</td><td class="text-end">'+fmt(x.v,6)+'</td><td class="text-center">'+change+'</td>';
        body.appendChild(tr);
    });
}
document.querySelectorAll('.weight-slider').forEach(el=>el.addEventListener('input',render));
document.getElementById('resetWeights').addEventListener('click',()=>{
    document.querySelectorAll('.weight-slider').forEach(el=>el.value=originalWeights[Number(el.dataset.id)]);
    render();
});
render();
</script>
<?php endif; ?>
</body>
</html>
