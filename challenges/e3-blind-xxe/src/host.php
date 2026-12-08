<?php
/**
 * E3 配套设施：DTD 托管（模拟攻击者控制的服务器）
 */
$msg = '';
$name = 'payload';
$saved = false;
$url = '';

$dir = __DIR__ . '/dtd';
if (!is_dir($dir)) @mkdir($dir, 0777, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $content = isset($_POST['content']) ? $_POST['content'] : '';
    if (trim($content) === '') {
        $msg = '<div class="msg err">内容不能为空。</div>';
    } else {
        $file = $dir . '/' . $name . '.dtd';
        if (@file_put_contents($file, $content) !== false) {
            $saved = true;
            $url = 'http://127.0.0.1/dtd/' . $name . '.dtd';
            $msg = '<div class="msg ok">已保存，外部 DTD 地址：<br><code>' . htmlspecialchars($url) . '</code></div>';
        } else {
            $msg = '<div class="msg err">保存失败。</div>';
        }
    }
}
$current = @file_get_contents($dir . '/' . $name . '.dtd');
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>DTD 托管</title><link rel="stylesheet" href="_style.css"></head><body>
<a href="index.php" class="back">← 返回接口</a>
<div class="box">
  <div class="box-hd"><h2>DTD 托管（模拟你的服务器）</h2><span class="tag">辅助</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:16px">把你写好的 DTD 放在这里，目标站点会把它当作外部 DTD 加载。文件固定保存为 <code>dtd/payload.dtd</code>。</p>
    <?php echo $msg; ?>
    <form method="post">
      <label>DTD 内容</label>
      <textarea name="content" rows="6" placeholder="&lt;!ENTITY ...&gt;"><?php echo htmlspecialchars((string)$current); ?></textarea>
      <button type="submit">托管</button>
    </form>
    <div class="hint">
      一个方向：先定义外部实体读文件，再用第二个参数实体把内容拼进 <code>collect.php?d=...</code> 的 URL。
      注意：参数实体（<code>%</code> 开头）只能在外部 DTD 里这样嵌套。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
