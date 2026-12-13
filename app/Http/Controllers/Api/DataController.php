<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DataController extends Controller
{
    /** POST /api/import — thay toàn bộ sản phẩm & bài viết bằng dữ liệu JSON gửi lên */
    public function import(Request $request)
    {
        $sanPham = $request->input('sanPham');
        $baiViet = $request->input('baiViet');

        if (!is_array($sanPham) || !is_array($baiViet)) {
            return response()->json(['error' => 'File không đúng định dạng (cần sanPham + baiViet).'], 422);
        }

        DB::transaction(function () use ($sanPham, $baiViet) {
            Product::query()->delete();
            Article::query()->delete();

            $order = 0;
            foreach ($sanPham as $raw) {
                if (!is_array($raw)) {
                    continue;
                }
                $sp = $this->productAttributes($raw);
                if ($sp['ten'] !== '') {
                    $sp['sort_order'] = $order;
                    Product::create($sp);
                }
                $order++;
            }

            $order = 0;
            foreach ($baiViet as $raw) {
                if (!is_array($raw)) {
                    continue;
                }
                $bv = $this->articleAttributes($raw);
                if ($bv['tieu_de'] !== '') {
                    $bv['sort_order'] = $order;
                    Article::create($bv);
                }
                $order++;
            }
        });

        return response()->json([
            'ok' => true,
            'sanPham' => $this->productList(),
            'baiViet' => $this->articleList(),
        ]);
    }

    /** POST /api/reset — khôi phục dữ liệu mẫu từ database/seeders/seed-data.php */
    public function reset()
    {
        $seed = require database_path('seeders/seed-data.php');

        DB::transaction(function () use ($seed) {
            Product::query()->delete();
            Article::query()->delete();

            $order = 0;
            foreach ($seed['products'] as $raw) {
                $sp = $this->productAttributes($raw);
                if ($sp['ten'] !== '') {
                    $sp['sort_order'] = $order;
                    Product::create($sp);
                }
                $order++;
            }

            $order = 0;
            foreach ($seed['articles'] as $raw) {
                $bv = $this->articleAttributes($raw);
                if ($bv['tieu_de'] !== '') {
                    $bv['sort_order'] = $order;
                    Article::create($bv);
                }
                $order++;
            }
        });

        return response()->json([
            'ok' => true,
            'sanPham' => $this->productList(),
            'baiViet' => $this->articleList(),
        ]);
    }

    private function productList(): array
    {
        return Product::query()
            ->orderBy('sort_order')->orderBy('created_at')
            ->get()
            ->map(fn (Product $p) => $p->toApiArray())
            ->all();
    }

    private function articleList(): array
    {
        return Article::query()
            ->orderBy('sort_order')->orderBy('created_at')
            ->get()
            ->map(fn (Article $a) => $a->toApiArray())
            ->all();
    }

    private function productAttributes(array $data): array
    {
        $ts = $data['thongSo'] ?? [];
        if (is_string($ts)) {
            $ts = array_values(array_filter(array_map('trim', explode("\n", $ts)), fn ($x) => $x !== ''));
        }

        return [
            'id' => strval($data['id'] ?? ''),
            'ten' => trim(strval($data['ten'] ?? '')),
            'gia' => strval($data['gia'] ?? ''),
            'anh' => strval($data['anh'] ?? '../assets/images/chup-hut-khoi.png'),
            'anh_phu' => (isset($data['anhPhu']) && is_array($data['anhPhu'])) ? array_map('strval', $data['anhPhu']) : [],
            'nhan' => strval($data['nhan'] ?? ''),
            'danh_muc' => strval($data['danhMuc'] ?? 'Sản phẩm khác'),
            'noi_bat' => !empty($data['noiBat']),
            'mac_dinh' => !empty($data['macDinh']),
            'mo_ta' => strval($data['moTa'] ?? ''),
            'thong_so' => is_array($ts) ? array_map('strval', $ts) : [],
            'noi_dung' => strval($data['noiDung'] ?? ''),
        ];
    }

    private function articleAttributes(array $data): array
    {
        return [
            'id' => strval($data['id'] ?? ''),
            'tieu_de' => trim(strval($data['tieuDe'] ?? '')),
            'chuyen_muc' => strval($data['chuyenMuc'] ?? 'Tin tức'),
            'ngay' => (($data['ngay'] ?? '') !== '' && ($data['ngay'] ?? '') !== null) ? strval($data['ngay']) : null,
            'anh' => strval($data['anh'] ?? '../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png'),
            'tom_tat' => strval($data['tomTat'] ?? ''),
            'tags' => (isset($data['tags']) && is_array($data['tags'])) ? array_map('strval', $data['tags']) : [],
            'mac_dinh' => !empty($data['macDinh']),
            'noi_dung' => strval($data['noiDung'] ?? ''),
        ];
    }
}
