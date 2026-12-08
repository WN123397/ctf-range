<?php
/**
 * 幂等建表 + 注入 flag。容器每次启动都会执行，不依赖 MySQL 初始化时机。
 * 这个题目用自己的库，所以先连接（不指定库）建库，再连库建表。
 */
$host = getenv('DB_HOST') ?: 'db';
$pass = getenv('DB_PASS') ?: 'ctflab';
$flag = getenv('FLAG') ?: 'flag{local_dev_only}';

$root = null;
for ($i = 0; $i < 60; $i++) {
    $c = @new mysqli($host, 'root', $pass);
    if ($c && !$c->connect_error) { $root = $c; break; }
    sleep(1);
}
if (!$root) { fwrite(STDERR, "[ensure] db connect failed\n"); exit(1); }
$root->query("CREATE DATABASE IF NOT EXISTS ctf_sl DEFAULT CHARSET utf8mb4");

$conn = null;
for ($i = 0; $i < 60; $i++) {
    $c = @new mysqli($host, 'root', $pass, 'ctf_sl');
    if ($c && !$c->connect_error) { $conn = $c; break; }
    sleep(1);
}
if (!$conn) { fwrite(STDERR, "[ensure] db select failed\n"); exit(1); }
$conn->set_charset('utf8mb4');


$conn->query("CREATE TABLE IF NOT EXISTS users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(64) NOT NULL,
  password VARCHAR(64) NOT NULL,
  nickname VARCHAR(64) NOT NULL,
  flag VARCHAR(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4") or die("[ensure] " . $conn->error . "\n");
$r = $conn->query("SELECT COUNT(*) c FROM users");
if ($r && (int)$r->fetch_assoc()['c'] === 0) {
  $conn->query("INSERT INTO users (username,password,nickname) VALUES
    ('admin','5f4dcc3b5aa765d61d8327deb882cf99','管理员'),
    ('test','098f6bcd4621d373cade4e832627b4f6','测试用户')");
}
$st = $conn->prepare("UPDATE users SET flag=? WHERE username='admin'");
$st->bind_param('s', $flag); $st->execute();
echo "[ensure] schema ready, flag injected\n";
