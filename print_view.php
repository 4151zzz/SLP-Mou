<?php
declare(strict_types=1);

require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/pk_config.php';
require __DIR__ . '/includes/pdf_coords.php';
$user = require_login();

$me = get_user($pdo, (int)$user['id']);
$type = $_GET['type'] ?? 'mou';
$id = (int)($_GET['id'] ?? 0);

// Support direct PDF template browsing mode (all 15 pages or selected page) if id=0
$directMode = ($id === 0);

if (!$directMode && $type === 'mou') {
    $st = $pdo->prepare('SELECT * FROM mou_records WHERE id=?');
    $st->execute([$id]);
    $doc = $st->fetch();
    if (!$doc) { http_response_code(404); exit('ไม่พบเอกสาร MOU'); }
    $data = json_decode($doc['form_data'] ?? '{}', true) ?: [];

    $teacher = get_user($pdo, (int)$doc['teacher_id']);
    $advisor2 = get_user($pdo, !empty($doc['advisor2_id']) ? (int)$doc['advisor2_id'] : (!empty($data['advisor2_id']) ? (int)$data['advisor2_id'] : null));
    $grade_head = get_user($pdo, !empty($doc['grade_head_id']) ? (int)$doc['grade_head_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='grade_head' LIMIT 1")->fetch() ?: null);
    $head_discipline = get_user($pdo, !empty($doc['head_discipline_id']) ? (int)$doc['head_discipline_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='head_discipline' LIMIT 1")->fetch() ?: null);
    $head_affairs = get_user($pdo, !empty($doc['head_affairs_id']) ? (int)$doc['head_affairs_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='head_affairs' LIMIT 1")->fetch() ?: null);
    $deputy_director = get_user($pdo, !empty($doc['deputy_director_id']) ? (int)$doc['deputy_director_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='deputy_director' LIMIT 1")->fetch() ?: null);
    $director = get_user($pdo, !empty($doc['director_id']) ? (int)$doc['director_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='director' LIMIT 1")->fetch() ?: null);

    $adv1Resolved = resolve_signer_info(
        $pdo,
        $teacher,
        $data['advisor1_name'] ?? ($data['recorder_name'] ?? ''),
        array_key_exists('advisor1_name', $data) || array_key_exists('recorder_name', $data),
        $data['advisor1_position'] ?? null,
        'ครูที่ปรึกษา'
    );
    $adv2Resolved = resolve_signer_info(
        $pdo,
        $advisor2,
        $data['advisor2_name'] ?? '',
        array_key_exists('advisor2_name', $data),
        $data['advisor2_position'] ?? null,
        'ครูที่ปรึกษา'
    );

    $signers = [
        'student' => ['sig' => $doc['student_sig'], 'name' => trim(($doc['student_title'] ?? '') . ' ' . $doc['student_name']), 'position' => 'นักเรียน'],
        'parent' => ['sig' => $doc['parent_sig'], 'name' => trim(($doc['parent_title'] ?? '') . ' ' . $doc['parent_name']), 'position' => 'ผู้ปกครอง'],
        'recorder' => $adv1Resolved,
        'advisor1' => $adv1Resolved,
        'advisor2' => $adv2Resolved,
        'grade_head' => ['sig' => $grade_head['signature_data'] ?? null, 'name' => $grade_head['fullname'] ?? '', 'position' => $grade_head['position'] ?? ''],
        'head_discipline' => ['sig' => $head_discipline['signature_data'] ?? null, 'name' => $head_discipline['fullname'] ?? '', 'position' => $head_discipline['position'] ?? ''],
        'head_affairs' => ['sig' => $head_affairs['signature_data'] ?? null, 'name' => $head_affairs['fullname'] ?? '', 'position' => $head_affairs['position'] ?? ''],
        'deputy_director' => ['sig' => $deputy_director['signature_data'] ?? null, 'name' => $deputy_director['fullname'] ?? '', 'position' => $deputy_director['position'] ?? ''],
        'director' => ['sig' => $director['signature_data'] ?? null, 'name' => $director['fullname'] ?? '', 'position' => $director['position'] ?? ''],
    ];

    $layout = build_pdf_layout('mou', $doc, $data, $signers);
    $title = 'MOU - ' . $doc['student_name'];

} elseif (!$directMode && $type === 'pk') {
    $st = $pdo->prepare('SELECT * FROM pk_records WHERE id=?');
    $st->execute([$id]);
    $doc = $st->fetch();
    if (!$doc) { http_response_code(404); exit('ไม่พบเอกสาร ปค.'); }
    $pkType = $doc['pk_type'];
    $def = PK_FORMS[$pkType] ?? PK_FORMS['pk1'];
    $data = json_decode($doc['form_data'] ?? '{}', true) ?: [];

    $recorder = get_user($pdo, (int)$doc['recorder_id']);
    $advisor2 = get_user($pdo, !empty($doc['advisor2_id']) ? (int)$doc['advisor2_id'] : (!empty($data['advisor2_id']) ? (int)$data['advisor2_id'] : null));
    $grade_head = get_user($pdo, !empty($doc['grade_head_id']) ? (int)$doc['grade_head_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='grade_head' LIMIT 1")->fetch() ?: null);
    $head_discipline = get_user($pdo, !empty($doc['head_discipline_id']) ? (int)$doc['head_discipline_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='head_discipline' LIMIT 1")->fetch() ?: null);
    $head_affairs = get_user($pdo, !empty($doc['head_affairs_id']) ? (int)$doc['head_affairs_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='head_affairs' LIMIT 1")->fetch() ?: null);
    $deputy_director = get_user($pdo, !empty($doc['deputy_director_id']) ? (int)$doc['deputy_director_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='deputy_director' LIMIT 1")->fetch() ?: null);
    $director = get_user($pdo, !empty($doc['director_id']) ? (int)$doc['director_id'] : null) ?: ($pdo->query("SELECT * FROM users WHERE role='director' LIMIT 1")->fetch() ?: null);

    $recResolved = resolve_signer_info(
        $pdo,
        $recorder,
        $data['recorder_name'] ?? ($data['advisor1_name'] ?? ''),
        array_key_exists('recorder_name', $data) || array_key_exists('advisor1_name', $data),
        $data['recorder_position'] ?? null,
        'ครูที่ปรึกษา'
    );
    $adv2Resolved = resolve_signer_info(
        $pdo,
        $advisor2,
        $data['advisor2_name'] ?? '',
        array_key_exists('advisor2_name', $data),
        $data['advisor2_position'] ?? null,
        'ครูที่ปรึกษา'
    );

    $signers = [
        'student' => ['sig' => $doc['student_sig'], 'name' => trim(($doc['student_title'] ?? '') . ' ' . $doc['student_name']), 'position' => 'นักเรียน'],
        'parent' => ['sig' => $doc['parent_sig'], 'name' => trim(($data['parent_title'] ?? '') . ' ' . ($data['parent_name'] ?? ($data['pickup_parent_name'] ?? ''))), 'position' => 'ผู้ปกครอง'],
        'recorder' => $recResolved,
        'advisor1' => $recResolved,
        'advisor2' => $adv2Resolved,
        'grade_head' => ['sig' => $grade_head['signature_data'] ?? null, 'name' => $grade_head['fullname'] ?? '', 'position' => $grade_head['position'] ?? ''],
        'head_discipline' => ['sig' => $head_discipline['signature_data'] ?? null, 'name' => $head_discipline['fullname'] ?? '', 'position' => $head_discipline['position'] ?? ''],
        'head_affairs' => ['sig' => $head_affairs['signature_data'] ?? null, 'name' => !empty($head_affairs['fullname']) ? $head_affairs['fullname'] : 'นายสมภพ วัดพาน', 'position' => $head_affairs['position'] ?? 'หัวหน้ากลุ่มบริหารกิจการนักเรียน'],
        'deputy_director' => ['sig' => $deputy_director['signature_data'] ?? null, 'name' => !empty($deputy_director['fullname']) ? $deputy_director['fullname'] : 'นายชิณ สละสุ่ม', 'position' => $deputy_director['position'] ?? 'รองผู้อำนวยการกลุ่มบริหารกิจการนักเรียน'],
        'director' => ['sig' => $director['signature_data'] ?? null, 'name' => !empty($director['fullname']) ? $director['fullname'] : 'นางนิกูล ทองหน้าศาล', 'position' => $director['position'] ?? 'ผู้อำนวยการโรงเรียนสระหลวงพิทยาคม'],
    ];

    $layout = build_pdf_layout('pk', $doc, $data, $signers);
    $title = $def['code'] . ' - ' . $doc['student_name'];

} else {
    // Direct PDF template viewer / signer mode (uses the actual PDF with pre-mapped clickable signature slots)
    $selPage = (int)($_GET['page'] ?? 1);
    $reqFile = strtolower((string)($_GET['file'] ?? ($_GET['type'] ?? ($_GET['pk'] ?? ''))));
    $isPk12Direct = ($reqFile === 'pk12' || ($_GET['page'] ?? '') === 'pk12' || $selPage === 16);

    $directTeacherSig = ($me && ($me['role'] ?? '') !== 'admin')
        ? ['sig' => $me['signature_data'] ?? null, 'name' => $me['fullname'] ?? '', 'position' => $me['position'] ?? '']
        : ['sig' => null, 'name' => '', 'position' => ''];

    $signers = [
        'recorder' => $directTeacherSig,
        'advisor1' => $directTeacherSig,
        'head_affairs' => ['sig' => null, 'name' => 'นายสมภพ วัดพาน', 'position' => 'หัวหน้ากลุ่มบริหารกิจการนักเรียน'],
        'deputy_director' => ['sig' => null, 'name' => 'นายชิณ สละสุ่ม', 'position' => 'รองผู้อำนวยการกลุ่มบริหารกิจการนักเรียน'],
        'director' => ['sig' => null, 'name' => 'นางนิกูล ทองหน้าศาล', 'position' => 'ผู้อำนวยการโรงเรียนสระหลวงพิทยาคม'],
    ];

    if ($isPk12Direct) {
        $layout = build_pdf_layout('pk', ['pk_type' => 'pk12', 'doc_number' => '', 'student_name' => '', 'class_room' => '', 'student_no' => '', 'student_code' => ''], ['doc_date' => date('Y-m-d')], $signers);
        $title = 'แบบ ปค.12 (ขออนุญาตมาโรงเรียนสาย) - PDF ต้นฉบับ';
    } elseif ($selPage === 0) {
        $layout = ['pages' => range(1, 15), 'texts' => [], 'signatures' => [], 'images' => []];
        $title = 'ไฟล์ PDF ต้นฉบับโรงเรียนสระหลวงพิทยาคม (15 หน้า)';
    } elseif ($selPage >= 1 && $selPage <= 4) {
        $layout = build_pdf_layout('mou', ['student_name' => '', 'parent_name' => '', 'class_room' => '', 'student_no' => ''], ['doc_date' => date('Y-m-d')], $signers);
        $title = 'บันทึกข้อตกลงความร่วมมือ (MOU) - PDF ต้นฉบับ';
    } else {
        $pkNum = $selPage - 4; // page 5 = pk1 ... page 15 = pk11
        $pkKey = 'pk' . max(1, min(12, $pkNum));
        $layout = build_pdf_layout('pk', ['pk_type' => $pkKey, 'doc_number' => '', 'student_name' => '', 'class_room' => '', 'student_no' => '', 'student_code' => ''], ['doc_date' => date('Y-m-d')], $signers);
        $title = (PK_FORMS[$pkKey]['title'] ?? 'แบบ ปค.') . ' - PDF ต้นฉบับ';
    }
    $data = [];
}

$isPk12Doc = (!$directMode && $type === 'pk' && (($doc['pk_type'] ?? '') === 'pk12'))
    || ($directMode && (!empty($isPk12Direct)));
$pdfSource = $isPk12Doc ? 'pdf_file.php?file=pk12' : 'pdf_file.php';

// If custom pdf_overlays were saved, use them
$savedOverlays = $data['pdf_overlays'] ?? null;
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> (PDF ต้นฉบับ)</title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<style>
  /* Load THSarabunNew webfont so browsers without local TH SarabunPSK render identical glyph metrics */
  @font-face {
    font-family: 'THSarabunNewWeb';
    src: url('https://cdn.jsdelivr.net/gh/lazywasabi/thai-web-fonts@7/fonts/THSarabunNew/THSarabunNew.woff2') format('woff2');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
  }
  @font-face {
    font-family: 'THSarabunNewWeb';
    src: url('https://cdn.jsdelivr.net/gh/lazywasabi/thai-web-fonts@7/fonts/THSarabunNew/THSarabunNew-Bold.woff2') format('woff2');
    font-weight: 700;
    font-style: normal;
    font-display: swap;
  }

  @page { size: A4 portrait; margin: 0; }
  * { box-sizing: border-box; }
  body {
    margin: 0;
    background: linear-gradient(180deg, #e0f2fe 0%, #bae6fd 100%);
    min-height: 100vh;
    font-family: 'Sarabun', sans-serif;
    color: #000;
  }
  .pdf-page-wrap {
    position: relative;
    width: 210mm;
    height: 297mm;
    margin: 22px auto;
    background: #fff;
    box-shadow: 0 12px 32px rgba(2, 132, 199, 0.22);
    border-radius: 4px;
    overflow: hidden;
    page-break-after: always;
    user-select: none;
  }
  .pdf-page-wrap:last-child {
    page-break-after: auto;
  }
  .pdf-canvas {
    position: absolute;
    top: 0; left: 0;
    width: 100%;
    height: 100%;
    display: block;
    pointer-events: none;
  }
  .overlay-layer {
    position: absolute;
    top: 0; left: 0;
    width: 100%;
    height: 100%;
    z-index: 10;
  }
  /* Text overlay calibrated to PDF's native TH SarabunPSK font & baseline */
  .pdf-text-item {
    position: absolute;
    font-family: 'TH SarabunPSK', 'THSarabunPSK', 'TH Sarabun New', 'THSarabunNew', 'THSarabunNewWeb', 'Sarabun', sans-serif;
    font-size: 16pt;
    font-weight: 400;
    color: #000000;
    line-height: 1.0;
    white-space: nowrap;
    overflow: visible;
    padding: 0 1px;
    border: 1px solid transparent;
    border-radius: 2px;
    /* Anchor y directly to PDF baseline (y_base%) so text sits flush on the dotted line */
    transform: translateY(-82%);
    transform-origin: left bottom;
    transition: border-color 0.15s, background-color 0.15s;
  }
  body.edit-mode .pdf-text-item {
    border: 1px dashed #0284c7;
    background: rgba(224, 242, 254, 0.82);
    cursor: move;
    z-index: 30;
  }
  body.edit-mode .pdf-text-item:focus {
    outline: 2px solid #0284c7;
    background: #fff;
    cursor: text;
  }
  /* Signature slot on PDF */
  .pdf-sig-slot {
    position: absolute;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    border: 1.5px dashed rgba(2, 132, 199, 0.55);
    background: rgba(224, 242, 254, 0.45);
    border-radius: 4px;
    cursor: pointer;
    transition: all 0.15s;
    z-index: 20;
  }
  .pdf-sig-slot:hover {
    border-color: #0284c7;
    background: rgba(186, 230, 253, 0.78);
    box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.25);
  }
  .pdf-sig-slot.signed {
    border-color: transparent;
    background: transparent;
  }
  body.edit-mode .pdf-sig-slot.signed {
    border: 1px dashed #0284c7;
    background: rgba(224, 242, 254, 0.45);
  }
  .pdf-sig-slot img {
    max-width: 96%;
    max-height: 100%;
    object-fit: contain;
    pointer-events: none;
    margin-bottom: -1px;
  }
  .sig-placeholder {
    font-family: 'Sarabun', sans-serif;
    font-size: 7.5pt;
    color: #0369a1;
    font-weight: 600;
    text-align: center;
    padding: 1px 3px;
    line-height: 1.05;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }
  /* Image box (PK8) */
  .pdf-img-box {
    position: absolute;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    border-radius: 6px;
  }
  .pdf-img-box img {
    width: 100%;
    height: 100%;
    object-fit: contain;
  }
  /* Interactive Checkboxes on PDF */
  .pdf-checkbox-item {
    cursor: pointer !important;
    user-select: none !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    min-width: 15px;
    min-height: 15px;
    font-weight: 700 !important;
    color: #0284c7 !important;
    border: 1px dashed rgba(2, 132, 199, 0.45) !important;
    background: rgba(224, 242, 254, 0.22) !important;
    border-radius: 4px;
    transition: all 0.15s ease-in-out;
  }
  .pdf-checkbox-item:hover {
    background: rgba(186, 230, 253, 0.9) !important;
    border-color: #0284c7 !important;
    box-shadow: 0 0 0 2px rgba(14, 165, 233, 0.35) !important;
    transform: translateY(-82%) scale(1.15) !important;
  }
  .pdf-checkbox-item.checked {
    border-color: rgba(2, 132, 199, 0.25) !important;
    background: transparent !important;
  }
  .pdf-checkbox-item.pulse-check {
    animation: chkPulse 0.32s ease-out;
  }
  @keyframes chkPulse {
    0% { transform: translateY(-82%) scale(1); }
    50% { transform: translateY(-82%) scale(1.4); }
    100% { transform: translateY(-82%) scale(1); }
  }

  @media print {
    body { background: #fff !important; padding-top: 0 !important; }
    #topToolbar, #sideHelper, .sig-placeholder { display: none !important; }
    .pdf-page-wrap {
      margin: 0 !important;
      box-shadow: none !important;
      border-radius: 0 !important;
      width: 210mm !important;
      height: 297mm !important;
    }
    .pdf-sig-slot, .pdf-text-item, .pdf-checkbox-item {
      border: none !important;
      background: transparent !important;
      box-shadow: none !important;
    }
  }
</style>
</head>
<body class="pt-16">

<!-- Top Floating Control Bar (Sky Blue & White Theme) -->
<div id="topToolbar" class="fixed top-0 left-0 right-0 bg-white/95 backdrop-blur-md text-slate-800 border-b border-sky-200 shadow-md z-50 px-4 py-2.5 flex flex-wrap items-center justify-between gap-2">
  <div class="flex items-center gap-3">
    <a href="<?= $type === 'mou' ? 'mou.php' : 'pk_system.php' ?>" class="text-sky-700 hover:bg-sky-100 bg-sky-50 border border-sky-200 text-xs sm:text-sm font-semibold flex items-center gap-1 px-3.5 py-1.5 rounded-xl transition">
      ← กลับหน้าระบบ
    </a>
    <div>
      <div class="font-bold text-sm md:text-base flex items-center gap-2 text-slate-800">
        <span class="bg-gradient-to-r from-sky-500 to-blue-600 text-white text-xs px-2.5 py-0.5 rounded-full shadow-sm">TH SarabunPSK (PDF ต้นฉบับ)</span>
        <span><?= e($title) ?></span>
      </div>
      <div class="text-xs text-sky-600 font-medium">ฟอนต์และขนาดตรงตามช่องเส้นประ • <b>คลิกช่องติ๊ก (✓)</b> บนกระดาษเพื่อติ๊ก/ยกเลิกได้ทันที • <b>คลิกช่องสีฟ้า</b> เพื่อเซ็นชื่อ</div>
    </div>
  </div>

  <!-- Page Jump & Tools -->
  <div class="flex flex-wrap items-center gap-2">
    <select onchange="if(this.value) location.href=this.value" class="bg-sky-50 text-sky-900 font-medium text-xs border border-sky-200 rounded-xl px-3 py-1.5 focus:outline-none focus:ring-2 focus:ring-sky-400">
      <option value="">-- เปิดหน้า PDF ต้นฉบับ --</option>
      <option value="print_view.php?page=1" <?= (!$isPk12Doc && ($selPage ?? 1) >= 1 && ($selPage ?? 1) <= 4 && $directMode) ? 'selected' : '' ?>>หน้า 1-4 : บันทึกข้อตกลง MOU</option>
      <option value="print_view.php?page=5" <?= (!$isPk12Doc && ($selPage ?? 0) === 5) ? 'selected' : '' ?>>หน้า 5 : แบบ ปค.1 (ว่ากล่าวตักเตือน)</option>
      <option value="print_view.php?page=6" <?= (!$isPk12Doc && ($selPage ?? 0) === 6) ? 'selected' : '' ?>>หน้า 6 : แบบ ปค.2 (ให้ถ้อยคำ)</option>
      <option value="print_view.php?page=7" <?= (!$isPk12Doc && ($selPage ?? 0) === 7) ? 'selected' : '' ?>>หน้า 7 : แบบ ปค.3 (รับทราบกระทำผิด)</option>
      <option value="print_view.php?page=8" <?= (!$isPk12Doc && ($selPage ?? 0) === 8) ? 'selected' : '' ?>>หน้า 8 : แบบ ปค.4 (หนังสือทัณฑ์บน)</option>
      <option value="print_view.php?page=9" <?= (!$isPk12Doc && ($selPage ?? 0) === 9) ? 'selected' : '' ?>>หน้า 9 : แบบ ปค.5 (ขอออกนอกสถานศึกษา)</option>
      <option value="print_view.php?page=10" <?= (!$isPk12Doc && ($selPage ?? 0) === 10) ? 'selected' : '' ?>>หน้า 10 : แบบ ปค.6 (ขออนุญาตไว้ผมยาว)</option>
      <option value="print_view.php?page=11" <?= (!$isPk12Doc && ($selPage ?? 0) === 11) ? 'selected' : '' ?>>หน้า 11 : แบบ ปค.7 (ติดตามขาดเรียน)</option>
      <option value="print_view.php?page=12" <?= (!$isPk12Doc && ($selPage ?? 0) === 12) ? 'selected' : '' ?>>หน้า 12 : แบบ ปค.8 (บันทึกภาพกิจกรรม)</option>
      <option value="print_view.php?page=13" <?= (!$isPk12Doc && ($selPage ?? 0) === 13) ? 'selected' : '' ?>>หน้า 13 : แบบ ปค.9 (ขอทำกิจกรรมปรับพฤติกรรม)</option>
      <option value="print_view.php?page=14" <?= (!$isPk12Doc && ($selPage ?? 0) === 14) ? 'selected' : '' ?>>หน้า 14 : แบบ ปค.10 (ตารางบันทึกกิจกรรม)</option>
      <option value="print_view.php?page=15" <?= (!$isPk12Doc && ($selPage ?? 0) === 15) ? 'selected' : '' ?>>หน้า 15 : แบบ ปค.11 (หนังสือยินยอม PDPA)</option>
      <option value="print_view.php?pk=pk12" <?= ($isPk12Doc && $directMode) ? 'selected' : '' ?>>แบบ ปค.12 : ขออนุญาตมาโรงเรียนสาย (2 หน้า)</option>
      <option value="print_view.php?page=0" <?= ($selPage ?? 1) === 0 ? 'selected' : '' ?>>แสดงครบทั้ง 15 หน้า (MOU & ปค.1-11)</option>
    </select>

    <button type="button" id="btnToggleEdit" onclick="toggleEditMode()" class="bg-sky-100 hover:bg-sky-200 text-sky-800 border border-sky-200 text-xs md:text-sm px-3.5 py-1.5 rounded-xl font-semibold transition">
      ✋ โหมดแก้ไข/เลื่อนตำแหน่ง
    </button>

    <button type="button" onclick="addFreeText()" class="bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 text-xs md:text-sm px-3 py-1.5 rounded-xl font-semibold transition">
      + พิมพ์ข้อความเพิ่ม
    </button>

    <button type="button" onclick="addFreeSignature()" class="bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 text-xs md:text-sm px-3 py-1.5 rounded-xl font-semibold transition">
      ✍ วางลายเซ็นเพิ่ม
    </button>

    <?php if (!$directMode): ?>
    <button type="button" onclick="saveCurrentOverlays()" class="bg-sky-500 hover:bg-sky-600 text-white text-xs md:text-sm px-3.5 py-1.5 rounded-xl font-semibold shadow-sm transition">
      💾 บันทึก
    </button>
    <?php endif; ?>

    <button type="button" onclick="downloadSignedPDF()" class="bg-blue-600 hover:bg-blue-700 text-white text-xs md:text-sm px-3.5 py-1.5 rounded-xl font-semibold shadow-sm transition">
      📥 ดาวน์โหลด PDF
    </button>

    <button type="button" onclick="window.print()" class="bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white text-xs md:text-sm px-4 py-1.5 rounded-xl font-bold shadow-md shadow-sky-500/20 transition">
      🖨 พิมพ์ A4
    </button>
  </div>
</div>

<!-- PDF Pages Container -->
<div id="pdfContainer" class="pb-16">
  <?php foreach ($layout['pages'] as $pNum): ?>
  <div class="pdf-page-wrap" data-page="<?= (int)$pNum ?>" id="page-wrap-<?= (int)$pNum ?>">
    <canvas class="pdf-canvas" id="pdf-canvas-<?= (int)$pNum ?>"></canvas>
    <div class="overlay-layer" id="overlay-layer-<?= (int)$pNum ?>"></div>
  </div>
  <?php endforeach; ?>
</div>

<script>
const CSRF = <?= json_encode(csrf_token()) ?>;
const DOC_TYPE = <?= json_encode($type) ?>;
const DOC_ID = <?= json_encode($id) ?>;
const DIRECT_MODE = <?= json_encode($directMode) ?>;
const CURRENT_USER = <?= json_encode([
    'id' => $me['id'] ?? 0,
    'fullname' => $me['fullname'] ?? '',
    'position' => $me['position'] ?? '',
    'role' => $me['role'] ?? '',
    'has_sig' => !empty($me['signature_data']),
    'sig' => $me['signature_data'] ?? null,
], JSON_UNESCAPED_UNICODE) ?>;

const LAYOUT = <?= json_encode($layout, JSON_UNESCAPED_UNICODE) ?>;
const SAVED_OVERLAYS = <?= json_encode($savedOverlays, JSON_UNESCAPED_UNICODE) ?>;
const PDF_SOURCE = <?= json_encode($pdfSource) ?>;

pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

let editMode = false;

// Detect whether local TH SarabunPSK or THSarabunNewWeb is active
function isTHSarabunAvailable() {
  const testCanvas = document.createElement('canvas');
  const ctx = testCanvas.getContext('2d');
  ctx.font = "16pt 'TH SarabunPSK', 'THSarabunNewWeb', monospace";
  const w1 = ctx.measureText('โรงเรียนสระหลวงพิทยาคม').width;
  ctx.font = "16pt monospace";
  const w2 = ctx.measureText('โรงเรียนสระหลวงพิทยาคม').width;
  return Math.abs(w1 - w2) > 1;
}

// 1. Render actual PDF pages from pdf_file.php
async function renderTemplatePDF() {
  try {
    if (document.fonts && document.fonts.ready) {
      await document.fonts.ready;
    }
    const loadingTask = pdfjsLib.getDocument(PDF_SOURCE);
    const pdf = await loadingTask.promise;

    for (const pageNum of LAYOUT.pages) {
      if (pageNum < 1 || pageNum > pdf.numPages) continue;
      const page = await pdf.getPage(pageNum);
      const canvas = document.getElementById('pdf-canvas-' + pageNum);
      const ctx = canvas.getContext('2d');

      const viewport = page.getViewport({ scale: 2.5 });
      canvas.width = viewport.width;
      canvas.height = viewport.height;

      await page.render({ canvasContext: ctx, viewport }).promise;
    }

    initOverlays();
  } catch (err) {
    console.error(err);
    Swal.fire('ไม่สามารถโหลดไฟล์ PDF', 'กรุณาตรวจสอบไฟล์ PDF ในโฟลเดอร์', 'error');
  }
}

// 2. Populate overlays (texts, images, signatures) on top of PDF pages
function initOverlays() {
  // Images (PK8 photos)
  (LAYOUT.images || []).forEach(img => {
    if (!img.src) return;
    const layer = document.getElementById('overlay-layer-' + img.page);
    if (!layer) return;
    const box = document.createElement('div');
    box.className = 'pdf-img-box';
    box.style.left = img.x + '%';
    box.style.top = img.y + '%';
    box.style.width = img.w + '%';
    box.style.height = img.h + '%';
    box.innerHTML = `<img src="${img.src}">`;
    layer.appendChild(box);
  });

  // Texts
  const textsToRender = (SAVED_OVERLAYS && SAVED_OVERLAYS.texts) ? SAVED_OVERLAYS.texts : (LAYOUT.texts || []);
  textsToRender.forEach(t => createTextElement(t));

  // Signatures
  (LAYOUT.signatures || []).forEach(s => createSignatureSlot(s));
}

function createTextElement(t) {
  const layer = document.getElementById('overlay-layer-' + t.page);
  if (!layer) return;
  const el = document.createElement('div');

  const isCheckbox = (t.id && (t.id.startsWith('chk_') || t.id.includes('_ack') || t.id.endsWith('_chk'))) || t.is_check === true || t.text === '✓';

  el.className = 'pdf-text-item' + (isCheckbox ? ' pdf-checkbox-item' : '');
  el.dataset.id = t.id || ('txt_' + Math.random().toString(36).slice(2, 7));
  el.dataset.page = t.page;
  el.style.left = t.x + '%';
  el.style.top = t.y + '%';
  if (t.w) el.style.width = t.w + '%';
  if (t.align) el.style.textAlign = t.align;

  // Match exact PDF font size (16pt or 14pt in TH SarabunPSK)
  const basePt = t.sz || t.fontSize || 16;
  el.dataset.sz = basePt;
  el.style.fontSize = basePt + 'pt';

  const initialText = t.text || '';
  el.textContent = initialText;

  if (isCheckbox) {
    el.title = (t.label || 'ช่องติ๊ก') + ' • คลิกเพื่อติ๊ก (✓) หรือยกเลิก';
    if (initialText.trim() === '✓' || initialText.trim() === '✔') {
      el.classList.add('checked');
    }

    let clickMoved = false;
    el.addEventListener('mousedown', () => { clickMoved = false; });
    el.addEventListener('mousemove', () => { if (editMode) clickMoved = true; });

    el.addEventListener('click', (e) => {
      if (editMode && clickMoved) return;
      e.stopPropagation();
      const cur = el.textContent.trim();
      const willCheck = (cur !== '✓' && cur !== '✔');

      const myId = el.dataset.id || '';
      if (willCheck) {
        // Handle mutual exclusion for pairs:
        let sibId = null;
        if (myId.endsWith('_know')) sibId = myId.replace('_know', '_allow');
        else if (myId.endsWith('_allow')) sibId = myId.replace('_allow', '_know');
        else if (myId === 'stu_ack_yes') sibId = 'stu_ack_no';
        else if (myId === 'stu_ack_no') sibId = 'stu_ack_yes';
        else if (myId === 'chk_unwanted') sibId = 'chk_other_b';
        else if (myId === 'chk_other_b') sibId = 'chk_unwanted';

        if (sibId) {
          const sib = document.querySelector(`.pdf-text-item[data-id="${sibId}"]`);
          if (sib) {
            sib.textContent = '';
            sib.classList.remove('checked');
          }
        }
        el.textContent = '✓';
        el.classList.add('checked');
      } else {
        el.textContent = '';
        el.classList.remove('checked');
      }

      el.classList.add('pulse-check');
      setTimeout(() => el.classList.remove('pulse-check'), 320);

      // Auto-save silently for real document
      if (!DIRECT_MODE) {
        saveCurrentOverlays(true);
      }
    });
  } else {
    el.title = t.label || 'คลิกเพื่อแก้ไขข้อความ / ลากเพื่อย้ายตำแหน่ง';
  }

  makeDraggable(el);
  layer.appendChild(el);

  // Auto-shrink font size slightly if long text overflows the dotted box width
  fitTextToSlot(el, basePt);
  el.addEventListener('input', () => fitTextToSlot(el, basePt));
  return el;
}

function fitTextToSlot(el, maxPt) {
  if (!el.style.width || !el.textContent.trim()) return;
  let pt = parseFloat(maxPt) || 16;
  el.style.fontSize = pt + 'pt';
  const maxWidth = el.clientWidth;
  if (maxWidth <= 0) return;

  // If text is very long (> 65 chars) and meant for multi-line paragraph slot, allow wrapping
  if (el.textContent.trim().length > 65 && parseFloat(el.style.width) >= 40) {
    el.style.whiteSpace = 'normal';
    el.style.lineHeight = '1.35';
    return;
  }

  // Otherwise auto-fit single-line slot so it never overflows the dotted line
  while (el.scrollWidth > maxWidth + 2 && pt > 9.5) {
    pt -= 0.5;
    el.style.fontSize = pt + 'pt';
  }
}

function createSignatureSlot(s) {
  const layer = document.getElementById('overlay-layer-' + s.page);
  if (!layer) return;

  // 1) Signature Image Box sitting right on the "ลงชื่อ......." line
  const slotEl = document.createElement('div');
  slotEl.className = 'pdf-sig-slot' + (s.sig ? ' signed' : '');
  slotEl.dataset.slot = s.slot;
  slotEl.dataset.page = s.page;
  slotEl.style.left = s.x + '%';
  slotEl.style.top = s.y + '%';
  slotEl.style.width = s.w + '%';
  slotEl.style.height = (s.h || 2.7) + '%';
  slotEl.title = `คลิกเพื่อลงนาม: ${s.label}`;

  if (s.sig) {
    slotEl.innerHTML = `<img src="${s.sig}" alt="${s.label}">`;
  } else {
    slotEl.innerHTML = `<span class="sig-placeholder">✍ ${s.label}</span>`;
  }

  slotEl.addEventListener('click', (e) => {
    if (editMode) return;
    e.stopPropagation();
    openSignatureActionModal(s, slotEl);
  });

  makeDraggable(slotEl);
  layer.appendChild(slotEl);

  const sigSz = s.sz || 16;

  // 2) Signer Printed Name inside parentheses "(....................)" if name_y > 0
  if (s.name_y && s.name_y > 0 && s.name) {
    createTextElement({
      id: 'signame_' + s.slot + '_' + Math.random().toString(36).slice(2, 5),
      page: s.page,
      x: s.name_x || s.x,
      y: s.name_y,
      w: s.name_w || s.w,
      align: 'center',
      sz: sigSz,
      text: s.name,
      label: 'ชื่อผู้ลงนาม (' + s.label + ')'
    });
  }

  // 3) Signed Date on "..../..../...." if date_y > 0 and signed
  if (s.date_y && s.date_y > 0 && s.sig && s.date) {
    createTextElement({
      id: 'sigdate_' + s.slot + '_' + Math.random().toString(36).slice(2, 5),
      page: s.page,
      x: s.date_x || s.x,
      y: s.date_y,
      w: s.date_w || s.w,
      align: 'center',
      sz: sigSz - 1,
      text: s.date,
      label: 'วันที่ลงนาม (' + s.label + ')'
    });
  }
}

// 3. Interactive Signature Modal when clicking any signature slot on the PDF
async function openSignatureActionModal(s, slotEl) {
  const isStudentOrParent = (s.slot === 'student' || s.slot === 'parent');
  let pad;

  const res = await Swal.fire({
    title: `ลงลายมือชื่อ: ${s.label}`,
    html: `
      <div class="text-left text-sm space-y-3">
        ${!isStudentOrParent && CURRENT_USER.has_sig ? `
          <div class="p-3 bg-indigo-50 border border-indigo-200 rounded-lg flex items-center justify-between">
            <div>
              <div class="font-bold text-indigo-900">ใช้ลายเซ็นในโปรไฟล์ของคุณ (${CURRENT_USER.fullname})</div>
              <div class="text-xs text-indigo-700">ประทับลายเซ็นพื้นหลังโปร่งใสพร้อมชื่อและวันที่ลงบน PDF ทันที</div>
            </div>
            <img src="${CURRENT_USER.sig}" class="h-12 border bg-white rounded px-2">
          </div>
        ` : ''}
        <div class="text-center">
          <div class="text-xs font-semibold text-gray-600 mb-1">หรือวาดลายเซ็นสดด้านล่างนี้:</div>
          <canvas id="pdfSigPad" width="420" height="190" style="border:2px dashed #6366f1;border-radius:8px;background:#fff;touch-action:none;max-width:100%"></canvas>
          <div class="mt-1">
            <button type="button" id="btnClearPad" class="text-xs text-red-600 underline">ล้างลายเซ็นที่วาด</button>
          </div>
        </div>
        <div>
          <label class="block text-xs font-semibold text-gray-600">ชื่อ-สกุลตัวบรรจง (ในวงเล็บใต้ลายเซ็น):</label>
          <input id="signerNameInput" class="w-full border rounded p-1.5 text-sm" placeholder="พิมพ์ชื่อ-สกุลผู้ลงนาม" value="${(s.name || (!isStudentOrParent && CURRENT_USER.role !== 'admin' ? CURRENT_USER.fullname : '')).replace(/"/g, '&quot;')}">
        </div>
      </div>
    `,
    showCancelButton: true,
    showDenyButton: !isStudentOrParent && CURRENT_USER.has_sig,
    confirmButtonText: '✍ ใช้ลายเซ็นที่วาดสด',
    denyButtonText: '⚡ ประทับลายเซ็นจากโปรไฟล์',
    cancelButtonText: 'ยกเลิก',
    didOpen: () => {
      const c = document.getElementById('pdfSigPad');
      pad = new SignaturePad(c, { penColor: '#0f172a' });
      document.getElementById('btnClearPad').onclick = () => pad.clear();
    },
    preConfirm: () => {
      if (pad.isEmpty()) {
        Swal.showValidationMessage('กรุณาวาดลายเซ็น หรือกดปุ่ม "ประทับลายเซ็นจากโปรไฟล์"');
        return false;
      }
      return {
        mode: 'pad',
        sig: pad.toDataURL('image/png'),
        name: document.getElementById('signerNameInput').value.trim()
      };
    }
  });

  if (res.isDenied) {
    if (DIRECT_MODE) {
      applySignatureToDOM(slotEl, s, CURRENT_USER.sig, CURRENT_USER.fullname);
      return;
    }
    const r = await fetch('save_pdf_action.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: JSON.stringify({ type: DOC_TYPE, id: DOC_ID, action: 'stamp_profile', slot: s.slot })
    });
    const j = await r.json();
    if (j.ok) {
      await Swal.fire({ icon: 'success', title: 'สำเร็จ', text: j.message, timer: 1200, showConfirmButton: false });
      location.reload();
    } else {
      Swal.fire('ผิดพลาด', j.message, 'error');
    }
  } else if (res.isConfirmed && res.value) {
    const { sig, name } = res.value;
    if (DIRECT_MODE) {
      applySignatureToDOM(slotEl, s, sig, name);
      return;
    }
    const r = await fetch('save_pdf_action.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: JSON.stringify({ type: DOC_TYPE, id: DOC_ID, action: 'sign_pad', slot: s.slot, sig, signer_name: name })
    });
    const j = await r.json();
    if (j.ok) {
      await Swal.fire({ icon: 'success', title: 'บันทึกลายเซ็นแล้ว', text: j.message, timer: 1200, showConfirmButton: false });
      location.reload();
    } else {
      Swal.fire('ผิดพลาด', j.message, 'error');
    }
  }
}

function applySignatureToDOM(slotEl, s, sigDataUrl, signerName) {
  slotEl.classList.add('signed');
  slotEl.innerHTML = `<img src="${sigDataUrl}">`;
  if (signerName && s.name_y) {
    createTextElement({
      page: s.page,
      x: s.name_x || s.x,
      y: s.name_y,
      w: s.name_w || s.w,
      align: 'center',
      sz: s.sz || 16,
      text: signerName
    });
  }
}

// 4. Edit & Drag-and-Drop Mode on the PDF
function toggleEditMode() {
  editMode = !editMode;
  document.body.classList.toggle('edit-mode', editMode);
  const btn = document.getElementById('btnToggleEdit');
  btn.textContent = editMode ? '✅ ปิดโหมดแก้ไข (ล็อกตำแหน่ง)' : '✋ โหมดแก้ไข/เลื่อนตำแหน่ง';
  btn.className = editMode
    ? 'bg-sky-600 hover:bg-sky-700 text-white text-xs md:text-sm px-3.5 py-1.5 rounded-xl font-bold shadow ring-2 ring-sky-300 transition'
    : 'bg-sky-100 hover:bg-sky-200 text-sky-800 border border-sky-200 text-xs md:text-sm px-3.5 py-1.5 rounded-xl font-semibold transition';

  document.querySelectorAll('.pdf-text-item').forEach(el => {
    el.contentEditable = editMode ? 'true' : 'false';
  });
}

function makeDraggable(el) {
  let startX = 0, startY = 0, origLeft = 0, origTop = 0, dragging = false;

  el.addEventListener('mousedown', (e) => {
    if (!editMode) return;
    if (document.activeElement === el && e.detail > 1) return;
    dragging = true;
    const parent = el.parentElement.getBoundingClientRect();
    startX = e.clientX;
    startY = e.clientY;
    origLeft = parseFloat(el.style.left) || 0;
    origTop = parseFloat(el.style.top) || 0;

    const onMove = (ev) => {
      if (!dragging) return;
      const dx = ((ev.clientX - startX) / parent.width) * 100;
      const dy = ((ev.clientY - startY) / parent.height) * 100;
      el.style.left = Math.max(0, Math.min(96, origLeft + dx)).toFixed(2) + '%';
      el.style.top = Math.max(0, Math.min(99, origTop + dy)).toFixed(2) + '%';
    };

    const onUp = () => {
      dragging = false;
      window.removeEventListener('mousemove', onMove);
      window.removeEventListener('mouseup', onUp);
    };

    window.addEventListener('mousemove', onMove);
    window.addEventListener('mouseup', onUp);
  });
}

async function addFreeText() {
  const { value: txt } = await Swal.fire({
    title: 'เพิ่มข้อความลงบนกระดาษ PDF',
    input: 'text',
    inputPlaceholder: 'พิมพ์ข้อความที่ต้องการวางบน PDF...',
    showCancelButton: true,
    confirmButtonText: 'วางบน PDF',
    cancelButtonText: 'ยกเลิก'
  });
  if (!txt) return;
  const firstPage = LAYOUT.pages[0];
  const el = createTextElement({
    page: firstPage,
    x: 35,
    y: 25,
    sz: 16,
    text: txt,
    label: 'ข้อความเพิ่มเติม'
  });
  if (!editMode) toggleEditMode();
  el.focus();
}

async function addFreeSignature() {
  const firstPage = LAYOUT.pages[0];
  const s = {
    slot: 'custom_' + Date.now(),
    label: 'ลายเซ็นเพิ่มเติม',
    page: firstPage,
    x: 40,
    y: 50,
    w: 19,
    h: 2.7,
    name_x: 40,
    name_y: 55.0,
    name_w: 19,
    date_y: 0,
    sz: 16,
    sig: null,
    name: (CURRENT_USER.role !== 'admin') ? CURRENT_USER.fullname : ''
  };
  createSignatureSlot(s);
  if (!editMode) toggleEditMode();
  Swal.fire({ icon: 'info', title: 'เพิ่มช่องลายเซ็นแล้ว', text: 'ลากไปยังจุดที่ต้องการบน PDF แล้วคลิกเพื่อเซ็นชื่อได้ทันที', timer: 2000, showConfirmButton: false });
}

async function saveCurrentOverlays(silent = false) {
  const texts = [];
  document.querySelectorAll('.pdf-text-item').forEach(el => {
    // Only save non-signature-auto-generated items to avoid duplicating signature names
    if ((el.dataset.id || '').startsWith('signame_') || (el.dataset.id || '').startsWith('sigdate_')) return;
    texts.push({
      id: el.dataset.id,
      page: parseInt(el.dataset.page, 10),
      x: parseFloat(el.style.left),
      y: parseFloat(el.style.top),
      w: el.style.width ? parseFloat(el.style.width) : null,
      sz: parseFloat(el.dataset.sz) || 16,
      align: el.style.textAlign || '',
      text: el.textContent
    });
  });

  try {
    const r = await fetch('save_pdf_action.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': CSRF },
      body: JSON.stringify({ type: DOC_TYPE, id: DOC_ID, action: 'save_overlays', overlays: { texts } })
    });
    const j = await r.json();
    if (j.ok) {
      if (!silent) {
        Swal.fire({ icon: 'success', title: 'บันทึกสำเร็จ', text: j.message, timer: 1500, showConfirmButton: false });
      }
    } else {
      if (!silent) {
        Swal.fire('ผิดพลาด', j.message, 'error');
      }
    }
  } catch (err) {
    if (!silent) console.error(err);
  }
}

// 5. Merge PDF Canvas + Overlays and Download as a real .PDF file
async function downloadSignedPDF() {
  const { jsPDF } = window.jspdf;
  const pdfDoc = new jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
  const wraps = document.querySelectorAll('.pdf-page-wrap');

  Swal.fire({ title: 'กำลังสร้างไฟล์ PDF...', allowOutsideClick: false, didOpen: () => Swal.showLoading() });

  for (let i = 0; i < wraps.length; i++) {
    const wrap = wraps[i];
    const baseCanvas = wrap.querySelector('.pdf-canvas');
    const merged = document.createElement('canvas');
    merged.width = baseCanvas.width;
    merged.height = baseCanvas.height;
    const ctx = merged.getContext('2d');

    // 1. Draw original PDF page
    ctx.drawImage(baseCanvas, 0, 0);

    // 2. Draw overlaid images (PK8 photos & Signatures)
    const imgEls = wrap.querySelectorAll('.pdf-sig-slot.signed img, .pdf-img-box img');
    for (const imgEl of imgEls) {
      const parentBox = imgEl.parentElement;
      const x = (parseFloat(parentBox.style.left) / 100) * merged.width;
      const y = (parseFloat(parentBox.style.top) / 100) * merged.height;
      const w = (parseFloat(parentBox.style.width) / 100) * merged.width;
      const h = (parseFloat(parentBox.style.height) / 100) * merged.height;
      ctx.drawImage(imgEl, x, y, w, h);
    }

    // 3. Draw overlaid texts aligned to PDF baseline (yPct is y_base%)
    const txtEls = wrap.querySelectorAll('.pdf-text-item');
    ctx.fillStyle = '#000000';
    txtEls.forEach(tEl => {
      const txt = (tEl.textContent || '').trim();
      if (!txt) return;
      const xPct = parseFloat(tEl.style.left) || 0;
      const yPct = parseFloat(tEl.style.top) || 0;
      const wPct = parseFloat(tEl.style.width) || 20;
      const align = tEl.style.textAlign || 'left';
      const fontPt = parseFloat(tEl.style.fontSize) || 16;
      // Scale factor: PDF is rendered at 2.5x scale (595.32 * 2.5 = 1488.3px width)
      const pxSize = Math.round(fontPt * 2.5);

      ctx.font = `400 ${pxSize}px 'TH SarabunPSK', 'THSarabunNewWeb', 'Sarabun', sans-serif`;
      ctx.textBaseline = 'alphabetic';
      let drawX = (xPct / 100) * merged.width;
      const drawY = (yPct / 100) * merged.height;
      const boxW = (wPct / 100) * merged.width;

      if (align === 'center') {
        ctx.textAlign = 'center';
        drawX += boxW / 2;
      } else {
        ctx.textAlign = 'left';
      }
      ctx.fillText(txt, drawX, drawY);
    });

    const imgData = merged.toDataURL('image/jpeg', 0.95);
    if (i > 0) pdfDoc.addPage();
    pdfDoc.addImage(imgData, 'JPEG', 0, 0, 210, 297);
  }

  Swal.close();
  pdfDoc.save(<?= json_encode($title . '.pdf') ?>);
}

renderTemplatePDF();
</script>
</body>
</html>
