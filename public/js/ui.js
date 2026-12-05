// Giao diện chung (Thẻ 11 N6): chế độ tối có nút bật tắt, menu thả xuống tự đóng.
// Nạp ở <head> (không defer) để áp giao diện đã lưu trước khi trang được vẽ.
(function () {
  'use strict';

  var KEY = 'theme';
  var root = document.documentElement;

  function stored() {
    try {
      var value = localStorage.getItem(KEY);
      return value === 'dark' || value === 'light' ? value : null;
    } catch (e) {
      return null;
    }
  }

  function remember(value) {
    try {
      localStorage.setItem(KEY, value);
    } catch (e) { /* trình duyệt chặn lưu: bỏ qua, chỉ mất ghi nhớ */ }
  }

  function current() {
    return stored() || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
  }

  var saved = stored();
  if (saved) root.setAttribute('data-theme', saved);

  function syncButtons() {
    var dark = current() === 'dark';
    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
      button.hidden = false;
      button.setAttribute('aria-pressed', String(dark));
    });
  }

  function toggleTheme() {
    var next = current() === 'dark' ? 'light' : 'dark';
    root.setAttribute('data-theme', next);
    remember(next);
    syncButtons();
    document.dispatchEvent(new CustomEvent('themechange', { detail: { theme: next } }));
  }

  function menus() {
    return document.querySelectorAll('details.me-menu, details.tch-user-menu');
  }

  function closeMenus(except, refocus) {
    menus().forEach(function (menu) {
      if (menu === except || !menu.open) return;
      menu.open = false;
      var summary = menu.querySelector('summary');
      if (refocus && summary) summary.focus();
    });
  }

  document.addEventListener('DOMContentLoaded', function () {
    syncButtons();

    document.querySelectorAll('[data-theme-toggle]').forEach(function (button) {
      button.addEventListener('click', toggleTheme);
    });

    matchMedia('(prefers-color-scheme: dark)').addEventListener('change', function () {
      if (!stored()) syncButtons();
    });

    menus().forEach(function (menu) {
      menu.addEventListener('toggle', function () {
        if (menu.open) closeMenus(menu, false);
      });
      menu.addEventListener('click', function (event) {
        if (event.target.closest('a')) menu.open = false;
      });
    });
  });

  document.addEventListener('click', function (event) {
    menus().forEach(function (menu) {
      if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
  });

  document.addEventListener('focusin', function (event) {
    menus().forEach(function (menu) {
      if (menu.open && !menu.contains(event.target)) menu.open = false;
    });
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') closeMenus(null, true);
  });
})();