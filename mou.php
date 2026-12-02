<?php
require __DIR__ . '/config/db.php';
$user = require_login();
$canCreate = in_array($user['role'], ['admin', 'teacher', 'grade_head', 'head_discipline'], true);

// Fetch saved teachers & custom advisors for suggestions/dropdowns
$advisorSuggestions = get_all_teacher_suggestions($pdo);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if (!csrf_check($_POST['csrf'] ?? null)) {
        if ($action === 'add_advisor_ajax') json_out(['ok' => false, 'message' => 'โทเค็นไม่ถูกต้อง'], 403);
        flash('error', 'โทเค็นไม่ถูกต้อง'); header('Location: mou.php'); exit;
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
            $req = ['academic_year', 'student_code', 'student_name', 'class_room', 'parent_name', 'parent_phone'];
            foreach ($req as $f) {
                if (trim($_POST[$f] ?? '') === '') throw new RuntimeException('กรุณากรอกข้อมูลให้ครบถ้วน');
            }
            $ssig = valid_sig($_POST['student_sig'] ?? '');
            $psig = valid_sig($_POST['parent_sig'] ?? '');

            $advisor1Name = trim($_POST['advisor1_name'] ?? '');
            if ($advisor1Name === '' && $user['role'] !== 'admin') {
                $advisor1Name = trim((string)$user['fullname']);
            }
            $advisor2Name = trim($_POST['advisor2_name'] ?? '');
            $advisor2User = $advisor2Name !== '' ? find_user_by_fullname($pdo, $advisor2Name) : null;
            $advisor2Id = $advisor2User ? (int)$advisor2User['id'] : (!empty($_POST['advisor2_id']) ? (int)$_POST['advisor2_id'] : null);

            save_custom_advisor($pdo, $advisor1Name);
            save_custom_advisor($pdo, $advisor2Name);

            $form = [
                'doc_date' => $_POST['doc_date'] ?? date('Y-m-d'),
                'student_title' => trim($_POST['student_title'] ?? ''),
                'parent_title' => trim($_POST['parent_title'] ?? ''),
                'grade_level' => trim($_POST['grade_level'] ?? ''),
                'room_no' => trim($_POST['room_no'] ?? ''),
                'student_no' => trim($_POST['student_no'] ?? ''),
                'advisor1_name' => $advisor1Name,
                'advisor2_name' => $advisor2Name,
                'advisor2_id' => $advisor2Id,
            ];
            $status = ($ssig && $psig) ? 'pending_director' : 'pending_parent';
            $pdo->prepare('INSERT INTO mou_records (academic_year, student_code, student_title, student_name, class_room, student_no,
                           parent_title, parent_name, parent_phone, form_data, student_sig, parent_sig, teacher_id, advisor2_id, status)
                           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
                ->execute([
                    trim($_POST['academic_year']), trim($_POST['student_code']), $form['student_title'], trim($_POST['student_name']),
                    trim($_POST['class_room']), $form['student_no'], $form['parent_title'], trim($_POST['parent_name']),
                    trim($_POST['parent_phone']), json_encode($form, JSON_UNESCAPED_UNICODE), $ssig, $psig, $user['id'],
                    $form['advisor2_id'], $status,
                ]);
            flash('success', 'บันทึกเอกสาร MOU เรียบร้อยแล้ว');
        } elseif ($action === 'sign') {
            $id = (int)($_POST['id'] ?? 0);
            $st = $pdo->prepare("SELECT * FROM mou_records WHERE id=?");
            $st->execute([$id]);
            $r = $st->fetch();
            if (!$r) throw new RuntimeException('ไม่พบเอกสาร');
            $who = $_POST['who'] ?? '';
            $sig = valid_sig($_POST['sig'] ?? '');
            if (!$sig || !in_array($who, ['student', 'parent'], true)) throw new RuntimeException('ลายเซ็นไม่ถูกต้อง');
            $col = $who === 'student' ? 'student_sig' : 'parent_sig';
            $pdo->prepare("UPDATE mou_records SET $col=? WHERE id=?")->execute([$sig, $id]);
            $pdo->prepare("UPDATE mou_records SET status='pending_director' WHERE id=? AND student_sig IS NOT NULL AND parent_sig IS NOT NULL AND status='pending_parent'")->execute([$id]);
            flash('success', 'บันทึกลายเซ็นแล้ว');
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            $sql = "DELETE FROM mou_records WHERE id=? AND status<>'approved'" . ($user['role'] === 'admin' ? '' : ' AND teacher_id=' . (int)$user['id']);
            $pdo->prepare($sql)->execute([$id]);
            flash('success', 'ลบเอกสารแล้ว');
        }
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    header('Location: mou.php');
    exit;
}

