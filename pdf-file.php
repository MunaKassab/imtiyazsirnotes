<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/pdf-storage.php';
require_once __DIR__ . '/vendor/autoload.php';

use setasign\Fpdi\Fpdi;

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
$mode = $_GET['mode'] ?? 'preview';
$isAdmin = !empty($_SESSION['admin_id']);

if (!$id || !in_array($mode, ['preview', 'download'], true)) {
    http_response_code(400);
    exit('Invalid request.');
}

$stmt = $pdo->prepare(
    "SELECT title, pdf_file, status FROM posts WHERE id = ? LIMIT 1"
);
$stmt->execute([$id]);
$post = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$post || (!$isAdmin && $post['status'] !== 'published')) {
    http_response_code(404);
    exit('PDF not found.');
}

$file = basename((string)$post['pdf_file']);
$base = realpath(PDF_STORAGE_DIR);
$path = realpath(PDF_STORAGE_DIR . DIRECTORY_SEPARATOR . $file);

if (!$file || !$base || !$path || dirname($path) !== $base ||
    !is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit('PDF file unavailable.');
}

try {
    $pdf = new Fpdi();
    $pageCount = $pdf->setSourceFile($path);

    for ($pageNo = 1; $pageNo <= $pageCount; $pageNo++) {
        $template = $pdf->importPage($pageNo);
        $size = $pdf->getTemplateSize($template);

        $pdf->AddPage($size['orientation'], [
            $size['width'],
            $size['height']
        ]);

        $pdf->useTemplate($template);

        // Watermark on every page
        $pdf->SetFont('Arial', 'B', 22);
        $pdf->SetTextColor(205, 205, 205);
        $pdf->SetXY(0, $size['height'] / 2 - 8);
        $pdf->Cell($size['width'], 16, 'IMTIYAZ SIR NOTES', 0, 0, 'C');

        $pdf->SetFont('Arial', '', 10);
        $pdf->SetXY(0, $size['height'] / 2 + 8);
        $pdf->Cell($size['width'], 8, 'Educational Notes', 0, 0, 'C');
    }

    $output = $pdf->Output('S');

    $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '_', (string)$post['title']);
    if (!$safeName) {
        $safeName = 'notes';
    }

    header('Content-Type: application/pdf');
    header('Content-Length: ' . strlen($output));
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, no-cache, must-revalidate');
    header('Pragma: no-cache');

    $disposition = $mode === 'download' ? 'attachment' : 'inline';
    header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '.pdf"');

    echo $output;
    exit;

} catch (Throwable $e) {
    error_log('PDF processing error: ' . $e->getMessage());
    http_response_code(500);
    exit('Unable to process this PDF. Please try again later.');
}
