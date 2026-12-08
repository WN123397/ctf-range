<?php
$conn = @new mysqli(getenv('DB_HOST') ?: 'db', 'root', getenv('DB_PASS') ?: 'ctflab', 'ctf_idor');
if ($conn->connect_error) { die('DB error'); }
$conn->set_charset('utf8');

$id = isset($_GET['id']) ? $_GET['id'] : '2';
$id = intval($id);
if ($id <= 0) $id = 2;
$res = @$conn->query("SELECT id,username,nickname,note FROM users WHERE id=$id");
$row = ($res && $res->num_rows > 0) ? $res->fetch_assoc() : null;
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>越权查看</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>用户信息</h2><span class="tag">越权访问</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">当前你是普通用户（ID=2）。系统中还有别人的资料，其中一个人的笔记里藏了 flag。</p>
    <div style="margin-bottom:18px">
      <?php foreach (array(1,2,3) as $n): ?>
        <a href="?id=<?php echo $n; ?>" style="display:inline-block;margin-right:10px;padding:5px 12px;border:1px solid #262d3d;border-radius:6px;<?php echo $n===$id?'border-color:#5b8cff;color:#5b8cff':''; ?>">用户 <?php echo $n; ?></a>
      <?php endforeach; ?>
    </div>
    <?php if ($row): ?>
      <table>
        <tr><td>ID</td><td><?php echo (int)$row['id']; ?></td></tr>
        <tr><td>用户名</td><td><?php echo htmlspecialchars($row['username']); ?></td></tr>
        <tr><td>昵称</td><td><?php echo htmlspecialchars($row['nickname']); ?></td></tr>
        <tr><td>笔记</td><td><?php echo htmlspecialchars($row['note']); ?></td></tr>
      </table>
      <?php if (strpos($row['note'], 'flag{') !== false): ?>
        <?php preg_match('/flag\{[^}]+\}/', $row['note'], $m); ?>
        <div class="msg ok">发现 Flag：<b><?php echo htmlspecialchars($m[0]); ?></b></div>
      <?php endif; ?>
    <?php else: ?>
      <div class="msg err">用户不存在。</div>
    <?php endif; ?>
    <div class="hint">提示：页面通过 URL 里的 id 参数决定显示谁的信息，没有校验你是否本人。试着改改地址栏里的数字。</div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
