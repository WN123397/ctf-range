<?php
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
// 故意不白名单校验，直接 include
$content = '';
if ($page === 'home') {
    $content = '<h3 style="margin-bottom:12px">首页</h3><p style="color:#8a93a8">欢迎来到文件包含练习。服务器上有一个 secret.php，里面写着 flag。</p>';
} else {
    ob_start();
    @include($page);
    $content = ob_get_clean();
    if ($content === '') {
        $content = '<div class="msg err">无法包含该文件。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>文件包含</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>内容加载器</h2><span class="tag">文件包含</span></div>
  <div class="box-bd">
    <div style="margin-bottom:18px">
      <a href="?page=home" style="display:inline-block;margin-right:10px;padding:5px 12px;border:1px solid #262d3d;border-radius:6px">首页</a>
    </div>
    <div><?php echo $content; ?></div>
    <div class="hint">提示：page 参数直接传给了 include。可以用 PHP 伪协议读取源码，例如 <code>php://filter/convert.base64-encode/resource=secret.php</code>，把结果 base64 解码即可。</div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
