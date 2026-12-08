<?php
/**
 * B1 · 反序列化：__destruct 属性篡改
 * 票据数据由前端以 base64(serialize) 形式回传，服务端直接还原。
 */
class AuditTicket
{
    public $id      = 1024;
    public $title   = '打印机无法连接';
    public $content = '三楼打印机脱机，重启无效。';
    public $level   = 'normal';
    public $role    = 'user';

    public function __destruct()
    {
        if ($this->role === 'admin') {
            $flag = @file_get_contents('/flag');
            echo '<div class="msg ok">审计员视图已解锁，Flag：<b>' . htmlspecialchars($flag) . '</b></div>';
        }
    }
}

$msg     = '';
$preview = '';
if (isset($_POST['ticket']) && $_POST['ticket'] !== '') {
    $raw = base64_decode($_POST['ticket']);
    $obj = @unserialize($raw);
    if (is_object($obj)) {
        $preview = '<div class="msg info">票据已载入：<br>编号 ' . htmlspecialchars($obj->id)
            . ' · 标题 ' . htmlspecialchars($obj->title) . '<br>当前角色：' . htmlspecialchars($obj->role) . '</div>';
    } else {
        $msg = '<div class="msg err">票据数据损坏，无法解析。</div>';
    }
}

// 一张正常的票据，供参考
$demo = base64_encode(serialize(new AuditTicket()));
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>工单审计系统</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>工单审计系统</h2><span class="tag">PHP 反序列化</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:18px">票据对象被序列化后交给前端保存，提交时服务端会原样还原。目标：让系统认为你是审计员。</p>
    <?php echo $msg . $preview; ?>
    <form method="post">
      <label>票据数据（base64）</label>
      <textarea name="ticket" rows="5"><?php echo htmlspecialchars($demo); ?></textarea>
      <button type="submit">载入票据</button>
    </form>
    <div class="hint">
      提示：页面里的 base64 解码后就是一段 PHP 序列化字符串。对象的每个属性都写在里面，包括决定权限的那个。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
</body></html>
