# ctf-range · 容器化 CTF 靶场

一题一容器，flag 每次启动随机生成并注入，跑在真 Linux 上。和真实比赛（NSSCTF / BUUCTF）同构：**平台只负责题面与提交，环境在容器里**。

## 快速开始

打开 **8300 端口的调度台**，点「启动」就行——这是最省事的方式（Codespaces 启动时自动拉起，详见下一节）。

想在终端里操作：

```bash
./start.sh list            # 看全部题目与端口
./start.sh a2-double-ext   # 只启动这一题
./start.sh stop a2-double-ext
```

第一次启动会拉 `php:7.4-apache`（约 400MB），之后都是秒起。带数据库的题会自动拉起 `mysql:5.7`。

启动后到「端口」面板把对应端口设为 **Public**，就能用外部地址打开。

## 调度台（8300）：像真实比赛那样「点一下起一台」

`./start.sh` 是手动挡。调度台把「生成 flag → 起容器 → 同步进 CTFd → 展示访问地址 → 到点回收」串成一次点击，纯标准库实现，零依赖。

```bash
./start.sh sched          # 或者 sh scheduler/run.sh
```

打开 `https://<codespace>-8300.app.github.dev` 会看到题目列表：每行有状态、端口、剩余时间和「启动 / 打开靶机 / 停止」按钮。

它做了什么：

| 步骤 | 说明 |
|---|---|
| 生成 flag | 每道题每次启动都是新的 `flag{24位hex}`，写进 `.env` |
| 起容器 | `docker compose --profile <id> up -d --build --force-recreate` |
| 同步 CTFd | 调 `sync-ctfd.py --only <id>`，把新 flag 推到平台（CTFd 没起就跳过，不影响靶机） |
| 回收 | 后台线程每分钟检查，超过 `RANGE_TTL_MINUTES`（默认 60）分钟自动 `stop` |

接口（给脚本或外部面板用）：

- `GET /` —— 网页调度台
- `GET /api/status` —— JSON 状态，含每题 status / port / url
- `GET /deploy/<id>` —— 部署这一题
- `GET /stop/<id>` —— 停这一题

状态存在 `var/deploy-state.json`（已 gitignore）。改端口/存活时间：`SCHED_PORT=8301 RANGE_TTL_MINUTES=120 ./start.sh sched`。

> 容器重启后调度台状态会保留，但 Docker 里的容器可能已经没了。看到「运行中」却打不开，点一次「停止」再「启动」即可。

## 接 CTFd（题库 / 提交 flag / 积分榜）

靶机仍由 `./start.sh` 起，CTFd 只承担「平台外壳」——注册登录、分类、题面、提交 flag、积分榜。

```bash
./scripts/start-ctfd.sh      # 起 CTFd，端口 8200
```

首次打开 http://localhost:8200 会进入 Setup 页面，创建管理员账号（本地练习，随便填）。然后：

1. 右上角 **Admin → Settings → Access Tokens**，点生成，复制 token
2. 终端里：`echo '<粘贴的 token>' > .ctfd-token`
3. `python3 scripts/sync-ctfd.py`

脚本读 `manifest.tsv` + 每题 `challenge.yml` + `.env`，把 31 道题的名字、分类、题面、分值、flag 全部写进 CTFd，并在每道题面末尾自动附上 **「▶ 点此启动靶机」按钮**（指向调度台的 `/deploy/<id>`）。

只想同步一道题：`python3 scripts/sync-ctfd.py --only c1-waf-inline`（调度台部署后自动这么调）。

**幂等**：按题目名匹配，重跑只更新、不会重复创建。所以重跑过 `./scripts/new-flag.sh` 之后，再跑一次 `sync-ctfd.py` 就能把平台里的 flag 一起改成新值。

CTFd 的数据存在 docker 卷 `ctfd-data`（SQLite）里，`docker compose down` 不会丢；只有 `down -v` 才会清空整个平台。

## flag 是怎么产生的

```bash
./scripts/new-flag.sh    # 每题生成一个 flag{24位十六进制} 写进 .env
```

容器启动时由 `entrypoint.sh` 注入：

| 模式 | flag 位置 | 适用 |
|---|---|---|
| `root` | `/flag`，`root:www-data 440` | 需要 RCE / 文件读取才能拿到 |
| `dir` | web 根目录 `flag.txt` + `.htaccess` 禁止直接下载 | 题目 payload 里写死了 `flag.txt` |
| `db` | 数据库表里，由 `ensure_schema.php` 每次启动覆盖 | SQL 注入类 |
| `sed` | 启动时 `sed` 替换源码中的 `__FLAG__` | 需要从源码/注释里读到 flag |