$rows = $pdo->query('SELECT m.*, u.fullname teacher_name, u2.fullname advisor2_user_name FROM mou_records m JOIN users u ON u.id=m.teacher_id LEFT JOIN users u2 ON u2.id=m.advisor2_id ORDER BY m.id DESC LIMIT 200')->fetchAll();
$pageTitle = 'บันทึกข้อตกลง MOU โรงเรียนสระหลวงพิทยาคม';
include __DIR__ . '/includes/header.php';
$thYear = (int)date('Y') + 543;
$inputCls = 'w-full border border-sky-200 bg-sky-50/30 focus:bg-white rounded-xl px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400 focus:border-sky-400 transition';
?>

<!-- Header Banner -->
<div class="bg-white rounded-3xl p-6 shadow-sm border border-sky-100 mb-6 flex flex-wrap items-center justify-between gap-4">
  <div class="flex items-center gap-3.5">
    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 text-white flex items-center justify-center text-xl shadow-md shadow-sky-500/20">
      🤝
    </div>
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-slate-800">บันทึกข้อตกลงความร่วมมือ (MOU)</h1>
      <p class="text-xs sm:text-sm text-sky-600">การพัฒนาและส่งเสริมพฤติกรรมนักเรียน โรงเรียนสระหลวงพิทยาคม (หน้า 1–4 ของไฟล์ PDF ต้นฉบับ)</p>
    </div>
  </div>
  <?php if ($canCreate): ?>
  <button onclick="const b=document.getElementById('createBox');b.classList.toggle('hidden');" class="bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white px-5 py-2.5 rounded-xl shadow-md shadow-sky-500/20 font-semibold text-sm transition flex items-center gap-1.5">
    <span>+ สร้างเอกสาร MOU ใหม่</span>
  </button>
  <?php endif; ?>
</div>

