@extends('layouts.admin')

@section('title', 'Thông tin trường')

@section('content')
<h1 class="visually-hidden">Thông tin trường</h1>

{{-- Lỗi nằm ở bag "school" nên layout không tự hiện. --}}
@foreach ($errors->school->all() as $message)
  <div class="alert alert-danger" role="alert">{{ $message }}</div>
@endforeach

<div class="sc-banner">
  <span class="school-mark" aria-hidden="true">
    <img id="demo-img" alt="" @if ($school->logo_path) src="{{ route('school.logo', ['v' => substr(basename($school->logo_path), 0, 8)]) }}" @else hidden @endif>
    <svg class="i" id="demo-cap" @if ($school->logo_path) style="display:none" @endif><use href="#cap"/></svg>
  </span>
  <div>
    <b id="demo-name">{{ $school->name }}</b>
    <span>Mã trường: <strong id="demo-code">{{ $school->code }}</strong></span>
  </div>
</div>

<div class="sc-grid">
  <section class="tch-card" aria-labelledby="h-name">
    <h2 class="h5 fw-bold" id="h-name">Thông tin trường</h2>
    <form method="POST" action="{{ route('school.update') }}">
      @csrf
      @method('PUT')
      <label class="form-label" for="school_name">Tên trường (hiển thị toàn hệ thống)</label>
      <input class="form-control mb-3" id="school_name" name="school_name" maxlength="150" required value="{{ old('school_name', $school->name) }}">
      <label class="form-label" for="school_code">Mã trường</label>
      <input class="form-control" id="school_code" name="school_code" maxlength="30" required pattern="[A-Za-z0-9._\-]+" value="{{ old('school_code', $school->code) }}">
      <p class="small text-secondary mt-1 mb-3">Chữ không dấu, số và . _ - (tối đa 30 ký tự).</p>
      <button class="btn btn-primary" type="submit" id="name-submit">Lưu thông tin</button>
      <a class="btn btn-link" href="{{ route('profile.show') }}">Xem ở trang Cá nhân</a>
    </form>
  </section>
  <section class="tch-card" aria-labelledby="h-logo">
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

<style>
  .sc-banner{display:flex;align-items:center;gap:18px;padding:18px 24px;margin-bottom:14px;border-radius:18px;background:var(--grad,#2b4fd8);color:#fff}
  .sc-banner b{display:block;font-size:1.5rem;overflow-wrap:anywhere}
  .sc-banner>div{min-width:0}
  .sc-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:14px}
  @media(min-width:900px){.sc-grid{grid-template-columns:minmax(0,1.4fr) minmax(0,1fr)}}
  .school-drop{display:flex;flex-direction:column;align-items:center;gap:.25rem;padding:.9rem;border:2px dashed #9aa3b5;border-radius:14px;cursor:pointer;overflow-wrap:anywhere;transition:border-color .2s}
  .school-drop:hover,.school-drop:has(+ input:focus-visible),.school-drop.is-over{border-color:#2b4fd8}
  .school-drop img{width:88px;height:88px;object-fit:cover;border-radius:18px}
  .school-drop img[hidden],.school-mark img[hidden]{display:none}
  .school-mark{flex:none;display:grid;place-items:center;width:72px;height:72px;border-radius:20px;overflow:hidden;background:rgba(255,255,255,.2);font-size:1.75rem}
  .school-mark img{width:100%;height:100%;object-fit:cover}
</style>
<script>
(function () {
  var input = document.getElementById('school_logo'), label = document.getElementById('school-file');
  var drop = document.querySelector('.school-drop'), send = document.getElementById('logo-submit');
  var name = document.getElementById('school_name'), save = document.getElementById('name-submit');
  var saved = @json($school->name);
  var code = document.getElementById('school_code'), savedCode = @json($school->code);

  // Nút chỉ bật khi có thay đổi.
  send.disabled = true;
  function nameChanged() {
    var value = name.value.trim();
    var c = code.value.trim();
    save.disabled = value === '' || c === '' || (value === saved && c === savedCode);
    document.getElementById('demo-code').textContent = c || '—';
    document.getElementById('demo-name').textContent = value || 'Tên trường';
  }
  name.addEventListener('input', nameChanged);
  code.addEventListener('input', nameChanged);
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
