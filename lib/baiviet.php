<?php
/* Bài viết và chuyên mục */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

const SQL_BAI_VIET = "SELECT a.*, c.name AS category_name
    FROM articles a
    JOIN article_categories c ON c.article_category_id = a.article_category_id";

/* id chuyên mục bài viết theo tên; chưa có thì tạo. Rỗng -> "Tin tức". */
function db_id_chuyen_muc(PDO $pdo, $ten)
{
    $ten = trim((string)$ten);
    if ($ten === '') {
        $ten = 'Tin tức';
    }
    $stmt = $pdo->prepare("SELECT article_category_id FROM article_categories WHERE name = ?");
    $stmt->execute([$ten]);
    $id = $stmt->fetchColumn();
    if ($id) {
        return (int)$id;
    }
    $max = (int)$pdo->query("SELECT COALESCE(MAX(sort_order), 0) FROM article_categories")->fetchColumn();
    $pdo->prepare("INSERT INTO article_categories (name, slug, sort_order) VALUES (?, ?, ?)")
        ->execute([$ten, db_slug_rieng($pdo, 'article_categories', 'article_category_id', $ten), $max + 10]);
    return (int)$pdo->lastInsertId();
}

function normalize_article($data)
{
    return [
        'id' => (isset($data['id']) && is_numeric($data['id'])) ? (int)$data['id'] : 0,
        'slug' => strval($data['slug'] ?? (isset($data['id']) && !is_numeric($data['id']) ? $data['id'] : '')),
        'tieuDe' => trim(strval($data['tieuDe'] ?? '')),
        'chuyenMuc' => strval($data['chuyenMuc'] ?? 'Tin tức'),
        'ngay' => strval($data['ngay'] ?? ''),
        'anh' => db_ten_anh(strval($data['anh'] ??
        '../assets/images/cot-co-inox-ngoai-troi-cao-6m-co-khi-viet-duc-chitiet.png'), strval($data['tieuDe'] ??
        'bai-viet')),
        'tomTat' => strval($data['tomTat'] ?? ''),
        'tags' => (isset($data['tags']) && is_array($data['tags']))
            ? array_map('strval', $data['tags']) : [],
        'macDinh' => !empty($data['macDinh']),
        'noiBat' => !empty($data['noiBat']),
        'noiDung' => loc_html(strval($data['noiDung'] ?? '')),
    ];
}

function article_to_array($row)
{
    $tags = json_decode($row['tags'] ?: '[]', true);
    return [
        'id' => (int)$row['article_id'],
        'ma' => (string)$row['article_code'],
        'slug' => $row['slug'],
        'tieuDe' => $row['title'],
        'chuyenMuc' => $row['category_name'],
        'ngay' => $row['published_date'] ?? substr((string)$row['updated_at'], 0, 10),
        'anh' => db_url_anh($row['image_url']),
        'tomTat' => $row['summary'],
        'tags' => is_array($tags) ? $tags : [],
        'macDinh' => (bool)$row['is_default'],
        'noiBat' => (bool)$row['is_featured'],
        'createdAt' => $row['created_at'],
        'updatedAt' => $row['updated_at'],
        'noiDung' => $row['content'],
    ];
}

function insert_article(PDO $pdo, $bv, $order)
{
    $slug = db_unique_slug($pdo, 'articles', ($bv['slug'] ?? '') !== '' ? $bv['slug'] : $bv['tieuDe']);
    $stmt = $pdo->prepare(
        "INSERT INTO articles
            (article_category_id, slug, title, published_date, image_url, summary, tags,
             is_default, is_featured, content, sort_order)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->execute([
        db_id_chuyen_muc($pdo, $bv['chuyenMuc']), $slug, $bv['tieuDe'],
        $bv['ngay'] !== '' ? $bv['ngay'] : null,
        $bv['anh'], $bv['tomTat'],
        json_encode($bv['tags'], JSON_UNESCAPED_UNICODE),
        $bv['macDinh'] ? 1 : 0,
        !empty($bv['noiBat']) ? 1 : 0,
        $bv['noiDung'], $order,
    ]);
    $id = (int)$pdo->lastInsertId();
    db_gan_ma($pdo, 'articles', 'article_code', 'article_id', 'A', $id);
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
    $stmt = $pdo->prepare(SQL_BAI_VIET . " WHERE a.slug = ? OR a.article_code = ?");
    $stmt->execute([$key, strtoupper($key)]);
    $row = $stmt->fetch();
    if ($row) {
        return article_to_array($row);
    }
    return ($key !== '' && ctype_digit($key)) ? fetch_article_pk($pdo, (int)$key) : null;
}

function all_articles(PDO $pdo, $lite = false)
{
    $rows = $pdo->query(SQL_BAI_VIET . " ORDER BY a.sort_order ASC, a.created_at ASC, a.article_id ASC")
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
