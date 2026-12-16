<?php
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }
/* =========================================================
   CẤU TRÚC CƠ SỞ DỮ LIỆU + MIGRATION
   ---------------------------------------------------------
   Quy ước đặt tên:
   - 5 bảng theo mẫu cokhivietduc.sql giữ đúng tên của mẫu: Product,
     Category, Galery, User, FeedBack — khoá chính `id`, khoá ngoại
     <bảng>_id (category_id, product_id). Viết đúng hoa/thường: trên
     host Linux tên bảng phân biệt hoa thường.
   - Các bảng còn lại: snake_case số nhiều, khoá chính <tên số ít>_id.
   - Cột đúng/sai bắt đầu bằng is_ (is_featured, is_default).
   - Mã hiển thị cho người dùng: P-001 (sản phẩm), A-001 (bài viết),
     C-001 (khách liên hệ) — sinh từ khoá chính, không đổi về sau.

   Migration: bảng schema_migrations ghi các bước đã chạy. Muốn đổi
   cấu trúc thì THÊM bước mới vào cuối db_cac_buoc_migration() (không
   sửa bước đã chạy trên host) rồi tăng DB_SCHEMA_VERSION trong lib/db.php.
   ========================================================= */

/* ---------- Giá trị cố định ---------- */

// Nhãn sản phẩm: mã lưu trong DB (cột SET) => chữ hiển thị
const PRODUCT_LABELS = ['best_seller' => 'Bán chạy', 'new' => 'Mới'];

// Trạng thái khách liên hệ: mã lưu trong DB (ENUM) => chữ hiển thị
const CONTACT_STATUSES = ['new' => 'Mới', 'contacted' => 'Đã liên hệ'];

const BANNER_POSITIONS = ['slider', 'side'];

// Bảng User: cột role
const USER_ROLE_ADMIN = 1;

const DB_DANH_MUC_MAC_DINH = [
    'Cột cờ inox', 'Bể tách mỡ', 'Thùng rác inox', 'Bàn inox', 'Bồn rửa inox',
    'Kệ inox', 'Tủ inox', 'Xe đẩy inox', 'Hố ga inox', 'Nắp hố ga',
    'Phễu thu sàn', 'Chụp hút khói', 'Bếp công nghiệp',
    'Gia công theo yêu cầu', 'Phụ kiện inox', 'Sản phẩm khác',
];

/* ---------- Kiểm tra cấu trúc hiện có ---------- */

function db_co_bang(PDO $pdo, $bang)
{
    $stmt = $pdo->prepare(
        "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? LIMIT 1"
    );
    $stmt->execute([$bang]);
    return (bool)$stmt->fetchColumn();
}

/* ---------- Chuyển đổi giá trị ---------- */

/* Nhãn vào (chuỗi "Bán chạy, Mới", mã "best_seller,new" hoặc mảng)
   -> giá trị cột SET: "best_seller,new". Nhãn lạ bị bỏ. */
function db_chuan_hoa_nhan($nhan)
{
    $ds = is_array($nhan) ? $nhan : explode(',', (string)$nhan);
    $co = [];
    foreach ($ds as $x) {
        $x = trim((string)$x);
        $ma = isset(PRODUCT_LABELS[$x]) ? $x : array_search($x, PRODUCT_LABELS, true);
        if ($ma !== false) {
            $co[$ma] = true;
        }
    }
    return implode(',', array_keys(array_intersect_key(PRODUCT_LABELS, $co)));
}

/* "best_seller,new" -> "Bán chạy, Mới" */
function db_nhan_hien_thi($set)
{
    $ra = [];
    foreach (explode(',', (string)$set) as $ma) {
        if (isset(PRODUCT_LABELS[$ma])) {
            $ra[] = PRODUCT_LABELS[$ma];
        }
    }
    return implode(', ', $ra);
}

/* 3600000 -> "3.600.000 đ" */
function db_dinh_dang_gia($so)
{
    return number_format((float)$so, 0, ',', '.') . ' đ';
}

/* "3.600.000đ" -> 3600000; "Liên hệ" / không phải số -> null */
function db_gia_so($gia)
{
    $g = trim((string)$gia);
    if (!preg_match('/^\d{1,3}([.,\s]?\d{3})*\s*(đ|₫|vnđ|vnd)?$/iu', $g)) {
        return null;
    }
    $so = preg_replace('/\D/', '', $g);
    return $so === '' ? null : (int)$so;
}

/* Giá bán + giá cũ (số đồng hoặc null) -> [price, discount] của bảng Product.
   Có giá cũ: price = giá cũ (giá gốc), discount = giá bán.
   Không có: price = giá bán, discount = NULL. Giá bán NULL = "Liên hệ". */
function db_gia_luu($giaBan, $giaCu)
{
    if ($giaBan === null || $giaBan === '') {
        return [null, null];
    }
    if ($giaCu === null || $giaCu === '') {
        return [(int)$giaBan, null];
    }
    return [(int)$giaCu, (int)$giaBan];
}

/* [price, discount] của bảng Product -> [giá bán, giá cũ] để hiển thị */
function db_gia_hien_thi($price, $discount)
{
    if ($price === null) {
        return [null, null];
    }
    return $discount === null ? [(int)$price, null] : [(int)$discount, (int)$price];
}

/* Mã hiển thị: ('P', 7) -> "P-007" */
function db_ma_hien_thi($tienTo, $id)
{
    return sprintf('%s-%03d', $tienTo, (int)$id);
}

/* Gán mã hiển thị cho dòng vừa thêm (mã sinh từ khoá chính) */
function db_gan_ma(PDO $pdo, $bang, $cotMa, $cotId, $tienTo, $id)
{
    $pdo->prepare("UPDATE `$bang` SET `$cotMa` = ? WHERE `$cotId` = ?")
        ->execute([db_ma_hien_thi($tienTo, $id), (int)$id]);
}

/* Ảnh dạng data URI (base64) -> lưu thành file trong uploads/, trả về
   đường dẫn /uploads/...; chuỗi thường thì giữ nguyên. */
function db_luu_anh_data_uri($anh, $goiYTen = 'anh')
{
    $anh = (string)$anh;
    if (!preg_match('#^data:image/(png|jpe?g|webp|gif);base64,#i', $anh, $m)) {
        return $anh;
    }
    $duoi = strtolower($m[1]) === 'jpeg' ? 'jpg' : strtolower($m[1]);
    $du = base64_decode(substr($anh, strlen($m[0])), true);
    if ($du === false || $du === '') {
        return '';
    }
    $thuMuc = dirname(__DIR__) . '/uploads';
    if (!is_dir($thuMuc) && !mkdir($thuMuc, 0755, true)) {
        return '';
    }
    $ten = substr(db_slugify($goiYTen), 0, 60) . '-' . substr(sha1($du), 0, 8) . '.' . $duoi;
    if (!is_file($thuMuc . '/' . $ten) && file_put_contents($thuMuc . '/' . $ten, $du) === false) {
        return '';
    }
    return '/uploads/' . $ten;
}

