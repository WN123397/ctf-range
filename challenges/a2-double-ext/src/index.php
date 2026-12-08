<?php
/**
 * A2 · 双后缀绕过
 * 校验取「点分后的第二段」做白名单，落盘却用原始文件名。
 */
$msg = '';
if (isset($_POST['submit']) && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    if ($f['error'] === UPLOAD_ERR_OK) {
        $name  = basename($f['name']);
        $parts = explode('.', $name);
        // 只取第二段：shell.jpeg.php -> jpeg
        $ext = strtolower(isset($parts[1]) ? $parts[1] : '');
        $white = array('jpg', 'jpeg', 'png', 'gif');
        if (!in_array($ext, $white)) {
            $msg = '<div class="msg err">只允许 jpg / jpeg / png / gif 格式的图片。</div>';
        } else {
            $dest = __DIR__ . '/uploads/' . $name;
            if (move_uploaded_file($f['tmp_name'], $dest)) {
                $url = 'uploads/' . htmlspecialchars($name);
                $msg = '<div class="msg ok">头像已保存：<a href="' . $url . '" target="_blank">' . $url . '</a></div>';
            } else {
                $msg = '<div class="msg err">保存失败。</div>';
            }
        }
    } else {
        $msg = '<div class="msg err">上传出错（code=' . (int)$f['error'] . '）。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>头像上传 · 双后缀</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>头像上传服务</h2><span class="tag">文件上传</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">只能上传图片。目标：让服务器执行你的代码，读取<code>/flag</code>里的 flag。</p>
    <?php echo $msg; ?>
    <form method="post" enctype="multipart/form-data">
      <label>选择头像</label>
      <input type="file" name="file" style="padding:8px;margin-bottom:14px">
      <button type="submit" name="submit">上传</button>
    </form>
    <div class="hint">
      提示：服务端判断「是不是图片」和「保存在磁盘上的名字」用的是两套逻辑。注意文件名里可以有不止一个点。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
