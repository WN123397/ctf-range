<?php
$out = '';
if (isset($_POST['host'])) {
    $host = $_POST['host'];
    // 故意直接拼接执行命令：把输入交给 echo 回显（模拟"主机名解析诊断"）
    $cmd = 'echo Resolving: ' . $host;
    $out = shell_exec($cmd . ' 2>&1');
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>命令执行</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>主机名解析诊断</h2><span class="tag">命令注入</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">输入主机名，服务器会回显解析结果。服务器根目录下有 <code>/flag</code>。</p>
    <form method="post">
      <label>主机名</label>
      <input type="text" name="host" value="example.com" placeholder="example.com">
      <button type="submit">诊断</button>
    </form>
    <?php if ($out !== ''): ?>
      <pre><?php echo htmlspecialchars($out); ?></pre>
    <?php endif; ?>
    <div class="hint">提示：输入的内容被拼进了系统命令。Windows 下用 <code>&amp;</code> 可以连接多条命令，试试 <code>example.com; cat /flag</code>。</div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
