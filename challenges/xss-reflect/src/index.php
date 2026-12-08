<?php
// 模拟管理员 Cookie（flag 不出现在页面源码中）
setcookie('admin_flag', getenv('FLAG') ?: 'flag{local_dev_only}', time() + 3600, '/');
$kw = isset($_GET['kw']) ? $_GET['kw'] : '';
$result = '';
if ($kw !== '') {
    // 故意不过滤，直接回显
    $result = '<div class="msg info">你搜索的关键词是：<b>' . $kw . '</b></div>';
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>反射型 XSS</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>站内搜索</h2><span class="tag">XSS</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">搜索关键词会被显示在页面上。管理员的浏览器里存着 flag（在 Cookie 中），你的目标是让页面弹出它。</p>
    <form method="get">
      <label>关键词</label>
      <input type="text" name="kw" value="<?php echo htmlspecialchars($kw); ?>" placeholder="输入关键词">
      <button type="submit">搜索</button>
    </form>
    <?php echo $result; ?>
    <div class="hint">提示：输入的内容没经过滤就写进了 HTML。试试 <code>&lt;script&gt;alert(document.cookie)&lt;/script&gt;</code>。如果弹出 flag，把它复制到平台的 Flag 提交框即可。</div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
