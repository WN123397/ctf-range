<?php
/**
 * A4 · 条件竞争
 * 先落盘 → 再检查 → 检查失败才删除。落盘与删除之间存在时间窗口。
 */
$msg = '';
if (isset($_POST['submit']) && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    if ($f['error'] === UPLOAD_ERR_OK) {
        $name = basename($f['name']);
        $dest = __DIR__ . '/uploads/' . $name;

        // 先保存到最终位置（此时文件已经可以被请求）
        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            $black = array('php', 'php3', 'php4', 'php5', 'phtml', 'pht', 'phar', 'asp', 'jsp');
            if (in_array($ext, $black)) {
                usleep(400000);          // 模拟病毒扫描 / 图片检测，耗时约 0.4s
                @unlink($dest);
                $msg = '<div class="msg err">检测到脚本文件，已删除。</div>';
            } else {
                $url = 'uploads/' . htmlspecialchars($name);
                $msg = '<div class="msg ok">上传成功：<a href="' . $url . '" target="_blank">' . $url . '</a></div>';
            }
        } else {
            $msg = '<div class="msg err">保存失败。</div>';
        }
    } else {
        $msg = '<div class="msg err">上传出错（code=' . (int)$f['error'] . '）。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>附件上传</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>附件上传（带安全检测）</h2><span class="tag">文件上传</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">上传后会做一次"安全检测"，危险文件会被删掉。flag 在<code>/flag</code>。</p>
    <?php echo $msg; ?>
    <form method="post" enctype="multipart/form-data">
      <label>选择附件</label>
      <input type="file" name="file" style="padding:8px;margin-bottom:14px">
      <button type="submit" name="submit">上传</button>
    </form>
    <div class="hint">
      提示：文件是「先存在磁盘上，再被检查」的。从落盘到删除之间有一段很短的时间，这段时间里它已经可以通过 URL 访问了。
      这类漏洞叫条件竞争，需要让「访问」和「删除」同时发生。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
