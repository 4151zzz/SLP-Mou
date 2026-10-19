<?php
require __DIR__ . '/config/db.php';

// First run: ensure default admin account exists so system can always be accessed.
if ((int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0) {
    $pdo->prepare('INSERT INTO users (username, password_hash, fullname, position, role) VALUES (?,?,?,?,?)')
        ->execute(['admin', password_hash('admin1234', PASSWORD_DEFAULT), 'ผู้ดูแลระบบ', 'ผู้ดูแลระบบงานปกครอง', 'admin']);
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check($_POST['csrf'] ?? null)) {
        $error = 'โทเค็นไม่ถูกต้อง';
    } else {
        $st = $pdo->prepare('SELECT * FROM users WHERE username = ?');
        $st->execute([trim($_POST['username'] ?? '')]);
        $u = $st->fetch();
        if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user'] = ['id' => (int)$u['id'], 'username' => $u['username'], 'fullname' => $u['fullname'], 'role' => $u['role']];
            header('Location: index.php');
            exit;
        }
        $error = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}
$pageTitle = 'เข้าสู่ระบบ - ระบบเอกสารงานปกครอง โรงเรียนสระหลวงพิทยาคม';
$user = null;
include __DIR__ . '/includes/header.php';
?>
<div class="min-h-[82vh] flex items-center justify-center py-6 px-4">
  <div class="relative w-full max-w-5xl">
    <!-- Ambient Decorative Glows -->
    <div class="absolute -top-12 -left-12 w-72 h-72 bg-sky-300/35 rounded-full blur-3xl pointer-events-none"></div>
    <div class="absolute -bottom-12 -right-12 w-80 h-80 bg-blue-400/25 rounded-full blur-3xl pointer-events-none"></div>

    <div class="relative grid grid-cols-1 lg:grid-cols-12 bg-white/90 backdrop-blur-2xl rounded-[2rem] shadow-2xl shadow-sky-900/10 border border-white overflow-hidden ring-1 ring-sky-100">
      
      <!-- Left Hero Showcase (Sky-Blue Royal Gradient) -->
      <div class="lg:col-span-6 bg-gradient-to-br from-sky-400 via-sky-500 to-blue-600 text-white p-8 sm:p-11 flex flex-col justify-between relative overflow-hidden">
        <!-- Decorative Rings -->
        <div class="absolute -right-20 -top-20 w-72 h-72 rounded-full border-[28px] border-white/10 pointer-events-none"></div>
        <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-sky-300/25 blur-2xl pointer-events-none"></div>

        <div class="relative z-10">
          <div class="inline-flex items-center gap-2 bg-white/20 backdrop-blur-md border border-white/30 px-3.5 py-1.5 rounded-full text-xs font-bold tracking-wide mb-6 shadow-sm">
            <span class="w-2 h-2 rounded-full bg-white animate-ping"></span>
            <span>SMART E-DISCIPLINE PLATFORM</span>
          </div>

          <div class="flex items-center gap-4 mb-5">
            <div class="w-16 h-16 rounded-2xl bg-white text-sky-600 flex items-center justify-center shadow-xl shadow-blue-900/20 shrink-0">
              <svg class="w-9 h-9" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
              </svg>
            </div>
            <div>
              <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">โรงเรียนสระหลวงพิทยาคม</h2>
              <p class="text-sky-100 text-sm font-medium">อำเภอเมืองพิจิตร จังหวัดพิจิตร</p>
            </div>
          </div>

          <p class="text-sm text-sky-50/95 leading-relaxed font-normal">
            ระบบบริหารจัดการเอกสารงานปกครองออนไลน์ ครอบคลุม <b>บันทึกข้อตกลงความร่วมมือ (MOU)</b> และ <b>แบบบันทึก ปค.1 – ปค.11</b> พร้อมระบบเซ็นลายมือชื่อสดและประทับลายเซ็นดิจิทัลลงบนไฟล์ PDF ต้นฉบับโดยตรง
          </p>

          <!-- Feature Highlights -->
          <div class="grid grid-cols-2 gap-3 mt-6">
            <div class="bg-white/15 backdrop-blur-sm rounded-2xl p-3.5 border border-white/20">
              <div class="text-xs font-bold text-white flex items-center gap-1.5">📄 PDF ต้นฉบับ 15 หน้า</div>
              <div class="text-[11px] text-sky-100 mt-0.5">ฟอนต์ TH SarabunPSK ตรงช่อง</div>
            </div>
            <div class="bg-white/15 backdrop-blur-sm rounded-2xl p-3.5 border border-white/20">
              <div class="text-xs font-bold text-white flex items-center gap-1.5">✍️ ประทับลายเซ็น 1-Click</div>
              <div class="text-[11px] text-sky-100 mt-0.5">อนุมัติตามลำดับขั้นอัตโนมัติ</div>
            </div>
          </div>
        </div>

        <!-- Developer Credit on Login Card -->
        <div class="relative z-10 mt-8 pt-5 border-t border-white/25 flex flex-wrap items-center justify-between gap-2 text-xs text-sky-50">
          <div>
            <span class="opacity-85">พัฒนาโดย</span>
            <strong class="font-extrabold text-white ml-1">wunPiyapong &amp; Chonthicha Puengpak</strong>
          </div>
          <span class="bg-white/20 px-2.5 py-0.5 rounded-full text-[11px] font-semibold">V 2.0</span>
        </div>
      </div>

      <!-- Right Login Form (Crisp White) -->
      <div class="lg:col-span-6 p-8 sm:p-12 flex flex-col justify-center bg-white">
        <div class="mb-7">
          <span class="inline-block text-xs font-bold text-sky-600 bg-sky-50 border border-sky-200 px-3 py-1 rounded-full mb-2">WELCOME BACK</span>
          <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-800">เข้าสู่ระบบผู้ใช้งาน</h1>
          <p class="text-sm text-slate-500 mt-1">ลงชื่อเข้าใช้งานระบบบริหารจัดการเอกสารงานปกครอง</p>
        </div>

        <?php if ($error): ?>
        <div class="mb-5 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-600 text-sm font-medium flex items-center gap-2.5">
          <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
          </svg>
          <span><?= e($error) ?></span>
        </div>
        <?php endif; ?>

        <form method="post" id="loginForm" class="space-y-5">
          <?= csrf_field() ?>
          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">ชื่อผู้ใช้ (Username)</label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-sky-500">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                </svg>
              </span>
              <input id="login_user" name="username" placeholder="กรอกชื่อผู้ใช้" required
                     class="w-full border border-sky-200 bg-sky-50/40 focus:bg-white rounded-2xl pl-11 pr-4 py-3 text-sm font-medium focus:outline-none focus:ring-4 focus:ring-sky-500/15 focus:border-sky-500 transition">
            </div>
          </div>

          <div>
            <label class="block text-xs font-bold text-slate-600 uppercase tracking-wider mb-2">รหัสผ่าน (Password)</label>
            <div class="relative">
              <span class="absolute inset-y-0 left-0 pl-4 flex items-center text-sky-500">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                </svg>
              </span>
              <input id="login_pass" name="password" type="password" placeholder="••••••••" required
                     class="w-full border border-sky-200 bg-sky-50/40 focus:bg-white rounded-2xl pl-11 pr-4 py-3 text-sm font-medium focus:outline-none focus:ring-4 focus:ring-sky-500/15 focus:border-sky-500 transition">
            </div>
          </div>

          <div class="pt-2">
            <button class="w-full btn-sky-lux text-white font-bold rounded-2xl py-3.5 text-sm flex items-center justify-center gap-2">
              <span>เข้าสู่ระบบงานปกครอง</span>
              <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
              </svg>
            </button>
          </div>
        </form>
      </div>

    </div>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
