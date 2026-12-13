/*
 * 土豆思维在线评测平台 · C++ 一键启动程序
 * ---------------------------------------------------------------
 * 兼容 Dev-C++ / MinGW（C++98，单文件可直接编译）。
 * 编译：Dev-C++ 新建 Console 项目加入本文件即可；
 *       或命令行 g++ -O2 -o foj_start.exe foj_start.cpp
 *
 * 启动顺序：MySQL -> PHP-FPM -> Nginx -> 判题服务；
 * 轮询站点就绪后自动打开浏览器。可选参数为 WSL 发行版名。
 */
#include <cstdio>
#include <cstdlib>
#include <string>
#ifdef _WIN32
#include <windows.h>
#else
#include <unistd.h>
#endif

static std::string g_distro = "Ubuntu-22.04";

#ifdef _WIN32
/* 控制台切到 UTF-8，保证中文提示不乱码（等价 chcp 65001） */
static void init_console(){
	SetConsoleOutputCP(65001);
	SetConsoleCP(65001);
}
#endif

/* 拼装一条 systemctl 命令（Windows 下经 wsl 调用） */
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

static void sleep_one(){
#ifdef _WIN32
	Sleep(1000);
#else
	sleep(1);
#endif
}

static bool site_ready(){
#ifdef _WIN32
	std::string cmd = "wsl -d \"" + g_distro + "\" -- bash -c \"curl -fsS -m 2 -o /dev/null http://127.0.0.1/\"";
#else
	std::string cmd = "curl -fsS -m 2 -o /dev/null http://127.0.0.1/";
#endif
	return std::system(cmd.c_str()) == 0;
}

static void open_browser(){
	const char* url = "http://127.0.0.1/";
#ifdef _WIN32
	ShellExecuteA(NULL, "open", url, NULL, NULL, SW_SHOWNORMAL);
#else
	run(std::string("xdg-open ") + url);
#endif
}

int main(int argc, char** argv){
#ifdef _WIN32
	init_console();
#endif
	if (argc > 1) g_distro = argv[1];

	printf("============================================\n");
	printf(" 土豆思维 OJ · C++ 一键启动\n");
	printf("============================================\n\n");

	const char* svcs[4] = {"mysql", "php8.1-fpm", "nginx", "foj-judge.service"};

	printf("[1/3] 启动后端服务...\n");
	for (int i = 0; i < 4; ++i){
		run(svc_cmd("start", svcs[i]));
	}

	printf("\n[2/3] 等待站点就绪...\n");
	bool ready = false;
	for (int tries = 0; tries < 30; ++tries){
		if (site_ready()){ ready = true; break; }
		sleep_one();
	}

	if (!ready){
		printf("\n启动超时：请在 WSL 里执行\n");
		printf("  systemctl status mysql nginx php8.1-fpm foj-judge.service\n");
		printf("排查具体哪个服务没有起来。\n");
#ifdef _WIN32
		std::system("pause");
#endif
		return 1;
	}

	printf("\n[3/3] 打开浏览器...\n");
	open_browser();

	printf("\n已在本地启动：http://127.0.0.1/\n");
	printf("后台服务运行在 WSL 中，关闭本窗口不影响站点。\n");
	printf("超级管理员：admin / 123456\n");
	printf("备用超管：  root / 123456\n");
	printf("\n");

#ifdef _WIN32
	std::system("pause");
#endif
	return 0;
}
