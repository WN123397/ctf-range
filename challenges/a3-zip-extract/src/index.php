<?php
/**
 * A3 · 压缩包解压上传
 * 外层只校验 .zip，解压后不检查内部文件名的扩展名。
 */
$msg = '';
$list = array();
if (isset($_POST['submit']) && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    if ($f['error'] === UPLOAD_ERR_OK) {
        $name = basename($f['name']);
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if ($ext !== 'zip') {
            $msg = '<div class="msg err">只允许上传 .zip 压缩包。</div>';
        } else {
            $dir = __DIR__ . '/uploads/pkg_' . substr(md5(uniqid('', true)), 0, 8);
            if (@mkdir($dir, 0777, true)) {
                $zipFile = $dir . '/upload.zip';
                if (move_uploaded_file($f['tmp_name'], $zipFile)) {
                    $zip = new ZipArchive();
                    if ($zip->open($zipFile) === true) {
                        $zip->extractTo($dir);
                        $zip->close();
                        @unlink($zipFile);
                        $files = scandir($dir);
                        foreach ($files as $fn) {
                            if ($fn === '.' || $fn === '..') continue;
                            $rel = 'uploads/' . basename($dir) . '/' . $fn;
                            $list[] = '<a href="' . htmlspecialchars($rel) . '" target="_blank">' . htmlspecialchars($fn) . '</a>';
                        }
                        $msg = '<div class="msg ok">解压完成，共 ' . count($list) . ' 个文件。</div>';
                    } else {
                        $msg = '<div class="msg err">不是有效的 zip 文件。</div>';
                    }
                }
            }
        }
    } else {
        $msg = '<div class="msg err">上传出错（code=' . (int)$f['error'] . '）。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>素材包上传</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>素材包上传</h2><span class="tag">文件上传</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">运营后台上传图片素材包（zip），服务端会自动解压到素材目录。flag 在<code>/flag</code>。</p>
    <?php echo $msg; ?>
    <?php if ($list) { echo '<div class="msg info">解压出的文件：<br>' . implode(' &nbsp; ', $list) . '</div>'; } ?>
    <form method="post" enctype="multipart/form-data">
      <label>选择压缩包</label>
      <input type="file" name="file" accept=".zip" style="padding:8px;margin-bottom:14px">
      <button type="submit" name="submit">上传并解压</button>
    </form>
    <div class="hint">
      提示：安全检查只看了「压缩包本身」这一层。压缩包里装的是什么，服务端没有再看一眼。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
