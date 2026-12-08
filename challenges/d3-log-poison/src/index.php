<?php
/**
 * D3 · 日志包含 getshell
 * 只过滤了 ..，绝对路径照样能 include；Apache 会把 UA 原样写进访问日志。
 */
$msg  = '';
$page = isset($_GET['page']) ? $_GET['page'] : 'help.php';

// 访问日志：每个请求把来源与 UA 追加到站内日志文件
$logDir = __DIR__ . '/logs';
if (!is_dir($logDir)) @mkdir($logDir, 0777, true);
$ua = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '-';
@file_put_contents(
    $logDir . '/app.log',
    date('Y-m-d H:i:s') . "\t" . $_SERVER['REMOTE_ADDR'] . "\t" . $_SERVER['REQUEST_URI'] . "\t" . $ua . "\n",
    FILE_APPEND
);

if (strpos($page, '..') !== false) {
    $msg = '<div class="msg err">路径中不允许出现 ..</div>';
} else {
    // 绝对路径直接用，相对路径从本目录算
    $path = preg_match('/^[A-Za-z]:[\/\\\\]/', $page) ? $page : __DIR__ . '/' . $page;
    ob_start();
    @include($path);
    $out = ob_get_clean();
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>帮助文档</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>帮助文档查看器</h2><span class="tag">文件包含</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">这个查看器只能读文本文件，服务端也不允许路径穿越。flag 在<code>/flag</code>。</p>
    <?php echo $msg; ?>
    <form method="get">
      <label>文档路径</label>
      <input type="text" name="page" value="<?php echo htmlspecialchars($page); ?>">
      <button type="submit">查看</button>
    </form>
    <?php if (isset($out) && $out !== '') { echo '<pre>' . htmlspecialchars(substr($out, 0, 4000)) . '</pre>'; } ?>
    <div class="hint">
      提示：既然"文件"不一定在站内，那"能写文件"的地方也不一定在站内。服务器每天都会往一个日志文件里追加内容，而其中有一部分内容是你完全可以控制的。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
