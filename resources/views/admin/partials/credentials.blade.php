{{-- Mật khẩu vừa tạo: chỉ hiện một lần (session flash), tải lại trang là mất. --}}
@php $credentials = session('credentials'); @endphp
@if (! empty($credentials))
  <div class="ds-alert ds-alert--warn mb-3" role="note">
    <svg class="i" aria-hidden="true"><use href="#warn"/></svg>
    <div>
      <b>Lưu mật khẩu ngay</b>
      <p><strong>Mật khẩu chỉ hiện một lần ở trang này.</strong> Hãy sao chép hoặc tải CSV rồi gửi cho người dùng; tải lại trang là mất.</p>
    </div>
  </div>

  <section class="adm-card mb-3 adm-reveal" aria-label="Tài khoản vừa tạo">
    <div class="adm-card-head">
      <h2>Tài khoản vừa tạo <span class="ds-badge">{{ count($credentials) }}</span></h2>
      <div class="d-flex flex-wrap gap-2">
        <button type="button" class="ds-btn ds-btn--soft ds-btn--sm" data-pw-toggle aria-pressed="false" hidden>Ẩn mật khẩu</button>
        <button type="button" class="ds-btn ds-btn--outline ds-btn--sm" data-csv-download="tai-khoan.csv" data-rows='{{ json_encode($credentials, JSON_UNESCAPED_UNICODE) }}' hidden>Tải CSV</button>
      </div>
    </div>
    <div class="adm-tablewrap">
      <table class="adm-table adm-table--cards">
        <caption class="visually-hidden">Tài khoản và mật khẩu vừa tạo</caption>
        <thead>
          <tr>
            <th scope="col">Loại</th>
            <th scope="col">Họ tên</th>
            <th scope="col">Tên đăng nhập</th>
            <th scope="col">Mật khẩu</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($credentials as $item)
            <tr>
              <td data-label="Loại">{{ $item['label'] }}</td>
              <td data-label="Họ tên"><strong>{{ $item['full_name'] }}</strong></td>
              <td data-label="Tên đăng nhập">{{ $item['username'] }}</td>
              <td data-label="Mật khẩu"><span class="adm-pw"><code>{{ $item['password'] }}</code><button type="button" class="adm-copy" data-copy="{{ $item['password'] }}" aria-label="Sao chép mật khẩu của {{ $item['full_name'] }}">⧉</button></span></td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
@endif
