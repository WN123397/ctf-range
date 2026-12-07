#!/bin/sh
set -e

# docker-entrypoint-initdb.d 里的脚本在 MySQL 首次初始化后执行，
# 此时 MYSQL_* 与自定义的 FLAG 环境变量都可用。
mysql -uroot -p"$MYSQL_ROOT_PASSWORD" --default-character-set=utf8mb4 <<-EOSQL
CREATE TABLE IF NOT EXISTS c1_products (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(64) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  intro VARCHAR(255) NOT NULL,
  status TINYINT NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO c1_products (name, price, intro, status) VALUES
  ('机械键盘 K87', 399.00, '87 键 全键无冲', 1),
  ('人体工学椅', 1299.00, '网面透气 可调腰托', 1),
  ('显示器支架', 189.00, '气弹簧 单臂', 1);

CREATE TABLE IF NOT EXISTS c1_secret (
  id INT PRIMARY KEY,
  flag VARCHAR(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO c1_secret VALUES (1, '${FLAG}');
EOSQL
