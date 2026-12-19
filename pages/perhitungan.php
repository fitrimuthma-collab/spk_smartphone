<?php
require_once '../config/koneksi.php';
require_once '../functions/saw_engine.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Ambil semua profil rekomendasi & detail bobotnya untuk fitur pilih profil cepat
$profilList = [];
$qProfil = $conn->query("SELECT * FROM profil_bobot ORDER BY id_profil ASC");
while ($p = $qProfil->fetch_assoc()) {
    $idP = (int)$p['id_profil'];
    $bobotProfil = [];
    $qDet = $conn->query("SELECT id_kriteria, bobot FROM detail_profil_bobot WHERE id_profil = $idP");
    while ($d = $qDet->fetch_assoc()) {
        $bobotProfil[(int)$d['id_kriteria']] = (float)$d['bobot'];
    }
    $p['bobot'] = $bobotProfil;
    $profilList[$idP] = $p;
}

// Tentukan bobot yang dipakai (dari form POST jika user mengubah profil/bobot, atau default Profil 1: Umum)
$profilTerpilih = 1;
$namaProfilAktif = "Umum";
$bobotAktif = $profilList[1]['bobot'] ?? [];
$pesanError = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $profilTerpilih = (int)($_POST['id_profil'] ?? 0);
    if ($profilTerpilih > 0 && isset($profilList[$profilTerpilih]) && isset($_POST['pilih_profil'])) {
        $namaProfilAktif = $profilList[$profilTerpilih]['nama_profil'];
        $bobotAktif = $profilList[$profilTerpilih]['bobot'];
    } elseif (isset($_POST['bobot']) && is_array($_POST['bobot'])) {
        $namaProfilAktif = ($profilTerpilih > 0 && isset($profilList[$profilTerpilih])) 
            ? $profilList[$profilTerpilih]['nama_profil'] 
            : "Custom Bobot";
        $tempBobot = [];
        $jumlah = 0;
        foreach ($_POST['bobot'] as $idK => $val) {
            $tempBobot[(int)$idK] = (float)$val;
            $jumlah += (float)$val;
        }
        if (round($jumlah, 2) != 1.00) {
            $pesanError = "Total bobot yang dimasukkan adalah " . number_format($jumlah, 2) . ". Total bobot harus tepat 1.00 (100%)! Perhitungan di bawah tetap ditampilkan menggunakan bobot input Anda.";
        }
        $bobotAktif = $tempBobot;
    }
}

// Jalankan perhitungan SAW
$saw = hitungSAW($conn, $bobotAktif);
$kriteria   = $saw['kriteria'];
$alternatif = $saw['alternatif'];
$matriksX   = $saw['matriks_x'];
$minMax     = $saw['min_max'];
$matriksR   = $saw['matriks_r'];
$hasil      = $saw['hasil'];

