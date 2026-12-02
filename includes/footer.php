</main>
<footer class="mt-12 border-t border-sky-100/90 bg-white/85 backdrop-blur-md py-5 text-xs text-slate-500">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3">
    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
      <span class="inline-block w-2 h-2 rounded-full bg-sky-500 animate-pulse"></span>
      <span class="font-bold text-slate-700">โรงเรียนสระหลวงพิทยาคม</span>
      <span class="text-slate-400">•</span>
      <span>อำเภอเมืองพิจิตร จังหวัดพิจิตร</span>
    </div>
    <div class="flex flex-wrap items-center justify-center gap-2">
      <span class="text-slate-500">ระบบบริหารจัดการเอกสารงานปกครองอิเล็กทรอนิกส์</span>
      <span class="hidden sm:inline text-sky-300">|</span>
      <span class="inline-flex items-center gap-1.5 bg-gradient-to-r from-sky-50 to-blue-50 text-sky-700 border border-sky-200/80 px-3 py-1 rounded-full font-semibold shadow-sm">
        <span>💻 พัฒนาโดย</span>
        <strong class="font-extrabold text-sky-900">wunPiyapong &amp; Chonthicha Puengpak</strong>
      </span>
    </div>
  </div>
</footer>
<script>
const CSRF = <?= json_encode(csrf_token()) ?>;

// Open a SweetAlert2 modal with Signature Pad; resolves to PNG dataURL (transparent) or null.
function openSigPad(title = 'ลงลายมือชื่อ') {
  let pad;
  return Swal.fire({
    title,
    html: `
      <div class="text-xs text-sky-600 mb-2">ใช้นิ้วหรือเมาส์วาดลายเซ็นลงในกรอบด้านล่าง (พื้นหลังโปร่งใสอัตโนมัติ)</div>
      <canvas id="sigCanvas" width="420" height="200" style="border:2px dashed #38bdf8;border-radius:12px;background:#f8fafc;touch-action:none;max-width:100%"></canvas>
    `,
    showCancelButton: true,
    showDenyButton: true,
    confirmButtonColor: '#0284c7',
    denyButtonColor: '#f59e0b',
    confirmButtonText: '✓ ยืนยันลายเซ็น',
    denyButtonText: 'ล้างใหม่',
    cancelButtonText: 'ยกเลิก',
    didOpen: () => {
      pad = new SignaturePad(document.getElementById('sigCanvas'), {penColor: '#0f172a'});
    },
    preConfirm: () => {
      if (pad.isEmpty()) { Swal.showValidationMessage('กรุณาลงลายมือชื่อก่อนกดยืนยัน'); return false; }
      return pad.toDataURL('image/png');
    }
  }).then(r => {
    if (r.isDenied) return openSigPad(title);
    return r.isConfirmed ? r.value : null;
  });
}

// Hook a "sign" button to a hidden input + preview image.
function bindSig(btnId, inputId, imgId, title) {
  const el = document.getElementById(btnId);
  if (!el) return;
  el.addEventListener('click', async () => {
    const d = await openSigPad(title);
    if (d) {
      document.getElementById(inputId).value = d;
      const i = document.getElementById(imgId);
      i.src = d;
      i.classList.remove('hidden');
    }
  });
}

// POST a dynamic form (normal navigation).
function postForm(url, data) {
  const f = document.createElement('form'); f.method = 'POST'; f.action = url;
  data.csrf = CSRF;
  for (const [k, v] of Object.entries(data)) {
    const i = document.createElement('input'); i.type = 'hidden'; i.name = k; i.value = v; f.appendChild(i);
  }
  document.body.appendChild(f); f.submit();
}

// Approve via AJAX
async function approveDoc(type, id) {
  const c = await Swal.fire({
    title: 'ยืนยันการอนุมัติและประทับลายเซ็น?',
    text: 'ระบบจะดึงลายเซ็นจากโปรไฟล์ของท่านไปวางลงในช่องลงนามบนไฟล์ PDF พร้อมบันทึกเวลาอัตโนมัติ',
    icon: 'question',
    showCancelButton: true,
    confirmButtonColor: '#0284c7',
    confirmButtonText: '✍️ อนุมัติและลงนาม',
    cancelButtonText: 'ยกเลิก'
  });
  if (!c.isConfirmed) return;
  try {
    const r = await fetch('approve_action.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json', 'X-CSRF-Token': CSRF},
      body: JSON.stringify({type, id})
    });
    const j = await r.json();
    if (j.ok) {
      await Swal.fire({icon: 'success', title: 'สำเร็จ', text: j.message, confirmButtonColor: '#0284c7'});
      location.reload();
    } else {
      Swal.fire({icon: 'error', title: 'ไม่สำเร็จ', text: j.message, confirmButtonColor: '#0284c7'});
    }
  } catch (e) {
    Swal.fire('ผิดพลาด', 'ไม่สามารถติดต่อเซิร์ฟเวอร์', 'error');
  }
}

