<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/pk_config.php';
$user = require_login();
$role = $user['role'];

// ---- Statistics ----
$mouStats = $pdo->query('SELECT status, COUNT(*) c FROM mou_records GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$pkStats = [];
foreach ($pdo->query('SELECT pk_type, status, COUNT(*) c FROM pk_records GROUP BY pk_type, status') as $r) {
    $pkStats[$r['pk_type']][$r['status']] = (int)$r['c'];
}

// ---- Pending items for this role ----
$pendingMou = [];
$pendingPk = [];
if (in_array($role, ['director', 'deputy_director', 'admin'], true)) {
    $pendingMou = $pdo->query("SELECT * FROM mou_records WHERE status IN ('pending_director','pending_parent') ORDER BY id DESC LIMIT 50")->fetchAll();
    $pendingPk = $pdo->query("SELECT * FROM pk_records WHERE status IN ('pending_director','pending_head') ORDER BY id DESC LIMIT 50")->fetchAll();
} elseif (in_array($role, ['head_discipline', 'head_affairs', 'grade_head'], true)) {
    $pendingMou = $pdo->query("SELECT * FROM mou_records WHERE status<>'approved' ORDER BY id DESC LIMIT 50")->fetchAll();
    $pendingPk = $pdo->query("SELECT * FROM pk_records WHERE status='pending_head' ORDER BY id DESC LIMIT 50")->fetchAll();
} else {
    $st = $pdo->prepare("SELECT * FROM mou_records WHERE teacher_id=? AND status<>'approved' ORDER BY id DESC");
    $st->execute([$user['id']]);
    $pendingMou = $st->fetchAll();
    $st = $pdo->prepare("SELECT * FROM pk_records WHERE recorder_id=? AND status='draft' ORDER BY id DESC");
    $st->execute([$user['id']]);
    $pendingPk = $st->fetchAll();
}

$canApprove = fn() => in_array($role, ['director', 'deputy_director', 'head_affairs', 'head_discipline', 'grade_head', 'admin'], true);

$pageTitle = 'แดชบอร์ด - งานปกครอง โรงเรียนสระหลวงพิทยาคม';
include __DIR__ . '/includes/header.php';
$sum = fn(array $a) => array_sum($a);
$totalMou = $sum($mouStats);
$approvedMou = (int)($mouStats['approved'] ?? 0);
$totalPkCount = 0;
$totalPkApproved = 0;
foreach ($pkStats as $stArr) {
    $totalPkCount += array_sum($stArr);
    $totalPkApproved += (int)($stArr['approved'] ?? 0);
}
$totalPending = count($pendingMou) + count($pendingPk);
?>

<!-- Luxury Sky-Blue & White Hero Banner -->
<div class="relative overflow-hidden rounded-[2rem] bg-gradient-to-br from-sky-400 via-sky-500 to-blue-600 text-white p-7 sm:p-10 mb-8 shadow-xl shadow-sky-500/20 border border-sky-300/40">
  <!-- Decorative Wave & Glow Elements -->
  <div class="absolute -right-16 -top-16 w-80 h-80 rounded-full border-[36px] border-white/10 pointer-events-none"></div>
  <div class="absolute right-1/4 -bottom-24 w-72 h-72 rounded-full bg-white/15 blur-2xl pointer-events-none"></div>
  <svg class="absolute bottom-0 left-0 w-full h-16 text-white/10 pointer-events-none" preserveAspectRatio="none" viewBox="0 0 1440 320">
    <path fill="currentColor" d="M0,192L60,186.7C120,181,240,171,360,181.3C480,192,600,224,720,218.7C840,213,960,171,1080,160C1200,149,1320,171,1380,181.3L1440,192L1440,320L1380,320C1320,320,1200,320,1080,320C960,320,840,320,720,320C600,320,480,320,360,320C240,320,120,320,60,320L0,320Z"></path>
  </svg>

  <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
    <div>
      <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur-md border border-white/30 px-3.5 py-1 rounded-full text-xs font-bold mb-3 shadow-sm">
        <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
        <span><?= e(SCHOOL_NAME) ?> • <?= e(SCHOOL_PROVINCE) ?></span>
      </div>
      <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight leading-tight">
        ระบบบริหารจัดการเอกสารงานปกครองออนไลน์
      </h1>
      <p class="text-sky-50 text-sm sm:text-base mt-1.5 max-w-2xl">
        บันทึกข้อตกลงความร่วมมือ (MOU) และแบบบันทึก ปค.1 – ปค.12 บนไฟล์ PDF ต้นฉบับจริง พร้อมระบบลงลายมือชื่อและประทับลายเซ็นดิจิทัลอัตโนมัติ
      </p>
    </div>

    <div class="flex flex-wrap items-center gap-3 shrink-0">
      <a href="print_view.php?page=1" class="bg-white/15 hover:bg-white/25 backdrop-blur-md border border-white/40 text-white px-4 py-3 rounded-2xl text-sm font-bold transition flex items-center gap-2 shadow-sm">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
        </svg>
        <span>เปิดไฟล์ PDF ต้นฉบับ (15 หน้า)</span>
      </a>
      <a href="mou.php" class="bg-white text-sky-700 hover:bg-sky-50 px-5 py-3 rounded-2xl text-sm font-extrabold shadow-lg shadow-blue-900/20 transition transform hover:-translate-y-0.5 flex items-center gap-1.5">
        <span>+ สร้างบันทึก MOU</span>
      </a>
      <a href="pk_system.php" class="bg-sky-950/35 hover:bg-sky-950/50 border border-white/30 text-white px-5 py-3 rounded-2xl text-sm font-bold shadow-md transition transform hover:-translate-y-0.5 flex items-center gap-1.5">
        <span>+ สร้างแบบ ปค.1–12</span>
      </a>
    </div>
  </div>

  <!-- 4 Glass KPI Stat Cards Inside Banner -->
  <div class="relative z-10 grid grid-cols-2 lg:grid-cols-4 gap-4 mt-8">
    <div class="bg-white/95 text-slate-800 rounded-2xl p-4 shadow-lg border border-white flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 text-white flex items-center justify-center shadow-md shadow-sky-500/25 shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
        </svg>
      </div>
      <div>
        <div class="text-xs font-bold text-sky-600 uppercase">เอกสาร MOU ทั้งหมด</div>
        <div class="text-2xl font-extrabold text-slate-800 leading-tight"><?= $totalMou ?> <span class="text-xs font-medium text-slate-400">ฉบับ</span></div>
        <div class="text-[11px] text-emerald-600 font-semibold">อนุมัติแล้ว <?= $approvedMou ?> ฉบับ</div>
      </div>
    </div>

    <div class="bg-white/95 text-slate-800 rounded-2xl p-4 shadow-lg border border-white flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center shadow-md shadow-blue-500/25 shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>
        </svg>
      </div>
      <div>
        <div class="text-xs font-bold text-blue-600 uppercase">แบบ ปค.1–11 ทั้งหมด</div>
        <div class="text-2xl font-extrabold text-slate-800 leading-tight"><?= $totalPkCount ?> <span class="text-xs font-medium text-slate-400">ฉบับ</span></div>
        <div class="text-[11px] text-emerald-600 font-semibold">อนุมัติแล้ว <?= $totalPkApproved ?> ฉบับ</div>
      </div>
    </div>

    <div class="bg-white/95 text-slate-800 rounded-2xl p-4 shadow-lg border border-white flex items-center gap-4">
      <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-amber-400 to-orange-500 text-white flex items-center justify-center shadow-md shadow-amber-500/25 shrink-0">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
        </svg>
      </div>
      <div>
        <div class="text-xs font-bold text-amber-600 uppercase">รอดำเนินการ / รอเซ็น</div>
        <div class="text-2xl font-extrabold text-slate-800 leading-tight"><?= $totalPending ?> <span class="text-xs font-medium text-slate-400">รายการ</span></div>
        <div class="text-[11px] text-slate-500 font-medium">ตามสิทธิ์ <?= e(ROLE_LABELS[$role] ?? $role) ?></div>
      </div>
    </div>

    <a href="users_signature.php" class="bg-white/95 hover:bg-white text-slate-800 rounded-2xl p-4 shadow-lg border border-white flex items-center gap-4 group transition">
      <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-emerald-400 to-teal-600 text-white flex items-center justify-center shadow-md shadow-emerald-500/25 shrink-0 group-hover:scale-105 transition">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
        </svg>
      </div>
      <div>
        <div class="text-xs font-bold text-emerald-600 uppercase">ลายเซ็นดิจิทัลของฉัน</div>
        <div class="text-sm font-extrabold text-slate-800 leading-tight mt-0.5 group-hover:text-sky-600 transition">ตั้งค่าลายเซ็นโปรไฟล์ →</div>
        <div class="text-[11px] text-slate-500">พื้นหลังโปร่งใสพร้อมประทับ</div>
      </div>
    </a>
  </div>
</div>

<!-- Document Type Grid (12 Cards: MOU + PK1..PK11) -->
<div class="mb-4 flex items-center justify-between">
  <div class="flex items-center gap-2.5">
    <span class="w-2.5 h-6 rounded-full bg-gradient-to-b from-sky-400 to-blue-600"></span>
    <h2 class="text-lg font-extrabold text-slate-800">คลังแบบฟอร์มเอกสารงานปกครอง (คลิกเพื่อเปิดดูหรือสร้างเอกสาร)</h2>
  </div>
  <a href="print_view.php?page=0" class="text-xs font-bold text-sky-600 hover:text-sky-800 flex items-center gap-1 bg-white px-3 py-1.5 rounded-full border border-sky-200 shadow-sm">
    <span>เปิดดู PDF ต้นฉบับทั้ง 15 หน้า</span>
    <span>→</span>
  </a>
</div>

<div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 gap-4 mb-9">
  <!-- MOU Card -->
  <a href="mou.php" class="glass-card glass-card-hover rounded-3xl p-4 flex flex-col justify-between relative overflow-hidden group">
    <div class="absolute -right-6 -top-6 w-20 h-20 rounded-full bg-sky-100/70 group-hover:bg-sky-200/70 transition"></div>
    <div class="relative z-10 flex items-center justify-between">
      <span class="text-xs font-extrabold text-white bg-gradient-to-r from-sky-500 to-blue-600 px-3 py-1 rounded-xl shadow-sm">MOU</span>
      <span class="text-[11px] font-bold text-sky-600 bg-sky-50 px-2 py-0.5 rounded-full border border-sky-100">หน้า 1–4</span>
    </div>
    <div class="relative z-10 my-3">
      <div class="text-3xl font-black text-slate-800 group-hover:text-sky-600 transition"><?= $totalMou ?></div>
      <div class="text-xs font-bold text-slate-700 mt-0.5">บันทึกข้อตกลง MOU</div>
    </div>
    <div class="relative z-10 pt-2 border-t border-sky-100/80 flex items-center justify-between text-[11px]">
      <span class="text-slate-500">อนุมัติแล้ว</span>
      <span class="font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full"><?= $approvedMou ?></span>
    </div>
  </a>

  <?php
  $pkPageMap = ['pk1'=>5,'pk2'=>6,'pk3'=>7,'pk4'=>8,'pk5'=>9,'pk6'=>10,'pk7'=>11,'pk8'=>12,'pk9'=>13,'pk10'=>14,'pk11'=>15,'pk12'=>'1–2'];
  foreach (PK_FORMS as $k => $f):
      $s = $pkStats[$k] ?? [];
      $cnt = $sum($s);
      $app = (int)($s['approved'] ?? 0);
      $pNo = $pkPageMap[$k] ?? 5;
  ?>
  <a href="pk_system.php?type=<?= $k ?>" class="glass-card glass-card-hover rounded-3xl p-4 flex flex-col justify-between relative overflow-hidden group">
    <div class="absolute -right-6 -top-6 w-20 h-20 rounded-full bg-sky-50 group-hover:bg-sky-100/80 transition"></div>
    <div class="relative z-10 flex items-center justify-between">
      <span class="text-xs font-extrabold text-sky-700 bg-sky-100/90 border border-sky-200 px-2.5 py-1 rounded-xl group-hover:bg-sky-500 group-hover:text-white group-hover:border-sky-500 transition"><?= e($f['code']) ?></span>
      <span class="text-[11px] font-semibold text-slate-400"><?= $k === 'pk12' ? 'PDF ปค.12' : "หน้า {$pNo}" ?></span>
    </div>
    <div class="relative z-10 my-3">
      <div class="text-3xl font-black text-slate-800 group-hover:text-sky-600 transition"><?= $cnt ?></div>
      <div class="text-xs font-bold text-slate-700 mt-0.5 truncate" title="<?= e($f['title']) ?>"><?= e($f['title']) ?></div>
    </div>
    <div class="relative z-10 pt-2 border-t border-sky-100/80 flex items-center justify-between text-[11px]">
      <span class="text-slate-500">อนุมัติแล้ว</span>
      <span class="font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-full"><?= $app ?></span>
    </div>
  </a>
  <?php endforeach; ?>
</div>

<!-- Pending Approval / Action Table -->
<div class="glass-card rounded-[2rem] overflow-hidden">
  <div class="px-6 sm:px-8 py-5 bg-gradient-to-r from-sky-50/90 via-white to-sky-50/60 border-b border-sky-100 flex flex-wrap items-center justify-between gap-3">
    <div class="flex items-center gap-3.5">
      <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 text-white flex items-center justify-center shadow-md shadow-sky-500/20">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
        </svg>
      </div>
      <div>
        <h2 class="font-extrabold text-slate-800 text-base sm:text-lg">รายการเอกสารที่รอดำเนินการ / รอลงนามอนุมัติ</h2>
        <p class="text-xs text-sky-600 font-medium">คลิก "ดู/เซ็นบน PDF" เพื่อเปิดเอกสารจริงพร้อมฟอนต์ TH SarabunPSK หรือกด "อนุมัติ/ประทับลายเซ็น" ได้ทันที</p>
      </div>
    </div>
    <span class="inline-flex items-center gap-1.5 text-xs bg-sky-500 text-white font-bold px-3.5 py-1.5 rounded-full shadow-sm">
      <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
      <span>รอดำเนินการ <?= $totalPending ?> รายการ</span>
    </span>
  </div>

  <?php if (!$pendingMou && !$pendingPk): ?>
  <div class="text-center py-14 text-slate-400">
    <div class="w-16 h-16 rounded-3xl bg-sky-50 text-sky-400 flex items-center justify-center mx-auto mb-3 border border-sky-100">
      <svg class="h-9 w-9" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
      </svg>
    </div>
    <div class="font-bold text-slate-700 text-base">ไม่มีรายการเอกสารค้างในระบบขณะนี้</div>
    <div class="text-xs text-slate-400 mt-1">เอกสารทั้งหมดได้รับการลงนามและอนุมัติครบถ้วนแล้ว</div>
  </div>
  <?php endif; ?>

  <?php if ($pendingMou || $pendingPk): ?>
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-sky-50/70 text-left text-sky-900 border-b border-sky-100">
        <tr>
          <th class="py-4 px-6 font-bold text-xs uppercase tracking-wider">ประเภทเอกสาร</th>
          <th class="py-4 px-3 font-bold text-xs uppercase tracking-wider">เลขที่ / รหัสนักเรียน</th>
          <th class="py-4 px-3 font-bold text-xs uppercase tracking-wider">ชื่อ-สกุลนักเรียน</th>
          <th class="py-4 px-3 font-bold text-xs uppercase tracking-wider">สถานะปัจจุบัน</th>
          <th class="py-4 px-6 text-right font-bold text-xs uppercase tracking-wider">การดำเนินการ</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-sky-100/70 bg-white/60">
        <?php foreach ($pendingMou as $r): ?>
        <tr class="hover:bg-sky-50/60 transition">
          <td class="py-4 px-6">
            <span class="inline-flex items-center gap-1.5 font-extrabold text-sky-700 bg-sky-100/80 border border-sky-200 px-3 py-1 rounded-xl text-xs">
              🤝 MOU (หน้า 1–4)
            </span>
          </td>
          <td class="py-4 px-3 font-semibold text-slate-600"><?= e($r['student_code']) ?></td>
          <td class="py-4 px-3">
            <div class="font-bold text-slate-800"><?= e(($r['student_title'] ? $r['student_title'] . ' ' : '') . $r['student_name']) ?></div>
            <div class="text-xs text-sky-600 font-medium">ชั้น ม.<?= e($r['class_room']) ?> • เลขที่ <?= e($r['student_no'] ?: '-') ?></div>
          </td>
          <td class="py-4 px-3"><?= status_badge(MOU_STATUS, $r['status']) ?></td>
          <td class="py-4 px-6 text-right space-x-2 whitespace-nowrap">
            <a class="inline-flex items-center gap-1.5 bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 px-3.5 py-2 rounded-xl text-xs font-bold shadow-sm transition" target="_blank" href="print_view.php?type=mou&id=<?= $r['id'] ?>">
              <span>📄 ดู/เซ็นบน PDF</span>
            </a>
            <?php if ($canApprove()): ?>
            <button onclick="approveDoc('mou',<?= $r['id'] ?>)" class="btn-sky-lux text-white px-4 py-2 rounded-xl text-xs font-bold">
              ✍️ อนุมัติ/ประทับลายเซ็น
            </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        <?php foreach ($pendingPk as $r): $code = PK_FORMS[$r['pk_type']]['code'] ?? strtoupper($r['pk_type']); ?>
        <tr class="hover:bg-sky-50/60 transition">
          <td class="py-4 px-6">
            <span class="inline-flex items-center gap-1.5 font-extrabold text-blue-700 bg-blue-50 border border-blue-200 px-3 py-1 rounded-xl text-xs">
              📋 <?= e($code) ?>
            </span>
          </td>
          <td class="py-4 px-3 font-semibold text-slate-600"><?= e($r['doc_number']) ?></td>
          <td class="py-4 px-3">
            <div class="font-bold text-slate-800"><?= e(($r['student_title'] ? $r['student_title'] . ' ' : '') . $r['student_name']) ?></div>
            <div class="text-xs text-sky-600 font-medium">ชั้น ม.<?= e($r['class_room']) ?></div>
          </td>
          <td class="py-4 px-3"><?= status_badge(PK_STATUS, $r['status']) ?></td>
          <td class="py-4 px-6 text-right space-x-2 whitespace-nowrap">
            <a class="inline-flex items-center gap-1.5 bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 px-3.5 py-2 rounded-xl text-xs font-bold shadow-sm transition" target="_blank" href="print_view.php?type=pk&id=<?= $r['id'] ?>">
              <span>📄 ดู/เซ็นบน PDF</span>
            </a>
            <?php if ($canApprove()): ?>
            <button onclick="approveDoc('pk',<?= $r['id'] ?>)" class="btn-sky-lux text-white px-4 py-2 rounded-xl text-xs font-bold">
              ✍️ อนุมัติ/ประทับลายเซ็น
            </button>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
