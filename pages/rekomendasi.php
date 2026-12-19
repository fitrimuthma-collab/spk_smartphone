<?php
require_once '../config/koneksi.php';
require_once '../functions/saw_engine.php';

// Ambil semua profil rekomendasi & detail bobotnya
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

$profilTerpilih  = 1;
$namaProfilAktif = "Umum";
$deskripsiProfil = $profilList[1]['deskripsi'] ?? "";
$bobotAktif      = $profilList[1]['bobot'] ?? [];
$pesanError      = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $profilTerpilih = (int)($_POST['id_profil'] ?? 0);
    if ($profilTerpilih > 0 && isset($profilList[$profilTerpilih]) && isset($_POST['pilih_profil'])) {
        $namaProfilAktif = $profilList[$profilTerpilih]['nama_profil'];
        $deskripsiProfil = $profilList[$profilTerpilih]['deskripsi'];
        $bobotAktif      = $profilList[$profilTerpilih]['bobot'];
    } elseif (isset($_POST['bobot']) && is_array($_POST['bobot'])) {
        $namaProfilAktif = "Custom Bobot Pengguna";
        $deskripsiProfil = "Rekomendasi berdasarkan bobot prioritas yang Anda tentukan sendiri.";
        $tempBobot = [];
        $jumlah = 0;
        foreach ($_POST['bobot'] as $idK => $val) {
            $tempBobot[(int)$idK] = (float)$val;
            $jumlah += (float)$val;
        }
        if (round($jumlah, 2) != 1.00) {
            $pesanError = "Total bobot yang Anda masukkan adalah " . number_format($jumlah, 2) . ". Pastikan total seluruh bobot berjumlah tepat 1.00!";
        }
        $bobotAktif = $tempBobot;
    }
}

$saw        = hitungSAW($conn, $bobotAktif);
$kriteria   = $saw['kriteria'];
$alternatif = $saw['alternatif'];
$matriksX   = $saw['matriks_x'];
$matriksR   = $saw['matriks_r'];
$hasil      = $saw['hasil'];
$top3       = array_slice($hasil, 0, 3);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SPK Pemilihan Smartphone — Metode SAW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="../assets/luxury_theme.css" rel="stylesheet">
</head>
<body>

<!-- Navbar Minimalis Bergaya Editorial -->
<nav class="navbar navbar-expand-lg navbar-luxury sticky-top">
    <div class="container">
        <a class="navbar-brand" href="rekomendasi.php">✦ SMARTPICK</a>
        <div class="ms-auto d-flex align-items-center gap-2">
            <?php if (isset($_SESSION['id_user'])): ?>
                <a href="dashboard.php" class="btn btn-primary btn-sm px-3">Panel Admin</a>
            <?php else: ?>
                <a href="../auth/login.php" class="btn btn-outline-primary btn-sm px-3">Login Admin</a>
            <?php endif; ?>
        </div>
    </div>
</nav>

