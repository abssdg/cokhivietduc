<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Article;
use Illuminate\Http\Request;

class ArticleController extends Controller
{
    /** GET /api/articles — danh sách (lite=1 bỏ nội dung dài) hoặc ?id= lấy một bài đầy đủ */
    public function index(Request $request)
    {
        if ($request->query('id') !== null) {
            $article = Article::find((string) $request->query('id'));
            if (!$article) {
                return response()->json(['error' => 'Không tìm thấy bài viết.'], 404);
            }
            return response()->json($article->toApiArray());
        }

        $lite = $request->boolean('lite');
        $list = Article::query()
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->get()
            ->map(function (Article $a) use ($lite) {
                $arr = $a->toApiArray();
                if ($lite) {
                    $arr['noiDung'] = '';
                }
                return $arr;
            });

        return response()->json($list);
    }

    public function store(Request $request)
    {
        [$bv, $error] = $this->normalize($request->all());
        if ($error) {
            return response()->json(['error' => $error], 422);
        }
        if ($bv['id'] === '') {
            $bv['id'] = 'bai-' . substr(md5(uniqid((string) mt_rand(), true)), 0, 8);
        }
        if (Article::where('id', $bv['id'])->exists()) {
            return response()->json(['error' => 'Đã tồn tại bài viết với mã này.'], 409);
        }

        $bv['sort_order'] = ((int) (Article::min('sort_order') ?? 0)) - 1;
        $article = Article::create($bv);

        return response()->json(['ok' => true, 'item' => $article->toApiArray()], 201);
    }

    public function update(Request $request)
    {
        [$bv, $error] = $this->normalize($request->all());
        $article = $bv['id'] !== '' ? Article::find($bv['id']) : null;
        if (!$article) {
            return response()->json(['error' => 'Không tìm thấy bài viết để sửa.'], 404);
        }
        if ($error) {
            return response()->json(['error' => $error], 422);
        }

        unset($bv['id'], $bv['sort_order']);
        $article->update($bv);

        return response()->json(['ok' => true, 'item' => $article->fresh()->toApiArray()]);
    }

    public function destroy(Request $request)
    {
        $id = (string) ($request->query('id') ?? $request->input('id', ''));
        if ($id === '') {
            return response()->json(['error' => 'Thiếu mã bài viết cần xóa.'], 422);
        }
        Article::where('id', $id)->delete();

        return response()->json(['ok' => true]);
    }

    private function normalize(array $data): array
    {
        $tieuDe = trim(strval($data['tieuDe'] ?? ''));

        return [[
            'id' => strval($data['id'] ?? ''),
            'tieu_de' => $tieuDe,
            'chuyen_muc' => strval($data['chuyenMuc'] ?? 'Tin tức'),
            'ngay' => (($data['ngay'] ?? '') !== '' && ($data['ngay'] ?? '') !== null) ? strval($data['ngay']) : null,
            'anh' => strval($data['anh'] ?? '../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png'),
            'tom_tat' => strval($data['tomTat'] ?? ''),
            'tags' => (isset($data['tags']) && is_array($data['tags']))
                ? array_map('strval', $data['tags']) : [],
            'mac_dinh' => !empty($data['macDinh']),
            'noi_dung' => strval($data['noiDung'] ?? ''),
        ], $tieuDe === '' ? 'Hãy nhập tiêu đề bài viết.' : null];
    }
}
