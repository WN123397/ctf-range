<?php
/**
 * D4 · 双写绕过 + 前缀白名单
 * 只允许 help/ 开头，且把 ../ 替换为空——替换后的结果才是被 include 的路径。
 */
$msg  = '';
$f    = isset($_GET['f']) ? $_GET['f'] : 'help/intro.html';

$clean = str_replace('../', '', $f);
if (strpos($clean, 'help/') !== 0) {
    $msg = '<div class="msg err">只允许查看 help/ 目录下的帮助文档。</div>';
} else {
    ob_start();
    @include(__DIR__ . '/' . $clean);
    $out = ob_get_clean();
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>帮助文档</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>帮助文档</h2><span class="tag">文件包含</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">只允许访问 <code>help/</code> 目录下的文档，同时过滤了路径穿越符号。flag 在<code>/flag</code>。</p>
    <?php echo $msg; ?>
    <form method="get">
      <label>文档路径</label>
      <input type="text" name="f" value="<?php echo htmlspecialchars($f); ?>">
      <button type="submit">查看</button>
    </form>
    <?php if (isset($out)) { echo '<pre>' . htmlspecialchars(substr($out, 0, 3000)) . '</pre>'; } ?>
    <div class="hint">
      提示：过滤是"删除"，不是"拒绝"。删除操作只做一次，而删除之后拼出来的结果，可能恰好又是它想删掉的那个东西。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
