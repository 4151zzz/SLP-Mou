<?php
declare(strict_types=1);

require __DIR__ . '/config/db.php';
require_login();

$reqFile = strtolower((string)($_GET['file'] ?? ($_GET['type'] ?? ($_GET['pk'] ?? ''))));

$pk12File = __DIR__ . '/แบบคำร้องขออนุญาตมาโรงเรียนสาย  ปค 12.pdf';
$mainFile = __DIR__ . '/1.1.1.แบบบันทึก ปค สมภพ นำเสนอ   แก้ไข 22 7 69 (1).pdf';

if ($reqFile === 'pk12' || str_contains($reqFile, 'ปค 12') || str_contains($reqFile, 'pk12')) {
    $targetFile = $pk12File;
    $filename = 'pk12_template.pdf';
} else {
    $targetFile = file_exists($mainFile) ? $mainFile : (glob(__DIR__ . '/*.pdf')[0] ?? null);
    $filename = 'slp_template.pdf';
}

if (!$targetFile || !file_exists($targetFile)) {
    http_response_code(404);
    exit('ไม่พบไฟล์ PDF ต้นฉบับในโฟลเดอร์');
}

header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($targetFile));
header('Content-Disposition: inline; filename="' . $filename . '"');
header('Cache-Control: public, max-age=3600');
readfile($targetFile);
exit;
