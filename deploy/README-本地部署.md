# 土豆思维在线评测平台 · 本地一键部署包

## 这是什么
一套跑在本机 WSL2（Ubuntu-22.04）上的在线评测系统（OJ），自带题库与评测数据，
提交 **C / C++ / C++11 / C++14 / C++17** 源码即可由内置 g++ 判题；
用 Dev-C++ 写的标准 C++ 源码可以直接复制到提交框提交（OJ 在服务端用 g++ 编译，不依赖本机装 Dev-C++）。

本地访问地址：**http://127.0.0.1/**（备用端口 http://127.0.0.1:8080/）

## 账号
| 角色 | 用户名 | 密码 |
|---|---|---|
| 超级管理员 | `admin` | `123456` |
| 备用超级管理员 | `root` | `123456` |

> 本地部署包仅限本机使用，内含数据库口令等敏感信息，不要公开外传。首次登录后请在控制台修改口令。

## 日常使用（本机已装好）
- 双击 **`一键启动OJ.bat`**：启动 MySQL / PHP-FPM / Nginx / 判题服务，轮询就绪后自动打开 http://127.0.0.1/
- 双击 **`一键停止OJ.bat`**：停止上述服务。
- 四个服务已设置为 WSL 开机自启（systemd），正常情况下开机后站点可直接访问。

## C++ 一键程序（Dev-C++ 可直接编译）

`cpp/` 下提供三个单文件 C++ 源码，作用与上面的 bat 一一对应：

| 源码 | 编译产物 | 对应 |
|---|---|---|
| `cpp/foj_install.cpp` | `foj_install.exe` | 一键安装（调用 `install.sh`） |
| `cpp/foj_start.cpp` | `foj_start.exe` | 一键启动并打开浏览器 |
| `cpp/foj_stop.cpp` | `foj_stop.exe` | 一键停止 |

Dev-C++ 新建 Console 项目加入对应 `.cpp` 直接编译即可；命令行 `g++ -O2 -o foj_start.exe foj_start.cpp`。详见 `cpp/README-CPP.md`。C++ 程序是 Windows 前端启动器，经 `wsl` 调用 WSL 内脚本完成实际安装。

## 打包当前实例（在 WSL 里执行）
在 WSL 终端运行：
```bash
bash /mnt/c/Users/华为/DoubaoWork/chats/2026-12-06/new-chat/fortuna-oj/deploy/打包OJ.sh
```
会在 `deploy/dist/` 生成：
- `oj.sql`：数据库全量导出（题库、用户、提交、讨论等）
- `fortuna-oj-web.tar.gz`：网站源码与配置
- `fortuna-oj-data.tar.gz`：题面、评测数据、用户代码、题解
- `infra/`：判题脚本、systemd 单元、Nginx 站点配置、判题数据库口令
- `manifest.env`：数据库名 / 账号 / 路径清单

## 全新机器还原（从 dist 包）
前置条件：Windows 已安装 WSL2 并装有 Ubuntu-22.04。
1. 把 `dist/` 整个目录拷到 WSL 文件系统（例如 `~/foj-dist`）。
2. 在 WSL 终端：
```bash
cd ~/foj-dist
bash install.sh
```
脚本会自动装依赖、建库建用户、导入题库、释放代码与数据、写入 Nginx/判题配置并启动服务。
3. 浏览器打开 http://127.0.0.1/ 。

## 判题与语言说明
- 判题进程：`/usr/local/bin/foj-judge.py`（systemd 服务 `foj-judge.service`，运行用户 `ojjudge`，隔离运行 + 资源限制）。
- 编译命令（与 Dev-C++ 同属 MinGW/g++ 体系，标准语法兼容）：
  - C：`gcc -O2 -std=c99 -pipe -o SRC.c -lm`
  - C++：`g++ -O2 -pipe -o SRC.cpp`
  - C++11/14/17：`g++ -O2 -std=c++1x -pipe -o SRC.cpp`
- 题面、样例、测试数据都在 `fortuna-oj-data/` 内，随包一起还原。

## 常见问题
- **页面打不开**：先运行 `一键启动OJ.bat`；在 WSL 里 `systemctl status nginx php8.1-fpm mysql foj-judge.service` 看哪个没起来。
- **提交一直排队**：确认 `foj-judge.service` 是 active；判题日志看 `journalctl -u foj-judge.service -f`。
- **想换端口**：改 `/etc/nginx/sites-available/fortuna-oj` 的 `listen` 后 `nginx -t && systemctl reload nginx`。
