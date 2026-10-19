<?php
require __DIR__ . '/config/db.php';
$user = require_login();
$isAdmin = $user['role'] === 'admin';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) { flash('error', 'โทเค็นไม่ถูกต้อง'); header('Location: users_signature.php'); exit; }
    $action = $_POST['action'] ?? '';
    try {
        if ($action === 'save_user' && $isAdmin) {
            $id = (int)($_POST['id'] ?? 0);
            $role = $_POST['role'] ?? 'teacher';
            if (!isset(ROLE_LABELS[$role])) throw new RuntimeException('สิทธิ์ไม่ถูกต้อง');
            $username = trim($_POST['username'] ?? '');
            $fullname = trim($_POST['fullname'] ?? '');
            if ($username === '' || $fullname === '') throw new RuntimeException('กรุณากรอกข้อมูลให้ครบ');
            $pw = $_POST['password'] ?? '';
            if ($id) {
                $pdo->prepare('UPDATE users SET username=?, fullname=?, position=?, role=? WHERE id=?')
                    ->execute([$username, $fullname, trim($_POST['position'] ?? ''), $role, $id]);
                if ($pw !== '') {
                    $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
                }
            } else {
                if (strlen($pw) < 6) throw new RuntimeException('รหัสผ่านต้องอย่างน้อย 6 ตัวอักษร');
                $pdo->prepare('INSERT INTO users (username, password_hash, fullname, position, role) VALUES (?,?,?,?,?)')
                    ->execute([$username, password_hash($pw, PASSWORD_DEFAULT), $fullname, trim($_POST['position'] ?? ''), $role]);
            }
            flash('success', 'บันทึกข้อมูลผู้ใช้แล้ว');
        } elseif ($action === 'save_sig') {
            $id = (int)($_POST['id'] ?? 0);
            if (!$isAdmin && $id !== $user['id']) throw new RuntimeException('ไม่มีสิทธิ์แก้ไขลายเซ็นของผู้อื่น');
            $sig = valid_sig($_POST['signature_data'] ?? '');
            if (!$sig) throw new RuntimeException('ไฟล์ลายเซ็นต้องเป็น PNG และขนาดไม่เกิน ~1MB');
            $pdo->prepare('UPDATE users SET signature_data=? WHERE id=?')->execute([$sig, $id]);
            flash('success', 'บันทึกลายเซ็นประจำตัวเรียบร้อยแล้ว');
        } elseif ($action === 'delete_user' && $isAdmin) {
            $id = (int)($_POST['id'] ?? 0);
            if ($id === $user['id']) throw new RuntimeException('ไม่สามารถลบบัญชีตนเองได้');
            $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$id]);
            flash('success', 'ลบผู้ใช้แล้ว');
        }
    } catch (PDOException $ex) {
        flash('error', $ex->getCode() === '23000' ? 'ชื่อผู้ใช้ซ้ำ หรือผู้ใช้นี้มีเอกสารอ้างอิงอยู่ จึงลบไม่ได้' : 'เกิดข้อผิดพลาดฐานข้อมูล');
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
    }
    header('Location: users_signature.php');
    exit;
}

$users = $isAdmin
    ? $pdo->query('SELECT id, username, fullname, position, role, signature_data IS NOT NULL AND signature_data<>"" AS has_sig, signature_data FROM users ORDER BY role, fullname')->fetchAll()
    : [array_merge(get_user($pdo, $user['id']), ['username' => $user['username'], 'has_sig' => 1])];

$pageTitle = 'จัดการบุคลากรและลายเซ็นประจำตัว - โรงเรียนสระหลวงพิทยาคม';
include __DIR__ . '/includes/header.php';
?>
<div class="bg-white rounded-3xl p-6 shadow-sm border border-sky-100 mb-6 flex flex-wrap items-center justify-between gap-4">
  <div class="flex items-center gap-3.5">
    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-sky-400 to-blue-600 text-white flex items-center justify-center text-xl shadow-md shadow-sky-500/20">
      ✍️
    </div>
    <div>
      <h1 class="text-xl sm:text-2xl font-bold text-slate-800">บุคลากรและลายเซ็นประจำตัว</h1>
      <p class="text-xs sm:text-sm text-sky-600">บันทึกลายเซ็นเพียงครั้งเดียว เพื่อใช้ประทับลงในช่องลงนามบนไฟล์ PDF อัตโนมัติเมื่อกดอนุมัติ</p>
    </div>
  </div>
  <?php if ($isAdmin): ?>
  <button onclick="userForm()" class="bg-gradient-to-r from-sky-500 to-blue-600 hover:from-sky-600 hover:to-blue-700 text-white px-5 py-2.5 rounded-xl font-semibold text-sm shadow-md shadow-sky-500/20 transition">
    + เพิ่มบุคลากรใหม่
  </button>
  <?php endif; ?>
</div>

