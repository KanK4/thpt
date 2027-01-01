<?php

namespace App\Http\Controllers;

use App\Console\Commands\RenameAdmin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Quản trị tự đổi họ tên và tên đăng nhập của chính mình, phải nhập lại mật khẩu hiện tại. */
final class AdminUsernameController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();
        $back = route('profile.show').'#doi-mat-khau';

        $validator = validator($request->all(), [
            'full_name' => ['sometimes', 'required', 'string', 'max:100'],
            // Chỉ kiểm tra định dạng khi tên đăng nhập thực sự đổi, để sửa riêng họ tên vẫn lưu được.
            'username' => ['required', 'string', Rule::when($request->input('username') !== $user->username, ['regex:'.RenameAdmin::PATTERN]), Rule::unique('users', 'username')->ignore($user->id)],
            'confirm_password' => ['required', 'current_password'],
        ], [
            'full_name.required' => 'Hãy nhập họ tên.',
            'full_name.max' => 'Họ tên tối đa 100 ký tự.',
            'username.required' => 'Hãy nhập tên đăng nhập mới.',
            'username.regex' => 'Tên cần 6-50 ký tự (chữ không dấu, số, . _ -) và không bắt đầu bằng HS, PH, GV.',
            'username.unique' => 'Tên này đã có người dùng.',
            'confirm_password.required' => 'Hãy nhập mật khẩu hiện tại.',
            'confirm_password.current_password' => 'Mật khẩu hiện tại không đúng.',
        ]);

        if ($validator->fails()) {
            return redirect($back)->withErrors($validator, 'username')->withInput($request->only('full_name', 'username'));
        }

        $data = $validator->validated();
        $user->forceFill(['username' => $data['username'], 'full_name' => $data['full_name'] ?? $user->full_name])->save();

        return redirect($back)->with('status', 'Đã lưu thông tin tài khoản.');
    }
}
