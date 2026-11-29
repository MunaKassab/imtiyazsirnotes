<?php
require_once __DIR__ . '/backend/auth.php';
require_once __DIR__ . '/backend/functions.php';
require_once __DIR__ . '/backend/pdf-storage.php';
require_once __DIR__ . '/vendor/setasign/fpdf/fpdf.php';
require_once __DIR__ . '/vendor/setasign/fpdi/src/autoload.php';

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

        // Simple website-name watermark at the bottom of every PDF page
        if (get_setting('pdf_watermark_enabled', '1') === '1') {
            $siteName = trim((string)get_setting('pdf_watermark_text', 'Imtiyaz Sir Notes'));
            if ($siteName === '') {
                $siteName = 'Imtiyaz Sir Notes';
            }

            $fontSize = (int)get_setting('pdf_watermark_font_size', '12');
            $fontSize = max(8, min(18, $fontSize));

            $textColor = (string)get_setting('pdf_watermark_text_color', '#0756c9');
            if (!preg_match('/^#[0-9a-fA-F]{6}$/', $textColor)) {
                $textColor = '#0756c9';
            }

            $bottomMargin = (float)get_setting('pdf_watermark_bottom_margin', '5');
            $bottomMargin = max(3, min(25, $bottomMargin));

            $rgb = sscanf(substr($textColor, 1), '%02x%02x%02x');
            $pdf->SetFont('Arial', 'B', $fontSize);
            $pdf->SetTextColor($rgb[0], $rgb[1], $rgb[2]);

            $textHeight = max(7, $fontSize * 0.45);
            $pdf->SetXY(0, 0);
            $textWidth = $pdf->GetStringWidth($siteName);
            $textX = max(0, ($size['width'] - $textWidth) / 2);
            $pdf->Text($textX, $size['height'] - $bottomMargin, $siteName);
        }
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