/* ---------- Ảnh: DB chỉ lưu TÊN FILE, mọi ảnh nằm trong uploads/ ---------- */

const DB_THU_MUC_ANH = 'uploads';

/* Đường dẫn/ảnh bất kỳ -> tên file để lưu vào DB.
   - "/uploads/a.webp", "uploads/a.webp"          -> "a.webp"
   - "../assets/images/a.png" (ảnh có sẵn của web) -> chép sang uploads/, trả "a.png"
   - ảnh dán dạng base64                          -> lưu thành file, trả tên file
   - link ngoài "https://..."                     -> giữ nguyên (không có file trên máy chủ) */
function db_ten_anh($duongDan, $goiYTen = 'anh')
{
    $v = trim((string)$duongDan);
    if ($v === '') {
        return '';
    }
    if (strpos($v, 'data:') === 0) {
        $v = db_luu_anh_data_uri($v, $goiYTen);
        if ($v === '') {
            return '';
        }
    }
    if (preg_match('#^([a-z][a-z0-9+.-]*:|//)#i', $v)) {
        return $v;
    }
    $tuongDoi = preg_replace('#^(\.\./|\./|/)+#', '', $v);
    $ten = basename($tuongDoi);
    if (strpos($tuongDoi, DB_THU_MUC_ANH . '/') === 0 || strpos($tuongDoi, '/') === false) {
        return $ten;
    }
    // Ảnh nằm ở thư mục khác của web (vd assets/images): chép vào uploads/
    $goc = dirname(__DIR__);
    $nguon = $goc . '/' . $tuongDoi;
    if (!is_file($nguon)) {
        return $ten;
    }
    $thuMuc = $goc . '/' . DB_THU_MUC_ANH;
    if (!is_dir($thuMuc)) {
        @mkdir($thuMuc, 0755, true);
    }
    $dich = $thuMuc . '/' . $ten;
    if (is_file($dich) && md5_file($dich) !== md5_file($nguon)) {
        // Trùng tên nhưng khác ảnh: thêm đuôi để không ghi đè ảnh đã tải lên
        $info = pathinfo($ten);
        $ten = $info['filename'] . '-' . substr(md5_file($nguon), 0, 6)
            . (isset($info['extension']) ? '.' . $info['extension'] : '');
        $dich = $thuMuc . '/' . $ten;
    }
    if (!is_file($dich) && !@copy($nguon, $dich)) {
        throw new RuntimeException("Không chép được ảnh $tuongDoi vào " . DB_THU_MUC_ANH . '/');
    }
    return $ten;
}

/* Tên file trong DB -> địa chỉ để hiển thị: "a.webp" -> "/uploads/a.webp".
   Giá trị đã là đường dẫn / link ngoài thì giữ nguyên. */
function db_url_anh($ten)
{
    $ten = (string)$ten;
    if ($ten === '' || strpos($ten, '/') !== false || strpos($ten, ':') !== false) {
        return preg_replace('#^(\.\./|\./)?assets/#', '/assets/', $ten);
    }
    return '/' . DB_THU_MUC_ANH . '/' . $ten;
}

/* Slug chưa dùng trong bảng (bỏ qua chính dòng có khoá $boQuaId) */
function db_slug_rieng(PDO $pdo, $bang, $cotId, $ten, $boQuaId = 0)
{
    $goc = db_slugify($ten);
    $slug = $goc;
    $i = 2;
    $stmt = $pdo->prepare("SELECT 1 FROM `$bang` WHERE slug = ? AND `$cotId` <> ? LIMIT 1");
    while (true) {
        $stmt->execute([$slug, (int)$boQuaId]);
        if (!$stmt->fetch()) {
            return $slug;
        }
        $slug = $goc . '-' . ($i++);
    }
}

/* =========================================================
   CẤU TRÚC CHUẨN — nguồn duy nhất để tạo bảng khi cài mới
   5 bảng theo mẫu cokhivietduc.sql (Product, Category, Galery, User,
   FeedBack), giữ tên bảng/cột của mẫu, thêm các cột web cần dùng.
   Các bảng ngoài mẫu (bài viết, banner, cài đặt...) giữ như cũ.
   - Product.price: giá gốc; Product.discount: giá bán sau giảm
     (NULL = không giảm). price NULL = "Liên hệ".
   - Ảnh chỉ lưu tên file trong uploads/; ảnh phụ nằm ở bảng Galery.
   ========================================================= */
function db_cau_truc_chuan()
{
    $v1 = db_cau_truc_v1();
    $taoLuc = 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP';
    $suaLuc = 'DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';
    return [
        'settings' => $v1['settings'],
        'schema_migrations' => $v1['schema_migrations'],
        'User' => [
            'cot' => [
                'id' => 'INT NOT NULL AUTO_INCREMENT',
                'role' => 'INT NOT NULL DEFAULT ' . USER_ROLE_ADMIN,
                'username' => 'VARCHAR(50) NOT NULL',
                'password' => 'VARCHAR(255) NOT NULL',
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (id)',
                'UNIQUE KEY uq_user_username (username)',
            ],
        ],
        'rate_limits' => $v1['rate_limits'],
        'Category' => [
            'cot' => [
                'id' => 'INT NOT NULL AUTO_INCREMENT',
                'name' => 'VARCHAR(255) NOT NULL',
                'slug' => 'VARCHAR(191) NOT NULL',
                'thumbnail' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'is_featured' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (id)',
                'UNIQUE KEY uq_category_slug (slug)',
                'KEY idx_category_sort (sort_order)',
            ],
        ],
        'Product' => [
            'cot' => [
                'id' => 'INT NOT NULL AUTO_INCREMENT',
                'category_id' => 'INT NOT NULL',
                'code' => 'VARCHAR(20) NULL DEFAULT NULL',
                'slug' => 'VARCHAR(191) NOT NULL',
                'name' => 'VARCHAR(255) NOT NULL',
                'price' => 'DOUBLE NULL DEFAULT NULL',
                'discount' => 'DOUBLE NULL DEFAULT NULL',
                'thumbnail' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'labels' => "SET('best_seller','new') NOT NULL DEFAULT ''",
                'is_featured' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'is_default' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'short_description' => 'TEXT NOT NULL',
                'specifications' => 'JSON NULL',
                'description' => 'LONGTEXT NOT NULL',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (id)',
                'UNIQUE KEY uq_product_code (code)',
                'UNIQUE KEY uq_product_slug (slug)',
                'KEY idx_product_category_sort (category_id, sort_order)',
                'KEY idx_product_featured (is_featured, sort_order)',
                'KEY idx_product_sort (sort_order, created_at)',
                'CONSTRAINT fk_product_category FOREIGN KEY (category_id)
                    REFERENCES Category (id) ON UPDATE CASCADE ON DELETE RESTRICT',
            ],
        ],
        'Galery' => [
            'cot' => [
                'id' => 'INT NOT NULL AUTO_INCREMENT',
                'product_id' => 'INT NOT NULL',
                'thumbnail' => 'VARCHAR(255) NOT NULL',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
            ],
            'khoa' => [
                'PRIMARY KEY (id)',
                'KEY idx_galery_product (product_id, sort_order)',
                'CONSTRAINT fk_galery_product FOREIGN KEY (product_id)
                    REFERENCES Product (id) ON UPDATE CASCADE ON DELETE CASCADE',
            ],
        ],
        'article_categories' => $v1['article_categories'],
        'articles' => $v1['articles'],
        'FeedBack' => [
            'cot' => [
                'id' => 'INT NOT NULL AUTO_INCREMENT',
                'code' => 'VARCHAR(20) NULL DEFAULT NULL',
                'fullname' => 'VARCHAR(255) NOT NULL',
                'email' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'phone_number' => 'VARCHAR(255) NOT NULL',
                'subject_name' => "VARCHAR(255) NOT NULL DEFAULT ''",
                // Mẫu để varchar(255) nhưng form cho nhập tới 2000 ký tự
                'note' => 'TEXT NOT NULL',
                'status' => "ENUM('new','contacted') NOT NULL DEFAULT 'new'",
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (id)',
                'UNIQUE KEY uq_feedback_code (code)',
                'KEY idx_feedback_status (status, created_at)',
                'KEY idx_feedback_created (created_at)',
            ],
        ],
        'banners' => $v1['banners'],
    ];
}

