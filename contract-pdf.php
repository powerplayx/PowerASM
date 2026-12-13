<?php

declare(strict_types=1);

/**
 * Server-side A4 contract PDF, generated from the global field positions so
 * the browser opens a print-ready file instead of the print dialog.
 */

require __DIR__ . '/app/bootstrap.php';

use App\Models\Contract;

$user = require_login();
require_permission('reservations.create');

$id = (int) ($_GET['id'] ?? 0);
$contract = $id > 0 ? Contract::find($id) : null;
if ($contract === null) {
    not_found('That contract does not exist.');
}

$showBackground = (string) ($_GET['bg'] ?? '1') === '1';
$data = Contract::data($contract);
$layout = Contract::globalLayout();
$offsetX = (float) ($user['print_offset_x_mm'] ?? 0);
$offsetY = (float) ($user['print_offset_y_mm'] ?? 0);

/** UTF-8 to Windows-874 (the encoding of the bundled Angsana New font). */
function pdfThai(string $text): string
{
    $extra = [
        0x20AC => 0x80, 0x2026 => 0x85, 0x2018 => 0x91, 0x2019 => 0x92,
        0x201C => 0x93, 0x201D => 0x94, 0x2022 => 0x95, 0x2013 => 0x96,
        0x2014 => 0x97, 0x00A0 => 0xA0,
    ];

    $result = '';
    foreach (mb_str_split($text, 1, 'UTF-8') as $character) {
        $code = mb_ord($character, 'UTF-8');
        if ($code === false) {
            continue;
        }
        if ($code < 0x80) {
            $result .= chr($code);
        } elseif ($code >= 0x0E01 && $code <= 0x0E3A) {
            $result .= chr(0xA1 + $code - 0x0E01);
        } elseif ($code === 0x0E3F) {
            $result .= chr(0xDF);
        } elseif ($code >= 0x0E40 && $code <= 0x0E5B) {
            $result .= chr(0xE0 + $code - 0x0E40);
        } elseif (isset($extra[$code])) {
            $result .= chr($extra[$code]);
        }
    }

    return $result;
}

define('FPDF_FONTPATH', __DIR__ . '/lib/fpdf/font/');
require __DIR__ . '/lib/fpdf/fpdf.php';

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->SetMargins(0, 0, 0);
$pdf->SetAutoPageBreak(false);
$pdf->AddPage();
$pdf->AddFont('angsa', '');

if ($showBackground) {
    $background = (string) ($contract['background_path'] ?? '');
    if ($background === '' || !is_file(Contract::backgroundDirectory() . '/' . basename($background))) {
        $background = Contract::DEFAULT_BACKGROUND;
    }
    $file = Contract::backgroundDirectory() . '/' . basename($background);
    if (is_file($file)) {
        $pdf->Image($file, 0, 0, 210, 297);
    }
}

$pageWidth = 210.0;
$pageHeight = 297.0;

foreach ($layout as $key => $position) {
    $value = trim((string) ($data[$key] ?? ''));
    if ($value === '') {
        continue;
    }

    $text = pdfThai($value);
    if (trim($text) === '') {
        continue;
    }

    $sizePt = max(4.0, (float) $position['size'] * 0.32 / 0.352777778);
    $fontMm = $sizePt * 0.352777778;
    $lineHeight = $fontMm * 1.15;
    $widthMm = $pageWidth * (float) $position['w'] / 100;
    $centerY = $pageHeight * (float) $position['y'] / 100 + $offsetY;
    $leftX = $pageWidth * (float) $position['x'] / 100 + $offsetX;

    $pdf->SetFont('angsa', '', $sizePt);

    // Wrap like the on-screen sheet (word by word) so long values stay inside
    // the printed field width.
    $lines = [];
    $current = '';
    // $text is already Windows-874 bytes, so no /u flag here.
    foreach (preg_split('/\s+/', $text) ?: [] as $word) {
        $candidate = $current === '' ? $word : $current . ' ' . $word;
        if ($current === '' || $pdf->GetStringWidth($candidate) <= $widthMm) {
            $current = $candidate;
        } else {
            $lines[] = $current;
            $current = $word;
        }
    }
    if ($current !== '') {
        $lines[] = $current;
    }

    $blockTop = $centerY - (count($lines) * $lineHeight) / 2;
    foreach ($lines as $index => $line) {
        $baseline = $blockTop + $lineHeight * $index + $fontMm * 0.85;
        $lineWidth = $pdf->GetStringWidth($line);
        $x = $leftX;
        if ($position['align'] === 'center') {
            $x = $leftX + ($widthMm - $lineWidth) / 2;
        } elseif ($position['align'] === 'right') {
            $x = $leftX + $widthMm - $lineWidth;
        }
        $pdf->Text($x, $baseline, $line);
    }
}

$filename = 'contract-' . preg_replace('/[^A-Za-z0-9._-]+/', '-', (string) $contract['contract_no']) . '.pdf';
$pdf->Output('I', $filename);
