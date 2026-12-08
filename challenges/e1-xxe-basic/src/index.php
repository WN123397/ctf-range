<?php
/**
 * E1 · 基础 XXE
 * 图书查询接口接收 XML，解析时未禁用外部实体。
 */
$msg  = '';
$info = array();
$xmlIn = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $xmlIn = isset($_POST['xml']) ? $_POST['xml'] : '';
    if (trim($xmlIn) === '') {
        $msg = '<div class="msg err">请提交 XML 数据。</div>';
    } else {
        libxml_use_internal_errors(true);
        if (function_exists('libxml_disable_entity_loader')) {
            libxml_disable_entity_loader(false);   // 允许加载外部实体
        }
        $x = simplexml_load_string($xmlIn, 'SimpleXMLElement', LIBXML_NOENT | LIBXML_DTDLOAD);
        if ($x === false) {
            $msg = '<div class="msg err">XML 解析失败。</div>';
        } else {
            foreach (array('title', 'author', 'price') as $k) {
                $info[$k] = isset($x->$k) ? (string)$x->$k : '';
            }
            $msg = '<div class="msg ok">查询完成。</div>';
        }
    }
}

$demo = '<?xml version="1.0" encoding="UTF-8"?>
<book>
  <title>PHP 安全编程</title>
  <author>某出版社</author>
  <price>69.00</price>
</book>';
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>图书查询接口</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>图书查询接口</h2><span class="tag">XXE</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">接口用 XML 提交查询条件，服务端用 SimpleXML 解析。flag 在<code>/flag</code>。</p>
    <?php echo $msg; ?>
    <?php if ($info) { echo '<table><tr><td>书名</td><td>' . htmlspecialchars($info['title']) . '</td></tr><tr><td>作者</td><td>' . htmlspecialchars($info['author']) . '</td></tr><tr><td>价格</td><td>' . htmlspecialchars($info['price']) . '</td></tr></table>'; } ?>
    <form method="post">
      <label>XML 请求体</label>
      <textarea name="xml" rows="8"><?php echo htmlspecialchars($xmlIn !== '' ? $xmlIn : $demo); ?></textarea>
      <button type="submit">提交查询</button>
    </form>
    <div class="hint">
      提示：XML 支持"实体"，实体可以从外部资源取值。解析器默认允许这件事，除非有人明确关掉它。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