<?php if ($canCreate): ?>
<form id="createBox" method="post" class="hidden bg-white rounded-3xl shadow-md p-6 sm:p-8 mb-6 space-y-5 border border-sky-200">
  <div class="border-b border-sky-100 pb-3 flex items-center justify-between">
    <div>
      <h2 class="text-lg font-bold text-sky-900">กรอกข้อมูลบันทึกข้อตกลง MOU</h2>
      <p class="text-xs text-slate-500">ข้อมูลจะถูกจัดวางลงในช่องเส้นประของไฟล์ PDF หน้า 1 และหน้า 4 ด้วยฟอนต์ TH SarabunPSK ขนาดตรงช่องอัตโนมัติ</p>
    </div>
    <span class="text-xs bg-sky-100 text-sky-700 font-semibold px-3 py-1 rounded-full">PDF หน้า 1–4</span>
  </div>
  <?= csrf_field() ?><input type="hidden" name="action" value="create">
  <input type="hidden" name="student_sig" id="student_sig"><input type="hidden" name="parent_sig" id="parent_sig">
  
  <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">ปีการศึกษา</label>
      <input name="academic_year" value="<?= $thYear ?>" required class="<?= $inputCls ?>">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">วันที่ทำเอกสาร</label>
      <input type="date" name="doc_date" value="<?= date('Y-m-d') ?>" class="<?= $inputCls ?>">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">ชั้นมัธยมศึกษาปีที่</label>
      <input name="grade_level" placeholder="เช่น 3" class="<?= $inputCls ?>" oninput="updateClassRoom()">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">ห้อง / ชั้นเรียนเต็ม</label>
      <input name="class_room" id="class_room" placeholder="เช่น 3/2" required class="<?= $inputCls ?>">
    </div>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">รหัสนักเรียน</label>
      <input name="student_code" placeholder="เช่น 45678" required class="<?= $inputCls ?>">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">คำนำหน้านักเรียน</label>
      <select name="student_title" class="<?= $inputCls ?>">
        <option value="ด.ช.">ด.ช.</option>
        <option value="ด.ญ.">ด.ญ.</option>
        <option value="นาย">นาย</option>
        <option value="น.ส.">น.ส.</option>
      </select>
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">ชื่อ-สกุลนักเรียน</label>
      <input name="student_name" placeholder="ชื่อ นามสกุล" required class="<?= $inputCls ?>">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">เลขที่</label>
      <input name="student_no" placeholder="เช่น 15" class="<?= $inputCls ?>">
    </div>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">คำนำหน้าผู้ปกครอง</label>
      <select name="parent_title" class="<?= $inputCls ?>">
        <option value="นาย">นาย</option>
        <option value="นาง">นาง</option>
        <option value="น.ส.">น.ส.</option>
      </select>
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">ชื่อ-สกุลผู้ปกครอง</label>
      <input name="parent_name" placeholder="ชื่อ นามสกุล ผู้ปกครอง" required class="<?= $inputCls ?>">
    </div>
    <div>
      <label class="block text-xs font-bold text-slate-600 uppercase mb-1">เบอร์โทรศัพท์ผู้ปกครอง</label>
      <input name="parent_phone" placeholder="เช่น 0812345678" required class="<?= $inputCls ?>">
    </div>
  </div>

  <?= render_advisor_datalist($advisorSuggestions) ?>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <?= render_advisor_field(
        'advisor1_name',
        'mou_advisor1_name',
        'ครูที่ปรึกษาคนที่ 1 (ผู้บันทึก)',
        ($user['role'] === 'admin') ? '' : (string)$user['fullname'],
        'พิมพ์ชื่อ-สกุลครูที่ปรึกษาคนที่ 1 (เช่น ครูสมชาย ใจดี)',
        $advisorSuggestions,
        $inputCls,
        'mou.php'
    ) ?>
    <?= render_advisor_field(
        'advisor2_name',
        'mou_advisor2_name',
        'ครูที่ปรึกษาคนที่ 2 (ถ้ามี)',
        '',
        'พิมพ์ชื่อ-สกุลครูที่ปรึกษาคนที่ 2 (ถ้ามี)',
        $advisorSuggestions,
        $inputCls,
        'mou.php'
    ) ?>
  </div>

  <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
    <div class="border-2 border-dashed border-sky-200 rounded-2xl p-5 bg-sky-50/40 text-center">
      <div class="font-bold text-sm text-sky-900 mb-2">ลายมือชื่อนักเรียน (เซ็นสดผ่านหน้าจอ)</div>
      <button type="button" id="btnStu" class="bg-sky-500 hover:bg-sky-600 text-white px-4 py-2 rounded-xl text-sm font-semibold shadow-sm transition">✍ ให้นักเรียนเซ็นชื่อ</button>
      <img id="imgStu" class="hidden mx-auto h-16 mt-3 border border-sky-200 bg-white rounded-xl p-1">
    </div>
    <div class="border-2 border-dashed border-sky-200 rounded-2xl p-5 bg-sky-50/40 text-center">
      <div class="font-bold text-sm text-sky-900 mb-2">ลายมือชื่อผู้ปกครอง (เซ็นสดผ่านหน้าจอ)</div>
      <button type="button" id="btnPar" class="bg-sky-500 hover:bg-sky-600 text-white px-4 py-2 rounded-xl text-sm font-semibold shadow-sm transition">✍ ให้ผู้ปกครองเซ็นชื่อ</button>
      <img id="imgPar" class="hidden mx-auto h-16 mt-3 border border-sky-200 bg-white rounded-xl p-1">
    </div>
  </div>

  <div class="text-right pt-3 border-t border-sky-100">
    <button type="submit" class="bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white px-8 py-2.5 rounded-xl shadow-md shadow-sky-500/20 font-bold text-sm transition">
      💾 บันทึกเอกสาร MOU
    </button>
  </div>
</form>
<?php endif; ?>

