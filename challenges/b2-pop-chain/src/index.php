<?php
/**
 * B2 · POP 链：__toString 触发读文件
 * 入口只拦关键字 flag，S: 类型的十六进制转义可以绕过。
 */
error_reporting(0);

class Profile
{
    public $name   = 'guest';
    public $avatar = 'default.png';

    public function __wakeup()
    {
        if (stripos($this->name, 'admin') !== false) {
            $this->name = 'guest';
        }
    }
}

class FileViewer
{
    public $path = 'notice.txt';

    public function __toString()
    {
        $p = $this->path; if ($p === '' || $p[0] !== '/') { $p = __DIR__ . '/' . $p; } $c = @file_get_contents($p);
        return $c === false ? '[附件不存在]' : $c;
    }
}

class Welcome
{
    public $greeting = '欢迎回来，';
    public $user;

    public function __destruct()
    {
        if ($this->user instanceof Profile) {
            echo $this->greeting . htmlspecialchars($this->user->name);
        } elseif (is_object($this->user)) {
            echo $this->greeting . $this->user;   // 对象被拼接 -> __toString
        } else {
            echo $this->greeting . htmlspecialchars((string)$this->user);
        }
    }
}

$msg  = '';
$out  = '';
$data = isset($_POST['data']) ? $_POST['data'] : '';

if ($data !== '') {
    if (preg_match('/flag/i', $data)) {
        $msg = '<div class="msg err">数据中包含敏感词，已拦截。</div>';
    } else {
        $obj = @unserialize($data);
        if ($obj === false) {
            $msg = '<div class="msg err">数据格式错误，无法还原。</div>';
        } else {
            $msg = '<div class="msg ok">欢迎页已渲染，输出见页面底部。</div>';
            // 故意让对象在页面底部输出，模拟"欢迎语"渲染
            $GLOBALS['__welcome'] = $obj;
        }
    }
}

$demoUser = new Profile();
$demoUser->name = 'guest';
$demo = serialize(new Welcome());
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>个人中心</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>个人中心 · 欢迎页定制</h2><span class="tag">PHP 反序列化</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">用户可以保存自己的欢迎页配置（序列化后存入 Cookie，本项目简化为表单提交）。系统会拦截包含敏感词的数据。目标：读出 <code>/flag</code>。</p>
    <?php echo $msg; ?>
    <form method="post">
      <label>欢迎页配置（序列化字符串）</label>
      <textarea name="data" rows="5"><?php echo htmlspecialchars($demo); ?></textarea>
      <button type="submit">保存并预览</button>
    </form>
    <div class="hint">
      提示：<code>Welcome</code> 在销毁时会把 <code>$user</code> 拼进字符串——如果它是个对象，PHP 会调用该对象的 <code>__toString()</code>。
      另外，序列化格式里字符串有两种写法，其中一种支持十六进制转义，而敏感词检查看的是"原始字符"。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
<?php
if (isset($GLOBALS['__welcome']) && is_object($GLOBALS['__welcome'])) {
    echo '<div class="box" style="margin-top:16px"><div class="box-bd">';
    // 手动触发一次输出（真实场景由 __destruct 在脚本结束时执行）
    $w = $GLOBALS['__welcome'];
    if ($w instanceof Welcome) {
        echo $w->greeting;
        echo is_object($w->user) ? $w->user : htmlspecialchars((string)$w->user);
    }
    echo '</div></div>';
}
?>
</body></html>
