<?php
// 内部接口：只允许本机访问
if ($_SERVER['REMOTE_ADDR'] !== '127.0.0.1' && $_SERVER['REMOTE_ADDR'] !== '::1') {
    http_response_code(403);
    exit('forbidden');
}
echo 'FLAG=' . trim(@file_get_contents('/flag'));
