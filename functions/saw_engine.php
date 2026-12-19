<?php
function hitungSAW($conn, $customBobot = []) {
    // 1. Ambil daftar kriteria beserta bobot aktif (dari profil/custom atau default)
    $kriteria = [];
    $qKrit = $conn->query("SELECT * FROM kriteria ORDER BY id_kriteria ASC");
    while ($row = $qKrit->fetch_assoc()) {
        $idK = (int)$row['id_kriteria'];
        $row['bobot_aktif'] = isset($customBobot[$idK]) ? (float)$customBobot[$idK] : (float)$row['bobot_default'];
        $kriteria[$idK] = $row;
    }

    // 2. Ambil daftar alternatif
    $alternatif = [];
    $qAlt = $conn->query("SELECT * FROM alternatif ORDER BY id_alternatif ASC");
    while ($row = $qAlt->fetch_assoc()) {
        $alternatif[(int)$row['id_alternatif']] = $row;
    }

    // 3. Susun Matriks Keputusan (X)
    $matriksX = [];
    $qNilai = $conn->query("SELECT * FROM penilaian");
    while ($row = $qNilai->fetch_assoc()) {
        $matriksX[(int)$row['id_alternatif']][(int)$row['id_kriteria']] = (float)$row['nilai'];
    }

    // 4. Tentukan Nilai Maksimum dan Minimum setiap kriteria
    $minMax = [];
    foreach ($kriteria as $idK => $k) {
        $kolom = [];
        foreach ($alternatif as $idA => $a) {
            $kolom[] = $matriksX[$idA][$idK] ?? 0;
        }
        $minMax[$idK] = [
            'max' => !empty($kolom) ? max($kolom) : 0,
            'min' => !empty($kolom) ? min($kolom) : 0,
        ];
    }

    // 5. Normalisasi Matriks Keputusan (R)
    $matriksR = [];
    foreach ($alternatif as $idA => $a) {
        foreach ($kriteria as $idK => $k) {
            $x = $matriksX[$idA][$idK] ?? 0;
            if ($k['jenis'] === 'Cost') {
                $matriksR[$idA][$idK] = ($x > 0) ? ($minMax[$idK]['min'] / $x) : 0;
            } else {
                $matriksR[$idA][$idK] = ($minMax[$idK]['max'] > 0) ? ($x / $minMax[$idK]['max']) : 0;
            }
        }
    }

    // 6. Hitung Nilai Preferensi Terbobot (V) dan Total Skor
    $hasil = [];
    foreach ($alternatif as $idA => $a) {
        $detailTerbobot = [];
        $total = 0;
        foreach ($kriteria as $idK => $k) {
            $nilaiV = $matriksR[$idA][$idK] * $k['bobot_aktif'];
            $detailTerbobot[$idK] = $nilaiV;
            $total += $nilaiV;
        }
        $hasil[] = [
            'id_alternatif'   => $idA,
            'kode'            => $a['kode'],
            'merek'           => $a['merek'],
            'nama_smartphone' => $a['nama_smartphone'],
            'detail_bobot'    => $detailTerbobot,
            'total_skor'      => $total
        ];
    }

    // 7. Urutkan dari skor tertinggi ke terendah untuk menentukan Ranking
    usort($hasil, function ($a, $b) {
        return $b['total_skor'] <=> $a['total_skor'];
    });

    foreach ($hasil as $idx => &$item) {
        $item['ranking'] = $idx + 1;
    }

    return [
        'kriteria'   => $kriteria,
        'alternatif' => $alternatif,
        'matriks_x'  => $matriksX,
        'min_max'    => $minMax,
        'matriks_r'  => $matriksR,
        'hasil'      => $hasil
    ];
}
?>