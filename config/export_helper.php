<?php
// config/export_helper.php
// Helper untuk export Excel dan PDF

// Export ke Excel (CSV format - simple, no library needed)
function exportToExcel($filename, $headers, $data) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
    
    $output = fopen('php://output', 'w');
    
    // Add BOM for UTF-8 Excel compatibility
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    // Write headers
    fputcsv($output, $headers);
    
    // Write data
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit();
}

// Export to PDF (using Dompdf)
function exportToPDF($filename, $html) {
    // Check if Dompdf exists
    if (!file_exists('../vendor/autoload.php')) {
        // Fallback: download as HTML
        header('Content-Type: text/html; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '.html"');
        echo $html;
        exit();
    }
    
    require_once '../vendor/autoload.php';
    
    $dompdf = new Dompdf\Dompdf();
    $dompdf->loadHtml($html);
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->render();
    $dompdf->stream($filename . '.pdf', ['Attachment' => true]);
    exit();
}

// Generate HTML for PDF export
function generateRekapHTML($title, $headers, $rows, $periode, $kelas = '') {
    $html = '
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset="utf-8">
        <title>' . $title . '</title>
        <style>
            body { font-family: Arial, sans-serif; font-size: 12px; }
            h2 { text-align: center; margin-bottom: 5px; }
            .info { text-align: center; margin-bottom: 15px; color: #666; }
            table { width: 100%; border-collapse: collapse; }
            th, td { border: 1px solid #ddd; padding: 8px; text-align: center; }
            th { background-color: #28a745; color: white; }
            .badge { padding: 3px 8px; border-radius: 10px; font-size: 11px; }
            .badge-success { background: #28a745; color: white; }
            .badge-warning { background: #ffc107; color: #000; }
            .badge-info { background: #17a2b8; color: white; }
            .badge-danger { background: #dc3545; color: white; }
            .alpha { background: #ffe6e6; }
        </style>
    </head>
    <body>
        <h2>' . $title . '</h2>
        <p class="info">Periode: ' . $periode . ' | Kelas: ' . ($kelas ?: 'Semua') . '</p>
        <table>
            <thead>
                <tr>' . implode('', array_map(function($h) {
                    return '<th>' . $h . '</th>';
                }, $headers)) . '</tr>
            </thead>
            <tbody>' . implode('', $rows) . '</tbody>
        </table>
    </body>
    </html>';
    
    return $html;
}
?>