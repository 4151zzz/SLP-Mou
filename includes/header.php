<?php
/** @var array $user */
$user = $user ?? current_user();
$page = basename($_SERVER['SCRIPT_NAME']);
function nav_link(string $href, string $label, string $svgPath, string $page): string
{
    $isActive = ($page === $href);
    $cls = $isActive
        ? 'bg-gradient-to-r from-sky-500 to-blue-600 text-white shadow-lg shadow-sky-500/30 font-semibold ring-1 ring-white/20'
        : 'text-slate-600 hover:bg-sky-50/90 hover:text-sky-700 font-medium';
    $iconColor = $isActive ? 'text-white' : 'text-sky-500 group-hover:text-sky-600';
    return '<a href="' . $href . '" class="group inline-flex items-center gap-2 px-4 py-2 rounded-2xl text-sm transition-all duration-200 ' . $cls . '">'
        . '<svg class="w-4 h-4 ' . $iconColor . ' transition-transform duration-200 group-hover:scale-110" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">' . $svgPath . '</svg>'
        . '<span>' . $label . '</span></a>';
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($pageTitle ?? 'ระบบบริหารจัดการเอกสารงานปกครอง - โรงเรียนสระหลวงพิทยาคม') ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
<style>
  :root {
    --sky-glow: rgba(14, 165, 233, 0.14);
  }
  body {
    font-family: 'Sarabun', sans-serif;
    background-color: #f4f9ff;
    background-image:
      radial-gradient(at 0% 0%, rgba(186, 230, 253, 0.55) 0px, transparent 50%),
      radial-gradient(at 98% 5%, rgba(224, 242, 254, 0.75) 0px, transparent 45%),
      radial-gradient(at 50% 100%, rgba(186, 230, 253, 0.35) 0px, transparent 55%),
      linear-gradient(to right, rgba(14, 165, 233, 0.03) 1px, transparent 1px),
      linear-gradient(to bottom, rgba(14, 165, 233, 0.03) 1px, transparent 1px);
    background-size: 100% 100%, 100% 100%, 100% 100%, 32px 32px, 32px 32px;
    background-attachment: fixed;
    min-height: 100vh;
  }
  .glass-card {
    background: rgba(255, 255, 255, 0.88);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(186, 230, 253, 0.85);
    box-shadow: 0 10px 30px -5px rgba(2, 132, 199, 0.06), 0 4px 12px -2px rgba(2, 132, 199, 0.04);
  }
  .glass-card-hover {
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
  }
  .glass-card-hover:hover {
    transform: translateY(-3px);
    border-color: #38bdf8;
    box-shadow: 0 18px 35px -8px rgba(2, 132, 199, 0.14), 0 6px 16px -4px rgba(2, 132, 199, 0.08);
  }
  .btn-sky-lux {
    background: linear-gradient(135deg, #0ea5e9 0%, #2563eb 100%);
    box-shadow: 0 8px 20px -4px rgba(14, 165, 233, 0.45), inset 0 1px 0 0 rgba(255,255,255,0.25);
    transition: all 0.2s ease;
  }
  .btn-sky-lux:hover {
    background: linear-gradient(135deg, #0284c7 0%, #1d4ed8 100%);
    transform: translateY(-1px);
    box-shadow: 0 12px 24px -4px rgba(14, 165, 233, 0.55), inset 0 1px 0 0 rgba(255,255,255,0.3);
  }
  /* Custom Scrollbar */
  ::-webkit-scrollbar { width: 8px; height: 8px; }
  ::-webkit-scrollbar-track { background: #f0f9ff; }
  ::-webkit-scrollbar-thumb { background: #7dd3fc; border-radius: 9999px; }
  ::-webkit-scrollbar-thumb:hover { background: #0284c7; }
</style>
</head>
<body class="text-slate-800 flex flex-col min-h-screen antialiased selection:bg-sky-500 selection:text-white">
<?php if ($user): ?>
<!-- Floating Glassmorphism Navbar -->
<div class="sticky top-0 z-40 px-3 sm:px-6 pt-3">
  <header class="max-w-7xl mx-auto glass-card rounded-3xl px-4 sm:px-6 py-3 transition-all">
    <div class="flex flex-wrap items-center justify-between gap-3">
      <!-- School Brand Emblem -->
      <a href="index.php" class="flex items-center gap-3.5 group">
        <div class="relative">
          <div class="absolute -inset-1 rounded-2xl bg-gradient-to-r from-sky-400 to-blue-600 opacity-40 blur group-hover:opacity-75 transition"></div>
          <div class="relative w-11 h-11 rounded-2xl bg-gradient-to-br from-sky-400 via-sky-500 to-blue-600 text-white flex items-center justify-center shadow-md">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z"/>
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"/>
            </svg>
          </div>
        </div>
        <div>
          <div class="font-extrabold text-slate-800 text-base sm:text-lg leading-tight flex items-center gap-2">
            <span class="bg-clip-text text-transparent bg-gradient-to-r from-slate-900 via-sky-900 to-blue-900">โรงเรียนสระหลวงพิทยาคม</span>
            <span class="hidden sm:inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider bg-gradient-to-r from-sky-500/10 to-blue-500/10 text-sky-700 border border-sky-200/80 px-2.5 py-0.5 rounded-full">
              <span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-pulse"></span>Smart Discipline
            </span>
          </div>
          <div class="text-xs text-sky-600/90 font-medium">ระบบบริหารจัดการเอกสารงานปกครองอิเล็กทรอนิกส์ (MOU & ปค.1–11)</div>
        </div>
      </a>

      <!-- Navigation Pills -->
      <nav class="flex flex-wrap items-center gap-1 bg-sky-50/70 p-1.5 rounded-2xl border border-sky-100/80">
        <?= nav_link('index.php', 'แดชบอร์ด', '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>', $page) ?>
        <?= nav_link('mou.php', 'บันทึก MOU', '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>', $page) ?>
        <?= nav_link('pk_system.php', 'แบบ ปค.1–11', '<path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"/>', $page) ?>
        <?= nav_link('print_view.php', 'ไฟล์ PDF ต้นฉบับ', '<path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>', $page) ?>
        <?= nav_link('users_signature.php', 'บุคลากร/ลายเซ็น', '<path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>', $page) ?>
      </nav>

      <!-- User Profile Pill -->
      <div class="flex items-center gap-3 pl-2">
        <div class="flex items-center gap-2.5 bg-gradient-to-r from-sky-50 to-white border border-sky-100 px-3 py-1.5 rounded-2xl shadow-sm">
          <div class="w-8 h-8 rounded-xl bg-gradient-to-br from-sky-400 to-blue-600 text-white font-bold text-xs flex items-center justify-center shadow-sm">
            <?= mb_substr($user['fullname'], 0, 1) ?>
          </div>
          <div class="text-left hidden xl:block pr-1">
            <div class="text-xs font-bold text-slate-800 leading-tight"><?= e($user['fullname']) ?></div>
            <div class="text-[11px] text-sky-600 font-semibold leading-tight"><?= e(ROLE_LABELS[$user['role']] ?? $user['role']) ?></div>
          </div>
        </div>
        <a href="logout.php" title="ออกจากระบบ" class="inline-flex items-center gap-1.5 bg-white hover:bg-rose-50 text-slate-600 hover:text-rose-600 border border-sky-100 hover:border-rose-200 px-3 py-2 rounded-2xl text-xs font-bold shadow-sm transition-all">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
          </svg>
          <span class="hidden sm:inline">ออก</span>
        </a>
      </div>
    </div>
  </header>
</div>
<?php endif; ?>
<main class="max-w-7xl w-full mx-auto px-4 sm:px-6 py-6 flex-1">
