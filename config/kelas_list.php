<?php
// File: config/kelas_list.php

$daftar_kelas = [
    'X' => [
        'TL' => ['TL'],
        'KL' => ['KL'],
        'TPM' => ['TPM 1', 'TPM 2', 'TPM 3'],
        'MPLB' => ['MPLB 1', 'MPLB 2', 'MPLB 3'],
        'RPL' => ['RPL 1', 'RPL 2'],
        'TKJ' => ['TKJ 1', 'TKJ 2'],
        'DKV' => ['DKV 1', 'DKV 2'],
        'TO' => ['TO 1', 'TO 2', 'TO 3'],
        'AKL' => ['AKL 1', 'AKL 2', 'AKL 3'],
        'PS' => ['PS 1', 'PS 2', 'PS 3', 'PS 4'],
    ],
    'XI' => [
        'TL' => ['TL'],
        'KL' => ['KL'],
        'TPM' => ['TPM 1', 'TPM 2', 'TPM 3'],
        'MPLB' => ['MPLB 1', 'MPLB 2', 'MPLB 3'],
        'RPL' => ['RPL 1', 'RPL 2'],
        'TKJ' => ['TKJ 1', 'TKJ 2'],
        'DKV' => ['DKV 1', 'DKV 2'],
        'TO' => ['TO 1', 'TO 2', 'TO 3'],
        'AKL' => ['AKL 1', 'AKL 2', 'AKL 3'],
        'PS' => ['PS 1', 'PS 2', 'PS 3', 'PS 4'],
    ],
    'XII' => [
        'TL' => ['TL'],
        'KL' => ['KL'],
        'TPM' => ['TPM 1', 'TPM 2', 'TPM 3'],
        'MPLB' => ['MPLB 1', 'MPLB 2', 'MPLB 3'],
        'RPL' => ['RPL 1', 'RPL 2'],
        'TKJ' => ['TKJ 1', 'TKJ 2'],
        'DKV' => ['DKV 1', 'DKV 2'],
        'TO' => ['TO 1', 'TO 2', 'TO 3'],
        'AKL' => ['AKL 1', 'AKL 2', 'AKL 3'],
        'PS' => ['PS 1', 'PS 2', 'PS 3', 'PS 4'],
    ],
];

// Fungsi untuk mendapatkan semua nama kelas dalam array flat
function getAllKelas($daftar_kelas) {
    $all = [];
    foreach ($daftar_kelas as $grade => $jurusans) {
        foreach ($jurusans as $jurusan => $kelas_list) {
            foreach ($kelas_list as $kelas) {
                $all[] = $grade . ' ' . $kelas;
            }
        }
    }
    return $all;
}
?>