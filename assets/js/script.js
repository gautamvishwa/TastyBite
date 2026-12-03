/* ============================================================
   TastyBite — Customer scripts (vanilla JS, Bootstrap 5 compatible)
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

  /* ---------- Toast helper ---------- */
  function ensureToastStack() {
    var stack = document.querySelector('.toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.className = 'toast-stack';
      stack.setAttribute('aria-live', 'polite');
      stack.setAttribute('aria-atomic', 'false');
      document.body.appendChild(stack);
    }
    return stack;
  }

  function dismissLater(el, duration) {
    if (!el) return;
    window.setTimeout(function () {
      if (!el.parentNode) return;
      el.classList.add('hiding');
      window.setTimeout(function () {
        if (el.parentNode) el.parentNode.removeChild(el);
      }, 250);
    }, duration || 4000);
  }

  function showToast(message, type, duration) {
    var stack = ensureToastStack();
    var toast = document.createElement('div');
    toast.className = 'tasty-toast' + (type ? ' ' + type : '');
    var icon = document.createElement('span');
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = type === 'error' ? '&#9888;' : (type === 'info' ? '&#8505;' : '&#10004;');
    var text = document.createElement('span');
    text.textContent = message || '';
    toast.appendChild(icon);
    toast.appendChild(text);
    stack.appendChild(toast);
    dismissLater(toast, duration || 4000);
    return toast;
  }
  window.tastyToast = showToast;

  /* ---------- Quantity controls ---------- */
  function initQuantity() {
    var wrappers = document.querySelectorAll('[data-quantity]');
    Array.prototype.forEach.call(wrappers, function (wrap) {
      var input = wrap.querySelector('[data-qty-input]');
      if (!input) return;
      var min = parseFloat(input.getAttribute('min'));
      var max = parseFloat(input.getAttribute('max'));
      if (isNaN(min)) min = 1;
      if (isNaN(max)) max = Infinity;

      function current() {
        var value = parseFloat(input.value);
        return isNaN(value) || value < min ? min : value;
      }
      function setVal(value) {
        input.value = Math.max(min, Math.min(max, value));
        input.dispatchEvent(new Event('change', { bubbles: true }));
      }

      Array.prototype.forEach.call(wrap.querySelectorAll('[data-action]'), function (btn) {
        if (btn.__tastyBound) return;
        btn.__tastyBound = true;
        btn.addEventListener('click', function (event) {
          event.preventDefault();
          var action = btn.getAttribute('data-action');
          if (action === 'inc') setVal(current() + 1);
          if (action === 'dec') setVal(current() - 1);
        });
      });

      if (!input.__tastyBound) {
        input.__tastyBound = true;
        input.addEventListener('change', function () {
          var value = parseFloat(input.value);
          if (isNaN(value) || value < min) input.value = min;
          else if (value > max) input.value = max;
        });
      }
    });
  }

  /* ---------- AJAX Add to Cart ---------- */
  function initAddToCart() {
    if (document.__tastyCartHandlerBound) return;
    document.__tastyCartHandlerBound = true;

    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (!form || form.tagName !== 'FORM' || !form.matches('form[data-add-to-cart]')) return;

      event.preventDefault();
      if (form.__tastyAdding) return;

      if (!window.fetch || !window.FormData) {
        showToast('Your browser does not support Add to Cart. Please refresh or use a modern browser.', 'error');
        return;
      }

      var endpoint = form.getAttribute('action') || form.action;
      if (!endpoint) {
        showToast('Add to Cart endpoint is missing. Please contact the website administrator.', 'error');
        console.error('[TastyBite cart] Form action is empty.', form);
        return;
      }

      form.__tastyAdding = true;
      var submit = form.querySelector('button[type="submit"], button:not([type])');
      var wasDisabled = submit ? submit.disabled : false;
      var originalText = submit ? submit.innerHTML : '';
      if (submit) {
        submit.disabled = true;
        submit.setAttribute('aria-busy', 'true');
      }

      var payload = new FormData(form);

      window.fetch(endpoint, {
        method: 'POST',
        body: payload,
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      }).then(function (response) {
        return response.text().then(function (raw) {
          var data = null;
          try {
            data = raw ? JSON.parse(raw) : null;
          } catch (parseError) {
            console.error('[TastyBite cart] Server returned non-JSON response.', {
              status: response.status,
              contentType: response.headers.get('content-type'),
              response: raw
            });
          }
          return { ok: response.ok, status: response.status, data: data };
        });
      }).then(function (result) {
        var data = result.data || {};

        if (!data || typeof data !== 'object') {
          showToast('Server response was invalid. Please refresh the page and try again.', 'error');
          return;
        }

        if (!result.ok || data.success !== true) {
          var message = data.message || ('Unable to add item (server error ' + result.status + '). Please try again.');
          showToast(message, 'error');
          console.warn('[TastyBite cart] Add request was rejected.', result);
          if (result.status === 401) {
            // The user can log in using the existing navbar Login link.
            showToast('Please log in, then try adding this item again.', 'info', 5000);
          }
          return;
        }

        var countEl = document.getElementById('cartCount');
        var newCount = Number(data.cart_count);
        if (countEl && Number.isFinite(newCount) && newCount >= 0) {
          countEl.textContent = String(newCount);
          countEl.setAttribute('aria-label', newCount + ' items in cart');
        }

        showToast(data.message || 'Item added to cart successfully!', 'success');
        form.dispatchEvent(new CustomEvent('tastybite:cart-updated', {
          bubbles: true,
          detail: { cartCount: newCount, productId: data.product_id, quantity: data.quantity }
        }));
      }).catch(function (error) {
        console.error('[TastyBite cart] Network/request error:', error);
        showToast('Unable to connect to the server. Please check that XAMPP Apache and MySQL are running, then try again.', 'error');
      }).then(function () {
        form.__tastyAdding = false;
        if (submit) {
          submit.disabled = wasDisabled;
          submit.removeAttribute('aria-busy');
          submit.innerHTML = originalText;
        }
      });
    });
  }

  /* ---------- Auto-submit forms / selects ---------- */
  function initAutoSubmit() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-auto-submit]'), function (el) {
      if (el.__tastyBound) return;
      el.__tastyBound = true;
      var form = el.tagName === 'FORM' ? el : el.closest('form');
      if (!form) return;
      if (el.tagName === 'FORM') {
        Array.prototype.forEach.call(el.querySelectorAll('select'), function (control) {
          if (control.__tastyBound) return;
          control.__tastyBound = true;
          control.addEventListener('change', function () {
            if (typeof el.requestSubmit === 'function') el.requestSubmit();
            else el.submit();
          });
        });
      } else {
        el.addEventListener('change', function () {
          if (typeof form.requestSubmit === 'function') form.requestSubmit();
          else form.submit();
        });
      }
    });
  }

  /* ---------- Image preview ---------- */
  function initImagePreview() {
    Array.prototype.forEach.call(document.querySelectorAll('input[type="file"][data-preview]'), function (input) {
      if (input.__tastyBound) return;
      input.__tastyBound = true;
      input.addEventListener('change', function () {
        var target = input.getAttribute('data-preview');
        var preview = target ? document.querySelector(target) : null;
        if (!preview) {
          var parent = input.closest('.mb-3') || input.parentElement || document;
          preview = parent.querySelector('img.img-preview, img.admin-preview-img, .image-preview');
        }
        if (!preview) return;
        var file = input.files && input.files[0];
        if (!file || !/^image\//.test(file.type)) {
          preview.style.display = 'none';
          preview.removeAttribute('src');
          return;
        }
        var reader = new FileReader();
        reader.onload = function (e) {
          preview.src = e.target.result;
          preview.style.display = 'block';
        };
        reader.readAsDataURL(file);
      });
    });
  }

  /* ---------- Confirm submissions ---------- */
  function initConfirm() {
    Array.prototype.forEach.call(document.querySelectorAll('form[data-confirm]'), function (form) {
      if (form.__tastyBound) return;
      form.__tastyBound = true;
      form.addEventListener('submit', function (event) {
        if (!window.confirm(form.getAttribute('data-confirm') || 'Are you sure you want to continue?')) {
          event.preventDefault();
        }
      });
    });
    Array.prototype.forEach.call(document.querySelectorAll('a[data-confirm], button[data-confirm]:not([type="submit"])'), function (el) {
      if (el.__tastyBound) return;
      el.__tastyBound = true;
      el.addEventListener('click', function (event) {
        if (!window.confirm(el.getAttribute('data-confirm') || 'Are you sure?')) event.preventDefault();
      });
    });
  }

  /* ---------- Auto-dismiss alerts ---------- */
  function initAutoDismiss() {
    Array.prototype.forEach.call(document.querySelectorAll('.tasty-toast, .alert[data-auto-dismiss], .toast[data-auto-dismiss]'), function (el) {
      dismissLater(el, 4000);
    });
  }

  /* ---------- Star ratings ---------- */
  function initRatings() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-rating]'), function (el) {
      if (el.__tastyRendered) return;
      var rating = parseFloat(el.getAttribute('data-rating'));
      if (isNaN(rating)) return;
      var max = parseInt(el.getAttribute('data-rating-max'), 10);
      if (isNaN(max) || max < 1) max = 5;
      var html = '<span class="rating-stars" aria-label="' + rating + ' out of ' + max + '">';
      for (var i = 1; i <= max; i++) {
        html += rating >= i ? '<span class="star-full">&#9733;</span>' :
          (rating >= i - 0.5 ? '<span class="star-half">&#9733;</span>' : '<span class="star-empty">&#9733;</span>');
      }
      el.innerHTML = html + '</span><span class="rating-value">' + rating.toFixed(1) + '</span>';
      el.__tastyRendered = true;
    });
  }

  /* ---------- Admin sidebar ---------- */
  function initSidebar() {
    var toggles = document.querySelectorAll('[data-sidebar-toggle]');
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
    Array.prototype.forEach.call(toggles, function (btn) {
      if (btn.__tastyBound) return;
      btn.__tastyBound = true;
      btn.addEventListener('click', function (event) {
        event.preventDefault();
        var open = sidebar.classList.toggle('open');
        backdrop.classList.toggle('show', open);
      });
    });
    if (!backdrop.__tastyBound) {
      backdrop.__tastyBound = true;
      backdrop.addEventListener('click', close);
    }
    document.addEventListener('keydown', function (event) {
      if (event.key === 'Escape') close();
    });
  }

  /* ---------- Image fallback ---------- */
  function initImageFallbacks() {
    var cssLink = document.querySelector('link[href*="/assets/css/style.css"]');
    if (!cssLink || !cssLink.href) return;
    var fallback = cssLink.href.replace(/\/css\/style\.css(?:\?.*)?$/, '/images/food/pizza.svg');
    if (fallback === cssLink.href) return;
    function applyFallback(img) {
      if (!img || img.tagName !== 'IMG' || img.getAttribute('data-no-fallback') === '1' ||
          img.getAttribute('data-fallback-applied') === '1') return;
      var src = img.getAttribute('src') || '';
      if (!src || src === fallback) return;
      img.setAttribute('data-fallback-applied', '1');
      img.src = fallback;
    }
    document.addEventListener('error', function (event) {
      applyFallback(event.target);
    }, true);
    Array.prototype.forEach.call(document.images, function (img) {
      if (img.complete && img.naturalWidth === 0) applyFallback(img);
    });
  }

  /* ---------- Search clear buttons ---------- */
  function initSearchClear() {
    Array.prototype.forEach.call(document.querySelectorAll('[data-search-clear], .search-clear'), function (btn) {
      if (btn.__tastyBound) return;
      btn.__tastyBound = true;
      btn.addEventListener('click', function (event) {
        event.preventDefault();
        var target = btn.getAttribute('data-target');
        var input = target ? document.querySelector(target) : null;
        if (!input) {
          var scope = btn.closest('.input-group') || btn.parentElement;
          input = scope ? scope.querySelector('input[type="search"], input[type="text"]') : null;
        }
        if (input) {
          input.value = '';
          input.focus();
          input.dispatchEvent(new Event('input', { bubbles: true }));
        }
      });
    });
  }

  onReady(function () {
    initQuantity();
    initAutoSubmit();
    initImagePreview();
    initAddToCart();
    initConfirm();
    initAutoDismiss();
    initRatings();
    initSidebar();
    initImageFallbacks();
    initSearchClear();
  });
})();
