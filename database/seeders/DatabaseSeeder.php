<?php

namespace Database\Seeders;

use App\Models\AdminUser;
use App\Models\Article;
use App\Models\Product;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Nạp dữ liệu mẫu khi bảng còn trống + tạo tài khoản admin mặc định.
     * Chạy: php artisan db:seed  (trên DB đã có dữ liệu sẽ tự bỏ qua phần đã có).
     */
    public function run(): void
    {
        $seed = require database_path('seeders/seed-data.php');

        if (!Product::query()->exists()) {
            foreach ($seed['products'] as $i => $raw) {
                Product::create([
                    'id' => $raw['id'],
                    'ten' => $raw['ten'],
                    'gia' => $raw['gia'] ?? '',
                    'anh' => $raw['anh'] ?? null,
                    'anh_phu' => $raw['anhPhu'] ?? [],
                    'nhan' => $raw['nhan'] ?? '',
                    'danh_muc' => $raw['danhMuc'] ?? 'Sản phẩm khác',
                    'noi_bat' => $raw['noiBat'] ?? false,
                    'mac_dinh' => $raw['macDinh'] ?? false,
                    'mo_ta' => $raw['moTa'] ?? '',
                    'thong_so' => $raw['thongSo'] ?? [],
                    'noi_dung' => $raw['noiDung'] ?? '',
                    'sort_order' => $i,
                ]);
            }
        }

        if (!Article::query()->exists()) {
            foreach ($seed['articles'] as $i => $raw) {
                Article::create([
                    'id' => $raw['id'],
                    'tieu_de' => $raw['tieuDe'],
                    'chuyen_muc' => $raw['chuyenMuc'] ?? 'Tin tức',
                    'ngay' => ($raw['ngay'] ?? '') !== '' ? $raw['ngay'] : null,
                    'anh' => $raw['anh'] ?? null,
                    'tom_tat' => $raw['tomTat'] ?? '',
                    'tags' => $raw['tags'] ?? [],
                    'mac_dinh' => $raw['macDinh'] ?? false,
                    'noi_dung' => $raw['noiDung'] ?? '',
                    'sort_order' => $i,
                ]);
            }
        }

        if (!AdminUser::where('username', 'admin')->exists()) {
            AdminUser::create([
                'username' => 'admin',
                'password_hash' => \Illuminate\Support\Facades\Hash::make('admin123'),
            ]);
        }
    }
}
