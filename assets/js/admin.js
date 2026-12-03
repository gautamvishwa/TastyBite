/* ============================================================
   TastyBite — Admin scripts (vanilla, loaded after script.js)
   All selectors are guarded; safe on every admin page.
   ============================================================ */
(function () {
  'use strict';

  function onReady(fn) {
    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', fn, { once: true });
    } else {
      fn();
    }
  }

  /* ---------- Sidebar toggle ---------- */
  function initSidebar() {
    var toggles = document.querySelectorAll('[data-sidebar-toggle], .sidebar-toggle');
    if (!toggles.length) return;
    var sidebar = document.querySelector('[data-sidebar]') || document.querySelector('.admin-sidebar');
    if (!sidebar) return;

    var backdrop = document.querySelector('.sidebar-backdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.className = 'sidebar-backdrop';
      document.body.appendChild(backdrop);
    }
    function close() {
      sidebar.classList.remove('open');
      backdrop.classList.remove('show');
    }
    function toggle() {
      var open = sidebar.classList.toggle('open');
      backdrop.classList.toggle('show', open);
    }
    Array.prototype.forEach.call(toggles, function (btn) {
      if (btn.__adminBound) return;
      btn.__adminBound = true;
      btn.addEventListener('click', function (e) { e.preventDefault(); toggle(); });
    });
    if (!backdrop.__adminBound) {
      backdrop.__adminBound = true;
      backdrop.addEventListener('click', close);
    }
    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') close();
    });
  }

  /* ---------- Table search ---------- */
  function initTableSearch() {
    var inputs = document.querySelectorAll('[data-table-search]');
    Array.prototype.forEach.call(inputs, function (input) {
      if (input.__adminBound) return;
      input.__adminBound = true;
      input.addEventListener('input', function () {
        var targetSel = input.getAttribute('data-table-search');
        var table = null;
        if (targetSel && targetSel.charAt(0) === '#') {
          var el = document.getElementById(targetSel.substring(1));
          table = el ? (el.tagName === 'TABLE' ? el : el.querySelector('table')) : null;
        } else if (targetSel) {
          table = document.querySelector(targetSel);
        }
        if (!table) table = input.closest('table') || (input.closest('.admin-card') || document).querySelector('table');
        if (!table) return;

        var query = input.value.trim().toLowerCase();
        var rows = table.querySelectorAll('tbody tr');
        Array.prototype.forEach.call(rows, function (row) {
          var text = (row.textContent || '').toLowerCase();
          row.style.display = text.indexOf(query) !== -1 ? '' : 'none';
        });
      });
    });
  }

  /* ---------- Status change confirmation ---------- */
  function initStatusConfirm() {
    var selects = document.querySelectorAll('[data-status-confirm], select.status-select');
    Array.prototype.forEach.call(selects, function (sel) {
      if (sel.__adminBound) return;
      sel.__adminBound = true;
      var previous = sel.value;
      sel.addEventListener('focus', function () { previous = sel.value; });
      sel.addEventListener('change', function (e) {
        var label = sel.getAttribute('data-status-confirm') || 'Change status to "' + sel.options[sel.selectedIndex].text.trim() + '"?';
        if (!window.confirm(label)) {
          sel.value = previous;
          e.preventDefault();
        } else {
          previous = sel.value;
        }
      });
    });
  }

  /* ---------- Mark paid confirmation ---------- */
  function initMarkPaid() {
    var els = document.querySelectorAll('[data-mark-paid]');
    Array.prototype.forEach.call(els, function (el) {
      if (el.__adminBound) return;
      el.__adminBound = true;
      el.addEventListener('click', function (e) {
        var msg = el.getAttribute('data-mark-paid') || 'Mark this order as paid?';
        if (!window.confirm(msg)) e.preventDefault();
      });
    });
  }

  /* ---------- Image preview ---------- */
  function initImagePreview() {
    var inputs = document.querySelectorAll('input[type="file"][data-preview]');
    Array.prototype.forEach.call(inputs, function (input) {
      if (input.__adminBound) return;
      input.__adminBound = true;
      input.addEventListener('change', function () {
        var targetSel = input.getAttribute('data-preview');
        var preview = null;
        if (targetSel && targetSel.charAt(0) === '#') {
          preview = document.getElementById(targetSel.substring(1));
        } else if (targetSel) {
          preview = document.querySelector(targetSel);
        }
        if (!preview) {
          var scope = input.closest('.mb-3') || input.parentElement || document;
          preview = scope.querySelector('img.admin-preview-img, img.img-preview, .image-preview');
        }
        if (!preview) return;
        var file = input.files && input.files[0];
        if (!file) { preview.style.display = 'none'; return; }
        if (!/^image\//.test(file.type)) { preview.style.display = 'none'; return; }
        if (typeof FileReader === 'undefined') return;
        var reader = new FileReader();
        reader.onload = function (ev) {
          preview.src = ev.target.result;
          preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
      });
    });
  }

  /* ---------- Select-all checkboxes ---------- */
  function initSelectAll() {
    var masters = document.querySelectorAll('[data-select-all]');
    Array.prototype.forEach.call(masters, function (master) {
      if (master.__adminBound) return;
      master.__adminBound = true;
      master.addEventListener('change', function () {
        var targetSel = master.getAttribute('data-select-all');
        var boxes;
        if (targetSel && targetSel !== 'true' && targetSel.charAt(0) === '.') {
          boxes = document.querySelectorAll(targetSel);
        } else if (targetSel && targetSel !== 'true' && targetSel.charAt(0) === '#') {
          var scope = document.getElementById(targetSel.substring(1));
          boxes = scope ? scope.querySelectorAll('input[type="checkbox"]') : [];
        } else {
          var form = master.closest('form') || master.closest('table') || document;
          boxes = form.querySelectorAll('input[type="checkbox"][data-row-checkbox], input[type="checkbox"]:not([data-select-all])');
        }
        Array.prototype.forEach.call(boxes, function (box) { box.checked = master.checked; });
      });
    });
  }

  onReady(function () {
    initSidebar();
    initTableSearch();
    initStatusConfirm();
    initMarkPaid();
    initImagePreview();
    initSelectAll();
  });
})();
