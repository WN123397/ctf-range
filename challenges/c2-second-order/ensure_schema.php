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


$conn->query("CREATE TABLE IF NOT EXISTS c2_users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(64) NOT NULL UNIQUE,
  password VARCHAR(64) NOT NULL,
  flag VARCHAR(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4") or die("[ensure] " . $conn->error . "\n");
$conn->query("INSERT IGNORE INTO c2_users (username, password) VALUES ('admin', 'e10adc3949ba59abbe56e057f20f883e')");
$st = $conn->prepare("UPDATE c2_users SET flag=? WHERE username='admin'");
$st->bind_param('s', $flag); $st->execute();
echo "[ensure] schema ready, flag injected\n";