<div class="bg-white rounded-3xl shadow-sm border border-sky-100 overflow-hidden">
  <div class="overflow-x-auto">
    <table class="w-full text-sm">
      <thead class="bg-sky-50/70 text-left text-sky-900 border-b border-sky-100">
        <tr>
          <th class="py-3.5 px-5 font-semibold">ชื่อ-นามสกุล / ชื่อผู้ใช้</th>
          <th class="py-3.5 px-3 font-semibold">ตำแหน่ง</th>
          <th class="py-3.5 px-3 font-semibold">สิทธิ์ในระบบ</th>
          <th class="py-3.5 px-3 font-semibold">ตัวอย่างลายเซ็น (พื้นหลังใส)</th>
          <th class="py-3.5 px-5 text-right font-semibold">จัดการลายเซ็น / ข้อมูล</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-sky-50">
      <?php foreach ($users as $u): $has = valid_sig($u['signature_data'] ?? ''); ?>
      <tr class="hover:bg-sky-50/40 transition">
        <td class="py-4 px-5">
          <div class="font-bold text-slate-800"><?= e($u['fullname']) ?></div>
          <div class="text-xs text-sky-600">@<?= e($u['username']) ?></div>
        </td>
        <td class="py-4 px-3 text-slate-600"><?= e($u['position']) ?></td>
        <td class="py-4 px-3">
          <span class="inline-block bg-sky-50 text-sky-700 border border-sky-200 px-2.5 py-1 rounded-full text-xs font-semibold">
            <?= e(ROLE_LABELS[$u['role']] ?? $u['role']) ?>
          </span>
        </td>
        <td class="py-4 px-3">
          <?php if ($has): ?>
            <img src="<?= e($has) ?>" class="h-12 bg-sky-50/40 border border-sky-200 rounded-xl px-3 py-1">
          <?php else: ?>
            <span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-600 bg-amber-50 border border-amber-200 px-2.5 py-1 rounded-full">ยังไม่มีลายเซ็น</span>
          <?php endif; ?>
        </td>
        <td class="py-4 px-5 text-right space-x-1.5 whitespace-nowrap">
          <button class="bg-sky-500 hover:bg-sky-600 text-white px-3 py-1.5 rounded-xl text-xs font-semibold shadow-sm transition" onclick="drawSig(<?= (int)$u['id'] ?>)">✍ วาดลายเซ็น</button>
          <button class="bg-white hover:bg-sky-50 text-sky-700 border border-sky-200 px-3 py-1.5 rounded-xl text-xs font-semibold transition" onclick="uploadSig(<?= (int)$u['id'] ?>)">📤 อัปโหลด PNG</button>
          <?php if ($isAdmin): ?>
          <button class="text-slate-600 hover:text-sky-700 underline text-xs font-medium ml-1" onclick='userForm(<?= json_encode(['id' => (int)$u['id'], 'username' => $u['username'], 'fullname' => $u['fullname'], 'position' => $u['position'], 'role' => $u['role']], JSON_HEX_APOS | JSON_HEX_TAG | JSON_UNESCAPED_UNICODE) ?>)'>แก้ไข</button>
          <?php if ((int)$u['id'] !== $user['id']): ?>
          <button class="text-red-500 hover:text-red-700 underline text-xs ml-1" onclick="delUser(<?= (int)$u['id'] ?>)">ลบ</button>
          <?php endif; endif; ?>
        </td>
      </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<input type="file" id="sigFile" accept="image/png" class="hidden">

<?php include __DIR__ . '/includes/footer.php'; ?>
<script>
const ROLES = <?= json_encode(ROLE_LABELS, JSON_UNESCAPED_UNICODE) ?>;
const esc = s => String(s ?? '').replace(/"/g, '&quot;');

async function drawSig(id) {
  const d = await openSigPad('วาดลายเซ็นประจำตัว (พื้นหลังโปร่งใส)');
  if (d) postForm('users_signature.php', {action: 'save_sig', id, signature_data: d});
}
function uploadSig(id) {
  const f = document.getElementById('sigFile');
  f.value = '';
  f.onchange = () => {
    const file = f.files[0];
    if (!file) return;
    if (file.type !== 'image/png') return Swal.fire('ผิดพลาด', 'รองรับเฉพาะไฟล์ PNG พื้นหลังโปร่งใสเท่านั้น', 'error');
    if (file.size > 1024 * 1024) return Swal.fire('ผิดพลาด', 'ไฟล์ต้องไม่เกิน 1MB', 'error');
    const r = new FileReader();
    r.onload = () => postForm('users_signature.php', {action: 'save_sig', id, signature_data: r.result});
    r.readAsDataURL(file);
  };
  f.click();
}
async function userForm(u = {}) {
  const opts = Object.entries(ROLES).map(([k, v]) => `<option value="${k}" ${u.role === k ? 'selected' : ''}>${v}</option>`).join('');
  const r = await Swal.fire({
    title: u.id ? 'แก้ไขข้อมูลบุคลากร' : 'เพิ่มบุคลากรใหม่',
    html: `<input id="f_username" class="swal2-input" placeholder="ชื่อผู้ใช้ (Username)" value="${esc(u.username)}">
      <input id="f_fullname" class="swal2-input" placeholder="ชื่อ-นามสกุล (พร้อมคำนำหน้า)" value="${esc(u.fullname)}">
      <input id="f_position" class="swal2-input" placeholder="ตำแหน่ง" value="${esc(u.position)}">
      <select id="f_role" class="swal2-select">${opts}</select>
      <input id="f_password" type="password" class="swal2-input" placeholder="${u.id ? 'รหัสผ่านใหม่ (เว้นว่างถ้าไม่เปลี่ยน)' : 'รหัสผ่าน (อย่างน้อย 6 ตัวอักษร)'}">`,
    showCancelButton: true,
    confirmButtonColor: '#0284c7',
    confirmButtonText: 'บันทึก',
    cancelButtonText: 'ยกเลิก',
    preConfirm: () => ({
      username: f_username.value, fullname: f_fullname.value, position: f_position.value, role: f_role.value, password: f_password.value
    })
  });
  if (r.isConfirmed) postForm('users_signature.php', {action: 'save_user', id: u.id || 0, ...r.value});
}
async function delUser(id) {
  const r = await Swal.fire({title: 'ลบผู้ใช้นี้?', icon: 'warning', showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'ลบ', cancelButtonText: 'ยกเลิก'});
  if (r.isConfirmed) postForm('users_signature.php', {action: 'delete_user', id});
}
</script>
