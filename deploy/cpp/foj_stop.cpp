/*
 * 土豆思维在线评测平台 · C++ 一键停止程序
 * ---------------------------------------------------------------
 * 兼容 Dev-C++ / MinGW（C++98，单文件可直接编译）。
 * 编译：Dev-C++ 新建 Console 项目加入本文件即可；
 *       或命令行 g++ -O2 -o foj_stop.exe foj_stop.cpp
 *
 * 停止顺序：判题服务 -> Nginx -> PHP-FPM -> MySQL。
 * 可选参数为 WSL 发行版名。
 */
#include <cstdio>
#include <cstdlib>
#include <string>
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
#endif

static std::string svc_cmd(const std::string& action, const std::string& svc){
#ifdef _WIN32
	return "wsl -d \"" + g_distro + "\" -- systemctl " + action + " " + svc;
#else
	return "systemctl " + action + " " + svc;
#endif
}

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
	printf(" 土豆思维 OJ · C++ 一键停止\n");
	printf("============================================\n\n");

	const char* svcs[4] = {"foj-judge.service", "nginx", "php8.1-fpm", "mysql"};
	for (int i = 0; i < 4; ++i){
		run(svc_cmd("stop", svcs[i]));
	}

	printf("\n已停止：判题 / Nginx / PHP-FPM / MySQL。\n");

#ifdef _WIN32
	std::system("pause");
#endif
	return 0;
}
