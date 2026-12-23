@extends('layouts.admin')

@section('title', 'Thông tin trường')

@section('content')
<h1 class="visually-hidden">Thông tin trường</h1>

{{-- Lỗi nằm ở bag "school" nên layout không tự hiện. --}}
@foreach ($errors->school->all() as $message)
  <div class="alert alert-danger" role="alert">{{ $message }}</div>
@endforeach

<div class="row g-3">
  <div class="col-12 col-lg-5">
    <section class="tch-card h-100" aria-labelledby="h-logo">
      <h2 class="h5 fw-bold" id="h-logo">Ảnh trường</h2>
      <form class="text-center" method="POST" action="{{ route('school.logo.store') }}" enctype="multipart/form-data">
        @csrf
        <label class="school-drop" for="school_logo">
          <img id="school-preview" alt="Ảnh trường" @if ($school->logo_path) src="{{ route('school.logo', ['v' => substr(basename($school->logo_path), 0, 8)]) }}" @else hidden @endif>
          <b>Chọn ảnh trường</b>
          <span id="school-file" aria-live="polite">Chưa chọn ảnh</span>
        </label>
        <input class="visually-hidden" id="school_logo" name="school_logo" type="file" accept="image/jpeg,image/png,image/webp" required>
        <p class="small text-secondary my-2">JPG, PNG hoặc WebP, tối đa 2 MB. Nên dùng ảnh vuông.</p>
        <button class="btn btn-primary w-100" type="submit" id="logo-submit">Tải ảnh trường lên</button>
      </form>
      @if ($school->logo_path)
        <form class="mt-2" method="POST" action="{{ route('school.logo.destroy') }}" onsubmit="return confirm('Xóa ảnh trường? Góc menu sẽ quay về biểu tượng mũ.');">
          @csrf
          @method('DELETE')
          <button class="btn btn-outline-danger w-100" type="submit">Xóa ảnh trường</button>
        </form>
      @endif
    </section>
  </div>
  <div class="col-12 col-lg-7">
    <section class="tch-card h-100" aria-labelledby="h-name">
      <h2 class="h5 fw-bold" id="h-name">Tên trường</h2>
      <form method="POST" action="{{ route('school.update') }}">
        @csrf
        @method('PUT')
        <label class="form-label" for="school_name">Tên hiển thị trên toàn hệ thống</label>
        <input class="form-control mb-3" id="school_name" name="school_name" maxlength="150" required value="{{ old('school_name', $school->name) }}">
        <button class="btn btn-primary" type="submit" id="name-submit">Lưu tên trường</button>
      </form>

      <h3 class="h6 fw-bold mt-4">Xem trước góc menu</h3>
      <div class="school-demo" aria-hidden="true">
        <span class="school-mark">
          <img id="demo-img" alt="" @if ($school->logo_path) src="{{ route('school.logo', ['v' => substr(basename($school->logo_path), 0, 8)]) }}" @else hidden @endif>
          <svg class="i" id="demo-cap" @if ($school->logo_path) style="display:none" @endif><use href="#cap"/></svg>
        </span>
        <span class="school-demo-text"><b id="demo-name">{{ preg_replace('/^Trường\s+/u', '', $school->name) }}</b><small>Quản trị</small></span>
      </div>
    </section>
  </div>
</div>

<style>
  .school-drop{display:flex;flex-direction:column;align-items:center;gap:.35rem;padding:1.25rem;border:2px dashed #9aa3b5;border-radius:14px;cursor:pointer;overflow-wrap:anywhere;transition:border-color .2s}
  .school-drop:hover,.school-drop:has(+ input:focus-visible),form:focus-within .school-drop{border-color:#2b4fd8}
  .school-drop img{width:128px;height:128px;object-fit:cover;border-radius:24px}
  .school-drop img[hidden]{display:none}
  .school-drop.is-over{border-color:#2b4fd8;background:rgba(43,79,216,.08)}
  .school-demo{display:flex;align-items:center;gap:.75rem;padding:.9rem 1rem;border:1px solid rgba(128,140,170,.3);border-radius:14px}
  .school-mark{flex:none;display:grid;place-items:center;width:48px;height:48px;border-radius:14px;overflow:hidden;background:#2b4fd8;color:#fff}
  .school-mark img{width:100%;height:100%;object-fit:cover}
  .school-mark img[hidden]{display:none}
  .school-demo-text{display:flex;flex-direction:column;min-width:0}
  .school-demo-text b,.school-demo-text small{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
</style>
<script>
(function () {
  var input = document.getElementById('school_logo'), label = document.getElementById('school-file');
  var drop = document.querySelector('.school-drop'), send = document.getElementById('logo-submit');
  var name = document.getElementById('school_name'), save = document.getElementById('name-submit');
  var saved = @json($school->name);

  // Nút chỉ bật khi có thay đổi.
  send.disabled = true;
  function nameChanged() {
    var value = name.value.trim();
    save.disabled = value === '' || value === saved;
    document.getElementById('demo-name').textContent = value.replace(/^Trường\s+/, '') || 'Tên trường';
  }
  name.addEventListener('input', nameChanged);
  nameChanged();

  input.addEventListener('change', function () {
    var file = input.files[0];
    if (!file) return;
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size > 2 * 1024 * 1024) {
      input.value = '';
      send.disabled = true;
      label.textContent = 'Chỉ nhận ảnh JPG, PNG, WebP tối đa 2 MB.';
      return;
    }
    label.textContent = file.name;
    var url = URL.createObjectURL(file);
    ['school-preview', 'demo-img'].forEach(function (id) {
      var img = document.getElementById(id);
      img.src = url;
      img.hidden = false;
    });
    document.getElementById('demo-cap').style.display = 'none';
    send.disabled = false;
  });

  // Kéo thả ảnh vào khung.
  ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(function (type) {
    drop.addEventListener(type, function (e) {
      e.preventDefault();
      drop.classList.toggle('is-over', type === 'dragenter' || type === 'dragover');
      if (type === 'drop' && e.dataTransfer.files.length) {
        input.files = e.dataTransfer.files;
        input.dispatchEvent(new Event('change'));
      }
    });
  });
})();
</script>
@endsection
