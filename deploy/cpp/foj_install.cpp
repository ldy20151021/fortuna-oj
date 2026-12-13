/*
 * 土豆思维在线评测平台 · C++ 一键安装程序
 * ---------------------------------------------------------------
 * 兼容 Dev-C++ / MinGW（C++98，单文件可直接编译）。
 * 编译：Dev-C++ 新建 Console 项目加入本文件即可；
 *       或命令行 g++ -O2 -o foj_install.exe foj_install.cpp
 *
 * 说明：本程序是 Windows 端的启动器，真正的系统依赖安装、建库、
 * 释放代码与数据、写入 Nginx / 判题配置，仍由同目录 install.sh
 * 在 WSL Ubuntu-22.04 内完成（C++ 程序通过 wsl 调用它）。
 * 用法：把编译出的 foj_install.exe 和 install.sh、dist/ 放在同一目录，
 *       双击运行；可选参数为 WSL 发行版名，默认 Ubuntu-22.04。
 */
#include <cstdio>
#include <cstdlib>
#include <string>
#include <cctype>
#ifdef _WIN32
#include <windows.h>
#endif

static std::string g_distro = "Ubuntu-22.04";

#ifdef _WIN32
/* 控制台切到 UTF-8，保证中文提示不乱码（等价 chcp 65001） */
static void init_console(){
	SetConsoleOutputCP(65001);
	SetConsoleCP(65001);
}

/* 取当前 exe 所在目录 */
static std::string exe_dir(){
	char buf[MAX_PATH];
	DWORD n = GetModuleFileNameA(NULL, buf, MAX_PATH);
	if (n == 0) return std::string(".");
	std::string p(buf, n);
	size_t slash = p.find_last_of("\\/");
	return slash == std::string::npos ? std::string(".") : p.substr(0, slash);
}
/* C:\Users\...  ->  /mnt/c/Users/... */
static std::string win_to_wsl(const std::string& win){
	std::string out;
	for (size_t i = 0; i < win.size(); ++i){
		char c = win[i];
		if (c == ':' && i == 1){
			out += "/mnt/";
			out += (char)tolower((unsigned char)win[0]);
		} else if (c == '\\'){
			out += '/';
		} else {
			out += c;
		}
	}
	return out;
}
#endif

static int run(const std::string& cmd){
	printf("> %s\n", cmd.c_str());
	return std::system(cmd.c_str());
}

int main(int argc, char** argv){
#ifdef _WIN32
	init_console();
#endif
	if (argc > 1) g_distro = argv[1];

	printf("============================================\n");
	printf(" 土豆思维 OJ · C++ 一键安装\n");
	printf("============================================\n\n");

	std::string cmd;
#ifdef _WIN32
	std::string dir = exe_dir();
	std::string wdir = win_to_wsl(dir);
	printf("安装包目录：%s\n", dir.c_str());
	printf("WSL 发行版：%s\n\n", g_distro.c_str());
	cmd = "wsl -d \"" + g_distro + "\" -- bash -c \"cd '" + wdir + "' && bash install.sh\"";
#else
	printf("Linux 环境：直接调用同目录 install.sh\n\n");
	cmd = "bash install.sh";
#endif

	int rc = run(cmd);

	printf("\n============================================\n");
	printf(" 安装结束（返回码 %d）。\n", rc);
	printf(" 本地访问：http://127.0.0.1/\n");
	printf(" 超级管理员：admin / 123456\n");
	printf(" 备用超管：  root / 123456\n");
	printf("============================================\n");

#ifdef _WIN32
	std::system("pause");
#endif
	return rc;
}
