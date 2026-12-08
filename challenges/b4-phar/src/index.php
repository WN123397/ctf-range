<?php
/**
 * B4 · phar:// 反序列化
 * 预览功能用 getimagesize() 处理 phar:// 流，元数据里的对象会被反序列化。
 */
error_reporting(0);

class ImageTool
{
    public $src   = '';
    public $label = 'thumbnail';

    public function __destruct()
    {
        if ($this->src !== '') {
            $c = @file_get_contents($this->src);
            if ($c !== false) {
                echo '<div class="msg info">缩略图备注：<pre>' . htmlspecialchars($c) . '</pre></div>';
            }
        }
    }
}

$msg = '';
if (isset($_POST['submit']) && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    if ($f['error'] === UPLOAD_ERR_OK) {
        $name = basename($f['name']);
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        if (!in_array($ext, array('jpg', 'jpeg', 'png', 'gif'))) {
            $msg = '<div class="msg err">只允许图片文件。</div>';
        } elseif (move_uploaded_file($f['tmp_name'], __DIR__ . '/uploads/' . $name)) {
            $msg = '<div class="msg ok">上传成功，可用下面的预览功能查看：<br><a href="?preview=' . urlencode($name) . '">预览 ' . htmlspecialchars($name) . '</a></div>';
        } else {
            $msg = '<div class="msg err">保存失败。</div>';
        }
    }
}

if (isset($_GET['preview'])) {
    $file = __DIR__ . '/uploads/' . basename($_GET['preview']);
    if (!file_exists($file)) {
        $msg = '<div class="msg err">文件不存在。</div>';
    } else {
        // 业务代码想拿到图片尺寸，对 phar:// 包装器也一视同仁
        $info = @getimagesize('phar://' . $file);
        $msg = $info
            ? '<div class="msg ok">图片尺寸：' . (int)$info[0] . ' x ' . (int)$info[1] . '</div>'
            : '<div class="msg err">无法识别为图片，已跳过处理。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>相册</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>相册 · 缩略图预览</h2><span class="tag">PHP 反序列化</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">上传图片后可以预览缩略图。flag 在<code>/flag</code>。</p>
    <?php echo $msg; ?>
    <form method="post" enctype="multipart/form-data">
      <label>上传图片</label>
      <input type="file" name="file" style="padding:8px;margin-bottom:14px">
      <button type="submit" name="submit">上传</button>
    </form>
    <div class="hint">
      提示：这里没有 <code>unserialize()</code>，但 PHP 的 <code>phar://</code> 包装器在打开文件时会自动反序列化元数据。
      只要能把一个 phar 文件传上来，再让它被文件函数打开就行。<b>生成 phar 需要 <code>php -d phar.readonly=0 脚本.php</code></b>。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
