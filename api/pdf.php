<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once dirname(__DIR__) . '/includes/functions.php';

use setasign\Fpdi\Fpdi;

clean_tmp();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['error' => 'POST required'], 405);
}

$action = (string) ($_POST['action'] ?? '');

function collect_uploads(string $field): array
{
    if (empty($_FILES[$field])) {
        return [];
    }
    $bag = $_FILES[$field];
    $out = [];
    if (is_array($bag['name'])) {
        $count = count($bag['name']);
        for ($i = 0; $i < $count; $i++) {
            if (($bag['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $out[] = [
                'name' => $bag['name'][$i],
                'tmp_name' => $bag['tmp_name'][$i],
                'error' => $bag['error'][$i],
                'size' => $bag['size'][$i],
            ];
        }
    } else {
        $out[] = $bag;
    }
    return $out;
}

function send_pdf(string $path, string $filename, string $slug): void
{
    bump_stat($slug, 'uses');
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . filesize($path));
    header('X-New-Size: ' . filesize($path));
    header('Access-Control-Expose-Headers: Content-Disposition, X-New-Size');
    readfile($path);
    @unlink($path);
    exit;
}

if ($action === 'jpg-to-pdf') {
    $files = collect_uploads('files');
    if (!$files) {
        json_response(['error' => 'Upload one or more JPG or PNG images.'], 400);
    }
    $pdf = new FPDF();
    $saved = [];
    foreach ($files as $file) {
        if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            json_response(['error' => 'One of the images failed to upload.'], 400);
        }
        if ($file['size'] > MAX_UPLOAD_BYTES) {
            json_response(['error' => 'Each image must be under 20 MB.'], 400);
        }
        $mime = detect_image_mime($file['tmp_name']);
        if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
            json_response(['error' => 'Only JPG and PNG can be placed in the PDF.'], 400);
        }
        $ext = $mime === 'image/png' ? 'png' : 'jpg';
        $dest = unique_tmp($ext);
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            json_response(['error' => 'Could not store an uploaded image.'], 500);
        }
        $saved[] = $dest;
        $info = getimagesize($dest);
        $wPx = (int) $info[0];
        $hPx = (int) $info[1];
        $orientation = $wPx >= $hPx ? 'L' : 'P';
        $pageW = $orientation === 'P' ? 210 : 297;
        $pageH = $orientation === 'P' ? 297 : 210;
        $margin = 8;
        $maxW = $pageW - 2 * $margin;
        $maxH = $pageH - 2 * $margin;
        $ratio = $wPx / max(1, $hPx);
        $w = $maxW;
        $h = $w / $ratio;
        if ($h > $maxH) {
            $h = $maxH;
            $w = $h * $ratio;
        }
        $x = ($pageW - $w) / 2;
        $y = ($pageH - $h) / 2;
        $pdf->AddPage($orientation, [$pageW, $pageH]);
        $pdf->Image(str_replace('\\', '/', $dest), $x, $y, $w, $h);
    }
    $out = unique_tmp('pdf');
    $pdf->Output('F', $out);
    foreach ($saved as $path) {
        @unlink($path);
    }
    send_pdf($out, 'images.pdf', 'jpg-to-pdf');
}

if ($action === 'merge') {
    $files = collect_uploads('files');
    if (count($files) < 2) {
        json_response(['error' => 'Upload at least two PDF files to merge.'], 400);
    }
    $pdf = new Fpdi();
    $saved = [];
    try {
        foreach ($files as $file) {
            if ($file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
                json_response(['error' => 'One of the PDFs failed to upload.'], 400);
            }
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            if ($mime !== 'application/pdf' && $mime !== 'application/octet-stream') {
                json_response(['error' => 'All files must be PDFs.'], 400);
            }
            $dest = unique_tmp('pdf');
            if (!move_uploaded_file($file['tmp_name'], $dest)) {
                json_response(['error' => 'Could not store an uploaded PDF.'], 500);
            }
            $saved[] = $dest;
            $pageCount = $pdf->setSourceFile($dest);
            for ($i = 1; $i <= $pageCount; $i++) {
                $tpl = $pdf->importPage($i);
                $size = $pdf->getTemplateSize($tpl);
                $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
                $pdf->useTemplate($tpl);
            }
        }
    } catch (Throwable $e) {
        foreach ($saved as $path) {
            @unlink($path);
        }
        json_response(['error' => 'Could not merge. Unlock password-protected PDFs and try two files at a time.'], 400);
    }
    $out = unique_tmp('pdf');
    $pdf->Output('F', $out);
    foreach ($saved as $path) {
        @unlink($path);
    }
    send_pdf($out, 'merged.pdf', 'merge-pdf');
}

json_response(['error' => 'Unknown PDF action.'], 400);
