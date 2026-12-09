(function () {
  function ready(fn) { if (document.readyState !== 'loading') fn(); else document.addEventListener('DOMContentLoaded', fn); }

  // Spinner on the submit button + blocks double clicks (important for payments and uploads).
  function markLoading(form) {
    var btns = Array.prototype.slice.call(form.querySelectorAll('button:not([type=button]), input[type=submit]'));
    if (form.id) btns = btns.concat(Array.prototype.slice.call(document.querySelectorAll('[form="' + form.id + '"]')));
    btns.forEach(function (b) { b.classList.add('loading'); });
    setTimeout(function () { btns.forEach(function (b) { b.disabled = true; }); }, 0);
  }

  ready(function () {
    var hasSwal = !!window.Swal;

    // 1) Flash messages become toasts (the inline banner stays only if SweetAlert could not load).
    if (hasSwal) {
      var Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 4000, timerProgressBar: true });
      document.querySelectorAll('[data-flash]').forEach(function (el) {
        Toast.fire({ icon: el.getAttribute('data-flash') === 'ok' ? 'success' : 'error', title: el.textContent.trim() });
        el.remove();
      });
    }

    // 2) Any form with data-confirm asks first, in a proper dialog.
    document.addEventListener('submit', function (e) {
      var f = e.target;
      if (!f.getAttribute || !f.getAttribute('data-confirm') || f.dataset.confirmed) return;
      e.preventDefault();
      var msg = f.getAttribute('data-confirm');
      if (!hasSwal) { if (window.confirm(msg)) { f.dataset.confirmed = '1'; markLoading(f); f.submit(); } return; }
      var danger = f.hasAttribute('data-danger');
      Swal.fire({
        title: f.getAttribute('data-confirm-title') || 'Are you sure?',
        text: msg,
        icon: f.getAttribute('data-confirm-icon') || (danger ? 'warning' : 'question'),
        showCancelButton: true,
        confirmButtonText: f.getAttribute('data-confirm-btn') || 'Yes, continue',
        cancelButtonText: 'Not now',
        confirmButtonColor: danger ? '#B42318' : '#157A34',
        reverseButtons: true,
        focusCancel: danger
      }).then(function (r) {
        if (r.isConfirmed) { f.dataset.confirmed = '1'; markLoading(f); f.submit(); }
      });
    }, true);

    // 3) Normal forms: show the spinner once the browser accepts the submit.
    document.addEventListener('submit', function (e) {
      if (e.defaultPrevented) return;
      var f = e.target;
      if (f.hasAttribute && f.hasAttribute('data-no-loading')) return;
      markLoading(f);
    });

    // Back button: do not come back to a frozen spinner.
    window.addEventListener('pageshow', function (e) {
      if (!e.persisted) return;
      document.querySelectorAll('.btn.loading').forEach(function (b) { b.classList.remove('loading'); b.disabled = false; });
      document.querySelectorAll('form[data-confirmed]').forEach(function (f) { delete f.dataset.confirmed; });
    });

    // 4) Menu: on desktop the button collapses the sidebar to an icon rail, on phones it slides the menu in.
    var root = document.documentElement;
    var btn = document.getElementById('menuBtn'), scrim = document.getElementById('scrim');
    var isDesktop = function () { return window.innerWidth >= 900; };
    function setNav(open) {
      document.body.classList.toggle('nav-open', open);
      if (btn) btn.setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    function setCollapsed(on) {
      root.classList.toggle('side-collapsed', on);
      try { localStorage.setItem('ls_side', on ? '1' : '0'); } catch (e) {}
      if (btn) btn.setAttribute('aria-expanded', on ? 'false' : 'true');
    }
    if (btn) {
      btn.setAttribute('aria-expanded', isDesktop() ? (root.classList.contains('side-collapsed') ? 'false' : 'true') : 'false');
      btn.addEventListener('click', function () {
        if (isDesktop()) setCollapsed(!root.classList.contains('side-collapsed'));
        else setNav(!document.body.classList.contains('nav-open'));
      });
    }
    if (scrim) scrim.addEventListener('click', function () { setNav(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setNav(false); });
    document.querySelectorAll('.side a').forEach(function (a) { a.addEventListener('click', function () { setNav(false); }); });
    window.addEventListener('resize', function () { if (isDesktop()) setNav(false); });

    // 5) Expandable groups. In the collapsed rail a group icon first widens the sidebar.
    document.querySelectorAll('.grp-btn').forEach(function (b) {
      b.addEventListener('click', function () {
        var grp = b.parentElement;
        if (isDesktop() && root.classList.contains('side-collapsed')) {
          setCollapsed(false);
          grp.classList.add('open');
        } else {
          grp.classList.toggle('open');
        }
        b.setAttribute('aria-expanded', grp.classList.contains('open') ? 'true' : 'false');
      });
    });
  });
})();
