/* Halaman Chats — data dari /template/data/convo.json (ganti dengan endpoint Laravel milikmu). */
(function () {
  var root = document.getElementById('chats'); if (!root) return;
  var $ = function (id) { return document.getElementById(id); };
  var convos = [], selected = null;

  var esc = function (s) { return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); };
  var initials = function (n) { return n.split(' ').map(function (w) { return w[0]; }).join('').slice(0, 2).toUpperCase(); };
  var fmtDay = function (iso) { return new Date(iso).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' }); };
  var fmtTime = function (iso) { return new Date(iso).toLocaleTimeString('en-US', { hour: 'numeric', minute: '2-digit' }); };
  var avatar = function (c, cls) { return '<span class="avatar ' + (cls || '') + '"><img src="' + esc(c.profile) + '" alt="' + esc(c.username) + '" onerror="this.remove()"><span>' + initials(c.fullName) + '</span></span>'; };

  function renderList() {
    var q = $('chat-search').value.toLowerCase();
    var html = convos.filter(function (c) { return c.fullName.toLowerCase().indexOf(q) > -1; }).map(function (c) {
      var m = c.messages[0], last = (m.sender === 'You' ? 'You: ' : '') + m.message;
      return '<button type="button" data-id="' + c.id + '" class="group flex w-full rounded-md px-2 py-2 text-start text-sm hover:bg-accent hover:text-accent-foreground ' + (selected && selected.id === c.id ? 'sm:bg-muted' : '') + '">' +
        '<div class="flex gap-2">' + avatar(c, 'size-8') + '<div><span class="font-medium">' + esc(c.fullName) + '</span>' +
        '<span class="line-clamp-2 block text-ellipsis text-muted-foreground group-hover:text-accent-foreground/90">' + esc(last) + '</span></div></div></button>' +
        '<div class="my-1 h-px bg-border"></div>';
    }).join('');
    $('chat-list').innerHTML = html || '<p class="p-3 text-sm text-muted-foreground">No chats found.</p>';
  }

  function renderConversation() {
    var c = selected; if (!c) return;
    $('chat-avatar').src = c.profile; $('chat-avatar').style.display = '';
    $('chat-avatar').onerror = function () { this.style.display = 'none'; };
    $('chat-initials').textContent = initials(c.fullName);
    $('chat-name').textContent = c.fullName; $('chat-title').textContent = c.title;
    var groups = [], idx = {};
    c.messages.forEach(function (m) {
      var k = fmtDay(m.timestamp);
      if (!(k in idx)) { idx[k] = groups.length; groups.push({ key: k, msgs: [] }); }
      groups[idx[k]].msgs.push(m);
    });
    $('chat-messages').innerHTML = groups.map(function (g) {
      return g.msgs.map(function (m) {
        var me = m.sender === 'You';
        return '<div class="max-w-72 px-3 py-2 break-words shadow-lg ' + (me ? 'self-end rounded-[16px_16px_0_16px] bg-primary/90 text-primary-foreground/75' : 'self-start rounded-[16px_16px_16px_0] bg-muted') + '">' +
          esc(m.message) + '<span class="mt-1 block text-xs font-light italic text-foreground/75 ' + (me ? 'text-end text-primary-foreground/85' : '') + '">' + fmtTime(m.timestamp) + '</span></div>';
      }).join('') + '<div class="text-center text-xs">' + g.key + '</div>';
    }).join('');
  }

  function select(c) {
    selected = c;
    var panel = $('chat-panel');
    panel.style.display = '';
    $('chat-empty').classList.remove('sm:flex'); $('chat-empty').classList.add('hidden');
    panel.classList.remove('max-sm:hidden');
    panel.classList.add('max-sm:absolute', 'max-sm:inset-0', 'max-sm:z-50', 'max-sm:rounded-none');
    renderList(); renderConversation();
    if (window.lucide) lucide.createIcons();
  }

  $('chat-list').addEventListener('click', function (e) {
    var b = e.target.closest('[data-id]'); if (!b) return;
    select(convos.filter(function (c) { return c.id === b.dataset.id; })[0]);
  });
  $('chat-search').addEventListener('input', renderList);
  $('chat-back').addEventListener('click', function () {
    var panel = $('chat-panel');
    panel.classList.add('max-sm:hidden');
    panel.classList.remove('max-sm:absolute', 'max-sm:inset-0', 'max-sm:z-50');
  });
  $('chat-form').addEventListener('submit', function (e) {
    e.preventDefault();
    var v = $('chat-input').value.trim(); if (!v || !selected) return;
    selected.messages.unshift({ sender: 'You', message: v, timestamp: new Date().toISOString() });
    $('chat-input').value = ''; renderConversation(); renderList();
  });
  $('new-chat-list').addEventListener('click', function (e) {
    var b = e.target.closest('[data-id]'); if (!b) return;
    document.getElementById('new-chat').close();
    select(convos.filter(function (c) { return c.id === b.dataset.id; })[0]);
  });

  fetch(root.dataset.src).then(function (r) { return r.json(); }).then(function (d) {
    convos = d.conversations;
    $('new-chat-list').innerHTML = convos.map(function (c) {
      return '<button type="button" data-id="' + c.id + '" class="flex w-full items-center gap-3 rounded-md p-2 text-start text-sm hover:bg-accent">' + avatar(c, 'size-8') + '<div><div class="font-medium">' + esc(c.fullName) + '</div><div class="text-xs text-muted-foreground">' + esc(c.title) + '</div></div></button>';
    }).join('');
    renderList();
    if (window.lucide) lucide.createIcons();
  });
})();
