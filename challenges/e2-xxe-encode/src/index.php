<?php
/**
 * E2 · XXE + 百分号编码绕过黑名单
 * 黑名单在原始 XML 字符串上匹配，而 URI 里的百分号编码要到解析阶段才解码。
 */
$msg  = '';
$info = array();
$xmlIn = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $xmlIn = isset($_POST['xml']) ? $_POST['xml'] : '';
    if (trim($xmlIn) === '') {
        $msg = '<div class="msg err">请提交 XML 数据。</div>';
    } elseif (stripos($xmlIn, 'flag') !== false || stripos($xmlIn, '..') !== false || stripos($xmlIn, 'passwd') !== false) {
        $msg = '<div class="msg err">请求中包含敏感词，已拦截。</div>';
    } else {
        libxml_use_internal_errors(true);
        if (function_exists('libxml_disable_entity_loader')) {
            libxml_disable_entity_loader(false);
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
  <title>Windows 系统管理</title>
  <author>技术部</author>
  <price>88.00</price>
</book>';
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>图书查询接口 Pro</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>图书查询接口 Pro</h2><span class="tag">XXE</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">加固过的查询接口：请求体里出现敏感词会被直接拒绝。flag 在 <code>/flag</code> 下。</p>
    <?php echo $msg; ?>
    <?php if ($info) { echo '<table><tr><td>书名</td><td>' . htmlspecialchars($info['title']) . '</td></tr><tr><td>作者</td><td>' . htmlspecialchars($info['author']) . '</td></tr><tr><td>价格</td><td>' . htmlspecialchars($info['price']) . '</td></tr></table>'; } ?>
    <form method="post">
      <label>XML 请求体</label>
      <textarea name="xml" rows="8"><?php echo htmlspecialchars($xmlIn !== '' ? $xmlIn : $demo); ?></textarea>
      <button type="submit">提交查询</button>
    </form>
    <div class="hint">
      提示：黑名单比对的是"你提交的这段文本"。但你提交的 URI 并不是最终被打开的那个 URI——中间还有一层解码。把敏感字符换一种写法试试。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
