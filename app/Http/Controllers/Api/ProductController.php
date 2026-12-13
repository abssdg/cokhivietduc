<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    /** GET /api/products — danh sách (lite=1 bỏ nội dung dài) hoặc ?id= lấy một sản phẩm đầy đủ */
    public function index(Request $request)
    {
        if ($request->query('id') !== null) {
            $product = Product::find((string) $request->query('id'));
            if (!$product) {
                return response()->json(['error' => 'Không tìm thấy sản phẩm.'], 404);
            }
            return response()->json($product->toApiArray());
        }

        $lite = $request->boolean('lite');
        $list = Product::query()
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get()
            ->map(function (Product $p) use ($lite) {
                $a = $p->toApiArray();
                if ($lite) {
                    $a['noiDung'] = '';
                }
                return $a;
            });

        return response()->json($list);
    }

    public function store(Request $request)
    {
        [$sp, $error] = $this->normalize($request->all());
        if ($error) {
            return response()->json(['error' => $error], 422);
        }
        if ($sp['id'] === '') {
            $sp['id'] = 'sp-' . substr(md5(uniqid((string) mt_rand(), true)), 0, 8);
        }
        if (Product::where('id', $sp['id'])->exists()) {
            return response()->json(['error' => 'Đã tồn tại sản phẩm với mã này.'], 409);
        }

        $sp['sort_order'] = ((int) (Product::min('sort_order') ?? 0)) - 1;
        $product = Product::create($sp);

        return response()->json(['ok' => true, 'item' => $product->toApiArray()], 201);
    }

    public function update(Request $request)
    {
        [$sp, $error] = $this->normalize($request->all());
        $product = $sp['id'] !== '' ? Product::find($sp['id']) : null;
        if (!$product) {
            return response()->json(['error' => 'Không tìm thấy sản phẩm để sửa.'], 404);
        }
        if ($error) {
            return response()->json(['error' => $error], 422);
        }

        unset($sp['id'], $sp['sort_order']);
        $product->update($sp);

        return response()->json(['ok' => true, 'item' => $product->fresh()->toApiArray()]);
    }

    public function destroy(Request $request)
    {
        $id = (string) ($request->query('id') ?? $request->input('id', ''));
        if ($id === '') {
            return response()->json(['error' => 'Thiếu mã sản phẩm cần xóa.'], 422);
        }
        Product::where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }

    /** Chuẩn hoá dữ liệu đầu vào; trả [dữ liệu dạng cột DB, thông báo lỗi hoặc null] */
    private function normalize(array $data): array
    {
        $ts = $data['thongSo'] ?? [];
        if (is_string($ts)) {
            $ts = array_values(array_filter(array_map('trim', explode("\n", $ts)), function ($x) {
                return $x !== '';
            }));
        }
        if (!is_array($ts)) {
            $ts = [];
        }
        $anhPhu = (isset($data['anhPhu']) && is_array($data['anhPhu']))
            ? array_map('strval', $data['anhPhu']) : [];

        $ten = trim(strval($data['ten'] ?? ''));

        return [[
            'id' => strval($data['id'] ?? ''),
            'ten' => $ten,
            'gia' => strval($data['gia'] ?? ''),
            'anh' => strval($data['anh'] ?? '../assets/images/chup-hut-khoi.png'),
            'anh_phu' => $anhPhu,
            'nhan' => strval($data['nhan'] ?? ''),
            'danh_muc' => strval($data['danhMuc'] ?? 'Sản phẩm khác'),
            'noi_bat' => !empty($data['noiBat']),
            'mac_dinh' => !empty($data['macDinh']),
            'mo_ta' => strval($data['moTa'] ?? ''),
            'thong_so' => array_map('strval', $ts),
            'noi_dung' => strval($data['noiDung'] ?? ''),
        ], $ten === '' ? 'Hãy nhập tên sản phẩm.' : null];
    }
}
