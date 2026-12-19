<?php
require_once '../config/koneksi.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.php");
    exit;
}

$pesan = "";

// 1. Proses Tambah Alternatif
if (isset($_POST['tambah'])) {
    $kode   = trim($_POST['kode']);
    $merek  = trim($_POST['merek']);
    $nama   = trim($_POST['nama_smartphone']);
    $sumber = trim($_POST['sumber_harga']);

    $stmt = $conn->prepare("INSERT INTO alternatif (kode, merek, nama_smartphone, sumber_harga) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $kode, $merek, $nama, $sumber);
    if ($stmt->execute()) {
        $pesan = "Data alternatif berhasil ditambahkan!";
    } else {
        $pesan = "Gagal menambah data (pastikan Kode belum dipakai): " . $conn->error;
    }
}

// 2. Proses Edit Alternatif
if (isset($_POST['edit'])) {
    $id     = (int)$_POST['id_alternatif'];
    $kode   = trim($_POST['kode']);
    $merek  = trim($_POST['merek']);
    $nama   = trim($_POST['nama_smartphone']);
    $sumber = trim($_POST['sumber_harga']);

    $stmt = $conn->prepare("UPDATE alternatif SET kode=?, merek=?, nama_smartphone=?, sumber_harga=? WHERE id_alternatif=?");
    $stmt->bind_param("ssssi", $kode, $merek, $nama, $sumber, $id);
    if ($stmt->execute()) {
        $pesan = "Data alternatif berhasil diperbarui!";
    }
}

// 3. Proses Hapus Alternatif
if (isset($_GET['hapus'])) {
    $id = (int)$_GET['hapus'];
    $conn->query("DELETE FROM alternatif WHERE id_alternatif = $id");
    header("Location: alternatif.php");
    exit;
}

// Ambil semua data alternatif
$dataAlternatif = $conn->query("SELECT * FROM alternatif ORDER BY id_alternatif ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Alternatif - SMARTPICK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">SMARTPICK (SAW)</a>
        <div class="collapse navbar-collapse">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link active" href="alternatif.php">Data Alternatif</a></li>
                <li class="nav-item"><a class="nav-link" href="kriteria.php">Data Kriteria</a></li>
                <li class="nav-item"><a class="nav-link" href="penilaian.php">Data Penilaian</a></li>
                <li class="nav-item"><a class="nav-link" href="perhitungan.php">Perhitungan SAW</a></li>
            </ul>
            <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="fw-bold mb-0">Data Alternatif Smartphone</h4>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah">+ Tambah Smartphone</button>
    </div>

    <?php if ($pesan): ?>
        <div class="alert alert-info alert-dismissible fade show">
            <?= htmlspecialchars($pesan) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <table class="table table-bordered table-hover align-middle mb-0">
                <thead class="table-primary text-center">
                    <tr>
                        <th width="80">Kode</th>
                        <th>Merek</th>
                        <th>Nama Smartphone</th>
                        <th>Sumber Harga</th>
                        <th width="160">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $dataAlternatif->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center fw-bold"><?= htmlspecialchars($row['kode']) ?></td>
                        <td><?= htmlspecialchars($row['merek']) ?></td>
                        <td><?= htmlspecialchars($row['nama_smartphone']) ?></td>
                        <td><?= htmlspecialchars($row['sumber_harga']) ?></td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-warning" data-bs-toggle="modal" data-bs-target="#modalEdit<?= $row['id_alternatif'] ?>">Edit</button>
                            <a href="?hapus=<?= $row['id_alternatif'] ?>" class="btn btn-sm btn-danger" onclick="return confirm('Yakin ingin menghapus <?= htmlspecialchars($row['nama_smartphone']) ?>?')">Hapus</a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Edit (Sudah dipindahkan keluar dari tabel & card) -->
<?php
$dataAlternatif->data_seek(0);
while ($row = $dataAlternatif->fetch_assoc()):
?>
<div class="modal fade" id="modalEdit<?= $row['id_alternatif'] ?>" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Alternatif (<?= htmlspecialchars($row['kode']) ?>)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" name="id_alternatif" value="<?= $row['id_alternatif'] ?>">
                <div class="mb-2">
                    <label class="form-label">Kode</label>
                    <input type="text" name="kode" class="form-control" value="<?= htmlspecialchars($row['kode']) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Merek</label>
                    <input type="text" name="merek" class="form-control" value="<?= htmlspecialchars($row['merek']) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Nama Smartphone</label>
                    <input type="text" name="nama_smartphone" class="form-control" value="<?= htmlspecialchars($row['nama_smartphone']) ?>" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Sumber Harga</label>
                    <input type="text" name="sumber_harga" class="form-control" value="<?= htmlspecialchars($row['sumber_harga']) ?>">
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
                <h5 class="modal-title">Tambah Smartphone Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-2">
                    <label class="form-label">Kode (misal: A11)</label>
                    <input type="text" name="kode" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Merek</label>
                    <input type="text" name="merek" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Nama Smartphone</label>
                    <input type="text" name="nama_smartphone" class="form-control" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">Sumber Harga</label>
                    <input type="text" name="sumber_harga" class="form-control" placeholder="Contoh: Official Store">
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