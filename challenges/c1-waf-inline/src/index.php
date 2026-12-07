<?php
/**
 * C1 · 内联注释绕 WAF
 * 黑名单拦空白、union select 连写、or/and、注释符。
 */
$msg  = '';
$rows = array();
$kw   = isset($_GET['kw']) ? $_GET['kw'] : '';

$dbHost = getenv('DB_HOST') ?: '127.0.0.1';
$dbPass = getenv('DB_PASS') ?: 'root';

$conn = @new mysqli($dbHost, 'root', $dbPass, 'ctf_lab');
if ($conn->connect_error) {
    die('<div class="msg err">数据库连接失败。</div>');
}
$conn->set_charset('utf8mb4');

if ($kw !== '') {
    // ------- WAF -------
    if (preg_match('/union\s+select|\bor\b|\band\b|\s|--|sleep|benchmark/i', $kw)) {
        $msg = '<div class="msg err">检测到危险字符，已拦截。</div>';
    } else {
        $sql = "SELECT id, name, price, intro FROM c1_products WHERE name LIKE '%$kw%' AND status=1";
        $res = @$conn->query($sql);
        if ($res === false) {
            $msg = '<div class="msg err">查询出错：' . htmlspecialchars($conn->error) . '</div>';
        } elseif ($res->num_rows === 0) {
            $msg = '<div class="msg info">没有找到相关商品。</div>';
        } else {
            $msg = '<div class="msg ok">共找到 ' . $res->num_rows . ' 件商品。</div>';
            while ($r = $res->fetch_assoc()) {
                $rows[] = $r;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8">
<title>商品搜索</title>
<style>
  *{box-sizing:border-box}
  body{margin:0;padding:40px 16px;background:#11151c;color:#d7dce6;font:14px/1.6 "Segoe UI",system-ui,sans-serif}
  .box{max-width:720px;margin:0 auto;background:#171c25;border:1px solid #252c38;border-radius:10px;overflow:hidden}
  .box-hd{display:flex;align-items:center;gap:10px;padding:16px 20px;border-bottom:1px solid #252c38}
  .box-hd h2{margin:0;font-size:15px;font-weight:600;color:#eef2f8}
  .tag{font-size:11px;padding:2px 8px;border-radius:999px;background:#1f3a5f;color:#8ec5ff}
  .box-bd{padding:20px}
  .box-bd p{color:#8a93a8;margin:0 0 18px}
  label{display:block;margin-bottom:6px;color:#a9b2c4;font-size:12px}
  input[type=text]{width:100%;padding:9px 12px;background:#11151c;border:1px solid #2b3444;border-radius:6px;color:#dfe5ef;font-size:14px}
  button{margin-top:12px;padding:9px 20px;background:#2f6fdd;border:0;border-radius:6px;color:#fff;font-size:14px;cursor:pointer}
  button:hover{background:#3d80ef}
  .msg{margin:0 0 16px;padding:10px 12px;border-radius:6px;font-size:13px}
  .ok{background:#14301f;border:1px solid #1f5c38;color:#7ee2a8}
  .err{background:#331a1a;border:1px solid #5f2626;color:#f29a9a}
  .info{background:#1a2233;border:1px solid #2c3d5c;color:#9db6dc}
  table{width:100%;border-collapse:collapse;margin-top:14px;font-size:13px}
  td{padding:8px 10px;border-bottom:1px solid #252c38;color:#c2cad8}
  tr:first-child td{color:#8a93a8;font-size:12px}
  .hint{margin-top:22px;padding:12px 14px;border-left:3px solid #3a4a63;background:#131821;color:#8a93a8;font-size:13px}
  code{background:#1d2430;padding:1px 5px;border-radius:4px;color:#9fd0ff;font-family:Consolas,monospace}
  .box-ft{padding:12px 20px;border-top:1px solid #252c38;color:#5f6878;font-size:12px}
</style>
</head>
<body>
<div class="box">
  <div class="box-hd"><h2>商品搜索</h2><span class="tag">SQL 注入</span></div>
  <div class="box-bd">
    <p>搜索框有 WAF，会拦截大部分注入关键字。flag 在数据库的另一张表里。</p>
    <?php echo $msg; ?>
    <form method="get">
      <label>关键词</label>
      <input type="text" name="kw" value="<?php echo htmlspecialchars($kw); ?>" placeholder="试试：键盘">
      <button type="submit">搜索</button>
    </form>
    <?php
    if ($rows) {
        echo '<table><tr><td>名称</td><td>价格</td><td>简介</td><td>id</td></tr>';
        foreach ($rows as $r) {
            echo '<tr><td>' . htmlspecialchars($r['name']) . '</td><td>' . htmlspecialchars($r['price']) . '</td><td>' . htmlspecialchars($r['intro']) . '</td><td>' . htmlspecialchars($r['id']) . '</td></tr>';
        }
        echo '</table>';
    }
    ?>
    <div class="hint">
      提示：WAF 是按「字符串里有没有空格」来判断的。MySQL 认识另一种不写空格的写法——注释本身就能当分隔符用。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 容器环境</div>
</div>
</body>
</html>
