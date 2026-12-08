<?php
session_start();
$conn = @new mysqli(getenv('DB_HOST') ?: 'db', 'root', getenv('DB_PASS') ?: 'ctflab', 'ctf_sl');
if ($conn->connect_error) { die('DB error'); }
$conn->set_charset('utf8');

$msg = '';
if (isset($_POST['username'], $_POST['password'])) {
    $u = $_POST['username'];
    $p = $_POST['password'];
    // 故意拼接，存在 SQL 注入
    $sql = "SELECT * FROM users WHERE username='$u' AND password='$p'";
    $res = @$conn->query($sql);
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        if (!empty($row['flag'])) {
            $msg = '<div class="msg ok">登录成功，欢迎管理员！<br>你的 Flag：<b>' . htmlspecialchars($row['flag']) . '</b></div>';
        } else {
            $msg = '<div class="msg info">登录成功：' . htmlspecialchars($row['nickname']) . '。但普通用户没有 flag。</div>';
        }
    } else {
        $msg = '<div class="msg err">用户名或密码错误。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>SQL 登录绕过</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>后台登录</h2><span class="tag">SQL 注入</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">管理员的账号里藏着 flag，想办法以管理员身份登录。</p>
    <?php echo $msg; ?>
    <form method="post">
      <label>用户名</label><input type="text" name="username" placeholder="username">
      <label>密码</label><input type="password" name="password" placeholder="password">
      <button type="submit">登录</button>
    </form>
    <div class="hint">提示：SQL 语句被直接拼接。想想怎么让 WHERE 条件恒真，并注释掉后面的部分。</div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
