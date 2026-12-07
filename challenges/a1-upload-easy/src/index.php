<?php
$msg = '';
if (isset($_POST['submit']) && isset($_FILES['file'])) {
    $f = $_FILES['file'];
    if ($f['error'] === UPLOAD_ERR_OK) {
        $name = basename($f['name']);
        $ext  = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $blackExt = array('php', 'php3', 'php5', 'phtml', 'pht', 'phar');
        if (in_array($ext, $blackExt)) {
            $msg = '<div class="msg err">不允许上传脚本文件（.' . htmlspecialchars($ext) . '）。</div>';
        } else {
            $dest = __DIR__ . '/uploads/' . $name;
            if (move_uploaded_file($f['tmp_name'], $dest)) {
                $url = 'uploads/' . htmlspecialchars($name);
                $msg = '<div class="msg ok">上传成功：<a href="' . $url . '" target="_blank">' . $url . '</a></div>';
            } else {
                $msg = '<div class="msg err">保存失败，请检查 uploads 目录权限。</div>';
            }
        }
    } else {
        $msg = '<div class="msg err">上传出错（code=' . (int)$f['error'] . '）。</div>';
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<title>头像上传</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;padding:40px 16px;background:#11151c;color:#d7dce6;font:14px/1.6 "Segoe UI",system-ui,sans-serif}
  .box{max-width:640px;margin:0 auto;background:#171c25;border:1px solid #252c38;border-radius:10px;overflow:hidden}
  .box-hd{display:flex;align-items:center;gap:10px;padding:16px 20px;border-bottom:1px solid #252c38}
  .box-hd h2{margin:0;font-size:15px;font-weight:600;color:#eef2f8}
  .tag{font-size:11px;padding:2px 8px;border-radius:999px;background:#1f3a5f;color:#8ec5ff}
  .box-bd{padding:20px}
  .box-bd p{color:#8a93a8;margin:0 0 18px}
  label{display:block;margin-bottom:6px;color:#a9b2c4;font-size:12px}
  input[type=file]{padding:8px;background:#11151c;border:1px solid #2b3444;border-radius:6px;color:#c7cede;width:100%}
  button{margin-top:14px;padding:9px 20px;background:#2f6fdd;border:0;border-radius:6px;color:#fff;font-size:14px;cursor:pointer}
  button:hover{background:#3d80ef}
  .msg{margin:0 0 16px;padding:10px 12px;border-radius:6px;font-size:13px}
  .ok{background:#14301f;border:1px solid #1f5c38;color:#7ee2a8}
  .err{background:#331a1a;border:1px solid #5f2626;color:#f29a9a}
  .ok a{color:#9ff0c5}
  .hint{margin-top:22px;padding:12px 14px;border-left:3px solid #3a4a63;background:#131821;color:#8a93a8;font-size:13px}
  code{background:#1d2430;padding:1px 5px;border-radius:4px;color:#9fd0ff;font-family:Consolas,monospace}
  .box-ft{padding:12px 20px;border-top:1px solid #252c38;color:#5f6878;font-size:12px}
</style>
</head>
<body>
<div class="box">
  <div class="box-hd"><h2>头像上传</h2><span class="tag">文件上传</span></div>
  <div class="box-bd">
    <p>上传一张头像。目标：读取 <code>/flag</code>。它在站点根目录之外，权限为 <code>root:www-data 440</code>，直接访问是拿不到的。</p>
    <?php echo $msg; ?>
    <form method="post" enctype="multipart/form-data" onsubmit="return check()">
      <label>选择文件</label>
      <input type="file" name="file" id="file">
      <button type="submit" name="submit">上传</button>
    </form>
    <div class="hint">
      提示：服务端会拒绝脚本后缀，但它的检查并不完整——「文件名」和「文件后缀」是两个不同的东西。
      另外，Apache 会读取上传目录里的配置文件，而配置文件能改变该目录下文件被解析的方式。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 容器环境</div>
</div>
<script>
function check(){
  var f = document.getElementById('file').value;
  if(!/\.(jpg|jpeg|png|gif)$/i.test(f)){ alert('只允许 jpg/png/gif 图片！'); return false; }
  return true;
}
</script>
</body>
</html>
