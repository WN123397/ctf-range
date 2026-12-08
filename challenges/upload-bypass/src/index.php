<?php
$msg = '';
if (isset($_POST['submit']) && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    if ($f['error'] === UPLOAD_ERR_OK) {
        // 服务端只检查后缀（黑名单：php），但未检查内容
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        if (in_array($ext, array('php'))) {
            $msg = '<div class="msg err">服务器拒绝：不允许上传 php 文件。</div>';
        } else {
            $dest = __DIR__ . '/uploads/' . basename($f['name']);
            if (move_uploaded_file($f['tmp_name'], $dest)) {
                $msg = '<div class="msg ok">上传成功：<code>uploads/' . htmlspecialchars($f['name']) . '</code></div>';
            } else {
                $msg = '<div class="msg err">保存失败，请检查 uploads 目录权限。</div>';
            }
        }
    } else {
        $msg = '<div class="msg err">上传出错。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>文件上传绕过</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>头像上传</h2><span class="tag">文件上传</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">只允许上传图片。服务器上有个隐藏的 <code>flag.txt</code>，想办法通过上传的文件读取它。</p>
    <?php echo $msg; ?>
    <form method="post" enctype="multipart/form-data" onsubmit="return check()">
      <label>选择文件</label>
      <input type="file" name="file" id="file" style="padding:8px">
      <button type="submit" name="submit">上传</button>
    </form>
    <div class="hint">
      提示：前端 JS 只允许图片后缀（可绕过），服务端只拦截了 <code>php</code>，但没有验证文件内容。
      Apache 配置了 <code>php5</code> 后缀也会当作 PHP 执行。
      传一个内容为 <code>&lt;?php readfile('/flag'); ?&gt;</code> 的脚本（后缀用 php5），访问它就能拿到 flag。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
<script>
function check(){
  var f=document.getElementById('file').value;
  if(!/\.(jpg|jpeg|png|gif)$/i.test(f)){alert('只允许 jpg/png/gif 图片！');return false;}
  return true;
}
</script>
</body></html>
