<?php
/**
 * G4 · 前端状态篡改
 * 分数在小游戏里累加，领奖时直接把分数POST给服务端，服务端完全信任。
 */
$msg  = '';
$flag = '';
$score = isset($_POST['score']) ? (int)$_POST['score'] : -1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($score >= 100) {
        $flag = @file_get_contents('/flag');
    } else {
        $msg = '<div class="msg err">积分不足（当前 ' . $score . ' 分，需要 100 分）。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>积分商城</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>积分商城 · 领奖</h2><span class="tag">逻辑漏洞</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">玩小游戏攒到 100 分可以领奖。分数由浏览器计算，领奖时提交给服务端。</p>
    <?php echo $msg; ?>
    <?php if ($flag !== '') { echo '<div class="msg ok">领奖成功，Flag：<b>' . htmlspecialchars($flag) . '</b></div>'; } ?>
    <div class="msg info">当前积分：<b id="score">0</b> / 100</div>
    <button type="button" onclick="addScore()">点我加分（+7）</button>
    <form method="post" id="prize">
      <input type="hidden" name="score" id="scoreInput" value="0">
      <button type="submit" style="margin-top:14px">提交领奖</button>
    </form>
    <div class="hint">
      提示：分数是浏览器算的，提交时也是浏览器说了算。服务端有没有自己重新算一遍？
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
<script>
var s = 0;
function addScore(){
  s += 7;
  document.getElementById('score').textContent = s;
  document.getElementById('scoreInput').value = s;
}
</script>
</body></html>
