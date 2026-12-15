<?php
/* Sao chép file này thành api/config.php rồi điền thông số thật.
   api/config.php đã nằm trong .gitignore, không đưa lên git.
   Trên server thật: tạo user MySQL riêng chỉ có quyền trên DB này,
   không dùng root. */
define('DB_HOST', '127.0.0.1');
define('DB_PORT', 3306);
define('DB_NAME', 'cokhivietduc');
define('DB_USER', 'cokhivietduc_app');
define('DB_PASS', 'doi-mat-khau-manh-o-day');