/* =========================================================
   CẤU TRÚC V1 (2026-12-15) — chỉ dùng cho bước 001 khi nâng cấp DB cũ.
   Không sửa: bước 001 phải tạo đúng các bảng như lúc nó được viết.
   - id / khoá ngoại: INT UNSIGNED; giá: BIGINT UNSIGNED (đồng), NULL = "Liên hệ"
   - chuỗi ngắn: VARCHAR đúng độ dài; nội dung dài: TEXT / MEDIUMTEXT
   - danh sách (ảnh phụ, thông số, tags): JSON; thời gian: TIMESTAMP
   ========================================================= */
function db_cau_truc_v1()
{
    $taoLuc = 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP';
    $suaLuc = 'TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP';
    return [
        'settings' => [
            'cot' => [
                'setting_key' => 'VARCHAR(50) NOT NULL',
                'setting_value' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'updated_at' => $suaLuc,
            ],
            'khoa' => ['PRIMARY KEY (setting_key)'],
        ],
        'schema_migrations' => [
            'cot' => [
                'migration' => 'VARCHAR(150) NOT NULL',
                'executed_at' => $taoLuc,
            ],
            'khoa' => ['PRIMARY KEY (migration)'],
        ],
        'admin_users' => [
            'cot' => [
                'admin_user_id' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT',
                'username' => 'VARCHAR(50) NOT NULL',
                'password_hash' => 'VARCHAR(255) NOT NULL',
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (admin_user_id)',
                'UNIQUE KEY uq_admin_users_username (username)',
            ],
        ],
        'rate_limits' => [
            'cot' => [
                'rate_limit_id' => 'BIGINT UNSIGNED NOT NULL AUTO_INCREMENT',
                'rate_key' => 'VARCHAR(100) NOT NULL',
                'created_at' => $taoLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (rate_limit_id)',
                'KEY idx_rate_limits_key_time (rate_key, created_at)',
            ],
        ],
        'product_categories' => [
            'cot' => [
                'product_category_id' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT',
                'name' => 'VARCHAR(100) NOT NULL',
                'slug' => 'VARCHAR(191) NOT NULL',
                'image_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'is_featured' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (product_category_id)',
                'UNIQUE KEY uq_product_categories_name (name)',
                'UNIQUE KEY uq_product_categories_slug (slug)',
                'KEY idx_product_categories_sort (sort_order)',
            ],
        ],
        'products' => [
            'cot' => [
                'product_id' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT',
                'product_code' => 'VARCHAR(20) NULL DEFAULT NULL',
                'product_category_id' => 'INT UNSIGNED NOT NULL',
                'slug' => 'VARCHAR(191) NOT NULL',
                'name' => 'VARCHAR(255) NOT NULL',
                'price' => 'BIGINT UNSIGNED NULL DEFAULT NULL',
                'old_price' => 'BIGINT UNSIGNED NULL DEFAULT NULL',
                'image_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'gallery_images' => 'JSON NULL',
                'labels' => "SET('best_seller','new') NOT NULL DEFAULT ''",
                'is_featured' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'is_default' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'short_description' => 'TEXT NOT NULL',
                'specifications' => 'JSON NULL',
                'description' => 'MEDIUMTEXT NOT NULL',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (product_id)',
                'UNIQUE KEY uq_products_code (product_code)',
                'UNIQUE KEY uq_products_slug (slug)',
                'KEY idx_products_category_sort (product_category_id, sort_order)',
                'KEY idx_products_featured (is_featured, sort_order)',
                'KEY idx_products_sort (sort_order, created_at)',
                'KEY idx_products_price (price)',
                'CONSTRAINT fk_products_category FOREIGN KEY (product_category_id)
                    REFERENCES product_categories (product_category_id) ON UPDATE CASCADE ON DELETE RESTRICT',
            ],
        ],
        'article_categories' => [
            'cot' => [
                'article_category_id' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT',
                'name' => 'VARCHAR(100) NOT NULL',
                'slug' => 'VARCHAR(191) NOT NULL',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (article_category_id)',
                'UNIQUE KEY uq_article_categories_name (name)',
                'UNIQUE KEY uq_article_categories_slug (slug)',
            ],
        ],
        'articles' => [
            'cot' => [
                'article_id' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT',
                'article_code' => 'VARCHAR(20) NULL DEFAULT NULL',
                'article_category_id' => 'INT UNSIGNED NOT NULL',
                'slug' => 'VARCHAR(191) NOT NULL',
                'title' => 'VARCHAR(255) NOT NULL',
                'published_date' => 'DATE NULL DEFAULT NULL',
                'image_url' => "VARCHAR(255) NOT NULL DEFAULT ''",
                'summary' => 'TEXT NOT NULL',
                'tags' => 'JSON NULL',
                'is_default' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'is_featured' => 'TINYINT(1) NOT NULL DEFAULT 0',
                'content' => 'MEDIUMTEXT NOT NULL',
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (article_id)',
                'UNIQUE KEY uq_articles_code (article_code)',
                'UNIQUE KEY uq_articles_slug (slug)',
                'KEY idx_articles_category_sort (article_category_id, sort_order)',
                'KEY idx_articles_published (published_date)',
                'KEY idx_articles_featured (is_featured, sort_order)',
                'KEY idx_articles_sort (sort_order, created_at)',
                'CONSTRAINT fk_articles_category FOREIGN KEY (article_category_id)
                    REFERENCES article_categories (article_category_id) ON UPDATE CASCADE ON DELETE RESTRICT',
            ],
        ],
        'contacts' => [
            'cot' => [
                'contact_id' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT',
                'contact_code' => 'VARCHAR(20) NULL DEFAULT NULL',
                'full_name' => 'VARCHAR(100) NOT NULL',
                'email' => "VARCHAR(150) NOT NULL DEFAULT ''",
                'phone' => 'VARCHAR(20) NOT NULL',
                'message' => 'TEXT NOT NULL',
                'status' => "ENUM('new','contacted') NOT NULL DEFAULT 'new'",
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (contact_id)',
                'UNIQUE KEY uq_contacts_code (contact_code)',
                'KEY idx_contacts_status (status, created_at)',
                'KEY idx_contacts_created (created_at)',
            ],
        ],
        'banners' => [
            'cot' => [
                'banner_id' => 'INT UNSIGNED NOT NULL AUTO_INCREMENT',
                'title' => "VARCHAR(150) NOT NULL DEFAULT ''",
                'image_url' => 'VARCHAR(255) NOT NULL',
                'link_url' => "VARCHAR(500) NOT NULL DEFAULT ''",
                'position' => "ENUM('slider','side') NOT NULL DEFAULT 'slider'",
                'sort_order' => 'INT NOT NULL DEFAULT 0',
                'created_at' => $taoLuc,
                'updated_at' => $suaLuc,
            ],
            'khoa' => [
                'PRIMARY KEY (banner_id)',
                'KEY idx_banners_position (position, sort_order)',
            ],
        ],
    ];
}

