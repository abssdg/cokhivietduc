<?php
/* Đăng nhập, chống CSRF, giới hạn số lần thử, lọc HTML */
// Chỉ dùng để include: mở thẳng file này trên trình duyệt thì báo 404
if (realpath((string)($_SERVER['SCRIPT_FILENAME'] ?? '')) === __FILE__) { http_response_code(404); exit; }

function admin_session()
{
    if (session_status() === PHP_SESSION_NONE) {
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['SERVER_PORT'] ?? '') == 443);
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }
    kiem_tra_nguon_yeu_cau();
    bat_buoc_doi_mat_khau();
}

/* Còn dùng mật khẩu mặc định (admin123) thì chỉ được vào trang Cài đặt
   để đổi mật khẩu; mọi trang/API quản trị khác bị chặn cho tới khi đổi. */
function bat_buoc_doi_mat_khau()
{
    if (empty($_SESSION['admin_id']) || empty($_SESSION['phai_doi_mk'])) {
        return;
    }
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $choPhep = [
        '/api/change-password.php', '/api/logout.php', '/api/me.php',
        '/api/login.php', '/admin/settings/index.php',
    ];
    if (in_array($script, $choPhep, true)) {
        return;
    }
    if (strpos($script, '/api/') === 0) {
        json_out(['error' => 'Bạn cần đổi mật khẩu mặc định trước (mục Cài đặt).'], 403);
    }
    header('Location: /admin/settings/?doimk=1');
    exit;
}

function require_admin()
{
    admin_session();
    if (empty($_SESSION['admin_id'])) {
        json_out(['error' => 'Bạn chưa đăng nhập.'], 401);
    }
}

/* Chống CSRF: mọi yêu cầu ghi (POST/PUT/DELETE...) vào khu quản trị
   phải đến từ chính website này (so Origin, hoặc Referer nếu thiếu
   Origin, với Host hiện tại). Trang ngoài gửi form/fetch sẽ bị chặn. */
function kiem_tra_nguon_yeu_cau()
{
    $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }
    $nguon = $_SERVER['HTTP_ORIGIN'] ?? ($_SERVER['HTTP_REFERER'] ?? '');
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
    $p = $nguon !== '' ? parse_url($nguon) : false;
    $hostNguon = ($p && !empty($p['host']))
        ? strtolower($p['host'] . (isset($p['port']) ? ':' . $p['port'] : ''))
        : '';
    if ($host === '' || $hostNguon !== $host) {
        http_response_code(403);
        header('Content-Type: text/plain; charset=utf-8');
        echo 'Yêu cầu bị chặn: không đến từ website này.';
        exit;
    }
}

/* Giới hạn số lần thao tác theo khoá (vd 'login:IP') trong một khoảng
   thời gian — dùng cho chống dò mật khẩu và chống spam form. */
function gioi_han_vuot(PDO $pdo, $khoa, $toiDa, $giay)
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM rate_limits WHERE rate_key = ? AND created_at > (NOW() - INTERVAL ? SECOND)"
    );
    $stmt->execute([$khoa, (int)$giay]);
    return (int)$stmt->fetchColumn() >= $toiDa;
}

function gioi_han_ghi(PDO $pdo, $khoa)
{
    $pdo->prepare("INSERT INTO rate_limits (rate_key) VALUES (?)")->execute([$khoa]);
    // Dọn bản ghi cũ hơn 1 ngày (thỉnh thoảng)
    if (random_int(1, 50) === 1) {
        $pdo->exec("DELETE FROM rate_limits WHERE created_at < (NOW() - INTERVAL 1 DAY)");
    }
}

function gioi_han_xoa(PDO $pdo, $khoa)
{
    $pdo->prepare("DELETE FROM rate_limits WHERE rate_key = ?")->execute([$khoa]);
}

function ip_khach()
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
}

/* Lọc HTML nội dung (từ Quill) trước khi lưu: chỉ giữ thẻ/thuộc tính
   an toàn, bỏ script/iframe lạ/on*=, link javascript:... */
