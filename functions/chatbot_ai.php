<?php
require_once '../config/koneksi.php';
require_once 'saw_engine.php';

header('Content-Type: application/x-www-form-urlencoded; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['reply' => 'Metode tidak valid.']);
    exit;
}

$pesanAsli = trim($_POST['pesan'] ?? '');
$pesan     = strtolower($pesanAsli);

if ($pesan === '') {
    echo json_encode(['reply' => 'Halo! Silakan tanya kriteria, minta rekomendasi dengan bahasa sehari-hari, atau tanya alasan peringkat smartphone tertentu.']);
    exit;
}

// Ambil seluruh profil bobot dari database
$profilMap = [];
$qP = $conn->query("SELECT * FROM profil_bobot");
while ($p = $qP->fetch_assoc()) {
    $idP = (int)$p['id_profil'];
    $bobot = [];
    $qD = $conn->query("SELECT id_kriteria, bobot FROM detail_profil_bobot WHERE id_profil = $idP");
    while ($d = $qD->fetch_assoc()) {
        $bobot[(int)$d['id_kriteria']] = (float)$d['bobot'];
    }
    $profilMap[strtolower($p['nama_profil'])] = [
        'nama'  => $p['nama_profil'],
        'bobot' => $bobot
    ];
}

// 1. AI Chatbot Assistant: Sapaan & Panduan Penggunaan
if (preg_match('/\b(halo|hai|hi|pagi|siang|sore|malam|assalamualaikum|help|bantuan|menu)\b/', $pesan)) {
    $reply = "Halo! Saya <b>Asisten AI SMARTPICK</b> 🤖.<br>"
           . "Saya mendukung pencarian bahasa alami & analisis hasil SAW. Coba tanya saya:<br>"
           . "• <i>\"Jelaskan kriteria penilaian\"</i><br>"
           . "• <i>\"Rekomendasi HP kamera terbaik di bawah 6 juta\"</i><br>"
           . "• <i>\"Kenapa POCO X7 Pro peringkat 1?\"</i><br>"
           . "• <i>\"Spesifikasi Xiaomi 14T\"</i>";
    echo json_encode(['reply' => $reply]);
    exit;
}

// 2. AI Chatbot Assistant: Penjelasan Kriteria & Rumus SAW
if (preg_match('/(kriteria|atribut|cost|benefit|rumus|cara kerja|saw)/', $pesan)) {
    $qK = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria ASC");
    $reply = "📋 <b>Kriteria Penilaian SMARTPICK (Metode SAW):</b><br>";
    while ($k = $qK->fetch_assoc()) {
        $sifat = ($k['jenis'] === 'Cost') ? "Cost (makin murah makin bagus)" : "Benefit (makin tinggi makin bagus)";
        $reply .= "• <b>{$k['kode']} ({$k['nama_kriteria']}):</b> {$sifat}, satuan {$k['satuan']}.<br>";
    }
    $reply .= "<br><i>Catatan: Hasil ranking 100% dihitung menggunakan normalisasi matriks SAW dan perkalian bobot preferensi.</i>";
    echo json_encode(['reply' => $reply]);
    exit;
}

$sawDefault = hitungSAW($conn, $profilMap['umum']['bobot'] ?? []);

