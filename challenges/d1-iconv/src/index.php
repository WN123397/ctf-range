<?php
/**
 * D1 · iconv 编码绕过 WAF
 * 过滤发生在转码之前：检查的是"原样字符串"，真正读文件用的是转码后的结果。
 */
$msg  = '';
$body = '';
$f    = isset($_GET['f']) ? $_GET['f'] : 'intro.txt';

// 站点的"多语言"支持：页面编码由 cookie 决定
$enc = isset($_COOKIE['lang']) ? $_COOKIE['lang'] : 'UTF-8';
$allowed = array('UTF-8', 'GBK', 'BIG5', 'UTF-7');
if (!in_array($enc, $allowed)) $enc = 'UTF-8';

if (preg_match('/flag|\.\.|php:|data:|filter/i', $f)) {
    $msg = '<div class="msg err">文件名包含非法字符，已拦截。</div>';
} else {
    $real = @iconv($enc, 'UTF-8//IGNORE', $f);
    if ($real === false || $real === '') {
        $msg = '<div class="msg err">编码转换失败。</div>';
    } else {
        $path = __DIR__ . '/' . $real;
        if (!is_file($path)) {
            $msg = '<div class="msg err">文件不存在：' . htmlspecialchars($real) . '</div>';
        } else {
            $body = file_get_contents($path);
        }
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>文档预览</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>文档预览 · 多语言支持</h2><span class="tag">文件包含 / 编码</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">预览帮助文档。站点支持多种页面编码，当前编码由 cookie 里的 <code>lang</code> 决定。flag 就在本目录的 <code>flag.txt</code> 里。</p>
    <?php echo $msg; ?>
    <form method="get">
      <label>文件名</label>
      <input type="text" name="f" value="<?php echo htmlspecialchars($f); ?>">
      <button type="submit">预览</button>
    </form>
    <?php if ($body !== '') { echo '<pre>' . htmlspecialchars($body) . '</pre>'; } ?>
    <div class="hint">
      提示：安全检查看的是你提交的"原始字节"，而实际打开文件用的是"转码之后"的字符串。如果某个编码能把敏感词编码成另一串字节，检查就会失效。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
