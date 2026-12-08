<?php
/**
 * B3 · 反序列化：过滤导致长度错位（字符逃逸）
 * 过滤把每个 x 变成 xx，序列化串里的长度声明就和实际内容对不上了。
 */
error_reporting(0);

class User
{
    public $name = 'guest';
    public $role = 'user';

    public function __destruct()
    {
        if ($this->role === 'admin') {
            $flag = @file_get_contents('/flag');
            echo '<div class="msg ok">管理员身份确认，Flag：<b>' . htmlspecialchars($flag) . '</b></div>';
        }
    }
}

function sanitize($s)
{
    // 把用户输入里的 x 转义成 xx（防止某些特殊字符）
    return str_replace('x', 'xx', $s);
}

$msg = '';
$data = isset($_POST['data']) ? $_POST['data'] : '';
if ($data !== '') {
    $clean = sanitize($data);
    $obj = @unserialize($clean);
    if (is_object($obj)) {
        $msg = '<div class="msg info">资料已保存，当前角色：' . htmlspecialchars($obj->role) . '</div>';
    } else {
        $msg = '<div class="msg err">数据无法解析。</div>';
    }
}
$demo = serialize(new User());
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>用户资料</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>用户资料保存</h2><span class="tag">PHP 反序列化</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">用户资料以序列化形式保存。入库前会把 <code>x</code> 转义成 <code>xx</code>。目标：把自己变成管理员。</p>
    <?php echo $msg; ?>
    <form method="post">
      <label>资料数据（序列化字符串）</label>
      <textarea name="data" rows="4"><?php echo htmlspecialchars($demo); ?></textarea>
      <button type="submit">保存</button>
    </form>
    <div class="hint">
      提示：序列化格式里，字符串前面写的是「长度」。过滤函数会改变内容的实际长度，但不会更新这个数字——两者不一致时，解析器就会继续往后读。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