<div class="container mt-4">
    <!-- Hero Banner Warm Sand & Burgundy -->
    <div class="hero-luxury mb-4">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <div class="hero-subtitle mb-2">✦ Sistem Pendukung Keputusan • Simple Additive Weighting</div>
                <h1 class="display-5 mb-2">SMART CHOICE,<br>TIMELESS PERFORMANCE.</h1>
                <p class="mb-0" style="color: var(--muted-taupe); max-width: 620px;">
                    Temukan smartphone terbaik sesuai gaya dan prioritas kebutuhan Anda. Pilih profil instan atau atur bobot kriteria secara presisi dengan dukungan Asisten AI.
                </p>
            </div>
            <div class="col-lg-4 text-lg-end mt-3 mt-lg-0">
                <a href="#hasil-ranking" class="btn btn-primary px-4 py-2">LIHAT REKOMENDASI ✦</a>
            </div>
        </div>
    </div>

    <!-- Pengaturan Profil & Bobot -->
    <div class="card mb-4">
        <div class="card-header">1. Pilih Profil Kebutuhan atau Sesuaikan Bobot Kriteria</div>
        <div class="card-body">
            <form method="POST" class="mb-3">
                <label class="form-label small fw-bold text-uppercase" style="color: var(--muted-taupe); letter-spacing: 0.06em;">
                    Profil Rekomendasi Instan:
                </label>
                <div class="d-flex flex-wrap gap-2">
                    <?php foreach ($profilList as $idP => $p): ?>
                        <button type="submit" name="pilih_profil" value="1"
                            onclick="document.getElementById('user_id_profil').value='<?= $idP ?>'"
                            class="btn <?= ($namaProfilAktif === $p['nama_profil']) ? 'btn-primary' : 'btn-outline-primary' ?>">
                            Profil <?= htmlspecialchars($p['nama_profil']) ?>
                        </button>
                    <?php endforeach; ?>
                    <input type="hidden" name="id_profil" id="user_id_profil" value="<?= $profilTerpilih ?>">
                </div>
                <?php if ($deskripsiProfil): ?>
                    <div class="mt-3 p-2 px-3 rounded" style="background-color: var(--gold-soft); font-size: 0.9rem;">
                        <b>Profil Aktif (<?= htmlspecialchars($namaProfilAktif) ?>):</b> <?= htmlspecialchars($deskripsiProfil) ?>
                    </div>
                <?php endif; ?>
            </form>

            <hr style="border-color: var(--border-sand);">

            <form method="POST">
                <input type="hidden" name="id_profil" value="0">
                <label class="form-label small fw-bold text-uppercase" style="color: var(--muted-taupe); letter-spacing: 0.06em;">
                    Atau Atur Bobot Prioritas Mandiri (Total = 1.00):
                </label>
                <div class="row g-2 align-items-end">
                    <?php foreach ($kriteria as $idK => $k): ?>
                        <div class="col-md-2">
                            <label class="form-label small mb-1">
                                <b><?= htmlspecialchars($k['kode']) ?></b> <?= htmlspecialchars($k['nama_kriteria']) ?>
                                <span class="badge <?= $k['jenis'] === 'Cost' ? 'bg-danger' : 'bg-secondary' ?>"><?= $k['jenis'] ?></span>
                            </label>
                            <input type="number" step="0.01" min="0" max="1" name="bobot[<?= $idK ?>]"
                                class="form-control form-control-sm" value="<?= number_format($k['bobot_aktif'], 2) ?>" required>
                        </div>
                    <?php endforeach; ?>
                    <div class="col-md-2">
                        <button type="submit" name="hitung_custom" class="btn btn-primary btn-sm w-100 py-2">HITUNG ULANG</button>
                    </div>
                </div>
            </form>

            <?php if ($pesanError): ?>
                <div class="alert alert-warning mt-3 mb-0 py-2"><?= htmlspecialchars($pesanError) ?></div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Section Podium Top 3 Smartphone (Terinspirasi Showcase Bestsellers) -->
    <div id="hasil-ranking" class="text-center my-4 pt-2">
        <div class="hero-subtitle">✦ Top Picks • Profil <?= htmlspecialchars($namaProfilAktif) ?></div>
        <h2 class="h2 mb-1">REKOMENDASI SMARTPHONE TERBAIK</h2>
        <div style="width: 60px; height: 2px; background: var(--gold-accent); margin: 0 auto 1.5rem auto;"></div>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ($top3 as $idx => $hp): 
            $idA = $hp['id_alternatif'];
            $isFirst = ($idx === 0);
        ?>
        <div class="col-md-4">
            <div class="podium-card <?= $isFirst ? 'podium-rank-1' : '' ?> p-4 h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge <?= $isFirst ? 'bg-warning' : 'bg-secondary' ?> px-3 py-1">
                            <?= $isFirst ? '✦ PERINGKAT #1' : 'PERINGKAT #' . ($idx + 1) ?>
                        </span>
                        <small class="fw-bold" style="color: var(--muted-taupe);"><?= htmlspecialchars($hp['kode']) ?></small>
                    </div>
                    <h4 class="h4 mb-1"><?= htmlspecialchars($hp['nama_smartphone']) ?></h4>
                    <div class="fw-bold mb-3" style="color: var(--burgundy); font-size: 1.1rem;">
                        Rp <?= number_format($matriksX[$idA][1] ?? 0, 0, ',', '.') ?>
                    </div>
                    <ul class="list-unstyled small mb-3" style="color: var(--muted-taupe);">
                        <li>• <b>RAM:</b> <?= ($matriksX[$idA][2] ?? 0) ?> GB &nbsp;|&nbsp; <b>Storage:</b> <?= ($matriksX[$idA][5] ?? 0) ?> GB</li>
                        <li>• <b>Kamera Utama:</b> <?= ($matriksX[$idA][3] ?? 0) ?> MP</li>
                        <li>• <b>Kapasitas Baterai:</b> <?= ($matriksX[$idA][4] ?? 0) ?> mAh</li>
                    </ul>
                </div>
                <div class="pt-2 border-top" style="border-color: var(--border-sand) !important;">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="small text-uppercase fw-bold" style="color: var(--muted-taupe);">Skor SAW</span>
                        <span class="fw-bold fs-5" style="color: var(--burgundy);"><?= number_format($hp['total_skor'], 6) ?></span>
                    </div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Tabel Lengkap 10 Alternatif -->
    <div class="card mb-4">
        <div class="card-header bg-success d-flex justify-content-between align-items-center">
            <span>2. Tabel Peringkat Lengkap — Profil: <?= htmlspecialchars($namaProfilAktif) ?></span>
            <span class="small">Metode SAW</span>
        </div>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-hover align-middle text-center mb-0">
                <thead class="table-primary">
                    <tr>
                        <th width="80">Rank</th>
                        <th width="75">Kode</th>
                        <th class="text-start">Nama Smartphone</th>
                        <th>Harga</th>
                        <th>RAM</th>
                        <th>Kamera</th>
                        <th>Baterai</th>
                        <th>Penyimpanan</th>
                        <th>Skor Akhir (V)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($hasil as $h): 
                        $idA = $h['id_alternatif'];
                    ?>
                        <tr class="<?= $h['ranking'] === 1 ? 'table-warning fw-bold' : '' ?>">
                            <td>#<?= $h['ranking'] ?></td>
                            <td><?= htmlspecialchars($h['kode']) ?></td>
                            <td class="text-start"><?= htmlspecialchars($h['nama_smartphone']) ?></td>
                            <td>Rp <?= number_format($matriksX[$idA][1] ?? 0, 0, ',', '.') ?></td>
                            <td><?= ($matriksX[$idA][2] ?? 0) ?> GB</td>
                            <td><?= ($matriksX[$idA][3] ?? 0) ?> MP</td>
                            <td><?= ($matriksX[$idA][4] ?? 0) ?> mAh</td>
                            <td><?= ($matriksX[$idA][5] ?? 0) ?> GB</td>
                            <td class="fw-bold" style="color: var(--burgundy);"><?= number_format($h['total_skor'], 6) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Transparansi Detail Matriks Normalisasi -->
    <div class="accordion mb-4" id="accordionUser">
        <div class="accordion-item" style="border-color: var(--border-sand);">
            <h2 class="accordion-header">
                <button class="accordion-button collapsed fw-bold" style="color: var(--burgundy); background-color: #FCF9F6;" type="button" data-bs-toggle="collapse" data-bs-target="#detailUser">
                    Lihat Detail Matriks Ternormalisasi (R)
                </button>
            </h2>
            <div id="detailUser" class="accordion-collapse collapse">
                <div class="accordion-body table-responsive bg-white">
                    <table class="table table-bordered table-sm text-center align-middle mb-0">
                        <thead class="table-secondary">
                            <tr>
                                <th>Kode</th>
                                <th class="text-start">Smartphone</th>
                                <?php foreach ($kriteria as $k): ?>
                                    <th>R <?= htmlspecialchars($k['kode']) ?></th>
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

