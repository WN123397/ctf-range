<?php
/**
 * C2 · 二次注入
 * 注册时转义入库，改密时从数据库取出用户名直接拼接——转义在这一步失效。
 */
session_start();
$conn = @new mysqli(getenv('DB_HOST') ?: 'db', 'root', getenv('DB_PASS') ?: 'ctflab', 'ctf_lab');
if ($conn->connect_error) {
    die('<div class="msg err">数据库连接失败，请先点「一键配置环境」。</div>');
}
$conn->set_charset('utf8mb4');

$msg  = '';
$view = '';
$act  = isset($_POST['act']) ? $_POST['act'] : '';

// ---------- 注册 ----------
if ($act === 'reg') {
    $u = $conn->real_escape_string($_POST['username']);
    $p = md5($_POST['password']);
    $sql = "INSERT INTO c2_users (username, password) VALUES ('$u', '$p')";
    if (@$conn->query($sql)) {
        $_SESSION['uid'] = $conn->insert_id;
        $msg = '<div class="msg ok">注册成功，已自动登录。</div>';
    } else {
        $msg = '<div class="msg err">注册失败：' . htmlspecialchars($conn->error) . '</div>';
    }
}

// ---------- 登录 ----------
if ($act === 'login') {
    $u = $conn->real_escape_string($_POST['username']);
    $p = md5($_POST['password']);
    $res = $conn->query("SELECT id, username, flag FROM c2_users WHERE username='$u' AND password='$p'");
    if ($res && $row = $res->fetch_assoc()) {
        $_SESSION['uid'] = $row['id'];
        if (!empty($row['flag'])) {
            $view = '<div class="msg ok">欢迎管理员，Flag：<b>' . htmlspecialchars($row['flag']) . '</b></div>';
        } else {
            $msg = '<div class="msg ok">登录成功：' . htmlspecialchars($row['username']) . '（普通用户）</div>';
        }
    } else {
        $msg = '<div class="msg err">账号或密码错误。</div>';
    }
}

// ---------- 修改密码（二次注入点）----------
if ($act === 'chpwd' && !empty($_SESSION['uid'])) {
    // 先根据登录态查出用户名
    $r = $conn->query("SELECT username FROM c2_users WHERE id=" . (int)$_SESSION['uid']);
    $u = ($r && $row = $r->fetch_assoc()) ? $row['username'] : '';   // 来自数据库，原样使用
    $new = md5($_POST['password']);
    $sql = "UPDATE c2_users SET password='$new' WHERE username='$u'";
    if (@$conn->query($sql)) {
        $msg = '<div class="msg ok">密码已更新（本次影响 ' . $conn->affected_rows . ' 行）。</div>';
    } else {
        $msg = '<div class="msg err">修改失败：' . htmlspecialchars($conn->error) . '</div>';
    }
}

$me = '';
if (!empty($_SESSION['uid'])) {
    $r = $conn->query("SELECT username FROM c2_users WHERE id=" . (int)$_SESSION['uid']);
    if ($r && $row = $r->fetch_assoc()) $me = $row['username'];
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>会员中心</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>会员中心</h2><span class="tag">SQL 注入</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">注册账号后可以修改自己的密码。管理员账号 <code>admin</code> 的密码没人知道，但它名下存着 flag。</p>
    <?php echo $msg . $view; ?>
    <?php if ($me !== '') { echo '<div class="msg info">当前登录：' . htmlspecialchars($me) . '</div>'; } ?>

    <form method="post" style="margin-bottom:22px">
      <input type="hidden" name="act" value="reg">
      <label>注册 · 用户名</label><input type="text" name="username" placeholder="用户名">
      <label>注册 · 密码</label><input type="password" name="password" placeholder="密码">
      <button type="submit">注册</button>
    </form>

    <form method="post" style="margin-bottom:22px">
      <input type="hidden" name="act" value="login">
      <label>登录 · 用户名</label><input type="text" name="username" placeholder="用户名">
      <label>登录 · 密码</label><input type="password" name="password" placeholder="密码">
      <button type="submit">登录</button>
    </form>

    <form method="post">
      <input type="hidden" name="act" value="chpwd">
      <label>修改密码（仅登录后可用）</label><input type="password" name="password" placeholder="新密码">
      <button type="submit">修改</button>
    </form>

    <div class="hint">
      提示：注册时的特殊字符会被转义，这一步没有问题。问题在于修改密码时，用户名是从数据库里取出来再拼进 SQL 的——它已经被"洗白"过一次，谁也不会再检查一遍。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
