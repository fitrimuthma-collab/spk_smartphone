<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = "";

// Proses Simpan / Update Matriks Penilaian
if (isset($_POST['simpan_penilaian'])) {
    if (isset($_POST['nilai']) && is_array($_POST['nilai'])) {
        $stmt = $conn->prepare("
            INSERT INTO penilaian (id_alternatif, id_kriteria, nilai) 
            VALUES (?, ?, ?) 
            ON DUPLICATE KEY UPDATE nilai = VALUES(nilai)
        ");

        foreach ($_POST['nilai'] as $idAlt => $kriteriaArr) {
            foreach ($kriteriaArr as $idKrit => $val) {
                $idA   = (int)$idAlt;
                $idK   = (int)$idKrit;
                $nilai = (float)$val;
                $stmt->bind_param("iid", $idA, $idK, $nilai);
                $stmt->execute();
            }
        }
        $pesan = "Seluruh data penilaian berhasil disimpan!";
    }
}

// Ambil daftar kriteria
$kriteriaList = [];
$qKrit = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria ASC");
while ($row = $qKrit->fetch_assoc()) {
    $kriteriaList[] = $row;
}

// Ambil daftar alternatif
$alternatifList = [];
$qAlt = $conn->query("SELECT * FROM alternatif ORDER BY id_alternatif ASC");
while ($row = $qAlt->fetch_assoc()) {
    $alternatifList[] = $row;
}

// Ambil nilai yang sudah tersimpan di database
$nilaiTersimpan = [];
$qNilai = $conn->query("SELECT * FROM penilaian");
while ($row = $qNilai->fetch_assoc()) {
    $nilaiTersimpan[$row['id_alternatif']][$row['id_kriteria']] = $row['nilai'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penilaian - SMARTPICK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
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
                <li class="nav-item"><a class="nav-link active" href="penilaian.php">Data Penilaian</a></li>
                <li class="nav-item"><a class="nav-link" href="perhitungan.php">Perhitungan SAW</a></li>
            </ul>
            <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4 mb-5">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h4 class="fw-bold mb-0">Data Penilaian Alternatif (Matriks Keputusan X)</h4>
            <small class="text-muted">Ubah spesifikasi atau harga smartphone di bawah ini, lalu klik Simpan.</small>
        </div>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-success alert-dismissible fade show">
            <?= htmlspecialchars($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <form method="POST" class="card border-0 shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-primary text-center">
                    <tr>
                        <th width="70">Kode</th>
                        <th>Nama Smartphone</th>
                        <?php foreach ($kriteriaList as $k): ?>
                            <th>
                                <?= htmlspecialchars($k['kode'] . ' - ' . $k['nama_kriteria']) ?><br>
                                <small class="fw-normal text-muted">(<?= htmlspecialchars($k['satuan']) ?>)</small>
                            </th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($alternatifList as $alt): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= htmlspecialchars($alt['kode']) ?></td>
                        <td><?= htmlspecialchars($alt['nama_smartphone']) ?></td>
                        <?php foreach ($kriteriaList as $k): 
                            $val = $nilaiTersimpan[$alt['id_alternatif']][$k['id_kriteria']] ?? 0;
                        ?>
                            <td>
                                <input 
                                    type="number" 
                                    step="any" 
                                    name="nilai[<?= $alt['id_alternatif'] ?>][<?= $k['id_kriteria'] ?>]" 
                                    class="form-control form-control-sm text-end" 
                                    value="<?= $val ?>" 
                                    required
                                >
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white text-end py-3">
            <button type="submit" name="simpan_penilaian" class="btn btn-primary px-4">
                Simpan Semua Penilaian
            </button>
        </div>
    </form>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
 <link href="../assets/luxury_theme.css" rel="stylesheet">
</body>
</html>