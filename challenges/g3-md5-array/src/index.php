<?php
/**
 * G3 · md5 弱类型 / 数组绕过
 * 要求两个参数不同、但 md5 相同。真正的陷阱是 md5() 对数组会返回 null。
 */
$msg  = '';
$flag = '';
$a = isset($_GET['a']) ? $_GET['a'] : '';
$b = isset($_GET['b']) ? $_GET['b'] : '';

if ($a !== '' && $b !== '') {
    if ($a !== $b && @md5($a) === @md5($b)) {
        $flag = @file_get_contents('/flag');
    } else {
        $msg = '<div class="msg err">校验不通过：两个值必须不同，但 md5 必须相同。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>双因子校验</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>双因子校验</h2><span class="tag">PHP 弱类型</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">系统要求提交两个"不同"的值，但它们的 md5 必须相等。这本来是防重放的设计。</p>
    <?php echo $msg; ?>
    <?php if ($flag !== '') { echo '<div class="msg ok">校验通过，Flag：<b>' . htmlspecialchars($flag) . '</b></div>'; } ?>
    <form method="get">
      <label>参数 a</label><input type="text" name="a" value="">
      <label>参数 b</label><input type="text" name="b" value="">
      <button type="submit">校验</button>
    </form>
    <div class="hint">
      提示：md5 只接受字符串。如果传进去的不是字符串，函数会返回什么？两个"失败"的返回值之间能用 <code>===</code> 比较吗？
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
