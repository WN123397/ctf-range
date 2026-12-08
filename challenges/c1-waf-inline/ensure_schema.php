<?php
/**
 * C1 · 建表与 flag 注入（幂等）
 *
 * 为什么不在 MySQL 镜像的 /docker-entrypoint-initdb.d 里做：
 * 那些脚本只在「数据目录为空」的首次初始化时执行一次。一旦某次启动失败，
 * 数据目录已被标记为初始化完成，之后无论怎么重启都不会再跑，
 * 结果就是「库存在、表不存在」，页面直接报 Table doesn't exist。
 *
 * 改成由 web 容器每次启动时自己确保表结构和 flag 存在，就不依赖初始化时机：
 * 表存在就不重建，flag 每次启动按当前 $FLAG 覆盖。
 */
$host = getenv('DB_HOST') ?: 'c1-db';
$pass = getenv('DB_PASS') ?: 'ctflab';
$flag = getenv('FLAG') ?: 'flag{local_dev_only}';

$conn = null;
for ($i = 0; $i < 60; $i++) {
    $c = @new mysqli($host, 'root', $pass, 'ctf_lab');
    if ($c && !$c->connect_error) {
        $conn = $c;
        break;
    }
    sleep(1);
}
if (!$conn) {
    fwrite(STDERR, "[ensure] 数据库连接失败：$host\n");
    exit(1);
}
$conn->set_charset('utf8mb4');

$conn->query("CREATE TABLE IF NOT EXISTS c1_products (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(64) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  intro VARCHAR(255) NOT NULL,
  status TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4") or die("[ensure] 建表失败：" . $conn->error . "\n");

$r = $conn->query("SELECT COUNT(*) AS c FROM c1_products");
$n = $r ? (int)$r->fetch_assoc()['c'] : 0;
if ($n === 0) {
    $conn->query("INSERT INTO c1_products (name, price, intro, status) VALUES
      ('机械键盘 K87', 399.00, '87 键 全键无冲', 1),
      ('人体工学椅', 1299.00, '网面透气 可调腰托', 1),
      ('显示器支架', 189.00, '气弹簧 单臂', 1)");
}

$conn->query("CREATE TABLE IF NOT EXISTS c1_secret (
  id INT PRIMARY KEY,
  flag VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$stmt = $conn->prepare("REPLACE INTO c1_secret (id, flag) VALUES (1, ?)");
$stmt->bind_param('s', $flag);
$stmt->execute();

echo "[ensure] schema ready, flag injected\n";
