<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $table = 'products';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id', 'ten', 'gia', 'anh', 'anh_phu', 'nhan', 'danh_muc',
        'noi_bat', 'mac_dinh', 'mo_ta', 'thong_so', 'noi_dung', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'anh_phu' => 'array',
            'thong_so' => 'array',
            'noi_bat' => 'boolean',
            'mac_dinh' => 'boolean',
        ];
    }

    /** Định dạng JSON giữ nguyên như API cũ (api/db.php) để frontend không phải đổi. */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'ten' => $this->ten,
            'gia' => $this->gia,
            'anh' => $this->anh,
            'anhPhu' => $this->anh_phu ?? [],
            'nhan' => $this->nhan,
            'danhMuc' => $this->danh_muc,
            'noiBat' => (bool) $this->noi_bat,
            'macDinh' => (bool) $this->mac_dinh,
            'createdAt' => $this->created_at?->format('Y-m-d H:i:s') ?? '',
            'moTa' => $this->mo_ta ?? '',
            'thongSo' => $this->thong_so ?? [],
            'noiDung' => $this->noi_dung ?? '',
        ];
    }
}
