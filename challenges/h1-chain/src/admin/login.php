<?php
/**
 * H1 综合链 · 后台登录（存在 SQL 注入）
 */
session_start();
$conn = @new mysqli(getenv('DB_HOST') ?: 'db', 'root', getenv('DB_PASS') ?: 'ctflab', 'ctf_lab');
if ($conn->connect_error) {
    die('<div class="msg err">数据库连接失败，请先点「一键配置环境」。</div>');
}
$conn->set_charset('utf8mb4');

$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = isset($_POST['username']) ? $_POST['username'] : '';
    $p = isset($_POST['password']) ? $_POST['password'] : '';
    // 这里的 username 没有做任何处理
    $sql = "SELECT id, username FROM h1_users WHERE username='$u' AND password='" . md5($p) . "'";
    $res = @$conn->query($sql);
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $_SESSION['h1_admin'] = $row['username'];
        $msg = '<div class="msg ok">登录成功，正在跳转...<meta http-equiv="refresh" content="1;url=upload.php"></div>';
    } else {
        $msg = '<div class="msg err">账号或密码错误。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>后台登录</title><link rel="stylesheet" href="../_style.css"></head><body>
<a href="../index.php" class="back">← 返回官网</a>
<div class="box">
  <div class="box-hd"><h2>运营后台登录</h2><span class="tag">综合链</span></div>
  <div class="box-bd">
    <?php echo $msg; ?>
    <form method="post">
      <label>用户名</label><input type="text" name="username" placeholder="username">
      <label>密码</label><input type="password" name="password" placeholder="password">
      <button type="submit">登录</button>
    </form>
    <div class="hint">内部系统，仅限运营人员使用。</div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
