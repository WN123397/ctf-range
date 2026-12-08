<?php
/**
 * D2 · php://filter 大小写绕过
 * 黑名单用小写字面量匹配，而 PHP 的流包装器名不区分大小写。
 */
$msg = '';
$page = isset($_GET['page']) ? $_GET['page'] : 'pages/intro.php';

if (preg_match('/php:|filter|\.\./', $page)) {
    $msg = '<div class="msg err">参数包含非法字符，已拦截。</div>';
} else {
    ob_start();
    include($page);
    $html = ob_get_clean();
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>帮助中心</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>帮助中心</h2><span class="tag">文件包含</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">帮助中心按 <code>page</code> 参数加载不同的模板。开发者在某个模板里留了注释，flag 就在里面。</p>
    <?php echo $msg; ?>
    <form method="get">
      <label>页面</label>
      <input type="text" name="page" value="<?php echo htmlspecialchars($page); ?>">
      <button type="submit">打开</button>
    </form>
    <?php if (isset($html)) { echo '<div class="msg info">模板输出：</div><pre>' . htmlspecialchars($html) . '</pre>'; } ?>
    <div class="hint">
      提示：把 PHP 源码当文件读出来时，常用的伪协议名字会出现在 URL 里——但黑名单只认小写。另外，读源码时要先编码，否则会被 PHP 执行掉。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
