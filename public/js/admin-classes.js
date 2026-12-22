(function () {
  var tabs = document.querySelector('[data-tabs]');
  if (tabs) {
    var show = function (name) {
      tabs.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', b.dataset.tab === name); });
      document.querySelectorAll('[data-panel]').forEach(function (p) { p.hidden = p.dataset.panel !== name; });
      try { sessionStorage.setItem('adm.class.tab', name); } catch (e) {}
    };
    var saved = null;
    try { saved = sessionStorage.getItem('adm.class.tab'); } catch (e) {}
    tabs.hidden = false;
    tabs.addEventListener('click', function (e) { if (e.target.dataset.tab) show(e.target.dataset.tab); });
    show(['day', 'lop', 'hs'].indexOf(saved) > -1 ? saved : 'day');
  }

  var form = document.querySelector('[data-assign]');
  if (!form) return;
  var selects = Array.prototype.slice.call(form.querySelectorAll('select'));
  var initial = selects.map(function (s) { return s.value; });
  var others = selects.map(function (s) { return s.querySelector('[data-other]'); });
  var toggle = form.querySelector('[data-all-teachers]');

  // Gỡ hẳn nhóm "môn khác" vì iOS không ẩn được optgroup; giữ lại nếu đang chọn người trong đó.
  function filter() {
    selects.forEach(function (s, i) {
      var g = others[i];
      if (!g) return;
      var value = s.value;
      if (toggle.checked || g.querySelector('option[value="' + value + '"]')) s.appendChild(g);
      else g.remove();
      s.value = value;
    });
  }
  function mark() {
    var n = 0;
    selects.forEach(function (s, i) {
      var changed = s.value !== initial[i];
      s.closest('.cl-subject').classList.toggle('is-changed', changed);
      if (changed) n++;
    });
    form.querySelector('[data-changed]').textContent = n ? n + ' môn chưa lưu' : '';
  }
  form.querySelector('[data-all-wrap]').hidden = false;
  toggle.addEventListener('change', filter);
  form.addEventListener('change', function () { filter(); mark(); });
  filter();
  mark();
})();
