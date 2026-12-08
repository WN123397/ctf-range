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


$conn->query("CREATE TABLE IF NOT EXISTS c3_users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(64) NOT NULL,
  password VARCHAR(64) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4") or die("[ensure] " . $conn->error . "\n");
$r = $conn->query("SELECT COUNT(*) c FROM c3_users");
if ($r && (int)$r->fetch_assoc()['c'] === 0) {
  $conn->query("INSERT INTO c3_users (username, password) VALUES ('admin','admin123'),('guest','guest123')");
}
$conn->query("CREATE TABLE IF NOT EXISTS c3_secret (
  id INT PRIMARY KEY, flag VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4") or die("[ensure] " . $conn->error . "\n");
$st = $conn->prepare("REPLACE INTO c3_secret (id, flag) VALUES (1, ?)");
$st->bind_param('s', $flag); $st->execute();
echo "[ensure] schema ready, flag injected\n";
