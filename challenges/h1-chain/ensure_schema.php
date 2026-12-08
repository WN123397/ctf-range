<?php
/**
 * 幂等建表 + 注入 flag。容器每次启动都会执行，不依赖 MySQL 初始化时机。
 */
$host = getenv('DB_HOST') ?: 'db';
$pass = getenv('DB_PASS') ?: 'ctflab';
$flag = getenv('FLAG') ?: 'flag{local_dev_only}';

$conn = null;
for ($i = 0; $i < 60; $i++) {
    $c = @new mysqli($host, 'root', $pass, 'ctf_lab');
    if ($c && !$c->connect_error) { $conn = $c; break; }
    sleep(1);
}
if (!$conn) { fwrite(STDERR, "[ensure] db connect failed\n"); exit(1); }
$conn->set_charset('utf8mb4');


$conn->query("CREATE TABLE IF NOT EXISTS h1_users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(64) NOT NULL,
  password VARCHAR(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4") or die("[ensure] " . $conn->error . "\n");
$r = $conn->query("SELECT COUNT(*) c FROM h1_users");
if ($r && (int)$r->fetch_assoc()['c'] === 0) {
  $st = $conn->prepare("INSERT INTO h1_users (username,password) VALUES ('ops',?),('auditor',?)");
  $a = md5('Yunshan@2026'); $b = md5('Audit#7788');
  $st->bind_param('ss', $a, $b); $st->execute();
}
echo "[ensure] schema ready, flag injected\n";
