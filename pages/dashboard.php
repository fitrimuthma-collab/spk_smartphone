<?php
require_once '../config/koneksi.php';

// Proteksi halaman: wajib login
if (!isset($_SESSION['id_user'])) {
    header("Location: ../auth/login.php");
    exit;
}

// Hitung jumlah data untuk ditampilkan di kartu ringkasan
$jmlAlternatif = $conn->query("SELECT COUNT(*) AS total FROM alternatif")->fetch_assoc()['total'];
$jmlKriteria   = $conn->query("SELECT COUNT(*) AS total FROM kriteria")->fetch_assoc()['total'];
$jmlProfil     = $conn->query("SELECT COUNT(*) AS total FROM profil_bobot")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - SMARTPICK</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">

<!-- Navbar Menu Utama -->
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm">
    <div class="container">
        <a class="navbar-brand fw-bold" href="dashboard.php">SMARTPICK (SAW)</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navMenu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navMenu">
            <ul class="navbar-nav me-auto">
                <li class="nav-item"><a class="nav-link active" href="dashboard.php">Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="alternatif.php">Data Alternatif</a></li>
                <li class="nav-item"><a class="nav-link" href="kriteria.php">Data Kriteria</a></li>
                <li class="nav-item"><a class="nav-link" href="penilaian.php">Data Penilaian</a></li>
                <li class="nav-item"><a class="nav-link" href="perhitungan.php">Perhitungan SAW</a></li>
            </ul>
            <span class="navbar-text text-white me-3">
                Halo, <b><?= htmlspecialchars($_SESSION['nama_lengkap']) ?></b>
            </span>
            <a href="../auth/logout.php" class="btn btn-outline-light btn-sm">Logout</a>
        </div>
    </div>
</nav>

<!-- Konten Dashboard -->
<div class="container mt-4">
    <div class="alert alert-info">
        Selamat datang di <b>Sistem Pendukung Keputusan Pemilihan Smartphone Terbaik</b> menggunakan metode <b>Simple Additive Weighting (SAW)</b>.
    </div>

    <div class="row g-3">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <h6 class="text-muted">Total Alternatif Smartphone</h6>
                <h2 class="fw-bold text-primary"><?= $jmlAlternatif ?></h2>
                <a href="alternatif.php" class="btn btn-sm btn-outline-primary mt-2">Kelola Alternatif</a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <h6 class="text-muted">Total Kriteria Penilaian</h6>
                <h2 class="fw-bold text-success"><?= $jmlKriteria ?></h2>
                <a href="kriteria.php" class="btn btn-sm btn-outline-success mt-2">Kelola Kriteria</a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm text-center p-3">
                <h6 class="text-muted">Profil Rekomendasi Tersedia</h6>
                <h2 class="fw-bold text-warning"><?= $jmlProfil ?></h2>
                <a href="perhitungan.php" class="btn btn-sm btn-outline-warning text-dark mt-2">Mulai Perhitungan</a>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<link href="../assets/luxury_theme.css" rel="stylesheet">
</body>
</html>