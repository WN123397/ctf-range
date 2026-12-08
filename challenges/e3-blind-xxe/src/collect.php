<?php
/**
 * E3 配套设施：外带数据接收端（模拟攻击者的 HTTP 服务）
 */
$dir = __DIR__ . '/logs';
if (!is_dir($dir)) @mkdir($dir, 0777, true);
$log = $dir . '/exfil.log';
$hit = false;

if (isset($_GET['d']) && $_GET['d'] !== '') {
    $hit = true;
    @file_put_contents($log, date('Y-m-d H:i:s') . "\t" . $_GET['d'] . "\n", FILE_APPEND);
}
$rows = array();
if (is_file($log)) {
    foreach (array_reverse((array)file($log, FILE_IGNORE_NEW_LINES)) as $line) {
        if (trim($line) === '') continue;
        $parts = explode("\t", $line, 2);
        $data  = isset($parts[1]) ? $parts[1] : $line;
        $decoded = '';
        // URL 里的 + 会被解码成空格，这里尝试还原后再做一次 base64 解码
        $b64 = str_replace(' ', '+', $data);
        if (preg_match('#^[A-Za-z0-9+/=]+$#', $b64)) {
            $d = base64_decode($b64, true);
            if ($d !== false && $d !== '' && preg_match('/[\x20-\x7e]/', $d)) {
                $decoded = $d;
            }
        }
        $rows[] = array('raw' => $data, 'decoded' => $decoded);
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>外带接收端</title><link rel="stylesheet" href="_style.css"></head><body>
<a href="index.php" class="back">← 返回接口</a>
<div class="box">
  <div class="box-hd"><h2>外带数据接收端</h2><span class="tag">辅助</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:16px">这个地址就是"你自己的服务器"。被攻击的解析器把数据带上来后，会出现在下面的记录里。</p>
    <?php if ($hit) { echo '<div class="msg ok">收到一次外带请求。</div>'; } ?>
    <?php if ($rows) {
        echo '<table>';
        foreach (array_slice($rows, 0, 20) as $r) {
            echo '<tr><td>' . htmlspecialchars($r['raw']) . '</td></tr>';
            if ($r['decoded'] !== '') {
                echo '<tr><td><span style="color:#3fb27f">base64 解码：' . htmlspecialchars($r['decoded']) . '</span></td></tr>';
            }
        }
        echo '</table>';
    } else {
        echo '<div class="msg info">暂无记录。</div>';
    } ?>
    <div class="hint">参数名固定为 <code>d</code>，例如 <code>collect.php?d=test</code>，可以先用它验证回调通路。若带上来的是 base64，这里的解码预览会帮你还原（URL 里的 <code>+</code> 会先还原成空格）。</div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
