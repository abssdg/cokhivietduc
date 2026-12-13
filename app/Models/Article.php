<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Article extends Model
{
    protected $table = 'articles';

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id', 'tieu_de', 'chuyen_muc', 'ngay', 'anh', 'tom_tat',
        'tags', 'mac_dinh', 'noi_dung', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'mac_dinh' => 'boolean',
        ];
    }

    /** Định dạng JSON giữ nguyên như API cũ (api/db.php) để frontend không phải đổi. */
    public function toApiArray(): array
    {
        return [
            'id' => $this->id,
            'tieuDe' => $this->tieu_de,
            'chuyenMuc' => $this->chuyen_muc,
            'ngay' => $this->ngay ?? '',
            'anh' => $this->anh,
            'tomTat' => $this->tom_tat ?? '',
            'tags' => $this->tags ?? [],
            'macDinh' => (bool) $this->mac_dinh,
            'noiDung' => $this->noi_dung ?? '',
        ];
    }
}
