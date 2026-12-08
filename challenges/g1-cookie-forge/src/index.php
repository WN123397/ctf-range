<?php
/**
 * G1 · Cookie 伪造登录
 * 后台只检查两个 cookie 的字面值，没有服务端会话校验。
 */
$role   = isset($_COOKIE['role']) ? $_COOKIE['role'] : 'guest';
$ticket = isset($_COOKIE['ticket']) ? $_COOKIE['ticket'] : '';
$msg    = '';
$flag   = '';

if ($role === 'admin' && $ticket !== '') {
    $flag = @file_get_contents('/flag');
} else {
    $msg = '<div class="msg info">当前身份：' . htmlspecialchars($role) . '（访客无法进入管理后台）</div>';
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>运营后台</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>运营后台</h2><span class="tag">认证绕过</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">后台的权限判断完全依赖浏览器带来的 Cookie。想办法让系统认为你是管理员。</p>
    <?php echo $msg; ?>
    <?php if ($flag !== '') { echo '<div class="msg ok">欢迎管理员，Flag：<b>' . htmlspecialchars($flag) . '</b></div>'; } ?>
    <table style="margin-top:14px">
      <tr><td>role</td><td><?php echo htmlspecialchars($role); ?></td></tr>
      <tr><td>ticket</td><td><?php echo htmlspecialchars($ticket === '' ? '(空)' : $ticket); ?></td></tr>
    </table>
    <div class="hint">
      提示：浏览器里的 Cookie 是用户可以随便改的。开发者通常用「开发者工具 → Application → Cookies」来演示这一点。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