// 3. AI Explanation: Menjelaskan Faktor Kemenangan / Peringkat Suatu HP
if (preg_match('/(kenapa|mengapa|alasan|faktor|jelaskan|unggul|menang|peringkat|juara)/', $pesan)) {
    $targetHp = $sawDefault['hasil'][0]; // Default juara 1
    foreach ($sawDefault['hasil'] as $h) {
        $namaHp = strtolower($h['nama_smartphone']);
        foreach (explode(' ', $namaHp) as $kata) {
            if (strlen($kata) >= 3 && !in_array($kata, ['samsung', 'galaxy', 'xiaomi', 'redmi', 'note', 'pro', 'plus', 'oppo', 'vivo', 'infinix', 'realme', 'poco', 'tecno', 'camon', '5g']) && strpos($pesan, $kata) !== false) {
                $targetHp = $h;
                break 2;
            }
        }
    }

    // Urutkan kontribusi skor terbobot terbesar
    $kontribusi = [];
    foreach ($sawDefault['kriteria'] as $idK => $k) {
        $kontribusi[] = [
            'nama'  => $k['nama_kriteria'],
            'kode'  => $k['kode'],
            'nilai' => $targetHp['detail_bobot'][$idK],
            'bobot' => $k['bobot_aktif']
        ];
    }
    usort($kontribusi, fn($a, $b) => $b['nilai'] <=> $a['nilai']);

    $topFaktor1 = $kontribusi[0];
    $topFaktor2 = $kontribusi[1];

    $reply = "🧠 <b>AI Explanation — Analisis Peringkat #{$targetHp['ranking']} ({$targetHp['nama_smartphone']}):</b><br>"
           . "Smartphone ini memperoleh total skor SAW sebesar <b>" . number_format($targetHp['total_skor'], 6) . "</b> (Profil Umum).<br><br>"
           . "<b>Faktor Utama Penyumbang Skor Tertinggi:</b><br>"
           . "1. <b>{$topFaktor1['nama']} ({$topFaktor1['kode']}):</b> menyumbang skor terbobot <b>" . number_format($topFaktor1['nilai'], 4) . "</b> dari bobot maksimal " . number_format($topFaktor1['bobot'], 2) . ".<br>"
           . "2. <b>{$topFaktor2['nama']} ({$topFaktor2['kode']}):</b> menyumbang skor terbobot <b>" . number_format($topFaktor2['nilai'], 4) . "</b> dari bobot maksimal " . number_format($topFaktor2['bobot'], 2) . ".<br><br>"
           . "Kombinasi keunggulan pada kedua kriteria tersebut membuat skor kumulatifnya melampaui alternatif lain.";
    echo json_encode(['reply' => $reply]);
    exit;
}

// 4. Cek Permintaan Detail Spesifikasi HP Tertentu
foreach ($sawDefault['hasil'] as $h) {
    $namaHp = strtolower($h['nama_smartphone']);
    $parts = explode(' ', $namaHp);
    $cocok = (strpos($pesan, $namaHp) !== false);
    if (!$cocok) {
        foreach ($parts as $kata) {
            if (strlen($kata) >= 3 && !in_array($kata, ['samsung', 'galaxy', 'xiaomi', 'redmi', 'note', 'pro', 'plus', 'oppo', 'vivo', 'infinix', 'realme', 'poco', 'tecno', 'camon', '5g']) && strpos($pesan, $kata) !== false) {
                $cocok = true;
                break;
            }
        }
    }

    if ($cocok) {
        $idA = $h['id_alternatif'];
        $x   = $sawDefault['matriks_x'][$idA];
        $reply = "📱 <b>Detail Spesifikasi {$h['nama_smartphone']} ({$h['kode']}):</b><br>"
               . "• <b>Harga:</b> Rp " . number_format($x[1], 0, ',', '.') . "<br>"
               . "• <b>RAM:</b> {$x[2]} GB<br>"
               . "• <b>Kamera:</b> {$x[3]} MP<br>"
               . "• <b>Baterai:</b> {$x[4]} mAh<br>"
               . "• <b>Penyimpanan:</b> {$x[5]} GB<br>"
               . "📊 <i>Skor SAW (Profil Umum): <b>" . number_format($h['total_skor'], 6) . "</b> (Peringkat #{$h['ranking']})</i>";
        echo json_encode(['reply' => $reply]);
        exit;
    }
}

// 5. AI Natural Language Query & Recommendation Assistant
$profilDipilih = 'umum';
$alasan = "kebutuhan seimbang secara umum";
$bobotKhusus = null;

