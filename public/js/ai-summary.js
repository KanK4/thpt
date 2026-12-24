/* Khóa nút khi AI đang viết để không bấm hai lần. */
document.querySelectorAll('[data-ai-form]').forEach(function (form) {
  form.addEventListener('submit', function () {
    var button = form.querySelector('[data-busy]');
    button.disabled = true;
    button.textContent = button.dataset.busy;
  });
});