function loc_html($html)
{
    $html = (string)$html;
    if (trim($html) === '' || !preg_match('/<[a-z!\/]/i', $html)) {
        return $html; // văn bản thường: JS tự escape khi hiển thị
    }
    $theChoPhep = ['p','br','strong','b','em','i','u','s','strike','del','h1','h2','h3','h4','h5','h6',
        'ul','ol','li','a','img','blockquote','pre','code','span','sub','sup','table','thead','tbody',
        'tfoot','tr','td','th','caption','figure','figcaption','hr','div','iframe'];
    $theXoaHan = ['script','style','object','embed','form','input','button','textarea','select',
        'option','link','meta','base','svg','math','frame','frameset','applet','template','noscript'];
    $thuocTinh = ['href','src','alt','title','class','target','rel','width','height','colspan',
        'rowspan','style','allowfullscreen','frameborder','loading'];

    if (!class_exists('DOMDocument')) {
        return strip_tags($html, '<' . implode('><', array_diff($theChoPhep, ['iframe'])) . '>');
    }
    $doc = new DOMDocument();
    $cu = libxml_use_internal_errors(true);
    $doc->loadHTML('<?xml encoding="utf-8"?><div>' . $html . '</div>',
        LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
    libxml_clear_errors();
    libxml_use_internal_errors($cu);

    $goc = null;
    foreach ($doc->childNodes as $n) {
        if ($n instanceof DOMElement) { $goc = $n; break; }
    }
    if (!$goc) {
        return '';
    }

    $loc = function (DOMNode $node) use (&$loc, $theChoPhep, $theXoaHan, $thuocTinh) {
        foreach (iterator_to_array($node->childNodes) as $con) {
            if ($con instanceof DOMComment) { $node->removeChild($con); continue; }
            if (!($con instanceof DOMElement)) { continue; }
            $ten = strtolower($con->nodeName);
            if (in_array($ten, $theXoaHan, true)) { $node->removeChild($con); continue; }
            if ($ten === 'iframe') {
                $src = $con->getAttribute('src');
                if (!preg_match('#^https://(www\.)?(youtube\.com|youtube-nocookie\.com)/embed/#i', $src)) {
                    $node->removeChild($con); continue;
                }
            }
            $loc($con);
            if (!in_array($ten, $theChoPhep, true)) {
                // Thẻ lạ: bỏ thẻ, giữ nội dung bên trong
                while ($con->firstChild) { $node->insertBefore($con->firstChild, $con); }
                $node->removeChild($con);
                continue;
            }
            foreach (iterator_to_array($con->attributes) as $attr) {
                $an = strtolower($attr->nodeName);
                $giaTri = trim($attr->nodeValue);
                // Quill dùng <li data-list="..."> để phân biệt chấm đầu dòng,
                // đánh số và checklist: giữ lại đúng các giá trị này.
                if ($an === 'data-list' && $ten === 'li'
                    && in_array($giaTri, ['bullet', 'ordered', 'checked', 'unchecked'], true)) {
                    continue;
                }
                $bo = !in_array($an, $thuocTinh, true)
                    || (($an === 'href' || $an === 'src') && !url_an_toan($giaTri))
                    || ($an === 'style' && preg_match('/expression|javascript|url\s*\(|@import|behavior/i', $giaTri));
                if ($bo) { $con->removeAttribute($attr->nodeName); }
            }
            if ($ten === 'a' && strtolower($con->getAttribute('target')) === '_blank') {
                $con->setAttribute('rel', 'noopener noreferrer');
            }
        }
    };
    $loc($goc);

    $ra = '';
    foreach ($goc->childNodes as $con) {
        $ra .= $doc->saveHTML($con);
    }
    return $ra;
}

/* URL an toàn cho link/ảnh do admin nhập: chỉ nhận http(s)://,
   đường dẫn tuyệt đối (/...) hoặc tương đối không có scheme.
   Chặn javascript:, data:, vbscript:... kể cả khi chèn tab/xuống dòng. */
function url_an_toan($url)
{
    $url = (string)$url;
    if ($url === '') {
        return true;
    }
    if (strlen($url) > 500 || preg_match('/[\x00-\x1f\x7f]/', $url)) {
        return false;
    }
    if (preg_match('#^https?://#i', $url)) {
        return true;
    }
    $dau = substr($url, 0, strcspn($url, '/?#'));
    return strpos($dau, ':') === false;
}