<!-- Footer Deep Burgundy -->
<footer class="footer-luxury">
    <div class="container">
        <div class="row">
            <div class="col-md-6 mb-3 mb-md-0">
                <h5>✦ SMARTPICK</h5>
                <p class="small mb-0" style="color: #D2C3B8;">
                    Sistem Pendukung Keputusan Pemilihan Smartphone Terbaik menggunakan metode Simple Additive Weighting (SAW) terintegrasi Asisten AI.
                </p>
            </div>
            <div class="col-md-6 text-md-end d-flex flex-column justify-content-center">
                <small style="color: #D2C3B8;">Proyek Akhir Mata Kuliah Sistem Pendukung Keputusan • 2026</small>
            </div>
        </div>
    </div>
</footer>

<!-- Widget Chatbot AI Bernuansa Burgundy & Gold -->
<div id="chatbot-wrapper" style="position: fixed; bottom: 22px; right: 22px; z-index: 1050;">
    <button id="btn-toggle-chat" class="btn btn-primary rounded-pill shadow-lg px-4 py-2">
        ✦ Tanya Asisten AI
    </button>

    <div id="chat-window" class="card shadow-lg d-none" style="width: 360px; max-width: 92vw;">
        <div class="card-header bg-success d-flex justify-content-between align-items-center py-2">
            <span>✦ Asisten AI SPK SAW</span>
            <button id="btn-close-chat" class="btn-close btn-close-white btn-sm"></button>
        </div>
        <div id="chat-messages" class="card-body" style="height: 310px; overflow-y: auto; font-size: 0.9rem; background-color: var(--cream-bg);">
            <div class="p-2 mb-2 bg-white rounded border" style="border-color: var(--border-sand) !important;">
                Halo! 👋 Saya <b>Asisten AI SMARTPICK</b>. Tanyakan kriteria, minta rekomendasi dengan bahasa sehari-hari, atau tanyakan alasan peringkat HP tertentu!
            </div>
        </div>
        <div class="card-footer bg-white p-2">
            <div class="d-flex flex-wrap gap-1 mb-2">
                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 quick-ask" data-q="HP kamera terbaik">📷 Kamera</button>
                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 quick-ask" data-q="HP murah di bawah 5 juta">💰 &lt; 5 Juta</button>
                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 quick-ask" data-q="Kenapa POCO X7 Pro peringkat 1?">🧠 Kenapa Juara 1?</button>
                <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 quick-ask" data-q="Jelaskan kriteria penilaian">📋 Kriteria</button>
            </div>
            <form id="chat-form" class="input-group input-group-sm">
                <input type="text" id="chat-input" class="form-control" placeholder="Ketik pertanyaan Anda..." required>
                <button type="submit" class="btn btn-primary">Kirim</button>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const btnToggle = document.getElementById('btn-toggle-chat');
