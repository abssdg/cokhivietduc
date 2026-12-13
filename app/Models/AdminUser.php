<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class AdminUser extends Authenticatable
{
    protected $table = 'admin_users';

    // Bảng hiện có (từ bản PHP cũ) chỉ có created_at, không có updated_at
    public $timestamps = false;

    protected $fillable = [
        'username',
        'password_hash',
    ];

    protected $hidden = [
        'password_hash',
    ];

    /** Cột mật khẩu trong DB là password_hash (giữ nguyên schema cũ để dùng chung dữ liệu). */
    public function getAuthPassword()
    {
        return $this->password_hash;
    }
}
