<?php
/**
 * C3 · 堆叠注入 + 预处理语句绕过
 * 登录框用 multi_query，且黑名单拦了 select/union/from/空白，只能把 SQL 转成十六进制再 PREPARE。
 */
$rows = array();
$msg  = '';
$u = isset($_POST['username']) ? $_POST['username'] : '';
$p = isset($_POST['password']) ? $_POST['password'] : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (preg_match('/union|select|where|\s|--|sleep|benchmark/i', $u . $p)) {
        $msg = '<div class="msg err">检测到危险关键字，已拦截。</div>';
    } else {
        $conn = @new mysqli(getenv('DB_HOST') ?: 'db', 'root', getenv('DB_PASS') ?: 'ctflab', 'ctf_lab');
        if ($conn->connect_error) {
            $msg = '<div class="msg err">数据库连接失败，请先点「一键配置环境」。</div>';
        } else {
            $conn->set_charset('utf8mb4');
            $sql = "SELECT id, username FROM c3_users WHERE username='$u' AND password='$p'";
            if ($conn->multi_query($sql)) {
                do {
                    if ($r = $conn->store_result()) {
                        while ($row = $r->fetch_row()) {
                            $rows[] = $row;
                        }
                        $r->free();
                    }
                    if (!$conn->more_results()) break;
                    if (!$conn->next_result()) break;
                } while (true);
            }
            $msg = $rows
                ? '<div class="msg ok">查询返回 ' . count($rows) . ' 行结果。</div>'
                : '<div class="msg err">用户名或密码错误。</div>';
        }
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>后台登录</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>后台登录</h2><span class="tag">SQL 注入</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">这版登录框加了 WAF：关键字和空格都会被拦。但它允许一次执行多条语句。</p>
    <?php echo $msg; ?>
    <?php if ($rows) { echo '<table>'; foreach ($rows as $r) { echo '<tr><td>' . htmlspecialchars(implode(' | ', $r)) . '</td></tr>'; } echo '</table>'; } ?>
    <form method="post">
      <label>用户名</label><input type="text" name="username" placeholder="admin">
      <label>密码</label><input type="password" name="password" placeholder="随便填">
      <button type="submit">登录</button>
    </form>
    <div class="hint">
      提示：<code>select</code> 这个词被拦了，但 MySQL 可以在运行时"准备"一条由变量给出的语句。变量可以用十六进制写，这样整个 payload 里一个关键字都不出现。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