const btnClose  = document.getElementById('btn-close-chat');
const chatWin   = document.getElementById('chat-window');
const chatForm  = document.getElementById('chat-form');
const chatInput = document.getElementById('chat-input');
const chatBox   = document.getElementById('chat-messages');

btnToggle.addEventListener('click', () => {
    chatWin.classList.remove('d-none');
    btnToggle.classList.add('d-none');
    chatInput.focus();
});

btnClose.addEventListener('click', () => {
    chatWin.classList.add('d-none');
    btnToggle.classList.remove('d-none');
});

function kirimPesan(teks) {
    if (!teks.trim()) return;

    const userBubble = document.createElement('div');
    userBubble.className = 'p-2 mb-2 text-white rounded ms-auto';
    userBubble.style.backgroundColor = 'var(--burgundy)';
    userBubble.style.maxWidth = '85%';
    userBubble.textContent = teks;
    chatBox.appendChild(userBubble);
    chatBox.scrollTop = chatBox.scrollHeight;

    const formData = new FormData();
    formData.append('pesan', teks);

    fetch('../functions/chatbot_ai.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        const botBubble = document.createElement('div');
        botBubble.className = 'p-2 mb-2 bg-white rounded border';
        botBubble.style.borderColor = 'var(--border-sand)';
        botBubble.style.maxWidth = '92%';
        botBubble.innerHTML = data.reply;
        chatBox.appendChild(botBubble);
        chatBox.scrollTop = chatBox.scrollHeight;
    })
    .catch(() => {
        const errBubble = document.createElement('div');
        errBubble.className = 'p-2 mb-2 bg-danger text-white rounded';
        errBubble.textContent = 'Gagal terhubung ke Asisten AI.';
        chatBox.appendChild(errBubble);
    });
}

chatForm.addEventListener('submit', (e) => {
    e.preventDefault();
    const teks = chatInput.value;
    chatInput.value = '';
    kirimPesan(teks);
});

document.querySelectorAll('.quick-ask').forEach(btn => {
    btn.addEventListener('click', () => {
        kirimPesan(btn.getAttribute('data-q'));
    });
});
</script>
</body>
</html>