/* SIAK — skrip umum */
(function () {
  // Jam berjalan di topbar & kartu absensi
  const pad = n => String(n).padStart(2, '0');
  function tickClock() {
    const d = new Date();
    const t = pad(d.getHours()) + ':' + pad(d.getMinutes()) + ':' + pad(d.getSeconds());
    document.querySelectorAll('#liveClock, [data-live-clock]').forEach(el => { el.textContent = t; });
  }
  tickClock();
  setInterval(tickClock, 1000);

  // Sidebar mobile
  const sidebar = document.getElementById('sidebar');
  const backdrop = document.getElementById('sidebarBackdrop');
  const toggle = document.getElementById('sidebarToggle');
  if (toggle && sidebar) {
    const close = () => { sidebar.classList.remove('open'); backdrop.classList.remove('show'); };
    toggle.addEventListener('click', () => { sidebar.classList.add('open'); backdrop.classList.add('show'); });
    backdrop.addEventListener('click', close);
  }

  // Toast flash message
  document.querySelectorAll('.app-toast').forEach(el => new bootstrap.Toast(el).show());

  // Konfirmasi (hapus / logout / aksi penting) dengan SweetAlert2
  document.addEventListener('click', function (ev) {
    const el = ev.target.closest('[data-confirm]');
    if (!el || el.dataset.confirmed === '1') return;
    ev.preventDefault();
    Swal.fire({
      title: el.dataset.confirm,
      text: el.dataset.confirmText || '',
      icon: el.dataset.confirmIcon || 'question',
      showCancelButton: true,
      confirmButtonText: el.dataset.confirmBtn || 'Ya, lanjutkan',
      cancelButtonText: 'Batal',
      confirmButtonColor: el.dataset.confirmIcon === 'warning' ? '#C2413A' : '#0E7C66',
      reverseButtons: true
    }).then(r => {
      if (!r.isConfirmed) return;
      if (el.tagName === 'A') { window.location = el.href; return; }
      const form = el.closest('form');
      if (form) {
        el.dataset.confirmed = '1';
        if (el.name) {
          const h = document.createElement('input');
          h.type = 'hidden'; h.name = el.name; h.value = el.value;
          form.appendChild(h);
        }
        form.requestSubmit ? form.requestSubmit() : form.submit();
      }
    });
  });

  // Isi modal edit dari atribut data-* tombol
  document.addEventListener('click', function (ev) {
    const btn = ev.target.closest('[data-fill]');
    if (!btn) return;
    const modal = document.querySelector(btn.dataset.bsTarget);
    if (!modal) return;
    let data = {};
    try { data = JSON.parse(btn.dataset.fill); } catch (e) { data = {}; }
    const form = modal.querySelector('form');
    form.reset();
    form.querySelectorAll('[name]').forEach(input => {
      if (input.name === 'csrf_token') return;
      if (input.type === 'hidden' && input.name === 'id') { input.value = data.id ?? ''; return; }
      if (input.type === 'checkbox') {
        const key = input.dataset.key || input.name.replace('[]', '');
        input.checked = Object.prototype.hasOwnProperty.call(data, key)
          ? String(data[key] ?? '').split(',').includes(input.value)
          : input.defaultChecked;
      } else if (Object.prototype.hasOwnProperty.call(data, input.name)) {
        input.value = data[input.name] ?? '';
      } else if (input.type !== 'hidden') {
        input.value = input.dataset.default ?? '';
      }
    });
    const title = modal.querySelector('.modal-title');
    if (title && btn.dataset.title) title.textContent = btn.dataset.title;
    modal.querySelectorAll('[data-show-on]').forEach(el => {
      el.hidden = el.dataset.showOn !== (data.id ? 'edit' : 'add');
    });
    modal.querySelectorAll('[data-required-on-add]').forEach(el => { el.required = !data.id; });
    modal.dispatchEvent(new CustomEvent('filled', { detail: data }));
  });

  // Validasi form Bootstrap
  document.querySelectorAll('form.needs-validation').forEach(form => {
    form.addEventListener('submit', ev => {
      if (!form.checkValidity()) { ev.preventDefault(); ev.stopPropagation(); }
      form.classList.add('was-validated');
    });
  });
})();