/* Tạo toàn bộ bảng theo cấu trúc chuẩn (bảng cha trước bảng con) */
function db_tao_cau_truc_chuan(PDO $pdo, $napDanhMucMacDinh = true, $cauTruc = null)
{
    foreach ($cauTruc ?? db_cau_truc_chuan() as $bang => $dn) {
        $dong = [];
        foreach ($dn['cot'] as $cot => $kieu) {
            $dong[] = "`$cot` $kieu";
        }
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `$bang` (\n    " . implode(",\n    ", array_merge($dong, $dn['khoa'])) . "\n)"
            . " ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
    }
    if ($napDanhMucMacDinh && (int)$pdo->query("SELECT COUNT(*) FROM Category")->fetchColumn() === 0) {
        $stmt = $pdo->prepare("INSERT INTO Category (name, slug, sort_order) VALUES (?, ?, ?)");
        foreach (DB_DANH_MUC_MAC_DINH as $i => $ten) {
            $stmt->execute([$ten, db_slug_rieng($pdo, 'Category', 'id', $ten), ($i + 1) * 10]);
        }
    }
}

/* =========================================================
   CHUYỂN DB CẤU TRÚC CŨ (tên cột tiếng Việt) SANG CẤU TRÚC CHUẨN
   Cách làm an toàn: đổi tên bảng cũ thành legacy_*, tạo bảng mới,
   chép dữ liệu (giữ nguyên id), kiểm đếm, rồi mới xoá bảng cũ.
   Lỗi giữa chừng: bảng legacy_* vẫn còn, lần sau chạy lại từ đầu.
   ========================================================= */
