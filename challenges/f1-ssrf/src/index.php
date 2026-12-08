<?php
/**
 * F1 · SSRF 打内网
 * 只做了字符串级别的内网黑名单，换个 IP 写法就绕过去了。
 */
$msg  = '';
$body = '';
$url  = isset($_GET['url']) ? $_GET['url'] : '';

if ($url !== '') {
    if (!preg_match('/^https?:\/\//i', $url)) {
        $msg = '<div class="msg err">只支持 http / https 协议。</div>';
    } elseif (stripos($url, '127.0.0.1') !== false || stripos($url, 'localhost') !== false || stripos($url, '169.254') !== false) {
        $msg = '<div class="msg err">禁止访问内网地址。</div>';
    } else {
        $ctx = stream_context_create(array('http' => array('timeout' => 5, 'follow_location' => 0)));
        $body = @file_get_contents($url, false, $ctx);
        if ($body === false) {
            $msg = '<div class="msg err">抓取失败。</div>';
        } else {
            $msg = '<div class="msg ok">抓取成功，内容如下。</div>';
        }
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>网页截图预览</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>链接预览</h2><span class="tag">SSRF</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">输入链接，服务器会代替你去抓取内容。同一容器里有个只对"本机"开放的内部接口：<code>/internal/flag.php</code>。</p>
    <?php echo $msg; ?>
    <form method="get">
      <label>URL</label>
      <input type="text" name="url" value="<?php echo htmlspecialchars($url); ?>" placeholder="http://example.com/">
      <button type="submit">抓取</button>
    </form>
    <?php if ($body !== '') { echo '<pre>' . htmlspecialchars(substr($body, 0, 3000)) . '</pre>'; } ?>
    <div class="hint">
      提示：黑名单只认一种"写法"的地址。但同一个 IP 可以有很多种写法，操作系统都认。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
