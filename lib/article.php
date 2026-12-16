<?php
/* Bài viết */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

const SQL_BAI_VIET = "SELECT a.* FROM articles a";

function normalize_article($data)
{
    return [
        'id' => (isset($data['id']) && is_numeric($data['id'])) ? (int)$data['id'] : 0,
        'slug' => strval($data['slug'] ?? (isset($data['id']) && !is_numeric($data['id']) ? $data['id'] : '')),
        'tieuDe' => trim(strval($data['tieuDe'] ?? '')),
        'ngay' => strval($data['ngay'] ?? ''),
        'anh' => db_ten_anh(strval($data['anh'] ??
        '../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png'), strval($data['tieuDe'] ??
        'bai-viet')),
        'tomTat' => strval($data['tomTat'] ?? ''),
        'noiBat' => !empty($data['noiBat']),
        'noiDung' => loc_html(strval($data['noiDung'] ?? '')),
    ];
}

function article_to_array($row)
{
    return [
        'id' => (int)$row['article_id'],
        'slug' => $row['slug'],
        'tieuDe' => $row['title'],
        'ngay' => $row['published_date'] ?? substr((string)$row['updated_at'], 0, 10),
        'anh' => db_url_anh($row['image_url']),
        'tomTat' => $row['summary'],
        'noiBat' => (bool)$row['is_featured'],
        'createdAt' => $row['created_at'],
        'updatedAt' => $row['updated_at'],
        'noiDung' => $row['content'],
    ];
}

function insert_article(PDO $pdo, $bv)
{
    $slug = db_unique_slug($pdo, 'articles', ($bv['slug'] ?? '') !== '' ? $bv['slug'] : $bv['tieuDe']);
    $stmt = $pdo->prepare(
        "INSERT INTO articles
            (slug, title, published_date, image_url, summary,
             is_featured, content)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        $slug, $bv['tieuDe'],
        $bv['ngay'] !== '' ? $bv['ngay'] : null,
        $bv['anh'], $bv['tomTat'],
        !empty($bv['noiBat']) ? 1 : 0,
        $bv['noiDung'],
    ]);
    $id = (int)$pdo->lastInsertId();
    return $id;
}

function fetch_article_pk(PDO $pdo, $id)
{
    $stmt = $pdo->prepare(SQL_BAI_VIET . " WHERE a.article_id = ?");
    $stmt->execute([(int)$id]);
    $row = $stmt->fetch();
    return $row ? article_to_array($row) : null;
}

function fetch_article(PDO $pdo, $key, $uuTienKhoaChinh = false)
{
    $key = strval($key);
    if ($uuTienKhoaChinh && $key !== '' && ctype_digit($key)) {
        return fetch_article_pk($pdo, (int)$key);
    }
    $stmt = $pdo->prepare(SQL_BAI_VIET . " WHERE a.slug = ?");
    $stmt->execute([$key]);
    $row = $stmt->fetch();
    if ($row) {
        return article_to_array($row);
    }
    return ($key !== '' && ctype_digit($key)) ? fetch_article_pk($pdo, (int)$key) : null;
}

function all_articles(PDO $pdo, $lite = false)
{
    $rows = $pdo->query(SQL_BAI_VIET . " ORDER BY a.article_id DESC")
        ->fetchAll();
    $list = array_map('article_to_array', $rows);
    if ($lite) {
        foreach ($list as &$x) {
            $x['noiDung'] = '';
        }
        unset($x);
    }
    return $list;
}
