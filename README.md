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

本次初始提交包含：
- `infra/`：判题守护进程、systemd 单元、Nginx 站点配置；
- `deploy/`：一键启动/停止脚本、打包与全新机器还原脚本、部署说明；
- `application/helpers/`、`application/core/`、`application/config/routes.php`：等级助手、基础控制器（CSRF/限流/登录）与路由；
- 配置样例与 `.gitignore`。

其余控制器、模型、视图等业务页面源码已在本机做过脱敏快照，待通过 git（配 PAT）或网页上传完整目录时再合入；
仓库不含 CodeIgniter `system/` 框架本体、`third_party/` 编辑器组件、题库评测数据与用户代码。

## 说明

- 本项目基于 CodeIgniter 3 二次开发，框架版权见上游 CodeIgniter 许可。