if (preg_match('/\b(penyimpanan|memori|memory|storage|rom|kapasitas besar|gb)\b/', $pesan)) {
    $alasan = "prioritas utama pada kapasitas <b>Penyimpanan (Storage)</b>";
    $bobotKhusus = [1 => 0.15, 2 => 0.20, 3 => 0.10, 4 => 0.15, 5 => 0.40];
} elseif (preg_match('/\b(kamera|foto|fotografi|video|konten|selfie|mp|megapixel)\b/', $pesan)) {
    $profilDipilih = 'fotografi';
    $alasan = "prioritas utama pada kualitas <b>Kamera</b>";
} elseif (preg_match('/\b(murah|hemat|terjangkau|bujet|budget|ekonomis|pelajar|mahasiswa)\b/', $pesan)) {
    $profilDipilih = 'hemat';
    $alasan = "prioritas utama pada <b>Harga paling hemat</b>";
} elseif (preg_match('/\b(game|gaming|multitasking|berat|ram|kencang|performa|cepat|lag)\b/', $pesan)) {
    $profilDipilih = 'multitasking';
    $alasan = "prioritas utama pada <b>RAM & Performa Multitasking</b>";
} elseif (preg_match('/\b(baterai|awet|tahan lama|seharian|mah)\b/', $pesan)) {
    $profilDipilih = 'baterai';
    $alasan = "prioritas utama pada daya tahan <b>Baterai</b>";
}

$batasHarga = 0;
if (preg_match('/(\d+(?:[\.,]\d+)?)\s*(juta|jt)\b/', $pesan, $m)) {
    $angka = (float)str_replace(',', '.', $m[1]);
    $batasHarga = $angka * 1000000;
}

$dataProfil = $profilMap[$profilDipilih] ?? $profilMap['umum'];
$namaProfilTampil = ($bobotKhusus !== null) ? 'Prioritas Penyimpanan' : $dataProfil['nama'];
$bobotDipakai     = ($bobotKhusus !== null) ? $bobotKhusus : $dataProfil['bobot'];
$sawHasil         = hitungSAW($conn, $bobotDipakai);
$kandidat   = $sawHasil['hasil'];

if ($batasHarga > 0) {
    $kandidat = array_values(array_filter($kandidat, function ($item) use ($sawHasil, $batasHarga) {
        $harga = $sawHasil['matriks_x'][$item['id_alternatif']][1] ?? 0;
        return $harga <= $batasHarga;
    }));
}

if (empty($kandidat)) {
    $reply = "Maaf, tidak ada smartphone di database kami yang harganya di bawah <b>Rp " . number_format($batasHarga, 0, ',', '.') . "</b>. Harga terendah saat ini adalah Rp 4.499.000.";
    echo json_encode(['reply' => $reply]);
    exit;
}

$top3 = array_slice($kandidat, 0, 3);
$infoBujet = ($batasHarga > 0) ? " dengan harga maks. <b>Rp " . number_format($batasHarga, 0, ',', '.') . "</b>" : "";

$reply = "Berdasarkan {$alasan}{$infoBujet} (Profil <b>{$namaProfilTampil}</b>), berikut <b>3 rekomendasi terbaik</b> menurut perhitungan SAW:<br><br>";

foreach ($top3 as $idx => $hp) {
    $no  = $idx + 1;
    $idA = $hp['id_alternatif'];
    $x   = $sawHasil['matriks_x'][$idA];
    $reply .= "<b>{$no}. {$hp['nama_smartphone']}</b> (Skor: <b>" . number_format($hp['total_skor'], 4) . "</b>)<br>"
            . "<small>Harga Rp " . number_format($x[1], 0, ',', '.') . " | RAM {$x[2]}GB | Kamera {$x[3]}MP | Baterai {$x[4]}mAh</small><br>";
}

echo json_encode(['reply' => $reply]);
?>