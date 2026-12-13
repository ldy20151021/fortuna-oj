# C++ 一键部署程序（Dev-C++ 可直接编译）

`cpp/` 下是三个 **单文件 C++ 程序**，用 Dev-C++（或任意 MinGW g++）编译后得到 Windows 可执行文件，作为本地 OJ 的一键安装 / 启动 / 停止入口。

| 源文件 | 编译产物 | 职责 |
|---|---|---|
| `foj_install.cpp` | `foj_install.exe` | 一键安装：定位同目录 `install.sh`，在 WSL 内完成依赖安装、建库、释放代码与数据、写配置并启动服务 |
| `foj_start.cpp` | `foj_start.exe` | 一键启动：拉起 MySQL / PHP-FPM / Nginx / 判题服务，轮询就绪后自动打开浏览器 |
| `foj_stop.cpp` | `foj_stop.exe` | 一键停止：按 判题 → Nginx → PHP-FPM → MySQL 顺序停止服务 |

## 前置条件

- Windows 已安装 **WSL2**，内有 **Ubuntu-22.04**（默认发行版；如名称不同，运行时把发行版名作为第一个参数传入）。
- `install.sh`、`manifest.env`、`dist/`（题库与数据压缩包、`infra/`）与编译出的 exe 放在同一目录。

## 在 Dev-C++ 里编译

1. 打开 Dev-C++ → `文件 → 新建 → 项目`，选 **Console Application**，语言选 C++。
2. 把对应 `.cpp` 文件加入项目（一个项目只放其中一个，分别编译三次）。
3. 直接 `F11` 编译运行；产物在项目输出目录。

## 命令行编译（MinGW g++）

```bash
g++ -O2 -o foj_install.exe foj_install.cpp
g++ -O2 -o foj_start.exe   foj_start.cpp
g++ -O2 -o foj_stop.exe    foj_stop.cpp
```

## 运行

```bash
foj_install.exe            # 首次部署（在 WSL 内执行 install.sh）
foj_start.exe               # 日常启动站点并打开浏览器
foj_stop.exe                # 停止站点后台服务
foj_start.exe Ubuntu-22.04  # 显式指定 WSL 发行版名
```

## 边界说明

- 这三个 C++ 程序只是 **前端启动器**：Windows 上通过 `wsl` 调用 WSL 内的 shell 脚本；真正的 `apt` 装依赖、MySQL 建库授权、解压题库数据、写 Nginx / systemd 配置仍由 `install.sh` 完成（C++ 无法从 Windows 进程直接在 Linux 里装包）。
- 程序只使用标准 C++ 与被 `#ifdef _WIN32` 隔离的 Win32 接口，非 Windows 分支回落到 `systemctl` / `xdg-open`，可在 Linux 下用 g++ 做语法校验。
- 站点判题本身在服务端用 g++ 编译提交的 C / C++ 源码；Dev-C++ 写的标准 C++ 源码可直接复制到提交框提交。

## 账号

| 角色 | 用户名 | 密码 |
|---|---|---|
| 超级管理员 | `admin` | `123456` |
| 备用超级管理员 | `root` | `123456` |
