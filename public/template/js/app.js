/* ==========================================================================
   Admin Template — vanilla JS (tanpa React, tanpa npm).
   Semua interaksi digerakkan lewat atribut data-*.
   ========================================================================== */
(function () {
  'use strict';

  var $ = function (s, r) { return (r || document).querySelector(s); };
  var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
  var store = {
    get: function (k, d) { try { var v = localStorage.getItem(k); return v === null ? d : v; } catch (e) { return d; } },
    set: function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} },
    del: function (k) { try { localStorage.removeItem(k); } catch (e) {} }
  };
  var isMobile = function () { return window.matchMedia('(max-width: 767px)').matches; };
  var icons = function () { if (window.lucide) window.lucide.createIcons(); };

  /* ------------------------------------------------------------------ Theme */
  var DEFAULTS = { theme: 'system', variant: 'inset', collapsible: 'icon', font: 'inter', dir: 'ltr' };
  var mql = window.matchMedia('(prefers-color-scheme: dark)');

  function applyTheme(mode) {
    var dark = mode === 'dark' || (mode === 'system' && mql.matches);
    document.documentElement.classList.toggle('dark', dark);
    var meta = $('meta[name="theme-color"]');
    if (meta) meta.setAttribute('content', dark ? '#020617' : '#fff');
  }
  function setTheme(mode) { store.set('theme', mode); applyTheme(mode); syncConfigUI(); document.dispatchEvent(new CustomEvent('themechange')); }
  mql.addEventListener('change', function () { if (store.get('theme', 'system') === 'system') { applyTheme('system'); document.dispatchEvent(new CustomEvent('themechange')); } });
  applyTheme(store.get('theme', DEFAULTS.theme));

  function applyFont(f) {
    document.documentElement.classList.remove('font-inter', 'font-manrope', 'font-system');
    document.documentElement.classList.add('font-' + f);
  }
  applyFont(store.get('font', DEFAULTS.font));
  document.documentElement.dir = store.get('dir', DEFAULTS.dir);

  /* ---------------------------------------------------------------- Sidebar */
  var shell = $('#app-shell');
  function setShell(attr, val) { if (shell) shell.setAttribute('data-' + attr, val); }
  if (shell) {
    setShell('variant', store.get('layout_variant', DEFAULTS.variant));
    setShell('collapsible', store.get('layout_collapsible', DEFAULTS.collapsible));
    setShell('state', store.get('sidebar_state', 'expanded') === 'false' ? 'collapsed' : 'expanded');
  }
  function toggleSidebar() {
    if (!shell) return;
    if (isMobile()) {
      shell.setAttribute('data-mobile-open', shell.getAttribute('data-mobile-open') === 'true' ? 'false' : 'true');
    } else {
      var next = shell.getAttribute('data-state') === 'expanded' ? 'collapsed' : 'expanded';
      shell.setAttribute('data-state', next);
      store.set('sidebar_state', next === 'expanded' ? 'true' : 'false');
    }
  }
  function closeMobileSidebar() { if (shell) shell.setAttribute('data-mobile-open', 'false'); }

  document.addEventListener('keydown', function (e) {
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'b') { e.preventDefault(); toggleSidebar(); }
    if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') { e.preventDefault(); openDialog('command-dialog'); }
    if (e.key === 'Escape') { closeAllDropdowns(); closePopup(); closeMobileSidebar(); }
  });

  /* header shadow on scroll */
  var header = $('.app-header');
  if (header) {
    var onScroll = function () {
      var y = document.documentElement.scrollTop || document.body.scrollTop;
      header.classList.toggle('is-scrolled', y > 10 && header.hasAttribute('data-fixed'));
    };
    document.addEventListener('scroll', onScroll, { passive: true });
  }

  /* -------------------------------------------------------------- Dropdowns */
  function closeAllDropdowns(except) {
    $$('.dropdown[data-open="true"]').forEach(function (d) { if (d !== except) d.removeAttribute('data-open'); });
  }

  /* ------------------------------------------------------------------ Dialog */
  function openDialog(id) {
    var d = document.getElementById(id);
    if (d && typeof d.showModal === 'function' && !d.open) { d.showModal(); var f = $('[autofocus]', d); if (f) f.focus(); }
  }
  function closeDialog(el) { var d = el.closest ? el.closest('dialog') : el; if (d && d.open) d.close(); }

  /* ------------------------------------------------------------------- Toast */
  function toast(msg, opts) {
    opts = opts || {};
    var box = $('#toaster');
    if (!box) { box = document.createElement('div'); box.id = 'toaster'; document.body.appendChild(box); }
    var t = document.createElement('div');
    t.className = 'toast toast-' + (opts.type || 'info');
    var title = document.createElement('div');
    title.style.fontWeight = '500';
    title.textContent = msg;
    t.appendChild(title);
    if (opts.data) { var pre = document.createElement('pre'); pre.textContent = JSON.stringify(opts.data, null, 2); t.appendChild(pre); }
    box.appendChild(t);
    setTimeout(function () { t.style.opacity = '0'; t.style.transition = 'opacity .3s'; setTimeout(function () { t.remove(); }, 300); }, opts.duration || 4000);
  }
  window.toast = toast;

  /* --------------------------------------------- Popup for collapsed sidebar */
  var popup = null;
  function closePopup() { if (popup) { popup.remove(); popup = null; } }
  function openPopup(trigger, item) {
    closePopup();
    popup = document.createElement('div');
    popup.id = 'sb-popup';
    var lbl = document.createElement('div'); lbl.className = 'dropdown-label'; lbl.textContent = item.getAttribute('data-title') || '';
    var sep = document.createElement('div'); sep.className = 'dropdown-sep';
    popup.appendChild(lbl); popup.appendChild(sep);
    $$('.sb-sub a', item).forEach(function (a) {
      var c = a.cloneNode(true);
      c.className = 'dropdown-item' + (a.getAttribute('data-active') === 'true' ? ' is-active' : '');
      c.removeAttribute('data-active');
      popup.appendChild(c);
    });
    document.body.appendChild(popup);
    var r = trigger.getBoundingClientRect();
    popup.style.left = (r.right + 8) + 'px';
    popup.style.top = r.top + 'px';
    icons();
  }

  /* -------------------------------------------------------- Global click bus */
  document.addEventListener('click', function (e) {
    var t = e.target;

    // sidebar toggle
    if (t.closest('[data-sidebar-toggle]')) { toggleSidebar(); return; }
    if (t.closest('#sb-overlay')) { closeMobileSidebar(); return; }
    if (t.closest('.sb-rail')) { toggleSidebar(); return; }
    if (t.closest('.sb a[href]') && isMobile()) closeMobileSidebar();

    // collapsible (sidebar & lainnya)
    var ct = t.closest('[data-collapsible-trigger]');
    if (ct) {
      var item = ct.closest('[data-collapsible]');
      if (item) {
        var collapsedIcon = shell && shell.getAttribute('data-state') === 'collapsed' &&
          shell.getAttribute('data-collapsible') === 'icon' && !isMobile() && item.closest('.sb');
        if (collapsedIcon) { openPopup(ct, item); return; }
        item.setAttribute('data-state', item.getAttribute('data-state') === 'open' ? 'closed' : 'open');
      }
      return;
    }
    if (popup && !t.closest('#sb-popup')) closePopup();

    // dropdown
    var dt = t.closest('[data-dropdown-trigger]');
    if (dt) {
      var dd = dt.closest('.dropdown');
      var willOpen = dd.getAttribute('data-open') !== 'true';
      closeAllDropdowns(dd);
      if (willOpen) dd.setAttribute('data-open', 'true'); else dd.removeAttribute('data-open');
      return;
    }
    if (t.closest('.dropdown-item') && !t.closest('[data-keep-open]')) closeAllDropdowns();
    else if (!t.closest('.dropdown')) closeAllDropdowns();

    // theme
    var th = t.closest('[data-set-theme]');
    if (th) { setTheme(th.getAttribute('data-set-theme')); }

    // config drawer buttons: data-config="variant|collapsible|font|dir" data-value
    var cfg = t.closest('[data-config]');
    if (cfg) { applyConfig(cfg.getAttribute('data-config'), cfg.getAttribute('data-value')); }
    var rst = t.closest('[data-config-reset]');
    if (rst) { resetConfig(rst.getAttribute('data-config-reset')); }

    // SJ-HRC advanced filters
    var filterToggle = t.closest('[data-filter-toggle]');
    if (filterToggle) {
      var filterPanel = document.getElementById(filterToggle.getAttribute('aria-controls'));
      if (filterPanel) {
        var willExpand = filterToggle.getAttribute('aria-expanded') !== 'true';
        filterToggle.setAttribute('aria-expanded', willExpand ? 'true' : 'false');
        filterPanel.hidden = !willExpand;
      }
      return;
    }

    // dialog
    var od = t.closest('[data-dialog-open]');
    if (od) {
      var did = od.getAttribute('data-dialog-open');
      var dlg = document.getElementById(did);
      if (dlg) {
        // isi data baris ke dialog (untuk edit / delete)
        var payload = od.getAttribute('data-payload');
        if (payload) { try { fillDialog(dlg, JSON.parse(payload)); } catch (err) {} }
        openDialog(did);
      }
      return;
    }
    if (t.closest('[data-dialog-close]')) { closeDialog(t); return; }
    if (t.tagName === 'DIALOG') { // klik backdrop
      var rc = t.getBoundingClientRect();
      if (e.clientX < rc.left || e.clientX > rc.right || e.clientY < rc.top || e.clientY > rc.bottom) t.close();
    }

    // tabs
    var tab = t.closest('[data-tab-trigger]');
    if (tab && !tab.disabled) {
      var root = tab.closest('[data-tabs]');
      var name = tab.getAttribute('data-tab-trigger');
      $$('[data-tab-trigger]', root).forEach(function (b) {
        b.setAttribute('data-state', b === tab ? 'active' : 'inactive');
        b.setAttribute('aria-selected', b === tab ? 'true' : 'false');
      });
      $$('[data-tab-panel]', root).forEach(function (p) { p.hidden = p.getAttribute('data-tab-panel') !== name; });
      document.dispatchEvent(new CustomEvent('tabchange', { detail: name }));
      return;
    }

    // switch
    var sw = t.closest('.switch');
    if (sw && !sw.disabled) {
      var on = sw.getAttribute('aria-checked') !== 'true';
      sw.setAttribute('aria-checked', on ? 'true' : 'false');
      var hid = sw.nextElementSibling;
      if (hid && hid.tagName === 'INPUT' && hid.type === 'hidden') hid.value = on ? '1' : '0';
      return;
    }

    // password toggle
    var pw = t.closest('[data-password-toggle]');
    if (pw) {
      var inp = pw.parentElement.querySelector('input');
      var show = inp.type === 'password';
      inp.type = show ? 'text' : 'password';
      pw.innerHTML = '<i data-lucide="' + (show ? 'eye-off' : 'eye') + '"></i>';
      icons();
      return;
    }

    // go back
    if (t.closest('[data-go-back]')) { history.back(); return; }

    // toast demo
    var td = t.closest('[data-toast]');
    if (td) { toast(td.getAttribute('data-toast')); }
  });

  function fillDialog(dlg, data) {
    Object.keys(data).forEach(function (k) {
      var el = dlg.querySelector('[name="' + k + '"]');
      if (el) el.value = data[k];
      var out = dlg.querySelector('[data-fill="' + k + '"]');
      if (out) out.textContent = data[k];
    });
    var title = dlg.querySelector('[data-dialog-title]');
    if (title && data._title) title.textContent = data._title;
  }

  /* ----------------------------------------------------- Theme / config UI */
  function applyConfig(key, val) {
    if (key === 'theme') return setTheme(val);
    if (key === 'variant') { store.set('layout_variant', val); setShell('variant', val); }
    if (key === 'collapsible') {
      store.set('layout_collapsible', val); setShell('collapsible', val);
      if (val === 'none') { setShell('state', 'expanded'); store.set('sidebar_state', 'true'); }
    }
    if (key === 'font') { store.set('font', val); applyFont(val); }
    if (key === 'dir') { store.set('dir', val); document.documentElement.dir = val; }
    syncConfigUI();
  }
  function resetConfig(group) {
    if (group === 'theme') return setTheme(DEFAULTS.theme);
    if (group === 'sidebar') { applyConfig('variant', DEFAULTS.variant); }
    if (group === 'layout') { applyConfig('collapsible', DEFAULTS.collapsible); }
    if (group === 'dir') { applyConfig('dir', DEFAULTS.dir); }
    if (group === 'font') { applyConfig('font', DEFAULTS.font); }
  }
  function currentConfig(key) {
    if (key === 'theme') return store.get('theme', DEFAULTS.theme);
    if (key === 'variant') return store.get('layout_variant', DEFAULTS.variant);
    if (key === 'collapsible') return store.get('layout_collapsible', DEFAULTS.collapsible);
    if (key === 'font') return store.get('font', DEFAULTS.font);
    if (key === 'dir') return store.get('dir', DEFAULTS.dir);
  }
  function syncConfigUI() {
    $$('[data-config]').forEach(function (b) {
      var on = currentConfig(b.getAttribute('data-config')) === b.getAttribute('data-value');
      b.setAttribute('aria-checked', on ? 'true' : 'false');
      b.classList.toggle('ring-2', on);
      b.classList.toggle('ring-primary', on);
    });
    $$('input[type=radio][data-config]').forEach(function (r) {
      r.checked = currentConfig(r.getAttribute('data-config')) === r.getAttribute('data-value');
    });
    $$('select[data-config-select]').forEach(function (s) { s.value = currentConfig(s.getAttribute('data-config-select')); });
  }
  document.addEventListener('change', function (e) {
    var s = e.target.closest && e.target.closest('select[data-config-select]');
    if (s) applyConfig(s.getAttribute('data-config-select'), s.value);
    var r = e.target.closest && e.target.closest('input[type=radio][data-config]');
    if (r) applyConfig(r.getAttribute('data-config'), r.getAttribute('data-value'));
  });

  /* ------------------------------------------------------ Command palette */
  function initCommand() {
    var dlg = $('#command-dialog');
    if (!dlg) return;
    var input = $('input', dlg), list = $('#command-list', dlg);
    var links = $$('[data-nav-link]').map(function (a) {
      return { title: a.getAttribute('data-nav-link'), href: a.getAttribute('href'), group: a.getAttribute('data-nav-group') || 'General', icon: a.getAttribute('data-nav-icon') || 'arrow-right' };
    });
    var actions = [
      { title: 'Light', act: 'light', icon: 'sun' }, { title: 'Dark', act: 'dark', icon: 'moon' }, { title: 'System', act: 'system', icon: 'laptop' }
    ];
    var sel = 0;
    function render(q) {
      q = (q || '').toLowerCase();
      var html = '', n = 0, groups = {};
      links.forEach(function (l) { if (l.title.toLowerCase().indexOf(q) > -1) (groups[l.group] = groups[l.group] || []).push(l); });
      Object.keys(groups).forEach(function (g) {
        html += '<div class="cmd-group"><div class="cmd-heading">' + g + '</div>';
        groups[g].forEach(function (l) { html += '<a class="cmd-item" href="' + l.href + '"><i data-lucide="' + l.icon + '"></i>' + l.title + '</a>'; n++; });
        html += '</div>';
      });
      var acts = actions.filter(function (a) { return a.title.toLowerCase().indexOf(q) > -1; });
      if (acts.length) {
        html += '<div class="cmd-group"><div class="cmd-heading">Theme</div>';
        acts.forEach(function (a) { html += '<button type="button" class="cmd-item" data-set-theme="' + a.act + '" data-dialog-close><i data-lucide="' + a.icon + '"></i>' + a.title + '</button>'; n++; });
        html += '</div>';
      }
      if (!n) html = '<div style="padding:1.5rem;text-align:center;font-size:.875rem">No results found.</div>';
      list.innerHTML = html; sel = 0; mark(); icons();
    }
    function items() { return $$('.cmd-item', list); }
    function mark() { items().forEach(function (el, i) { el.setAttribute('aria-selected', i === sel ? 'true' : 'false'); }); }
    input.addEventListener('input', function () { render(input.value); });
    input.addEventListener('keydown', function (e) {
      var it = items();
      if (e.key === 'ArrowDown') { e.preventDefault(); sel = Math.min(sel + 1, it.length - 1); mark(); it[sel] && it[sel].scrollIntoView({ block: 'nearest' }); }
      if (e.key === 'ArrowUp') { e.preventDefault(); sel = Math.max(sel - 1, 0); mark(); it[sel] && it[sel].scrollIntoView({ block: 'nearest' }); }
      if (e.key === 'Enter' && it[sel]) { e.preventDefault(); it[sel].click(); }
    });
    dlg.addEventListener('close', function () { input.value = ''; render(''); });
    render('');
  }

  /* ------------------------------------------------------------ Form helper */
  function validate(form) {
    var ok = true;
    $$('[data-rules]', form).forEach(function (el) {
      var rules = el.getAttribute('data-rules').split('|'), label = el.getAttribute('data-label') || el.name, msg = '';
      var v = (el.value || '').trim();
      rules.forEach(function (r) {
        if (msg) return;
        var p = r.split(':');
        if (p[0] === 'required' && !v) msg = 'Please enter your ' + label.toLowerCase() + '.';
        else if (p[0] === 'email' && v && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) msg = 'Invalid email address.';
        else if (p[0] === 'min' && v && v.length < +p[1]) msg = label + ' must be at least ' + p[1] + ' characters long.';
        else if (p[0] === 'same' && v !== (form.querySelector('[name="' + p[1] + '"]') || {}).value) msg = "Passwords don't match.";
      });
      var out = form.querySelector('[data-error-for="' + el.name + '"]');
      if (out) { out.textContent = msg; out.hidden = !msg; }
      el.setAttribute('aria-invalid', msg ? 'true' : 'false');
      if (msg) ok = false;
    });
    return ok;
  }

  function showAjaxFormError(form, message) {
    var feedback = $('[data-ajax-form-error]', form);
    if (!feedback) {
      feedback = document.createElement('div');
      feedback.setAttribute('data-ajax-form-error', '');
      feedback.setAttribute('role', 'alert');
      feedback.className = 'mb-3 rounded-lg border border-destructive/20 bg-destructive/10 p-3 text-sm text-destructive';
      form.prepend(feedback);
    }
    feedback.textContent = message;
    toast(message, { type: 'error' });
  }

  var pendingAjaxConfirmation = null;
  var ajaxConfirmDialog = $('#ajax-confirm-dialog');
  if (ajaxConfirmDialog) {
    ajaxConfirmDialog.addEventListener('close', function () {
      pendingAjaxConfirmation = null;
    });
  }

  function requestAjaxFormConfirmation(form) {
    var message = $('[data-confirm-message]', ajaxConfirmDialog);
    if (!ajaxConfirmDialog || !message) {
      toast('Dialog konfirmasi tidak tersedia.', { type: 'error' });
      return;
    }

    message.textContent = form.getAttribute('data-confirm') || 'Lanjutkan tindakan ini?';
    pendingAjaxConfirmation = form;
    openDialog(ajaxConfirmDialog.id);
  }

  function submitAjaxForm(form) {
    var submitButton = $('button[type=submit]', form);
    if (submitButton) submitButton.disabled = true;

    fetch(form.action, {
      method: 'POST',
      body: new FormData(form),
      headers: {
        'X-Requested-With': 'XMLHttpRequest',
        'Accept': 'application/json, text/html'
      }
    }).then(function (response) {
      if (response.status === 422) {
        return response.json().then(function (body) {
          var errors = body.errors || {};
          var message = Object.keys(errors).reduce(function (first, key) {
            return first || (Array.isArray(errors[key]) ? errors[key][0] : errors[key]);
          }, '') || body.message || 'Periksa kembali data yang dimasukkan.';
          showAjaxFormError(form, message);
        });
      }

      if (!response.ok) throw new Error('Permintaan gagal dengan status ' + response.status + '.');

      return response.text().then(function (html) {
        var parsed = new DOMParser().parseFromString(html, 'text/html');
        var nextContent = parsed.getElementById('content');
        var currentContent = document.getElementById('content');

        if (!nextContent || !currentContent) {
          window.location.assign(response.url);
          return;
        }

        var activeTab = currentContent.querySelector('[data-tab-trigger][data-state="active"]');
        var activeTabName = activeTab ? activeTab.getAttribute('data-tab-trigger') : null;
        currentContent.replaceWith(nextContent);
        icons();

        var notice = nextContent.querySelector('[data-ajax-toast]');
        if (notice) {
          toast(notice.textContent.trim(), { type: notice.getAttribute('data-toast-type') || 'success' });
          notice.remove();
        }

        if (activeTabName) {
          var nextTab = nextContent.querySelector('[data-tab-trigger="' + activeTabName + '"]');
          if (nextTab) nextTab.click();
        }

        document.dispatchEvent(new CustomEvent('ajax:content-updated'));
      });
    }).catch(function (error) {
      showAjaxFormError(form, error.message || 'Terjadi kesalahan saat menyimpan data.');
    }).finally(function () {
      if (submitButton && submitButton.isConnected) submitButton.disabled = false;
    });
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (form.matches && form.matches('form[data-ajax-form]')) {
      if (e.defaultPrevented) return;
      e.preventDefault();
      if (form.hasAttribute('data-confirm')) {
        requestAjaxFormConfirmation(form);
        return;
      }
      submitAjaxForm(form);
      return;
    }
    if (!form.matches || !form.matches('form[data-demo]')) return;
    e.preventDefault();
    if (!validate(form)) return;
    var data = {};
    new FormData(form).forEach(function (v, k) { if (k !== '_token') data[k] = /password/i.test(k) ? '********' : v; });

    var redirect = form.getAttribute('data-redirect');
    var msg = form.getAttribute('data-success') || 'You submitted the following values:';
    var btn = $('button[type=submit]', form);
    if (redirect && btn) {
      btn.disabled = true;
      toast(msg);
      setTimeout(function () { window.location.href = redirect; }, 900);
    } else {
      toast(msg, { data: data });
      var dlg = form.closest('dialog'); if (dlg) dlg.close();
    }
  });
  document.addEventListener('click', function (e) {
    var confirmButton = e.target.closest('[data-confirm-submit]');
    if (!confirmButton) return;

    var form = pendingAjaxConfirmation;
    pendingAjaxConfirmation = null;
    closeDialog(confirmButton);

    if (form && form.isConnected) submitAjaxForm(form);
  });

  // hapus pesan error saat mengetik
  document.addEventListener('input', function (e) {
    var el = e.target; if (!el.hasAttribute || !el.hasAttribute('data-rules')) return;
    var out = el.form && el.form.querySelector('[data-error-for="' + el.name + '"]');
    if (out && !out.hidden) validate(el.form);
  });

  /* ------------------------------------------------------------- OTP input */
  $$('[data-otp]').forEach(function (box) {
    var cells = $$('input[data-otp-cell]', box), hidden = $('input[type=hidden]', box);
    function sync() { hidden.value = cells.map(function (c) { return c.value; }).join(''); }
    cells.forEach(function (c, i) {
      c.addEventListener('input', function () { c.value = c.value.replace(/\D/g, '').slice(-1); if (c.value && cells[i + 1]) cells[i + 1].focus(); sync(); });
      c.addEventListener('keydown', function (e) { if (e.key === 'Backspace' && !c.value && cells[i - 1]) cells[i - 1].focus(); });
      c.addEventListener('paste', function (e) {
        var txt = (e.clipboardData.getData('text') || '').replace(/\D/g, '').slice(0, cells.length);
        if (!txt) return; e.preventDefault();
        txt.split('').forEach(function (ch, k) { cells[k].value = ch; });
        (cells[Math.min(txt.length, cells.length - 1)]).focus(); sync();
      });
    });
  });

  /* ============================================================ Data tables */
  function initTable(root) {
    var body = $('tbody', root), rows = $$('tr[data-row]', body);
    var size = +(root.getAttribute('data-page-size') || 10), page = 0, sortKey = null, sortDir = 1;
    var search = $('[data-table-search]', root), filters = $$('[data-table-filter]', root);
    var info = $('[data-table-info]', root), pager = $('[data-table-pager]', root);
    var sizeSel = $('[data-table-size]', root), empty = $('[data-table-empty]', root);
    var all = $('[data-table-select-all]', root);
    var searchKeys = (search && search.getAttribute('data-keys') || 'search').split(',');

    function visibleRows() {
      var q = search ? search.value.toLowerCase().trim() : '';
      var res = rows.filter(function (r) {
        if (q && !searchKeys.some(function (k) { return (r.getAttribute('data-' + k) || '').toLowerCase().indexOf(q) > -1; })) return false;
        return filters.every(function (f) {
          var sel = $$('input:checked', f).map(function (i) { return i.value; });
          return !sel.length || sel.indexOf(r.getAttribute('data-' + f.getAttribute('data-table-filter'))) > -1;
        });
      });
      if (sortKey) res.sort(function (a, b) {
        var x = a.getAttribute('data-sort-' + sortKey) || '', y = b.getAttribute('data-sort-' + sortKey) || '';
        var nx = parseFloat(x), ny = parseFloat(y);
        return (isNaN(nx) || isNaN(ny) ? x.localeCompare(y) : nx - ny) * sortDir;
      });
      return res;
    }
    function render() {
      var vis = visibleRows(), pages = Math.max(1, Math.ceil(vis.length / size));
      page = Math.min(page, pages - 1);
      rows.forEach(function (r) { r.hidden = true; });
      vis.slice(page * size, page * size + size).forEach(function (r) { r.hidden = false; body.appendChild(r); });
      if (empty) empty.hidden = vis.length > 0;
      var sel = rows.filter(function (r) { return r.getAttribute('data-selected') === 'true'; }).length;
      if (info) info.textContent = sel + ' of ' + vis.length + ' row(s) selected.';
      if (pager) {
        $('[data-page-label]', pager).textContent = 'Page ' + (page + 1) + ' of ' + pages;
        $('[data-page="first"]', pager).disabled = page === 0;
        $('[data-page="prev"]', pager).disabled = page === 0;
        $('[data-page="next"]', pager).disabled = page >= pages - 1;
        $('[data-page="last"]', pager).disabled = page >= pages - 1;
      }
      if (all) {
        var shown = $$('tr[data-row]:not([hidden])', body);
        all.checked = shown.length > 0 && shown.every(function (r) { return r.getAttribute('data-selected') === 'true'; });
      }
      var bulk = $('[data-bulk-bar]', root); if (bulk) { bulk.hidden = sel === 0; var c = $('[data-bulk-count]', bulk); if (c) c.textContent = sel; }
    }
    if (search) search.addEventListener('input', function () { page = 0; render(); });
    filters.forEach(function (f) { f.addEventListener('change', function () { page = 0; render(); }); });
    if (sizeSel) sizeSel.addEventListener('change', function () { size = +sizeSel.value; page = 0; render(); });
    if (pager) pager.addEventListener('click', function (e) {
      var b = e.target.closest('[data-page]'); if (!b) return;
      var pages = Math.max(1, Math.ceil(visibleRows().length / size)), m = b.getAttribute('data-page');
      page = m === 'first' ? 0 : m === 'prev' ? page - 1 : m === 'next' ? page + 1 : pages - 1; render();
    });
    root.addEventListener('click', function (e) {
      var s = e.target.closest('[data-sort]');
      if (s) { var k = s.getAttribute('data-sort'); sortDir = sortKey === k ? -sortDir : 1; sortKey = k; render(); return; }
      var reset = e.target.closest('[data-table-reset]');
      if (reset) { if (search) search.value = ''; $$('[data-table-filter] input', root).forEach(function (i) { i.checked = false; }); render(); }
    });
    root.addEventListener('change', function (e) {
      var cb = e.target;
      if (cb.matches('[data-row-select]')) { cb.closest('tr').setAttribute('data-selected', cb.checked ? 'true' : 'false'); render(); }
      if (cb === all) { $$('tr[data-row]:not([hidden])', body).forEach(function (r) { r.setAttribute('data-selected', all.checked ? 'true' : 'false'); var x = $('[data-row-select]', r); if (x) x.checked = all.checked; }); render(); }
    });
    render();
  }
  $$('[data-table]').forEach(initTable);

  /* ----------------------------------------------------------- Apps filter */
  var apps = $('[data-apps]');
  if (apps) {
    var grid = $('[data-apps-grid]', apps), cards = $$('[data-app]', grid);
    var fi = $('[data-apps-search]', apps), ft = $('[data-apps-type]', apps), fs = $('[data-apps-sort]', apps);
    var run = function () {
      var q = fi.value.toLowerCase(), t = ft.value, dir = fs.value === 'desc' ? -1 : 1;
      cards.sort(function (a, b) { return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name')) * dir; });
      cards.forEach(function (c) {
        var conn = c.getAttribute('data-connected') === '1';
        var show = c.getAttribute('data-name').toLowerCase().indexOf(q) > -1 && (t === 'all' || (t === 'connected' ? conn : !conn));
        c.hidden = !show; grid.appendChild(c);
      });
      $('[data-apps-empty]', apps).hidden = cards.some(function (c) { return !c.hidden; });
    };
    [fi, ft, fs].forEach(function (el) { el.addEventListener('input', run); el.addEventListener('change', run); });
    run();
  }

  /* ----------------------------------------------------------------- Boot */
  document.addEventListener('DOMContentLoaded', function () {
    initCommand();
    syncConfigUI();
    icons();
  });
  window.AdminUI = { toast: toast, setTheme: setTheme, icons: icons, openDialog: openDialog };
})();
