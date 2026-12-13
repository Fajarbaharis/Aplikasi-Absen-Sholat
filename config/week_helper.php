<?php
// config/week_helper.php
// Helper untuk perhitungan minggu (Senin - Jumat)

// Hitung range minggu (Senin - Jumat)
function getWeekRange($date = null) {
    $timestamp = $date ? strtotime($date) : time();
    
    // Get day of week (1 = Senin, 7 = Minggu)
    $dayOfWeek = date('N', $timestamp);
    
    // Hitung Senin (awal minggu)
    $senin = strtotime('-' . ($dayOfWeek - 1) . ' days', $timestamp);
    
    // Hitung Jumat (akhir minggu sekolah)
    $jumat = strtotime('+4 days', $senin);
    
    return [
        'start' => date('Y-m-d', $senin),
        'end' => date('Y-m-d', $jumat),
        'label' => date('d M', $senin) . ' - ' . date('d M Y', $jumat),
        'year' => date('Y', $senin),
        'week_number' => date('W', $senin)
    ];
}

// Get minggu sebelumnya
function getPreviousWeek($date = null) {
    $timestamp = $date ? strtotime($date) : time();
    $prevWeek = strtotime('-7 days', $timestamp);
    return getWeekRange(date('Y-m-d', $prevWeek));
}

// Get minggu berikutnya
function getNextWeek($date = null) {
    $timestamp = $date ? strtotime($date) : time();
    $nextWeek = strtotime('+7 days', $timestamp);
    return getWeekRange(date('Y-m-d', $nextWeek));
}

// Get list minggu dalam bulan/tahun
function getWeeksInMonth($month = null, $year = null) {
    if (!$month) $month = date('n');
    if (!$year) $year = date('Y');
    
    $weeks = [];
    $firstDay = strtotime("$year-$month-01");
    $lastDay = strtotime("last day of $month $year");
    
    $current = $firstDay;
    while ($current <= $lastDay) {
        $range = getWeekRange(date('Y-m-d', $current));
        if (date('n', strtotime($range['start'])) == $month) {
            $weeks[] = $range;
        }
        $current = strtotime('+7 days', $current);
    }
    return $weeks;
}

// Hitung total hari sekolah dalam range (Senin-Jumat, exclude weekend)
function countSchoolDays($start, $end) {
    $days = 0;
    $current = strtotime($start);
    $endTimestamp = strtotime($end);
    
    while ($current <= $endTimestamp) {
        $dayOfWeek = date('N', $current);
        if ($dayOfWeek >= 1 && $dayOfWeek <= 5) { // Senin-Jumat
            $days++;
        }
        $current = strtotime('+1 day', $current);
    }
    return $days;
}
?>