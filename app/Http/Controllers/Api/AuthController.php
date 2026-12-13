<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $username = trim(strval($request->input('username', '')));
        $password = strval($request->input('password', ''));

        $user = AdminUser::where('username', $username)->first();
        if (!$user || !Hash::check($password, $user->getAuthPassword())) {
            return response()->json(['error' => 'Tên đăng nhập hoặc mật khẩu không đúng.'], 401);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json([
            'ok' => true,
            'user' => $user->username,
            'isDefault' => Hash::check('admin123', $user->getAuthPassword()),
            // Token CSRF xoay sau đăng nhập: trả token mới để JS cập nhật meta
            'csrfToken' => csrf_token(),
        ]);
    }

    public function me(Request $request)
    {
        $user = Auth::user();

        if (!$user) {
            $user = AdminUser::where('username', 'admin')->first();
            return response()->json([
                'loggedIn' => false,
                'user' => $user?->username,
                'isDefault' => $user ? Hash::check('admin123', $user->getAuthPassword()) : false,
            ]);
        }

        return response()->json([
            'loggedIn' => true,
            'user' => $user->username,
            'isDefault' => Hash::check('admin123', $user->getAuthPassword()),
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['ok' => true]);
    }

    public function changePassword(Request $request)
    {
        $current = strval($request->input('currentPassword', ''));
        $newPass = strval($request->input('newPassword', ''));

        if (strlen($newPass) < 6) {
            return response()->json(['error' => 'Mật khẩu mới cần ít nhất 6 ký tự.'], 422);
        }

        /** @var \App\Models\AdminUser $user */
        $user = Auth::user();
        if (!Hash::check($current, $user->getAuthPassword())) {
            return response()->json(['error' => 'Mật khẩu hiện tại không đúng.'], 401);
        }

        $user->password_hash = Hash::make($newPass);
        $user->save();

        return response()->json(['ok' => true]);
    }
}