function db_chuyen_cau_truc_cu(PDO $pdo)
{
    $tenCu = [
        'meta' => 'legacy_meta',
        'admin_users' => 'legacy_admin_users',
        'rate_limits' => 'legacy_rate_limits',
        'product_categories' => 'legacy_product_categories',
        'products' => 'legacy_products',
        'articles' => 'legacy_articles',
        'khachHang' => 'legacy_contacts',
        'site_banners' => 'legacy_banners',
    ];
    if (!db_co_bang($pdo, 'legacy_products')) {
        $doi = [];
        foreach ($tenCu as $cu => $moi) {
            // Windows lưu tên bảng chữ thường (khachhang)
            foreach ([$cu, strtolower($cu)] as $thu) {
                if (db_co_bang($pdo, $thu)) {
                    $doi[] = "`$thu` TO `$moi`";
                    break;
                }
            }
        }
        $pdo->exec('RENAME TABLE ' . implode(', ', $doi));
    } else {
        // Lần chạy trước dừng giữa chừng: bỏ bảng mới dở dang, làm lại
        foreach (array_reverse(array_keys(db_cau_truc_v1())) as $bang) {
            if ($bang !== 'schema_migrations') {
                $pdo->exec("DROP TABLE IF EXISTS `$bang`");
            }
        }
    }
    db_tao_cau_truc_chuan($pdo, false, db_cau_truc_v1());

    $bao = function ($bang) use ($pdo) {
        return db_co_bang($pdo, $bang) ? $pdo->query("SELECT * FROM `$bang`")->fetchAll() : [];
    };
    $khiTrong = function ($v) {
        return ($v === null || $v === '') ? date('Y-m-d H:i:s') : $v;
    };

    $pdo->beginTransaction();
    try {
        // settings (bỏ schema_version: db_pdo ghi lại sau khi xong)
        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
        foreach ($bao('legacy_meta') as $r) {
            if ($r['k'] !== 'schema_version') {
                $stmt->execute([$r['k'], (string)$r['v']]);
            }
        }

        $stmt = $pdo->prepare(
            "INSERT INTO admin_users (admin_user_id, username, password_hash, created_at) VALUES (?, ?, ?, ?)"
        );
        foreach ($bao('legacy_admin_users') as $r) {
            $stmt->execute([$r['id'], $r['username'], $r['password_hash'], $khiTrong($r['created_at'] ?? null)]);
        }

        // Danh mục sản phẩm (giữ id cũ)
        $dsDanhMuc = $bao('legacy_product_categories');
        usort($dsDanhMuc, function ($a, $b) {
            return [(int)$a['sort_order'], (int)$a['id']] <=> [(int)$b['sort_order'], (int)$b['id']];
        });
        $themDm = $pdo->prepare(
            "INSERT INTO product_categories (product_category_id, name, slug, image_url, is_featured, sort_order, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $idDanhMuc = [];
        $maxThuTu = 0;
        foreach ($dsDanhMuc as $r) {
            $ten = trim((string)$r['ten']);
            $themDm->execute([
                $r['id'], $ten, db_slug_rieng($pdo, 'product_categories', 'product_category_id', $ten),
                db_ten_anh((string)($r['anh'] ?? ''), $ten), (int)($r['noi_bat'] ?? 0),
                (int)$r['sort_order'], $khiTrong($r['created_at'] ?? null),
            ]);
            $idDanhMuc[$ten] = (int)$r['id'];
            $maxThuTu = max($maxThuTu, (int)$r['sort_order']);
        }
        $themDmMoi = $pdo->prepare("INSERT INTO product_categories (name, slug, sort_order) VALUES (?, ?, ?)");
        $layIdDanhMuc = function ($ten) use (&$idDanhMuc, &$maxThuTu, $pdo, $themDmMoi) {
            $ten = trim((string)$ten) !== '' ? trim((string)$ten) : 'Sản phẩm khác';
            if (!isset($idDanhMuc[$ten])) {
                $maxThuTu += 10;
                $themDmMoi->execute([$ten, db_slug_rieng($pdo, 'product_categories', 'product_category_id', $ten), $maxThuTu]);
                $idDanhMuc[$ten] = (int)$pdo->lastInsertId();
            }
            return $idDanhMuc[$ten];
        };

        // Sản phẩm
        $jsonMang = function ($v, $goiY) {
            $d = json_decode((string)$v, true);
            $d = is_array($d) ? array_values($d) : [];
            return array_map(function ($x) use ($goiY) {
                return $goiY === null ? (string)$x : db_ten_anh((string)$x, $goiY);
            }, $d);
        };
        $themSp = $pdo->prepare(
            "INSERT INTO products (product_id, product_code, product_category_id, slug, name, price, old_price,
                image_url, gallery_images, labels, is_featured, is_default, short_description, specifications,
                description, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($bao('legacy_products') as $r) {
            $anh = db_ten_anh((string)($r['anh'] ?? ''), $r['ten']);
            if (mb_strlen($anh) > 255) {
                throw new RuntimeException("Ảnh sản phẩm id {$r['id']} có đường dẫn quá dài.");
            }
            $taoLuc = $khiTrong($r['created_at'] ?? null);
            $themSp->execute([
                $r['id'], db_ma_hien_thi('P', $r['id']), $layIdDanhMuc($r['danh_muc'] ?? ''),
                (string)$r['slug'] !== '' ? $r['slug'] : 'san-pham-' . $r['id'],
                $r['ten'], db_gia_so($r['gia'] ?? ''), db_gia_so($r['gia_cu'] ?? ''), $anh,
                json_encode($jsonMang($r['anh_phu'] ?? '[]', $r['ten']), JSON_UNESCAPED_UNICODE),
                db_chuan_hoa_nhan($r['nhan'] ?? ''), (int)$r['noi_bat'], (int)$r['mac_dinh'],
                (string)($r['mo_ta'] ?? ''),
                json_encode($jsonMang($r['thong_so'] ?? '[]', null), JSON_UNESCAPED_UNICODE),
                (string)($r['noi_dung'] ?? ''), (int)$r['sort_order'],
                $taoLuc, $r['updated_at'] ?? $taoLuc,
            ]);
        }

        // Chuyên mục bài viết: lấy theo thứ tự xuất hiện, gộp tên trùng nghĩa
        $dsBai = $bao('legacy_articles');
        usort($dsBai, function ($a, $b) {
            return [(int)$a['sort_order'], (int)$a['id']] <=> [(int)$b['sort_order'], (int)$b['id']];
        });
        $gopTen = ['Kiến thức cột cờ' => 'Kiến thức cột cờ inox', '' => 'Tin tức'];
        $themCm = $pdo->prepare("INSERT INTO article_categories (name, slug, sort_order) VALUES (?, ?, ?)");
        $idChuyenMuc = [];
        $layIdChuyenMuc = function ($ten) use (&$idChuyenMuc, $gopTen, $pdo, $themCm) {
            $ten = trim((string)$ten);
            $ten = $gopTen[$ten] ?? $ten;
            if (!isset($idChuyenMuc[$ten])) {
                $themCm->execute([
                    $ten, db_slug_rieng($pdo, 'article_categories', 'article_category_id', $ten),
                    (count($idChuyenMuc) + 1) * 10,
                ]);
                $idChuyenMuc[$ten] = (int)$pdo->lastInsertId();
            }
            return $idChuyenMuc[$ten];
        };
        $themBv = $pdo->prepare(
            "INSERT INTO articles (article_id, article_code, article_category_id, slug, title, published_date,
                image_url, summary, tags, is_default, is_featured, content, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($dsBai as $r) {
            $anh = db_ten_anh((string)($r['anh'] ?? ''), $r['tieu_de']);
            if (mb_strlen($anh) > 255) {
                throw new RuntimeException("Ảnh bài viết id {$r['id']} có đường dẫn quá dài.");
            }
            $taoLuc = $khiTrong($r['created_at'] ?? null);
            $themBv->execute([
                $r['id'], db_ma_hien_thi('A', $r['id']), $layIdChuyenMuc($r['chuyen_muc'] ?? ''),
                (string)$r['slug'] !== '' ? $r['slug'] : 'bai-viet-' . $r['id'],
                $r['tieu_de'], $r['ngay'] ?: null, $anh, (string)($r['tom_tat'] ?? ''),
                json_encode($jsonMang($r['tags'] ?? '[]', null), JSON_UNESCAPED_UNICODE),
                (int)$r['mac_dinh'], (int)($r['noi_bat'] ?? 0), (string)($r['noi_dung'] ?? ''),
                (int)$r['sort_order'], $taoLuc, $r['updated_at'] ?? $taoLuc,
            ]);
        }

        // Khách liên hệ
        $themKh = $pdo->prepare(
            "INSERT INTO contacts (contact_id, contact_code, full_name, email, phone, message, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($bao('legacy_contacts') as $r) {
            $taoLuc = $khiTrong($r['created_at'] ?? null);
            $themKh->execute([
                $r['id'], db_ma_hien_thi('C', $r['id']), $r['ten'], (string)$r['email'],
                mb_substr((string)$r['sdt'], 0, 20), (string)$r['noi_dung'],
                ($r['trangThai'] ?? '') === 'Đã liên hệ' ? 'contacted' : 'new', $taoLuc, $taoLuc,
            ]);
        }

        // Banner
        $themBn = $pdo->prepare(
            "INSERT INTO banners (banner_id, title, image_url, link_url, position, sort_order, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($bao('legacy_banners') as $r) {
            $themBn->execute([
                $r['id'], (string)$r['tieu_de'], db_ten_anh((string)$r['url'], (string)$r['tieu_de']),
                (string)($r['lien_ket'] ?? ''),
                in_array($r['vi_tri'] ?? '', BANNER_POSITIONS, true) ? $r['vi_tri'] : 'slider',
                (int)$r['sort_order'], $khiTrong($r['created_at'] ?? null),
            ]);
        }
        // rate_limits: dữ liệu tạm (chống spam theo phút), không cần chép

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    // Kiểm đếm trước khi xoá bảng cũ
    foreach (['legacy_products' => 'products', 'legacy_articles' => 'articles',
        'legacy_contacts' => 'contacts', 'legacy_banners' => 'banners',
        'legacy_admin_users' => 'admin_users'] as $cu => $moi) {
        if (!db_co_bang($pdo, $cu)) {
            continue;
        }
        $soCu = (int)$pdo->query("SELECT COUNT(*) FROM `$cu`")->fetchColumn();
        $soMoi = (int)$pdo->query("SELECT COUNT(*) FROM `$moi`")->fetchColumn();
        if ($soCu !== $soMoi) {
            throw new RuntimeException("Chép dữ liệu $cu sang $moi bị thiếu ($soMoi/$soCu dòng).");
        }
    }
    foreach ($tenCu as $legacy) {
        $pdo->exec("DROP TABLE IF EXISTS `$legacy`");
    }
}

/* Bước 002: đổi các cột ảnh từ đường dẫn sang tên file */
function db_doi_anh_sang_ten_file(PDO $pdo)
{
    $cot = [
        'products' => ['product_id', 'name', "VARCHAR(255) NOT NULL DEFAULT ''"],
        'articles' => ['article_id', 'title', "VARCHAR(255) NOT NULL DEFAULT ''"],
        'product_categories' => ['product_category_id', 'name', "VARCHAR(255) NOT NULL DEFAULT ''"],
        'banners' => ['banner_id', 'title', 'VARCHAR(255) NOT NULL'],
    ];
    foreach ($cot as $bang => [$khoa, $cotTen, $kieu]) {
        $coAnhPhu = $bang === 'products';
        $rows = $pdo->query(
            "SELECT `$khoa` AS k, `$cotTen` AS t, image_url" . ($coAnhPhu ? ', gallery_images' : '') . " FROM `$bang`"
        )->fetchAll();
        // updated_at = updated_at: chỉ đổi cách lưu ảnh, không tính là sửa nội dung
        $stmt = $pdo->prepare(
            "UPDATE `$bang` SET image_url = ?" . ($coAnhPhu ? ', gallery_images = ?' : '')
            . ", updated_at = updated_at WHERE `$khoa` = ?"
        );
        foreach ($rows as $r) {
            $giaTri = [db_ten_anh($r['image_url'], (string)$r['t'])];
            if ($coAnhPhu) {
                $ds = json_decode((string)$r['gallery_images'], true);
                $giaTri[] = json_encode(array_values(array_map(function ($x) use ($r) {
                    return db_ten_anh((string)$x, (string)$r['t']);
                }, is_array($ds) ? $ds : [])), JSON_UNESCAPED_UNICODE);
            }
            $giaTri[] = $r['k'];
            $stmt->execute($giaTri);
        }
        $dai = (int)$pdo->query("SELECT COALESCE(MAX(CHAR_LENGTH(image_url)), 0) FROM `$bang`")->fetchColumn();
        if ($dai > 255) {
            throw new RuntimeException("Bảng $bang có giá trị ảnh dài $dai ký tự, không thu về VARCHAR(255) được.");
        }
        $pdo->exec("ALTER TABLE `$bang` MODIFY image_url $kieu");
    }
}

/* Bước 003: chuyển sang 5 bảng theo mẫu cokhivietduc.sql
   product_categories -> Category, products -> Product (+ ảnh phụ sang
   Galery), admin_users -> User, contacts -> FeedBack. Giữ nguyên id.
   Chép xong, đếm lại khớp số dòng rồi mới xoá 4 bảng cũ. */
function db_chuyen_sang_cau_truc_mau(PDO $pdo)
{
    $moi = ['FeedBack', 'Galery', 'Product', 'Category', 'User']; // con trước cha (để xoá)
    // Lần chạy trước dừng giữa chừng (bảng cũ còn): bỏ bảng mới dở dang, làm lại
    if (db_co_bang($pdo, 'products')) {
        foreach ($moi as $bang) {
            $pdo->exec("DROP TABLE IF EXISTS `$bang`");
        }
    }
    $chuan = db_cau_truc_chuan();
    db_tao_cau_truc_chuan($pdo, false, array_intersect_key($chuan, array_flip(array_reverse($moi))));

    $bao = function ($bang) use ($pdo) {
        return db_co_bang($pdo, $bang) ? $pdo->query("SELECT * FROM `$bang`")->fetchAll() : [];
    };

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            "INSERT INTO Category (id, name, slug, thumbnail, is_featured, sort_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        foreach ($bao('product_categories') as $r) {
            $stmt->execute([
                $r['product_category_id'], $r['name'], $r['slug'], $r['image_url'], $r['is_featured'],
                $r['sort_order'], $r['created_at'] ?? date('Y-m-d H:i:s'), $r['updated_at'] ?? date('Y-m-d H:i:s'),
            ]);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO Product (id, category_id, code, slug, name, price, discount, thumbnail, labels,
                is_featured, is_default, short_description, specifications, description, sort_order,
                created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $themAnh = $pdo->prepare("INSERT INTO Galery (product_id, thumbnail, sort_order) VALUES (?, ?, ?)");
        foreach ($bao('products') as $r) {
            [$gia, $giam] = db_gia_luu($r['price'], $r['old_price']);
            $stmt->execute([
                $r['product_id'], $r['product_category_id'], $r['product_code'], $r['slug'], $r['name'],
                $gia, $giam, $r['image_url'], $r['labels'], $r['is_featured'], $r['is_default'],
                $r['short_description'], $r['specifications'], $r['description'], $r['sort_order'],
                $r['created_at'], $r['updated_at'],
            ]);
            $anhPhu = json_decode((string)$r['gallery_images'], true);
            foreach (is_array($anhPhu) ? array_values($anhPhu) : [] as $i => $anh) {
                if ((string)$anh !== '') {
                    $themAnh->execute([$r['product_id'], (string)$anh, $i]);
                }
            }
        }

        $stmt = $pdo->prepare(
            "INSERT INTO User (id, role, username, password, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?)"
        );
        foreach ($bao('admin_users') as $r) {
            $stmt->execute([
                $r['admin_user_id'], USER_ROLE_ADMIN, $r['username'], $r['password_hash'],
                $r['created_at'] ?? date('Y-m-d H:i:s'), $r['updated_at'] ?? date('Y-m-d H:i:s'),
            ]);
        }

        $stmt = $pdo->prepare(
            "INSERT INTO FeedBack (id, code, fullname, email, phone_number, subject_name, note, status,
                created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, '', ?, ?, ?, ?)"
        );
        foreach ($bao('contacts') as $r) {
            $stmt->execute([
                $r['contact_id'], $r['contact_code'], $r['full_name'], $r['email'], $r['phone'],
                $r['message'], $r['status'], $r['created_at'], $r['updated_at'] ?? $r['created_at'],
            ]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    // Kiểm đếm trước khi xoá bảng cũ
    foreach (['product_categories' => 'Category', 'products' => 'Product',
        'admin_users' => 'User', 'contacts' => 'FeedBack'] as $cu => $bangMoi) {
        if (!db_co_bang($pdo, $cu)) {
            continue;
        }
        $soCu = (int)$pdo->query("SELECT COUNT(*) FROM `$cu`")->fetchColumn();
        $soMoi = (int)$pdo->query("SELECT COUNT(*) FROM `$bangMoi`")->fetchColumn();
        if ($soCu !== $soMoi) {
            throw new RuntimeException("Chép dữ liệu $cu sang $bangMoi bị thiếu ($soMoi/$soCu dòng).");
        }
    }
    // Một câu lệnh: không bị dừng giữa chừng còn sót bảng cũ
    $pdo->exec("DROP TABLE IF EXISTS products, product_categories, admin_users, contacts");
}

/* Danh sách bước migration theo thứ tự. KHÔNG đổi tên/xoá bước đã có. */
function db_cac_buoc_migration()
{
    return [
        // Hoàn thiện cấu trúc cũ (thêm cột còn thiếu ở các bản trước)
        '2026_12_15_000_legacy_baseline' => 'db_legacy_create_tables',
        // Chuyển sang cấu trúc chuẩn: tên tiếng Anh, khoá ngoại, mã P-001...
        '2026_12_15_001_professional_schema' => 'db_chuyen_cau_truc_cu',
        // Cột ảnh chỉ lưu tên file (ảnh nằm trong uploads/)
        '2026_12_15_002_image_file_names' => 'db_doi_anh_sang_ten_file',
        // Theo mẫu cokhivietduc.sql: Product, Category, Galery, User, FeedBack
        '2026_12_16_003_sample_schema' => 'db_chuyen_sang_cau_truc_mau',
    ];
}

/* Chạy các bước chưa chạy. GET_LOCK để 2 request cùng lúc không chạy
   chồng nhau. Lỗi ở bước nào thì dừng ở đó và ném lỗi. */
function db_chay_migration(PDO $pdo)
{
    $khoa = 'ckvd_migrate_' . DB_NAME;
    $coKhoa = (int)$pdo->query("SELECT GET_LOCK(" . $pdo->quote($khoa) . ", 30)")->fetchColumn() === 1;
    if (!$coKhoa) {
        throw new RuntimeException('Đang có tiến trình khác nâng cấp cơ sở dữ liệu, hãy thử lại sau.');
    }
    try {
        $dbTrong = true;
        foreach (['Product', 'products', 'articles', 'khachHang', 'khachhang', 'contacts', 'legacy_products'] as $bang) {
            if (db_co_bang($pdo, $bang)) {
                $dbTrong = false;
                break;
            }
        }
        if ($dbTrong) {
            // Cài mới: tạo thẳng cấu trúc chuẩn, coi như mọi bước đã chạy
            db_tao_cau_truc_chuan($pdo);
            $ghi = $pdo->prepare("INSERT IGNORE INTO schema_migrations (migration) VALUES (?)");
            foreach (array_keys(db_cac_buoc_migration()) as $ten) {
                $ghi->execute([$ten]);
            }
            return;
        }
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS schema_migrations (
                migration VARCHAR(150) NOT NULL,
                executed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (migration)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
        );
        $daChay = array_flip($pdo->query("SELECT migration FROM schema_migrations")->fetchAll(PDO::FETCH_COLUMN));
        $ghi = $pdo->prepare("INSERT INTO schema_migrations (migration) VALUES (?)");
        foreach (db_cac_buoc_migration() as $ten => $buoc) {
            if (isset($daChay[$ten])) {
                continue;
            }
            $buoc($pdo);
            $ghi->execute([$ten]);
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK(" . $pdo->quote($khoa) . ")");
    }
}

/* =========================================================
   CẤU TRÚC CŨ (chỉ dùng cho bước 000 khi nâng cấp DB cũ)
   Giữ nguyên như bản trước để DB ở mọi phiên bản cũ đều được bổ
   sung đủ cột trước khi chuyển sang cấu trúc chuẩn.
   ========================================================= */
function db_legacy_create_tables(PDO $pdo)
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS meta (
            `k` VARCHAR(50) NOT NULL PRIMARY KEY,
            `v` VARCHAR(255) NOT NULL DEFAULT ''
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS products (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(191) NOT NULL DEFAULT '' UNIQUE,
            ten VARCHAR(255) NOT NULL,
            gia VARCHAR(100) NOT NULL DEFAULT '',
            gia_cu VARCHAR(100) NOT NULL DEFAULT '',
            anh LONGTEXT,
            anh_phu JSON,
            nhan VARCHAR(50) NOT NULL DEFAULT '',
            danh_muc VARCHAR(191) NOT NULL DEFAULT 'Sản phẩm khác',
            noi_bat TINYINT(1) NOT NULL DEFAULT 0,
            mac_dinh TINYINT(1) NOT NULL DEFAULT 0,
            mo_ta TEXT,
            thong_so JSON,
            noi_dung LONGTEXT,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS articles (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            slug VARCHAR(191) NOT NULL DEFAULT '' UNIQUE,
            tieu_de VARCHAR(255) NOT NULL,
            chuyen_muc VARCHAR(191) NOT NULL DEFAULT 'Tin tức',
            ngay DATE NULL,
            anh LONGTEXT,
            tom_tat TEXT,
            tags JSON,
            mac_dinh TINYINT(1) NOT NULL DEFAULT 0,
            noi_bat TINYINT(1) NOT NULL DEFAULT 0,
            noi_dung LONGTEXT,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS admin_users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            password_hash VARCHAR(255) NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS rate_limits (
            id INT AUTO_INCREMENT PRIMARY KEY,
            khoa VARCHAR(100) NOT NULL,
            at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            KEY idx_khoa_at (khoa, at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS khachHang (
            id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
            ten VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL,
            sdt VARCHAR(30) NOT NULL,
            noi_dung TEXT NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            trangThai VARCHAR(20) NOT NULL DEFAULT 'Mới'
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    // DB cũ (đã tạo trước) bổ sung cột trangThai nếu thiếu
    $cols = $pdo->query("SHOW COLUMNS FROM khachHang LIKE 'trangThai'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE khachHang ADD COLUMN trangThai VARCHAR(20) NOT NULL DEFAULT 'Mới' AFTER created_at");
    }

    // Danh mục sản phẩm (quản lí ở trang /admin/categories/)
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS product_categories (
            id INT AUTO_INCREMENT PRIMARY KEY,
            ten VARCHAR(100) NOT NULL UNIQUE,
            noi_bat TINYINT(1) NOT NULL DEFAULT 0,
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    // Bảng trống thì nạp các danh mục mặc định hiện tại
    $soDanhMuc = (int)$pdo->query("SELECT COUNT(*) FROM product_categories")->fetchColumn();
    if ($soDanhMuc === 0) {
        $macDinh = DB_DANH_MUC_MAC_DINH;
        $stmtThem = $pdo->prepare(
            "INSERT INTO product_categories (ten, sort_order) VALUES (?, ?)"
        );
        foreach ($macDinh as $i => $tenMuc) {
            $stmtThem->execute([$tenMuc, ($i + 1) * 10]);
        }
    }
    // DB cũ chưa có cột anh: bổ sung ảnh đại diện danh mục
    $colsCat = $pdo->query("SHOW COLUMNS FROM product_categories LIKE 'anh'")->fetch();
    if (!$colsCat) {
        $pdo->exec("ALTER TABLE product_categories ADD COLUMN anh VARCHAR(500) NOT NULL DEFAULT '' AFTER ten");
    }
    // DB cũ chưa có cột noi_bat: bổ sung danh mục nổi bật (trang chủ)
    $colsCatNb = $pdo->query("SHOW COLUMNS FROM product_categories LIKE 'noi_bat'")->fetch();
    if (!$colsCatNb) {
        $pdo->exec("ALTER TABLE product_categories ADD COLUMN noi_bat TINYINT(1) NOT NULL DEFAULT 0 AFTER anh");
    }

    // DB cũ (tạo từ bản trước) chưa có cột gia_cu: bổ sung nếu thiếu
    $cols = $pdo->query("SHOW COLUMNS FROM products LIKE 'gia_cu'")->fetch();
    if (!$cols) {
        $pdo->exec("ALTER TABLE products ADD COLUMN gia_cu VARCHAR(100) NOT NULL DEFAULT '' AFTER gia");
    }

    // DB cũ chưa có cột noi_bat cho bài viết (nổi bật): bổ sung nếu thiếu
    $colsBv = $pdo->query("SHOW COLUMNS FROM articles LIKE 'noi_bat'")->fetch();
    if (!$colsBv) {
        $pdo->exec("ALTER TABLE articles ADD COLUMN noi_bat TINYINT(1) NOT NULL DEFAULT 0 AFTER mac_dinh");
    }

    // Banner trang chủ gồm 2 nhóm riêng, không dùng chung ảnh:
    // 'slider' = ảnh trong slider lớn, 'side' = 3 banner ở cột phải.
    // Quản lí ở /admin/banner/.
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS site_banners (
            id INT AUTO_INCREMENT PRIMARY KEY,
            tieu_de VARCHAR(150) NOT NULL DEFAULT '',
            url VARCHAR(500) NOT NULL DEFAULT '',
            lien_ket VARCHAR(500) NOT NULL DEFAULT '',
            vi_tri VARCHAR(20) NOT NULL DEFAULT 'slider',
            sort_order INT NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    // DB cũ chưa có cột vi_tri: bổ sung, đồng thời tách các banner cũ
    // thành 2 nhóm — banner đầu vào slider, các banner còn lại vào
    // nhóm bên phải — để mỗi ảnh chỉ xuất hiện ở một vị trí.
    $colsBn = $pdo->query("SHOW COLUMNS FROM site_banners LIKE 'vi_tri'")->fetch();
    if (!$colsBn) {
        $pdo->exec("ALTER TABLE site_banners ADD COLUMN vi_tri VARCHAR(20) NOT NULL DEFAULT 'slider' AFTER lien_ket");
        $idsCu = $pdo->query(
            "SELECT id FROM site_banners ORDER BY sort_order ASC, id ASC"
        )->fetchAll(PDO::FETCH_COLUMN);
        $stmtPhanNhom = $pdo->prepare("UPDATE site_banners SET vi_tri = ? WHERE id = ?");
        foreach ($idsCu as $idxBn => $idBn) {
            $stmtPhanNhom->execute([$idxBn === 0 ? 'slider' : 'side', (int)$idBn]);
        }
    }
    $soBanner = (int)$pdo->query("SELECT COUNT(*) FROM site_banners")->fetchColumn();
    if ($soBanner === 0) {
        $stmtBanner = $pdo->prepare(
            "INSERT INTO site_banners (tieu_de, url, vi_tri, sort_order) VALUES (?, ?, ?, ?)"
        );
        $macDinhBanner = [
            ['Banner 1', '/assets/images/anh1.webp', 'slider', 10],
            ['Banner 2', '/assets/images/anh2.webp', 'side', 20],
            ['Banner 3', '/assets/images/anh3.webp', 'side', 30],
            ['Banner 4', '/assets/images/anh4.webp', 'side', 40],
        ];
        foreach ($macDinhBanner as $bnMacDinh) {
            $stmtBanner->execute($bnMacDinh);
        }
    }

    // DB cũ dùng slug làm khoá chính: chuyển sang id số tự tăng,
    // slug đưa xuống cột riêng (URL chi tiết giữ nguyên dạng cũ).
    db_legacy_migrate_khoa_so($pdo, 'products');
    db_legacy_migrate_khoa_so($pdo, 'articles');
}

/* Chuyển khoá chính của bảng sang INT AUTO_INCREMENT. Chạy lại
   nhiều lần vẫn an toàn: đã migrate rồi thì bỏ qua. Slug cũ được
   chép nguyên sang cột slug trước khi bỏ cột id cũ. */
function db_legacy_migrate_khoa_so(PDO $pdo, $table)
{
    $layCot = function () use ($pdo, $table) {
        $stmt = $pdo->prepare(
            "SELECT COLUMN_NAME, DATA_TYPE FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?"
        );
        $stmt->execute([DB_NAME, $table]);
        $cot = [];
        foreach ($stmt->fetchAll() as $r) {
            $cot[$r['COLUMN_NAME']] = strtolower($r['DATA_TYPE']);
        }
        return $cot;
    };

    $cot = $layCot();
    $kieuChuoi = ['varchar', 'char', 'text', 'tinytext', 'mediumtext', 'longtext'];
    if (isset($cot['id']) && in_array($cot['id'], $kieuChuoi, true)) {
        if (!isset($cot['slug'])) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN slug VARCHAR(191) NOT NULL DEFAULT '' AFTER id");
        }
        $cot = $layCot();
        if (!isset($cot['id_auto'])) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN id_auto INT NOT NULL AUTO_INCREMENT UNIQUE KEY AFTER id");
        }
        $pdo->exec("UPDATE `$table` SET slug = id WHERE slug = ''");
        $pdo->exec("ALTER TABLE `$table` DROP PRIMARY KEY, DROP COLUMN id");
        $cot = $layCot();
    }
    if (!isset($cot['id']) && isset($cot['id_auto'])) {
        $pdo->exec("ALTER TABLE `$table` CHANGE COLUMN id_auto id INT NOT NULL AUTO_INCREMENT PRIMARY KEY");
    }

    // Bỏ unique phụ id_auto trùng với khoá chính (còn sót sau migrate)
    $stmtIdx = $pdo->prepare(
        "SELECT 1 FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND INDEX_NAME = 'id_auto' LIMIT 1"
    );
    $stmtIdx->execute([DB_NAME, $table]);
    if ($stmtIdx->fetch()) {
        $pdo->exec("ALTER TABLE `$table` DROP INDEX id_auto");
    }

    // Đảm bảo cột slug có unique (bảng mới tạo đã có sẵn)
    $stmt = $pdo->prepare(
        "SELECT 1 FROM information_schema.STATISTICS
         WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = 'slug' AND NON_UNIQUE = 0 LIMIT 1"
    );
    $stmt->execute([DB_NAME, $table]);
    if (!$stmt->fetch()) {
        $pdo->exec("ALTER TABLE `$table` ADD UNIQUE KEY `uq_{$table}_slug` (slug)");
    }
}
