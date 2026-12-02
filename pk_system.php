<?php
require __DIR__ . '/config/db.php';
require __DIR__ . '/includes/pk_config.php';
$user = require_login();
$canCreate = in_array($user['role'], ['admin', 'teacher', 'grade_head', 'head_discipline', 'head_affairs'], true);
$type = $_GET['type'] ?? 'pk1';
if (!isset(PK_FORMS[$type])) $type = 'pk1';

// Fetch saved teachers & custom advisors for suggestions/dropdowns
$advisorSuggestions = get_all_teacher_suggestions($pdo);

function next_doc_number(PDO $pdo, string $type): string
{
    $year = (int)date('Y') + 543;
    $prefix = strtoupper($type) . '-' . $year . '/';
    $st = $pdo->prepare('SELECT COUNT(*) FROM pk_records WHERE doc_number LIKE ?');
    $st->execute([$prefix . '%']);
    return $prefix . str_pad((string)((int)$st->fetchColumn() + 1), 4, '0', STR_PAD_LEFT);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $back = 'pk_system.php?type=' . urlencode($_POST['pk_type'] ?? $type);
    $action = $_POST['action'] ?? '';
    if (!csrf_check($_POST['csrf'] ?? null)) {
        if ($action === 'add_advisor_ajax') json_out(['ok' => false, 'message' => 'โทเค็นไม่ถูกต้อง'], 403);
        flash('error', 'โทเค็นไม่ถูกต้อง'); header("Location: $back"); exit;
    }
    if (!$canCreate) {
        if ($action === 'add_advisor_ajax') json_out(['ok' => false, 'message' => 'ไม่มีสิทธิ์'], 403);
        http_response_code(403); exit('ไม่มีสิทธิ์');
    }
    if ($action === 'add_advisor_ajax') {
        handle_advisor_ajax($pdo);
    }
    try {
        if ($action === 'create') {
            $t = $_POST['pk_type'] ?? '';
            if (!isset(PK_FORMS[$t])) throw new RuntimeException('ประเภทแบบฟอร์มไม่ถูกต้อง');
            $def = PK_FORMS[$t];
            foreach (['student_code', 'student_name', 'class_room'] as $f) {
                if (trim($_POST[$f] ?? '') === '') throw new RuntimeException('กรุณากรอกข้อมูลนักเรียนให้ครบ');
            }
            $data = [];
            foreach ($def['fields'] as $k => $fld) {
                if ($fld[1] === 'table_activities') {
                    $dates = $_POST['act_date'] ?? [];
                    $acts = $_POST['act_detail'] ?? [];
                    $teachers_in = $_POST['act_teacher'] ?? [];
                    $scores = $_POST['act_score'] ?? [];
                    $rows = [];
                    for ($i = 0; $i < count($dates); $i++) {
                        if (trim($acts[$i] ?? '') !== '') {
                            $actTeacher = trim((string)($teachers_in[$i] ?? ''));
                            if ($actTeacher !== '') save_custom_advisor($pdo, $actTeacher);
                            $rows[] = [
                                'date' => $dates[$i] ?? '',
                                'activity' => $acts[$i] ?? '',
                                'teacher' => $actTeacher,
                                'score' => $scores[$i] ?? '',
                            ];
                        }
                    }
                    $data[$k] = $rows;
                } else {
                    $data[$k] = trim($_POST['f_' . $k] ?? '');
                }
            }
            $ssig = $def['student_sig'] ? valid_sig($_POST['student_sig'] ?? '') : null;
            $psig = $def['parent_sig'] ? valid_sig($_POST['parent_sig'] ?? '') : null;
            $submit = ($_POST['mode'] ?? '') === 'submit';

            $recorderName = trim($_POST['recorder_name'] ?? '');
            if ($recorderName === '' && $user['role'] !== 'admin') {
                $recorderName = trim((string)$user['fullname']);
            }
            $advisor2Name = trim($_POST['advisor2_name'] ?? '');
            $advisor2User = $advisor2Name !== '' ? find_user_by_fullname($pdo, $advisor2Name) : null;
            $advisor2_id = $advisor2User ? (int)$advisor2User['id'] : (!empty($_POST['advisor2_id']) ? (int)$_POST['advisor2_id'] : null);

            save_custom_advisor($pdo, $recorderName);
            save_custom_advisor($pdo, $advisor2Name);
            if (!empty($data['statement_to_teacher'])) {
                save_custom_advisor($pdo, $data['statement_to_teacher']);
            }

            $data['recorder_name'] = $recorderName;
            $data['advisor1_name'] = $recorderName;
            $data['advisor2_name'] = $advisor2Name;
            $data['advisor2_id'] = $advisor2_id;

            $stitle = trim($_POST['student_title'] ?? '');
            $sno = trim($_POST['student_no'] ?? '');

            $pdo->prepare('INSERT INTO pk_records (pk_type, doc_number, student_code, student_title, student_name, class_room, student_no, form_data, student_sig, parent_sig, recorder_id, advisor2_id, status)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([$t, next_doc_number($pdo, $t), trim($_POST['student_code']), $stitle, trim($_POST['student_name']), trim($_POST['class_room']),
                    $sno, json_encode($data, JSON_UNESCAPED_UNICODE), $ssig, $psig, $user['id'], $advisor2_id, $submit ? 'pending_head' : 'draft']);
            flash('success', $submit ? 'ส่งเอกสารตามลำดับขั้นแล้ว' : 'บันทึกฉบับร่างแล้ว');
        } else {
            $id = (int)($_POST['id'] ?? 0);
            $st = $pdo->prepare("SELECT * FROM pk_records WHERE id=?");
            $st->execute([$id]);
            $r = $st->fetch();
            if (!$r) throw new RuntimeException('ไม่พบเอกสาร');
            $def = PK_FORMS[$r['pk_type']];
            if ($action === 'sign') {
                $who = $_POST['who'] ?? '';
                $sig = valid_sig($_POST['sig'] ?? '');
                if (!$sig || !in_array($who, ['student', 'parent'], true)) throw new RuntimeException('ลายเซ็นไม่ถูกต้อง');
                $col = $who === 'student' ? 'student_sig' : 'parent_sig';
                $pdo->prepare("UPDATE pk_records SET $col=? WHERE id=?")->execute([$sig, $id]);
                flash('success', 'บันทึกลายเซ็นแล้ว');
            } elseif ($action === 'submit') {
                $pdo->prepare("UPDATE pk_records SET status='pending_head' WHERE id=? AND status='draft'")->execute([$id]);
                flash('success', 'ส่งเอกสารให้หัวหน้าฝ่ายแล้ว');
            } elseif ($action === 'delete') {
                $pdo->prepare("DELETE FROM pk_records WHERE id=? AND status<>'approved'")->execute([$id]);
                flash('success', 'ลบเอกสารแล้ว');
            }
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    header("Location: $back");
    exit;
}

$def = PK_FORMS[$type];
$st = $pdo->prepare('SELECT p.*, u.fullname recorder_name, u2.fullname advisor2_user_name FROM pk_records p JOIN users u ON u.id=p.recorder_id LEFT JOIN users u2 ON u2.id=p.advisor2_id WHERE pk_type=? ORDER BY p.id DESC LIMIT 200');
$st->execute([$type]);
$rows = $st->fetchAll();
$pageTitle = $def['title'] . ' - โรงเรียนสระหลวงพิทยาคม';
include __DIR__ . '/includes/header.php';
$inputCls = 'w-full border border-sky-200 bg-sky-50/30 focus:bg-white rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400 focus:border-sky-400 transition';
?>

<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
  <div>
    <h1 class="text-2xl font-bold text-slate-800">แบบบันทึกงานปกครองออนไลน์ (ปค.1 – ปค.12)</h1>
    <p class="text-sm text-sky-600">โรงเรียนสระหลวงพิทยาคม อำเภอเมืองพิจิตร จังหวัดพิจิตร (บนไฟล์ PDF ต้นฉบับจริง)</p>
  </div>
</div>

<!-- Tabs for PK1 - PK11 -->
<div class="flex flex-wrap gap-1.5 mb-6 bg-white p-2.5 rounded-2xl shadow-sm border border-sky-100">
  <?php foreach (PK_FORMS as $k => $f): ?>
  <a href="?type=<?= $k ?>" class="px-3.5 py-2 text-xs sm:text-sm font-semibold rounded-xl transition <?= $k === $type ? 'bg-gradient-to-r from-sky-500 to-blue-600 text-white shadow-md shadow-sky-500/20' : 'bg-sky-50/60 text-sky-800 hover:bg-sky-100' ?>">
    <?= e($f['code']) ?>
  </a>
  <?php endforeach; ?>
</div>

<!-- Selected PK Form Banner -->
<div class="bg-white border border-sky-100 rounded-3xl p-5 sm:p-6 mb-6 shadow-sm flex flex-wrap items-center justify-between gap-4">
  <div class="flex items-center gap-3.5">
    <div class="w-12 h-12 rounded-2xl bg-sky-100 text-sky-700 font-extrabold flex items-center justify-center text-sm border border-sky-200">
      <?= e($def['code']) ?>
    </div>
    <div>
      <h2 class="font-bold text-slate-800 text-lg"><?= e($def['full_title']) ?></h2>
      <p class="text-xs text-sky-600">วางข้อมูลและลายเซ็นลงบนกระดาษ PDF ต้นฉบับด้วยฟอนต์ TH SarabunPSK ขนาดตรงช่อง</p>
    </div>
  </div>
  <?php if ($canCreate): ?>
  <button onclick="document.getElementById('createBox').classList.toggle('hidden')" class="bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white px-5 py-2.5 rounded-xl text-sm font-semibold shadow-md shadow-sky-500/20 transition">
    + สร้าง<?= e($def['code']) ?> ใหม่
  </button>
  <?php endif; ?>
</div>

<?php if ($canCreate): ?>
<form id="createBox" method="post" class="hidden bg-white rounded-3xl shadow-md p-6 sm:p-8 mb-6 space-y-5 border border-sky-200">
  <?= csrf_field() ?>
  <input type="hidden" name="action" value="create"><input type="hidden" name="pk_type" value="<?= e($type) ?>">
  <input type="hidden" name="mode" id="mode" value="draft">
  <input type="hidden" name="student_sig" id="student_sig"><input type="hidden" name="parent_sig" id="parent_sig">
  
  <div class="border-b border-sky-100 pb-2.5">
    <h3 class="font-bold text-sky-900">1. ข้อมูลนักเรียน</h3>
  </div>
  <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">รหัสนักเรียน</label>
      <input name="student_code" required class="<?= $inputCls ?>" placeholder="เช่น 45678">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">คำนำหน้า</label>
      <select name="student_title" class="<?= $inputCls ?>">
        <option value="ด.ช.">ด.ช.</option>
        <option value="ด.ญ.">ด.ญ.</option>
        <option value="นาย">นาย</option>
        <option value="นางสาว">นางสาว</option>
      </select>
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">ชื่อ-สกุลนักเรียน</label>
      <input name="student_name" required class="<?= $inputCls ?>" placeholder="ชื่อ นามสกุล">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">ชั้น/ห้อง / เลขที่</label>
      <div class="flex gap-2">
        <input name="class_room" required class="w-2/3 <?= $inputCls ?>" placeholder="เช่น 3/2">
        <input name="student_no" class="w-1/3 <?= $inputCls ?>" placeholder="เลขที่">
      </div>
    </div>
  </div>

  <div class="border-b border-sky-100 pb-2.5 pt-2">
    <h3 class="font-bold text-sky-900">2. รายละเอียดตามแบบฟอร์ม (<?= e($def['code']) ?>)</h3>
  </div>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
  <?php foreach ($def['fields'] as $k => $f): 
      $label = $f[0]; $ft = $f[1]; $name = 'f_' . $k;
      if ($ft === 'table_activities'): ?>
      <div class="md:col-span-2">
        <label class="block text-xs font-bold text-slate-600 uppercase mb-2"><?= e($label) ?></label>
        <table class="w-full text-sm border border-sky-200 rounded-xl overflow-hidden" id="actTable">
          <thead class="bg-sky-50 text-sky-900">
            <tr>
              <th class="border border-sky-100 p-2 w-32">วัน/เดือน/ปี</th>
              <th class="border border-sky-100 p-2">กิจกรรมที่นักเรียนแก้ไข/ปรับเปลี่ยน</th>
              <th class="border border-sky-100 p-2 w-48">ครูผู้รับผิดชอบ</th>
              <th class="border border-sky-100 p-2 w-28">คะแนน</th>
              <th class="border border-sky-100 p-2 w-12"></th>
            </tr>
          </thead>
          <tbody id="actRows">
            <tr>
              <td class="border border-sky-100 p-1.5"><input type="date" name="act_date[]" class="<?= $inputCls ?>"></td>
              <td class="border border-sky-100 p-1.5"><input type="text" name="act_detail[]" class="<?= $inputCls ?>" placeholder="กิจกรรม..."></td>
              <td class="border border-sky-100 p-1.5"><input type="text" name="act_teacher[]" list="advisorDatalist" class="<?= $inputCls ?>" placeholder="ครู..."></td>
              <td class="border border-sky-100 p-1.5"><input type="text" name="act_score[]" class="<?= $inputCls ?>" placeholder="เช่น +5"></td>
              <td class="border border-sky-100 p-1.5 text-center"><button type="button" class="text-red-500 font-bold" onclick="this.closest('tr').remove()">✕</button></td>
            </tr>
          </tbody>
        </table>
        <button type="button" class="mt-2 text-xs bg-sky-100 text-sky-700 font-semibold px-3.5 py-1.5 rounded-xl hover:bg-sky-200 transition" onclick="addActRow()">+ เพิ่มแถวกิจกรรม</button>
      </div>
  <?php elseif ($ft === 'image'): ?>
      <div class="border border-sky-200 rounded-2xl p-4 bg-sky-50/40">
        <label class="block text-xs font-bold text-slate-600 uppercase mb-1.5"><?= e($label) ?></label>
        <input type="hidden" name="<?= $name ?>" id="<?= $name ?>">
        <input type="file" accept="image/*" class="w-full text-sm text-slate-600" onchange="previewImg(this, '<?= $name ?>', 'prev_<?= $k ?>')">
        <img id="prev_<?= $k ?>" class="hidden h-32 mt-2 border border-sky-200 rounded-xl mx-auto object-cover bg-white p-1">
      </div>
  <?php else: ?>
    <div class="<?= $ft === 'textarea' ? 'md:col-span-2' : '' ?>">
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1"><?= e($label) ?></label>
      <?php if ($ft === 'textarea'): ?>
        <textarea name="<?= $name ?>" rows="3" class="<?= $inputCls ?>" placeholder="<?= e($f['placeholder'] ?? '') ?>"></textarea>
      <?php elseif ($ft === 'select'): ?>
        <?php if (count($f[2]) <= 3): ?>
        <div class="flex flex-wrap gap-2 pt-1">
          <?php foreach ($f[2] as $idx => $o): ?>
          <label class="cursor-pointer inline-flex items-center gap-2 bg-sky-50 hover:bg-sky-100 border border-sky-200 text-sky-900 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold transition has-[:checked]:bg-gradient-to-r has-[:checked]:from-sky-500 has-[:checked]:to-blue-600 has-[:checked]:text-white has-[:checked]:border-sky-500 shadow-sm">
            <input type="radio" name="<?= $name ?>" value="<?= e($o) ?>" <?= $idx === 0 ? 'checked' : '' ?> class="accent-sky-600 w-4 h-4">
            <span><?= e($o) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
        <?php else: ?>
        <select name="<?= $name ?>" class="<?= $inputCls ?>">
          <?php foreach ($f[2] as $o): ?>
          <option value="<?= e($o) ?>"><?= e($o) ?></option>
          <?php endforeach; ?>
        </select>
        <?php endif; ?>
      <?php elseif ($ft === 'date'): ?>
        <input type="date" name="<?= $name ?>" value="<?= date('Y-m-d') ?>" class="<?= $inputCls ?>">
      <?php else: ?>
        <input type="<?= $ft ?>" name="<?= $name ?>" <?= $k === 'statement_to_teacher' ? 'list="advisorDatalist"' : '' ?> value="<?= e($f['default'] ?? '') ?>" placeholder="<?= e($f['placeholder'] ?? '') ?>" class="<?= $inputCls ?>">
      <?php endif; ?>
    </div>
  <?php endif; endforeach; ?>
  </div>

  <div class="border-b border-sky-100 pb-2.5 pt-2">
    <h3 class="font-bold text-sky-900">3. ผู้ลงนามและลายมือชื่อ</h3>
  </div>
  <?= render_advisor_datalist($advisorSuggestions) ?>
  <?php $pkActionUrl = 'pk_system.php?type=' . urlencode($type); ?>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <?= render_advisor_field(
        'recorder_name',
        'pk_recorder_name',
        'ครูที่ปรึกษาคนที่ 1 / ครูผู้บันทึก',
        ($user['role'] === 'admin') ? '' : (string)$user['fullname'],
        'พิมพ์ชื่อ-สกุลครูผู้บันทึก / ครูที่ปรึกษา (เช่น ครูสมชาย ใจดี)',
        $advisorSuggestions,
        $inputCls,
        $pkActionUrl
    ) ?>
    <?= render_advisor_field(
        'advisor2_name',
        'pk_advisor2_name',
        'ครูที่ปรึกษาคนที่ 2 (ถ้ามี)',
        '',
        'พิมพ์ชื่อ-สกุลครูที่ปรึกษาคนที่ 2 (ถ้ามี)',
        $advisorSuggestions,
        $inputCls,
        $pkActionUrl
    ) ?>
  </div>

  <?php if ($def['student_sig'] || $def['parent_sig']): ?>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
    <?php if ($def['student_sig']): ?>
    <div class="border-2 border-dashed border-sky-200 rounded-2xl p-5 bg-sky-50/40 text-center">
      <div class="font-bold text-sm text-sky-900 mb-2">ลายมือชื่อนักเรียน (เซ็นสดผ่านหน้าจอ)</div>
      <button type="button" id="btnStu" class="bg-sky-500 hover:bg-sky-600 text-white px-4 py-2 rounded-xl text-sm font-semibold shadow-sm transition">✍ ให้นักเรียนเซ็นชื่อ</button>
      <img id="imgStu" class="hidden mx-auto h-16 mt-3 border border-sky-200 bg-white rounded-xl p-1">
    </div>
    <?php endif; ?>
    <?php if ($def['parent_sig']): ?>
    <div class="border-2 border-dashed border-sky-200 rounded-2xl p-5 bg-sky-50/40 text-center">
      <div class="font-bold text-sm text-sky-900 mb-2">ลายมือชื่อผู้ปกครอง (เซ็นสดผ่านหน้าจอ)</div>
      <button type="button" id="btnPar" class="bg-sky-500 hover:bg-sky-600 text-white px-4 py-2 rounded-xl text-sm font-semibold shadow-sm transition">✍ ให้ผู้ปกครองเซ็นชื่อ</button>
      <img id="imgPar" class="hidden mx-auto h-16 mt-3 border border-sky-200 bg-white rounded-xl p-1">
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <div class="text-right space-x-2 pt-3 border-t border-sky-100">
    <button type="submit" class="bg-sky-100 hover:bg-sky-200 text-sky-800 px-5 py-2.5 rounded-xl font-semibold text-sm transition">บันทึกฉบับร่าง</button>
    <button type="submit" onclick="document.getElementById('mode').value='submit'" class="bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white px-7 py-2.5 rounded-xl shadow-md shadow-sky-500/20 font-bold text-sm transition">
      🚀 ส่งเอกสารตามลำดับขั้น
    </button>
  </div>
</form>
<?php endif; ?>

<div class="bg-white rounded-3xl shadow-sm border border-sky-100 overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-sky-50/70 text-left text-sky-900 border-b border-sky-100">
        <tr>
          <th class="py-3.5 px-4 font-semibold">เลขที่เอกสาร</th>
          <th class="py-3.5 px-3 font-semibold">รหัสนักเรียน</th>
          <th class="py-3.5 px-3 font-semibold">ชื่อ-สกุลนักเรียน</th>
          <th class="py-3.5 px-3 font-semibold">ชั้น/ห้อง</th>
          <th class="py-3.5 px-3 font-semibold">ผู้บันทึก</th>
          <th class="py-3.5 px-3 font-semibold">สถานะ</th>
          <th class="py-3.5 px-5 text-right font-semibold">จัดการ</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-sky-50">
      <?php foreach ($rows as $r):
        $own = $user['role'] === 'admin' || (int)$r['recorder_id'] === $user['id'];
        $needS = $def['student_sig'] && !$r['student_sig']; 
        $needP = $def['parent_sig'] && !$r['parent_sig'];
        $fd = json_decode($r['form_data'] ?? '{}', true) ?: [];
        $recDisplay = array_key_exists('recorder_name', $fd)
            ? trim((string)$fd['recorder_name'])
            : trim((string)($r['recorder_name'] ?? ''));
        $adv2Display = trim((string)($fd['advisor2_name'] ?? '')) ?: trim((string)($r['advisor2_user_name'] ?? ''));
        $recList = array_values(array_filter([$recDisplay, $adv2Display], fn($v) => $v !== ''));
      ?>
      <tr class="hover:bg-sky-50/40 transition">
        <td class="py-3.5 px-4 font-bold text-sky-700"><?= e($r['doc_number']) ?></td>
        <td class="py-3.5 px-3 text-slate-600"><?= e($r['student_code']) ?></td>
        <td class="py-3.5 px-3 font-semibold text-slate-800"><?= e(($r['student_title'] ? $r['student_title'] . ' ' : '') . $r['student_name']) ?></td>
        <td class="py-3.5 px-3 text-slate-600"><?= e($r['class_room']) ?></td>
        <td class="py-3.5 px-3 text-slate-600"><?= e($recList ? implode(' / ', $recList) : '-') ?></td>
        <td class="py-3.5 px-3"><?= status_badge(PK_STATUS, $r['status']) ?></td>
        <td class="py-3.5 px-5 text-right space-x-1.5 whitespace-nowrap">
          <a target="_blank" class="inline-flex items-center gap-1 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 px-3 py-1.5 rounded-xl text-xs font-semibold transition" href="print_view.php?type=pk&id=<?= $r['id'] ?>">
            🖨 ดู/เซ็น PDF
          </a>
          <?php if ($own && $r['status'] === 'draft'): ?>
            <?php if ($needS): ?><button class="text-sky-600 underline text-xs font-medium" onclick="signRow(<?= $r['id'] ?>,'student')">นักเรียนเซ็น</button><?php endif; ?>
            <?php if ($needP): ?><button class="text-sky-600 underline text-xs font-medium" onclick="signRow(<?= $r['id'] ?>,'parent')">ผู้ปกครองเซ็น</button><?php endif; ?>
            <button class="text-blue-600 font-semibold underline text-xs" onclick="postForm('pk_system.php?type=<?= $type ?>',{action:'submit',id:<?= $r['id'] ?>,pk_type:'<?= $type ?>'})">ส่งต่อ</button>
            <button class="text-red-500 underline text-xs" onclick="delRow(<?= $r['id'] ?>)">ลบ</button>
          <?php endif; ?>
          <?php if (in_array($user['role'], ['director', 'deputy_director', 'head_affairs', 'head_discipline', 'grade_head', 'admin'], true)): ?>
            <button class="bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white px-3 py-1.5 rounded-xl text-xs font-semibold shadow-sm transition" onclick="approveDoc('pk',<?= $r['id'] ?>)">✍️ อนุมัติ/ลงนาม</button>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
      <tr><td colspan="7" class="text-center py-10 text-slate-400">ยังไม่มีข้อมูลแบบ <?= e($def['code']) ?></td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
<?php if ($canCreate): ?>
<?php if ($def['student_sig']): ?>bindSig('btnStu', 'student_sig', 'imgStu', 'ลายเซ็นนักเรียน');<?php endif; ?>
<?php if ($def['parent_sig']): ?>bindSig('btnPar', 'parent_sig', 'imgPar', 'ลายเซ็นผู้ปกครอง');<?php endif; ?>
function previewImg(input, hiddenId, imgId) {
  if (input.files && input.files[0]) {
    const reader = new FileReader();
    reader.onload = e => {
      document.getElementById(hiddenId).value = e.target.result;
      const im = document.getElementById(imgId);
      im.src = e.target.result;
      im.classList.remove('hidden');
    };
    reader.readAsDataURL(input.files[0]);
  }
}
function addActRow() {
  const tr = document.createElement('tr');
  tr.innerHTML = `
    <td class="border border-sky-100 p-1.5"><input type="date" name="act_date[]" class="w-full border border-sky-200 rounded-xl px-2 py-1 text-sm"></td>
    <td class="border border-sky-100 p-1.5"><input type="text" name="act_detail[]" class="w-full border border-sky-200 rounded-xl px-2 py-1 text-sm" placeholder="กิจกรรม..."></td>
    <td class="border border-sky-100 p-1.5"><input type="text" name="act_teacher[]" list="advisorDatalist" class="w-full border border-sky-200 rounded-xl px-2 py-1 text-sm" placeholder="ครู..."></td>
    <td class="border border-sky-100 p-1.5"><input type="text" name="act_score[]" class="w-full border border-sky-200 rounded-xl px-2 py-1 text-sm" placeholder="เช่น +5"></td>
    <td class="border border-sky-100 p-1.5 text-center"><button type="button" class="text-red-500 font-bold" onclick="this.closest('tr').remove()">✕</button></td>
  `;
  document.getElementById('actRows').appendChild(tr);
}
<?php endif; ?>
const PK_TYPE = <?= json_encode($type) ?>;
async function signRow(id, who) {
  const d = await openSigPad(who === 'student' ? 'ลายเซ็นนักเรียน' : 'ลายเซ็นผู้ปกครอง');
  if (d) postForm('pk_system.php?type=' + PK_TYPE, {action: 'sign', id, who, sig: d, pk_type: PK_TYPE});
}
async function delRow(id) {
  const r = await Swal.fire({title: 'ลบแบบบันทึกนี้?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'ลบ', cancelButtonText: 'ยกเลิก'});
  if (r.isConfirmed) postForm('pk_system.php?type=' + PK_TYPE, {action: 'delete', id, pk_type: PK_TYPE});
}
</script>
