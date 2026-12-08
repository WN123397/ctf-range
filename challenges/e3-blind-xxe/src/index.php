<?php
/**
 * E3 · 盲 XXE 外带
 * 解析结果不回显，只返回"成功/失败"。flag 必须通过外部 DTD 外带到回调接口。
 */
$msg = '';
$xmlIn = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $xmlIn = isset($_POST['xml']) ? $_POST['xml'] : '';
    if (trim($xmlIn) === '') {
        $msg = '<div class="msg err">请提交 XML 数据。</div>';
    } else {
        libxml_use_internal_errors(true);
        if (function_exists('libxml_disable_entity_loader')) {
            libxml_disable_entity_loader(false);
        }
        $x = simplexml_load_string($xmlIn, 'SimpleXMLElement', LIBXML_NOENT | LIBXML_DTDLOAD | LIBXML_DTDATTR);
        // 盲处理：无论解析结果如何都不回显内容
        $msg = '<div class="msg info">请求已处理（本接口无回显）。</div>';
    }
}
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>数据同步接口</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>数据同步接口（盲）</h2><span class="tag">XXE</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">这个接口解析 XML 之后只返回成功或失败，不回显任何内容。flag 在站点外 <code>/flag</code>。</p>
    <?php echo $msg; ?>
    <form method="post">
      <label>XML 请求体</label>
      <textarea name="xml" rows="8" placeholder="&lt;?xml version=&quot;1.0&quot;?&gt;&#10;&lt;r&gt;x&lt;/r&gt;"><?php echo htmlspecialchars($xmlIn); ?></textarea>
      <button type="submit">同步</button>
    </form>
    <div class="hint">
      提示：既然拿不到回显，就让解析器主动"送"出去。XML 的外部 DTD 支持参数实体，可以把读到的文件内容拼进一个 URL。
      本站提供两个配套设施，模拟你自己的服务器：<br>
      · <a href="host.php">host.php</a> — 托管你的 DTD（会被解析器当作外部 DTD 加载）<br>
      · <a href="collect.php">collect.php</a> — 接收并记录外带回来的数据
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
