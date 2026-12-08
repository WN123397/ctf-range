<?php
/**
 * H1 综合链 · 后台素材上传（登录后可上传任意文件）
 */
session_start();
if (empty($_SESSION['h1_admin'])) {
    header('Location: login.php');
    exit;
}

$msg  = '';
$list = array();
if (isset($_POST['submit']) && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    if ($f['error'] === UPLOAD_ERR_OK) {
        $name = basename($f['name']);
        $dest = dirname(__DIR__) . '/uploads/' . $name;
        if (move_uploaded_file($f['tmp_name'], $dest)) {
            $url = '../uploads/' . htmlspecialchars($name);
            $msg = '<div class="msg ok">上传成功：<a href="' . $url . '" target="_blank">' . $url . '</a></div>';
        } else {
            $msg = '<div class="msg err">保存失败。</div>';
        }
    }
}

$dir = dirname(__DIR__) . '/uploads';
foreach ((array)@scandir($dir) as $fn) {
    if ($fn === '.' || $fn === '..') continue;
    $list[] = '<a href="../uploads/' . htmlspecialchars($fn) . '" target="_blank">' . htmlspecialchars($fn) . '</a>';
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>素材上传</title><link rel="stylesheet" href="../_style.css"></head><body>
<a href="login.php" class="back">← 后台</a>
<div class="box">
  <div class="box-hd"><h2>运营后台 · 素材上传</h2><span class="tag">综合链</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:14px">登录身份：<?php echo htmlspecialchars($_SESSION['h1_admin']); ?></p>
    <?php echo $msg; ?>
    <form method="post" enctype="multipart/form-data">
      <label>上传素材</label>
      <input type="file" name="file" style="padding:8px;margin-bottom:14px">
      <button type="submit" name="submit">上传</button>
    </form>
    <?php if ($list) { echo '<div class="msg info">已有素材：<br>' . implode(' &nbsp; ', $list) . '</div>'; } ?>
    <div class="hint">上传目录里的文件会按原样保存。</div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
