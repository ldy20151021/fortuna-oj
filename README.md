# 土豆思维在线评测平台（Fortuna OJ）

一套跑在本机 WSL2（Ubuntu-22.04）上的在线评测系统（OJ），基于 CodeIgniter 3 + Bootstrap 2，
内置 g++ 判题服务，提交 **C / C++ / C++11 / C++14 / C++17** 源码即可评测；
Dev-C++ 写的标准 C++ 源码可直接复制提交（服务端用 g++ 编译，不依赖本机 Dev-C++）。

本地访问：`http://127.0.0.1/`（备用端口 `http://127.0.0.1:8080/`）

## 默认账号（本地演示）

| 角色 | 用户名 | 密码 |
|---|---|---|
| 超级管理员 | `admin` | `123456` |
| 备用超级管理员 | `root` | `123456` |

> 仅本地演示使用，首次登录后请在控制台修改口令。

## 功能

- 题库浏览、题面/样例/评测数据、提交记录、代码对比、排行榜、标签检索
- 比赛（限时赛）、小组、任务题单、题目讨论串、聊天室、站内信、题解
- 用户等级徽章与刷题进度、刷题日历热力图、收藏题单分组、题库按题单筛选
- 超管权限治理：建超管、保护其他超管、禁止改自己角色
- 判题进程隔离运行 + 资源限制（systemd 沙箱，独立 `ojjudge` 用户）

## 目录

```
application/
  controllers/   控制器（Main/Admin/Community/Contest/Group/Task/Users/...）
  models/        数据模型
  views/         页面视图
  helpers/       辅助函数（等级、进度、热力图等）
  core/          MY_Controller / MY_Lang 扩展
  libraries/     分页、会话驱动
  config/        框架配置（数据库、路由、自动加载等）
infra/           判题脚本、systemd 单元、Nginx 站点配置
deploy/          一键启动/停止、打包与全新机器还原脚本
overriding_config/  配置样例（secret.php.example / local.php.example）
```

## 快速部署

前置：Windows 已装 WSL2 + Ubuntu-22.04。

1. 把 `deploy/dist/`（题库与数据打包，私有分发，不在本仓库）拷到 WSL；
2. 在 WSL 终端 `cd` 到 dist 目录后执行 `bash install.sh`；
3. 脚本自动装依赖、建库建用户、导入题库、释放代码与数据、写入 Nginx/判题配置并启动服务；
4. 浏览器打开 `http://127.0.0.1/`。

本机已装好时，双击 `deploy/一键启动OJ.bat` 启动服务并打开站点，`一键停止OJ.bat` 停止。

## 判题与编译

- 判题进程：`infra/foj-judge.py`（systemd 服务 `foj-judge.service`，运行用户 `ojjudge`）
- 编译命令：
  - C：`gcc -O2 -std=c99 -pipe -o SRC.c -lm`
  - C++：`g++ -O2 -pipe -o SRC.cpp`
  - C++11/14/17：`g++ -O2 -std=c++1x -pipe -o SRC.cpp`

## 配置

- 复制 `overriding_config/secret.php.example` 为 `secret.php`，填入随机 `encryption_key`、`password_suffix` 与数据库口令；
- 复制 `overriding_config/local.php.example` 为 `local.php`，按本机路径与站点地址修改；
- 这两个真实配置文件已被 `.gitignore` 排除，不要提交。

## 当前仓库内容状态

> 本仓库目前为**分批合入中的骨架**；完整、字节一致的脱敏源码以本机快照包为准（见下）。

已入库：
- `infra/`：判题守护进程、systemd 单元、Nginx 站点配置；
- `deploy/`：一键启动/停止脚本、打包与全新机器还原脚本、部署说明；
- 前端入口 `index.php`、MIT 许可证 `ci_license.txt`；
- `application/helpers/`：等级助手；`application/core/`：`MY_Controller`；
- `application/config/`：`autoload.php`、`database.php`（占位口令）、`config.php`、`prototype_conf.php`、`routes.php`；
- `application/libraries/Session/MY_Session.php`：自定义会话封装；
- `application/libraries/MY_Pagination.php`、`Session/drivers/MY_Session_redis_driver.php`；
- `application/models/`：`Images`、`Network`、`Payment`、`Text`；
- `application/controllers/`：`Background`、`Superadmin`、`Task`、`Group`、`Users`、`Customtest`；
- 配置样例与 `.gitignore`。

待一次性合入的业务源码（已在本机做过脱敏快照，共 144 文件，打包为 `deploy/dist/fortuna-oj-src.zip`，约 289 KB）：
- 其余控制器：`Main`、`Community`、`Admin`、`Contest`、`Misc`；
- 其余模型：`User`、`Submission`、`Misc`、`Contests`、`Problems`；
- `application/core/MY_Lang.php`；
- 99 个视图模板；以及路由配置在批量合入时与本地快照对账（当前仓库 `routes.php` 为早期精简版）。

> 通道限制：本机到 `github.com` / `raw.githubusercontent.com` 当前间歇超时，`api.github.com` 与 `codeload.github.com` 可达；本机无已保存 git 凭据/PAT、无私钥；连接器只能按文本文件逐条提交，不支持目录/压缩包整库推送，逐条转写还会带来缩进/字节漂移。批量合入方式：① 提供有 `repo` 权限的 PAT，走 git 把快照字节级一次性推送；② 在已登录 GitHub 的浏览器里上传 `fortuna-oj-src.zip` 解压合入。合入后应以快照包为基准对账，替换当前仓库中少量经连接器逐条提交的文件。

仓库不含 CodeIgniter `system/` 框架本体、`third_party/` 编辑器组件、题库评测数据与用户代码。

## 说明

- 本项目基于 CodeIgniter 3 二次开发，框架版权见上游 CodeIgniter 许可。
