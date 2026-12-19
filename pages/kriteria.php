<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = "";

// 1. Proses Tambah Kriteria
if (isset($_POST['tambah'])) {
    $kode   = trim($_POST['kode']);
    $nama   = trim($_POST['nama_kriteria']);
    $jenis  = $_POST['jenis'];
    $satuan = trim($_POST['satuan']);
    $bobot  = (float)$_POST['bobot_default'];

    $stmt = $conn->prepare("INSERT INTO kriteria (kode, nama_kriteria, jenis, satuan, bobot_default) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param("ssssd", $kode, $nama, $jenis, $satuan, $bobot);
    if ($stmt->execute()) {
        $pesan = "Kriteria berhasil ditambahkan!";
    } else {
        $pesan = "Gagal menambah kriteria: " . $conn->error;
    }
}

// 2. Proses Edit Kriteria
if (isset($_POST['edit'])) {
    $id     = (int)$_POST['id_kriteria'];
    $kode   = trim($_POST['kode']);
    $nama   = trim($_POST['nama_kriteria']);
    $jenis  = $_POST['jenis'];
    $satuan = trim($_POST['satuan']);
    $bobot  = (float)$_POST['bobot_default'];

    $stmt = $conn->prepare("UPDATE kriteria SET kode=?, nama_kriteria=?, jenis=?, satuan=?, bobot_default=? WHERE id_kriteria=?");
    $stmt->bind_param("ssssdi", $kode, $nama, $jenis, $satuan, $bobot, $id);
    if ($stmt->execute()) {
        $pesan = "Data kriteria berhasil diperbarui!";
    }
}

// 3. Proses Hapus Kriteria
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM kriteria WHERE id_kriteria = $id");
    header("Location: kriteria.php");
    exit;
}

// Ambil semua kriteria & hitung total bobot default
$dataKriteria = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria ASC");
$totalBobot   = $conn->query("SELECT SUM(bobot_default) AS total FROM kriteria")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Kriteria - SMARTPICK</title>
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
                <li class="nav-item"><a class="nav-link active" href="kriteria.php">Data Kriteria</a></li>
                <li class="nav-item"><a class="nav-link" href="penilaian.php">Data Penilaian</a></li>
                <li class="nav-item"><a class="nav-link" href="perhitungan.php">Perhitungan SAW</a></li>
            </ul>
            <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Data Kriteria & Bobot Default</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah Kriteria</button>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <?= htmlspecialchars($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <?php if (round($totalBobot, 2) != 1.00): ?>
        <div class="alert alert-warning">
            <b>Perhatian:</b> Total bobot default saat ini adalah <b><?= number_format($totalBobot, 2) ?></b>. Pastikan total bobot berjumlah <b>1.00</b>!
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-primary text-center">
                    <tr>
                        <th width="80">Kode</th>
                        <th>Nama Kriteria</th>
                        <th>Jenis</th>
                        <th>Satuan</th>
                        <th>Bobot Default</th>
                        <th width="160">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $dataKriteria->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= htmlspecialchars($row['kode']) ?></td>
                        <td><?= htmlspecialchars($row['nama_kriteria']) ?></td>
                        <td class="text-center">
                            <span class="badge <?= $row['jenis'] === 'Cost' ? 'bg-danger' : 'bg-success' ?>">
                                <?= $row['jenis'] ?>
                            </span>
                        </td>
                        <td class="text-center"><?= htmlspecialchars($row['satuan']) ?></td>
                        <td class="text-center fw-bold"><?= number_format($row['bobot_default'], 2) ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_kriteria'] ?>">Edit</button>
                            <a href="?hapus=<?= $row['id_kriteria'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus kriteria <?= htmlspecialchars($row['nama_kriteria']) ?>?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="4" class="text-end">Total Bobot Default:</td>
                        <td class="text-center"><?= number_format($totalBobot, 2) ?></td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>

<!-- Modal Edit (Sudah dipindahkan keluar dari tabel & card) -->
<?php
$dataKriteria->data_seek(0);
while ($row = $dataKriteria->fetch_assoc()):
?>
<div class="modal fade" id="modalEdit<?= $row['id_kriteria'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Kriteria (<?= htmlspecialchars($row['kode']) ?>)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_kriteria" value="<?= $row['id_kriteria'] ?>">
                <div class="mb-2">
                    <label class="form-label">Kode</label>
                    <input type="text" name="kode" class="form-control" value="<?= htmlspecialchars($row['kode']) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Nama Kriteria</label>
                    <input type="text" name="nama_kriteria" class="form-control" value="<?= htmlspecialchars($row['nama_kriteria']) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Jenis Atribut</label>
                    <select name="jenis" class="form-select" required>
                        <option value="Cost" <?= $row['jenis'] === 'Cost' ? 'selected' : '' ?>>Cost (Semakin kecil semakin baik)</option>
                        <option value="Benefit" <?= $row['jenis'] === 'Benefit' ? 'selected' : '' ?>>Benefit (Semakin besar semakin baik)</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Satuan</label>
                    <input type="text" name="satuan" class="form-control" value="<?= htmlspecialchars($row['satuan']) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Bobot Default (Desimal, misal: 0.30)</label>
                    <input type="number" step="0.01" min="0" max="1" name="bobot_default" class="form-control" value="<?= $row['bobot_default'] ?>" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="edit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?php endwhile; ?>

<!-- Modal Tambah -->
<div class="modal fade" id="modalTambah" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Kriteria Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label">Kode (misal: C6)</label>
                    <input type="text" name="kode" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Nama Kriteria</label>
                    <input type="text" name="nama_kriteria" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Jenis Atribut</label>
                    <select name="jenis" class="form-select" required>
                        <option value="Benefit">Benefit (Semakin besar semakin baik)</option>
                        <option value="Cost">Cost (Semakin kecil semakin baik)</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label">Satuan (misal: GHz, Inch, Skor)</label>
                    <input type="text" name="satuan" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Bobot Default (Desimal, misal: 0.10)</label>
                    <input type="number" step="0.01" min="0" max="1" name="bobot_default" class="form-control" required>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="tambah" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<link href="../assets/luxury_theme.css" rel="stylesheet">
</body>
</html>