// Ambil juara 1 untuk ringkasan penjelasan otomatis
$juara1 = $hasil[0] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perhitungan SAW - SMARTPICK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
     <link href="../assets/luxury_theme.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">SMARTPICK (SAW)</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="alternatif.php">Data Alternatif</a></li>
                <li class="nav-item"><a class="nav-link" href="kriteria.php">Data Kriteria</a></li>
                <li class="nav-item"><a class="nav-link" href="penilaian.php">Data Penilaian</a></li>
                <li class="nav-item"><a class="nav-link active" href="perhitungan.php">Perhitungan SAW</a></li>
            </ul>
            <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4 mb-5">
    <h4 class="fw-bold mb-3">Perhitungan & Detail Tahapan Metode SAW</h4>

    <!-- Panel Pengaturan Profil / Custom Bobot -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">1. Pengaturan Bobot Kriteria (Pilih Profil atau Ubah Manual)</div>
        <div class="card-body">
            <!-- Tombol Cepat Pilih 5 Profil -->
            <form method="POST" class="mb-3">
                <label class="form-label small text-muted fw-bold">Pilih Profil Rekomendasi Cepat:</label>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($profilList as $idP => $p): ?>
                        <button type="submit" name="pilih_profil" value="1"
                            onclick="document.getElementById('input_id_profil').value='<?= $idP ?>'"
                            class="btn btn-sm <?= ($namaProfilAktif === $p['nama_profil']) ? 'btn-primary' : 'btn-outline-primary' ?>">
                            Profil <?= htmlspecialchars($p['nama_profil']) ?>
                        </button>
                    <?php endforeach; ?>
                    <input type="hidden" name="id_profil" id="input_id_profil" value="<?= $profilTerpilih ?>">
                </div>
            </form>

            <hr>

            <!-- Form Ubah Bobot Manual -->
            <form method="POST">
                <input type="hidden" name="id_profil" value="0">
                <label class="form-label small text-muted fw-bold">Atau Sesuaikan Angka Bobot Secara Manual (Total harus = 1.00):</label>
                <div class="row g-2 align-items-end">
                    <?php foreach ($kriteria as $idK => $k): ?>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">
                                <b><?= htmlspecialchars($k['kode']) ?></b> <?= htmlspecialchars($k['nama_kriteria']) ?>
                                <span class="badge <?= $k['jenis'] === 'Cost' ? 'bg-danger' : 'bg-success' ?>"><?= $k['jenis'] ?></span>
                            </label>
                            <input type="number" step="0.01" min="0" max="1" name="bobot[<?= $idK ?>]"
                                class="form-control form-control-sm" value="<?= number_format($k['bobot_aktif'], 2) ?>" required>
                        </div>
                    <?php endforeach; ?>
                    <div class="col-md-2">
                        <button type="submit" name="hitung_custom" class="btn btn-success btn-sm w-100">Hitung Ulang</button>
                    </div>
                </div>
            </form>

            <?php if ($pesanError): ?>
                <div class="alert alert-warning mt-3 mb-0 py-2"><?= htmlspecialchars($pesanError) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Hasil Akhir & Perankingan (Ditaruh di atas agar langsung terlihat jelas) -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-success text-white fw-bold d-flex justify-content-between">
            <span>Hasil Akhir & Perankingan — Profil: <?= htmlspecialchars($namaProfilAktif) ?></span>
            <span>Metode: SAW</span>
        </div>
        <div class="card-body table-responsive">
            <?php if ($juara1): ?>
                <div class="alert alert-success">
                    <b>Rekomendasi Terbaik (Peringkat 1):</b> <b><?= htmlspecialchars($juara1['nama_smartphone']) ?> (<?= htmlspecialchars($juara1['kode']) ?>)</b>
                    dengan nilai preferensi tertinggi sebesar <b><?= number_format($juara1['total_skor'], 6) ?></b> pada profil <b><?= htmlspecialchars($namaProfilAktif) ?></b>.
                </div>
            <?php endif; ?>

            <table class="table table-bordered table-hover align-middle text-center mb-0">
                <thead class="table-dark">
                    <tr>
                        <th width="80">Ranking</th>
                        <th width="80">Kode</th>
                        <th class="text-start">Nama Smartphone</th>
                        <?php foreach ($kriteria as $k): ?>
                            <th><?= htmlspecialchars($k['kode']) ?><br><small class="fw-normal">(w = <?= number_format($k['bobot_aktif'], 2) ?>)</small></th>
                        <?php endforeach; ?>
                        <th class="bg-primary">Total Skor (V)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hasil as $h): ?>
                        <tr class="<?= $h['ranking'] === 1 ? 'table-warning fw-bold' : '' ?>">
                            <td>
                                <?php if ($h['ranking'] === 1): ?>
                                    <span class="badge bg-warning text-dark fs-6">#1</span>
                                <?php else: ?>
                                    #<?= $h['ranking'] ?>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars($h['kode']) ?></td>
                            <td class="text-start"><?= htmlspecialchars($h['nama_smartphone']) ?></td>
                            <?php foreach ($kriteria as $idK => $k): ?>
                                <td><?= number_format($h['detail_bobot'][$idK], 6) ?></td>
                            <?php endforeach; ?>
                            <td class="fw-bold text-primary"><?= number_format($h['total_skor'], 6) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Detail Tahapan Perhitungan (Untuk Pengecekan Dosen) -->
    <div class="accordion shadow-sm" id="accordionDetail">
        <!-- Tahap A: Matriks Keputusan X -->
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#step1">
                    Detail Tahap 1: Matriks Keputusan (X) & Nilai Min / Max Tiap Kriteria
                </button>
            </h2>
            <div id="step1" class="accordion-collapse collapse show">
                <div class="accordion-body table-responsive">
                    <table class="table table-bordered table-sm text-center align-middle">
                        <thead class="table-secondary">
                            <tr>
                                <th>Kode</th>
                                <th class="text-start">Smartphone</th>
                                <?php foreach ($kriteria as $k): ?>
                                    <th><?= htmlspecialchars($k['kode'] . ' - ' . $k['nama_kriteria']) ?> (<?= $k['jenis'] ?>)</th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alternatif as $idA => $alt): ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($alt['kode']) ?></td>
                                    <td class="text-start"><?= htmlspecialchars($alt['nama_smartphone']) ?></td>
                                    <?php foreach ($kriteria as $idK => $k): 
                                        $val = $matriksX[$idA][$idK] ?? 0;
                                    ?>
                                        <td><?= ($k['satuan'] === 'Rupiah') ? 'Rp ' . number_format($val, 0, ',', '.') : $val . ' ' . $k['satuan'] ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-info fw-bold">
                            <tr>
                                <td colspan="2" class="text-end">Nilai Maksimum (Max):</td>
                                <?php foreach ($kriteria as $idK => $k): ?>
                                    <td><?= ($k['satuan'] === 'Rupiah') ? number_format($minMax[$idK]['max'], 0, ',', '.') : $minMax[$idK]['max'] ?></td>
                                <?php endforeach; ?>
                            </tr>
                            <tr>
                                <td colspan="2" class="text-end">Nilai Minimum (Min):</td>
                                <?php foreach ($kriteria as $idK => $k): ?>
                                    <td><?= ($k['satuan'] === 'Rupiah') ? number_format($minMax[$idK]['min'], 0, ',', '.') : $minMax[$idK]['min'] ?></td>
                                <?php endforeach; ?>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        <!-- Tahap B: Matriks Ternormalisasi R -->
        <div class="accordion-item">
            <h2 class="accordion-header">
                <button class="accordion-button fw-bold" type="button" data-bs-toggle="collapse" data-bs-target="#step2">
                    Detail Tahap 2: Matriks Ternormalisasi (R)
                </button>
            </h2>
            <div id="step2" class="accordion-collapse collapse show">
                <div class="accordion-body table-responsive">
                    <p class="small text-muted mb-2">
                        Rumus Normalisasi: Atribut <b>Cost</b> = <code>Min(X) / Xij</code> | Atribut <b>Benefit</b> = <code>Xij / Max(X)</code>
                    </p>
                    <table class="table table-bordered table-sm text-center align-middle mb-0">
                        <thead class="table-secondary">
                            <tr>
                                <th>Kode</th>
                                <th class="text-start">Smartphone</th>
                                <?php foreach ($kriteria as $k): ?>
                                    <th><?= htmlspecialchars($k['kode']) ?> (<?= $k['jenis'] ?>)</th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($alternatif as $idA => $alt): ?>
                                <tr>
                                    <td class="fw-bold"><?= htmlspecialchars($alt['kode']) ?></td>
                                    <td class="text-start"><?= htmlspecialchars($alt['nama_smartphone']) ?></td>
                                    <?php foreach ($kriteria as $idK => $k): ?>
                                        <td><?= number_format($matriksR[$idA][$idK], 6) ?></td>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<link href="../assets/luxury_theme.css" rel="stylesheet">
</body>
</html>