/* Trang Môn học, tiết, phòng: tab, tìm kiếm, đánh dấu dòng chưa lưu, thời lượng tiết */
(function () {
  var root = document.querySelector('.cat');
  if (!root) return;
  var $$ = function (s, el) { return Array.prototype.slice.call((el || root).querySelectorAll(s)); };
  var panels = $$('.cat-panel'), tabs = $$('.cat-tabs a');

  function show(id) {
    if (!panels.some(function (p) { return p.id === id; })) return false;
    panels.forEach(function (p) { p.classList.toggle('is-off', p.id !== id); });
    tabs.forEach(function (t) {
      if (t.hash === '#' + id) t.setAttribute('aria-current', 'true');
      else t.removeAttribute('aria-current');
    });
    try { sessionStorage.setItem('cat-tab', id); } catch (e) {}
    return true;
  }
  tabs.forEach(function (t) {
    t.addEventListener('click', function (e) {
      e.preventDefault();
      show(t.hash.slice(1));
      history.replaceState(null, '', t.hash);
    });
  });
  var saved = null;
  try { saved = sessionStorage.getItem('cat-tab'); } catch (e) {}
  if (!show(location.hash.slice(1)) && !show(saved)) show('mon');
  window.addEventListener('hashchange', function () { show(location.hash.slice(1)); });

  // Tìm kiếm không phân biệt dấu
  function plain(s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd'); }
  $$('[data-search]').forEach(function (box) {
    var panel = box.closest('.cat-panel');
    box.addEventListener('input', function () {
      var q = plain(box.value.trim()), found = 0;
      $$('.adm-cat-row:not(.adm-cat-row--head):not(.adm-cat-row--new)', panel).forEach(function (row) {
        var code = row.querySelector('.adm-cat-code');
        var name = row.querySelector('[name=name]');
        var ok = plain((code ? code.textContent : '') + ' ' + name.value).indexOf(q) > -1;
        row.classList.toggle('is-hidden', !ok);
        if (ok) found++;
      });
      panel.querySelector('[data-empty]').hidden = found > 0 || !q;
    });
  });

  $$('[data-focus]').forEach(function (a) {
    a.addEventListener('click', function (e) {
      e.preventDefault();
      var row = root.querySelector(a.getAttribute('href'));
      row.scrollIntoView({ block: 'center' });
      row.querySelector('[name=code]').focus({ preventScroll: true });
    });
  });

  // Viền nổi cho dòng đã sửa nhưng chưa bấm Lưu
  function changed(el) {
    if (el.type === 'checkbox') return el.checked !== el.defaultChecked;
    if (el.tagName === 'SELECT') return Array.prototype.some.call(el.options, function (o, i) {
      var def = el.querySelector('option[selected]');
      return o.selected && (def ? o !== def : i !== 0);
    });
    return el.value !== el.defaultValue;
  }
  function duration(row) {
    var out = row.querySelector('[data-duration]');
    if (!out) return;
    var m = ['start_time', 'end_time'].map(function (n) {
      var v = row.querySelector('[name=' + n + ']').value.split(':');
      return v[0] * 60 + +v[1];
    });
    var d = m[1] - m[0];
    out.textContent = d > 0 ? d + ' phút' : 'Giờ kết thúc phải sau giờ bắt đầu';
    out.classList.toggle('is-bad', !(d > 0));
  }
  $$('.adm-cat-row:not(.adm-cat-row--new):not([aria-hidden])').forEach(function (row) {
    duration(row);
    row.addEventListener('input', function () {
      row.classList.toggle('is-dirty', $$('input,select', row).some(changed));
      duration(row);
    });
  });
})();
