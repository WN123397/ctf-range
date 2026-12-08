<?php
/**
 * C4 · 布尔盲注
 * 页面只告诉你「存在 / 不存在」，不回显数据、不回显报错。
 */
$msg  = '';
$id   = isset($_GET['id']) ? $_GET['id'] : '1';

$conn = @new mysqli(getenv('DB_HOST') ?: 'db', 'root', getenv('DB_PASS') ?: 'ctflab', 'ctf_lab');
if ($conn->connect_error) {
    die('<div class="msg err">数据库连接失败，请先点「一键配置环境」。</div>');
}
$conn->set_charset('utf8mb4');

$sql = "SELECT name FROM c4_products WHERE id=$id";
$res = @$conn->query($sql);
if ($res === false) {
    $msg = '<div class="msg err">查询异常。</div>';
} elseif ($res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $msg = '<div class="msg ok">商品存在：' . htmlspecialchars($row['name']) . '</div>';
} else {
    $msg = '<div class="msg err">该商品不存在。</div>';
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>商品详情</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>商品详情</h2><span class="tag">SQL 注入</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">通过 id 查询商品。页面只会告诉你"存在"或"不存在"，没有报错、没有数据回显。flag 在另一张表里。</p>
    <?php echo $msg; ?>
    <form method="get">
      <label>商品 id</label>
      <input type="text" name="id" value="<?php echo htmlspecialchars($id); ?>">
      <button type="submit">查询</button>
    </form>
    <div class="hint">
      提示：既然只有"真 / 假"两个状态，就把它当成一个只能回答是非题的黑盒。每次问一个字母，问到最后就是 flag。也可以让数据库"卡一会儿"来区分真假。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
