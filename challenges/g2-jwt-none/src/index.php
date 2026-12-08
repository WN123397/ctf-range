<?php
/**
 * G2 · JWT alg:none 伪造
 * 手写 JWT 校验：算法为 none 时直接跳过验签。
 */
function b64url_decode($s)
{
    $s = strtr($s, '-_', '+/');
    $pad = strlen($s) % 4;
    if ($pad) $s .= str_repeat('=', 4 - $pad);
    return base64_decode($s);
}

function b64url_encode($s)
{
    return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
}

$secret = 'ctf-range-jwt-secret-2026';
$msg    = '';
$flag   = '';
$shown  = '';

$payloadGuest = array('user' => 'guest', 'role' => 'user');
$h = b64url_encode(json_encode(array('alg' => 'HS256', 'typ' => 'JWT')));
$p = b64url_encode(json_encode($payloadGuest));
$s = b64url_encode(hash_hmac('sha256', $h . '.' . $p, $secret, true));
$defaultToken = $h . '.' . $p . '.' . $s;

$token = isset($_COOKIE['token']) ? $_COOKIE['token'] : (isset($_GET['token']) ? $_GET['token'] : '');
if ($token === '') {
    $token = $defaultToken;
}
$shown = $token;

$parts = explode('.', $token);
if (count($parts) !== 3) {
    $msg = '<div class="msg err">Token 格式不是三段式。</div>';
} else {
    $header  = json_decode(b64url_decode($parts[0]), true);
    $payload = json_decode(b64url_decode($parts[1]), true);
    if (!is_array($header) || !is_array($payload)) {
        $msg = '<div class="msg err">Token 解析失败。</div>';
    } else {
        $alg = isset($header['alg']) ? strtolower($header['alg']) : '';
        $ok  = false;
        if ($alg === 'none') {
            $ok = true;                       // 无签名算法，不做校验
        } else {
            $expect = b64url_encode(hash_hmac('sha256', $parts[0] . '.' . $parts[1], $secret, true));
            $ok = hash_equals($expect, $parts[2]);
        }
        if (!$ok) {
            $msg = '<div class="msg err">签名校验失败。</div>';
        } elseif (isset($payload['user']) && $payload['user'] === 'admin') {
            $flag = @file_get_contents('/flag');
        } else {
            $msg = '<div class="msg info">当前登录用户：' . htmlspecialchars($payload['user']) . '（不是管理员）</div>';
        }
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>API 网关</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>API 网关 · 令牌校验</h2><span class="tag">JWT</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">网关用 JWT 判断身份。下面是发给访客的令牌，目标是把身份改成 <code>admin</code>。</p>
    <?php echo $msg; ?>
    <?php if ($flag !== '') { echo '<div class="msg ok">Flag：<b>' . htmlspecialchars($flag) . '</b></div>'; } ?>
    <label style="margin-top:12px">当前令牌</label>
    <pre><?php echo htmlspecialchars($shown); ?></pre>
    <form method="get">
      <label>提交令牌（也可写入 cookie：token=...）</label>
      <input type="text" name="token" value="">
      <button type="submit">校验</button>
    </form>
    <div class="hint">
      提示：JWT 是三段 base64url，中间那段就是身份信息（直接解码能看到 JSON）。服务端信任了头部里声明的"算法"——如果算法是"无"，它还会验签吗？
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
