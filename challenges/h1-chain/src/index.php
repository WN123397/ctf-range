<?php
/**
 * H1 综合链 · 第 1 步：企业门户首页
 * 备份文件 www.zip 未清理，源码里能看出后台的注入点和上传点。
 */
?>
<!DOCTYPE html><html lang="zh-CN"><head><meta charset="UTF-8"><title>云杉科技</title><link rel="stylesheet" href="_style.css"></head><body>

<div class="box">
  <div class="box-hd"><h2>云杉科技 · 官网</h2><span class="tag">综合链</span></div>
  <div class="box-bd">
    <p style="color:#8a93a8;margin-bottom:16px">一家做工业物联网的小公司。运维同学上周刚做完站点迁移，据说留了点"方便维护"的东西。</p>
    <table>
      <tr><td>产品中心</td><td>设备网关 / 边缘计算盒子 / 云平台</td></tr>
      <tr><td>关于我们</td><td>成立于 2019 年，总部在杭州</td></tr>
      <tr><td>联系方式</td><td>service@yunshan.example</td></tr>
    </table>
    <div class="hint" style="margin-top:18px">
      提示：这题不止一步。先想办法拿到站点源码，再从源码里找后台的弱点。目录扫描工具（如 dirsearch）会有帮助。
      最终目标：让服务器执行你的代码，读出站点外 <code>/flag</code>。
    </div>
  </div>
  <div class="box-ft">练习靶场 · 本地环境</div>
</div>
<!-- deploy note: 迁移完成后记得把临时备份 www.zip 清掉，顺手把 admin_old 也删了 -->
</body></html>