因为 flag 是运行时注入的，**别人 WP 里的 flag 在这里一定提交不过**，这一点和真实比赛一致。

## 目录结构

```
challenges/<id>/
├── Dockerfile              # php:7.4-apache（db 题额外编译 mysqli）
├── entrypoint.sh           # 注入 flag → 可选建表 → 启动 Apache
├── ensure_schema.php       # 仅 db 题：幂等建表 + flag 写入
├── apache-*.conf           # 仅需要的题：AllowOverride / .php5 解析
├── challenge.yml           # CTFd / ctfcli 元数据
└── src/                    # 题目源码，整个目录拷进 /var/www/html
```

仓库根的其他部分：

```
scheduler/server.py   # 调度台（标准库 HTTP 服务，8300）
scheduler/run.sh      # 启动它的包装脚本
scripts/new-flag.sh   # 批量生成 flag 写进 .env
scripts/sync-ctfd.py  # 幂等同步题目/题面/flag 到 CTFd
scripts/start-ctfd.sh # 起 CTFd（8200）
var/                  # 调度台运行时状态（gitignore）
```

## 题目一览

| 端口 | id | 考点 |
|---|---|---|
| 8101 | a1-upload-easy | `.htaccess` 改解析拿 shell |
| 8102 | c1-waf-inline | 内联注释 `/**/` 绕空格过滤 |
| 8103 | a2-double-ext | 双后缀 + `pathinfo` 取错段 |
| 8104 | a3-zip-extract | 压缩包解压不查内部文件 |
| 8105 | a4-race | 先落盘后检测，条件竞争 |
| 8106 | b1-destruct | `__destruct` 属性篡改 |
| 8107 | b2-pop-chain | `__toString` + `S:` 十六进制转义 |
| 8108 | b3-length-escape | 过滤变长导致反序列化溢出 |
| 8109 | b4-phar | `phar://` 元数据反序列化 |
| 8110 | c2-second-order | 二次注入改管理员密码 |
| 8111 | c3-stacked-prepare | 堆叠注入 + `PREPARE` + hex |
| 8112 | c4-blind | 布尔盲注 |
| 8113 | cmd-inject | 命令注入 |
| 8114 | d1-iconv | iconv 编码绕过（UTF-7） |
| 8115 | d2-filter-bypass | `PHP://FILTER` 大小写 |
| 8116 | d3-log-poison | 日志污染 getshell |
| 8117 | d4-traversal | `....//` 双写穿越 |
| 8118 | e1-xxe-basic | 基础 XXE |
| 8119 | e2-xxe-encode | URI 层百分号编码绕关键词 |
| 8120 | e3-blind-xxe | 外部 DTD + 参数实体外带（内置 `host.php` 模拟攻击者服务器） |
| 8121 | f1-ssrf | 黑名单只认一种写法，换 IP 表示打内网 |
| 8122 | g1-cookie-forge | Cookie 伪造 |
| 8123 | g2-jwt-none | `alg: none` |
| 8124 | g3-md5-array | `md5(array) === null` |
| 8125 | g4-client-trust | 前端分数篡改 |
| 8126 | h1-chain | 备份泄露 → 登录注入 → 后台上传 → getshell |
| 8127 | idor | 越权读他人资料 |
| 8128 | lfi | `php://filter` 读源码 |
| 8129 | sql-login | 万能密码 |
| 8131 | upload-bypass | `.php5` 后缀绕过 |

## 没容器化的题

- `upload-avatar-hard`：核心考点是 **NTFS 不区分大小写**（上传 `.HTACCESS` 被当 `.htaccess` 读取），Linux 严格区分大小写，这个绕过在容器里必然失效。留在 Windows 门户里。
- DVWA / sqli-labs / upload-labs / xss-labs / pikachu：第三方成品靶场，等需要用它们自己的镜像时再接入。

## 数据库

一个共用的 `mysql:5.7`（容器名 `ctf-db`），root 密码 `ctflab`，默认库 `ctf_lab`。
`idor`、`sql-login` 各自用独立库（`ctf_idor`、`ctf_sl`），由各自的 `ensure_schema.php` 建库建表。

**每个 db 题的 `ensure_schema.php` 都是幂等的**，容器重启多少次都不会出现「库在、表没了」的情况——这是之前最容易踩的坑（MySQL 的 `/docker-entrypoint-initdb.d` 只在数据目录为空的首次初始化时执行一次）。