// Add custom advisor/teacher via AJAX and populate combo input + dropdown lists
async function addCustomAdvisorToField(targetInputId, actionUrl) {
  const res = await Swal.fire({
    title: 'เพิ่มรายชื่ออาจารย์ที่ปรึกษา / ครูผู้บันทึก',
    html: `
      <div class="text-left space-y-3">
        <div>
          <label class="block text-xs font-bold text-slate-600 mb-1">ชื่อ-นามสกุล (พร้อมคำนำหน้า)</label>
          <input id="swal_adv_name" class="w-full border border-sky-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400" placeholder="เช่น นายสมชาย ใจดี หรือ ครูสมหญิง รักเรียน">
        </div>
        <div>
          <label class="block text-xs font-bold text-slate-600 mb-1">ตำแหน่ง (ถ้ามี)</label>
          <input id="swal_adv_pos" class="w-full border border-sky-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-sky-400" value="ครูที่ปรึกษา" placeholder="เช่น ครู / ครูที่ปรึกษา">
        </div>
      </div>
    `,
    showCancelButton: true,
    confirmButtonColor: '#0284c7',
    confirmButtonText: '💾 บันทึกและใส่ในช่อง',
    cancelButtonText: 'ยกเลิก',
    preConfirm: () => {
      const fullname = document.getElementById('swal_adv_name').value.trim();
      const position = document.getElementById('swal_adv_pos').value.trim() || 'ครูที่ปรึกษา';
      if (!fullname) {
        Swal.showValidationMessage('กรุณากรอกชื่อ-สกุลอาจารย์');
        return false;
      }
      return { fullname, position };
    }
  });
  if (!res.isConfirmed || !res.value) return;

  try {
    const fd = new URLSearchParams();
    fd.append('csrf', CSRF);
    fd.append('action', 'add_advisor_ajax');
    fd.append('fullname', res.value.fullname);
    fd.append('position', res.value.position);

    const r = await fetch(actionUrl || location.href, {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: fd.toString()
    });
    const j = await r.json();
    if (!j.ok) {
      Swal.fire('ไม่สำเร็จ', j.message || 'ไม่สามารถบันทึกได้', 'error');
      return;
    }

    const targetEl = document.getElementById(targetInputId);
    if (targetEl) targetEl.value = j.fullname;

    const dl = document.getElementById('advisorDatalist');
    if (dl && ![...dl.options].some(o => o.value === j.fullname)) {
      const opt = document.createElement('option');
      opt.value = j.fullname;
      dl.appendChild(opt);
    }

    document.querySelectorAll('select[data-advisor-picker]').forEach(sel => {
      sel.classList.remove('hidden');
      if (![...sel.options].some(o => o.value === j.fullname)) {
        const opt = document.createElement('option');
        opt.value = j.fullname;
        opt.textContent = j.position ? `${j.fullname} (${j.position})` : j.fullname;
        sel.appendChild(opt);
      }
    });

    Swal.fire({icon: 'success', title: 'เพิ่มรายชื่อเรียบร้อย', text: `ใส่ชื่อ "${j.fullname}" แล้ว`, timer: 1200, showConfirmButton: false});
  } catch (e) {
    Swal.fire('ผิดพลาด', 'ไม่สามารถติดต่อเซิร์ฟเวอร์', 'error');
  }
}

<?php if (!empty($_SESSION['flash'])): $fl = $_SESSION['flash']; unset($_SESSION['flash']); ?>
Swal.fire({
  icon: <?= json_encode($fl['type']) ?>,
  text: <?= json_encode($fl['msg'], JSON_UNESCAPED_UNICODE) ?>,
  confirmButtonColor: '#0284c7'
});
<?php endif; ?>
</script>
</body>
</html>