<div class="bg-white rounded-3xl shadow-sm border border-sky-100 overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-sky-50/70 text-left text-sky-900 border-b border-sky-100">
        <tr>
          <th class="py-3.5 px-4 font-semibold">ปีการศึกษา</th>
          <th class="py-3.5 px-3 font-semibold">รหัส</th>
          <th class="py-3.5 px-3 font-semibold">ชื่อ-สกุลนักเรียน</th>
          <th class="py-3.5 px-3 font-semibold">ชั้น/ห้อง</th>
          <th class="py-3.5 px-3 font-semibold">ผู้ปกครอง</th>
          <th class="py-3.5 px-3 font-semibold">ครูที่ปรึกษา</th>
          <th class="py-3.5 px-3 font-semibold">สถานะ</th>
          <th class="py-3.5 px-5 text-right font-semibold">จัดการ</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-sky-50">
      <?php foreach ($rows as $r):
        $own = $user['role'] === 'admin' || (int)$r['teacher_id'] === $user['id'];
        $fd = json_decode($r['form_data'] ?? '{}', true) ?: [];
        $adv1Display = array_key_exists('advisor1_name', $fd)
            ? trim((string)$fd['advisor1_name'])
            : trim((string)($r['teacher_name'] ?? ''));
        $adv2Display = trim((string)($fd['advisor2_name'] ?? '')) ?: trim((string)($r['advisor2_user_name'] ?? ''));
        $advDisplayList = array_values(array_filter([$adv1Display, $adv2Display], fn($v) => $v !== ''));
      ?>
      <tr class="hover:bg-sky-50/40 transition">
        <td class="py-3.5 px-4 font-medium text-sky-700"><?= e($r['academic_year']) ?></td>
        <td class="py-3.5 px-3 text-slate-600"><?= e($r['student_code']) ?></td>
        <td class="py-3.5 px-3 font-semibold text-slate-800"><?= e($r['student_title'] . ' ' . $r['student_name']) ?></td>
        <td class="py-3.5 px-3 text-slate-600"><?= e($r['class_room']) ?></td>
        <td class="py-3.5 px-3 text-slate-600"><?= e($r['parent_name']) ?></td>
        <td class="py-3.5 px-3 text-slate-600"><?= e($advDisplayList ? implode(' / ', $advDisplayList) : '-') ?></td>
        <td class="py-3.5 px-3"><?= status_badge(MOU_STATUS, $r['status']) ?></td>
        <td class="py-3.5 px-5 text-right space-x-1.5 whitespace-nowrap">
          <a target="_blank" class="inline-flex items-center gap-1 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 px-3 py-1.5 rounded-xl text-xs font-semibold transition" href="print_view.php?type=mou&id=<?= $r['id'] ?>">
            🖨 ดู/เซ็น PDF (4 หน้า)
          </a>
          <?php if ($own && $r['status'] === 'pending_parent'): ?>
            <?php if (!$r['student_sig']): ?><button class="text-sky-600 hover:text-sky-800 underline text-xs font-medium" onclick="signRow(<?= $r['id'] ?>,'student')">นักเรียนเซ็น</button><?php endif; ?>
            <?php if (!$r['parent_sig']): ?><button class="text-sky-600 hover:text-sky-800 underline text-xs font-medium" onclick="signRow(<?= $r['id'] ?>,'parent')">ผู้ปกครองเซ็น</button><?php endif; ?>
          <?php endif; ?>
          <?php if (in_array($user['role'], ['director', 'deputy_director', 'head_affairs', 'head_discipline', 'grade_head', 'admin'], true)): ?>
            <button class="bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white px-3 py-1.5 rounded-xl text-xs font-semibold shadow-sm transition" onclick="approveDoc('mou',<?= $r['id'] ?>)">✍️ อนุมัติ/ลงนาม</button>
          <?php endif; ?>
          <?php if ($own && $r['status'] !== 'approved'): ?>
            <button class="text-red-500 hover:text-red-700 underline text-xs ml-1" onclick="delRow(<?= $r['id'] ?>)">ลบ</button>
          <?php endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?>
      <tr><td colspan="8" class="text-center py-10 text-slate-400">ยังไม่มีข้อมูลเอกสาร MOU</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
<?php if ($canCreate): ?>
bindSig('btnStu', 'student_sig', 'imgStu', 'ลายมือชื่อนักเรียน');
bindSig('btnPar', 'parent_sig', 'imgPar', 'ลายมือชื่อผู้ปกครอง');
function updateClassRoom() {
  const g = document.querySelector('[name="grade_level"]').value.trim();
  if (g && !document.getElementById('class_room').value) {
    document.getElementById('class_room').value = g + '/1';
  }
}
<?php endif; ?>
async function signRow(id, who) {
  const d = await openSigPad(who === 'student' ? 'ลายเซ็นนักเรียน' : 'ลายเซ็นผู้ปกครอง');
  if (d) postForm('mou.php', {action: 'sign', id, who, sig: d});
}
async function delRow(id) {
  const r = await Swal.fire({title: 'ลบเอกสารนี้?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'ลบ', cancelButtonText: 'ยกเลิก'});
  if (r.isConfirmed) postForm('mou.php', {action: 'delete', id});
}
</script>
