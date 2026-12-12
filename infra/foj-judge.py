#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
土豆思维在线评测平台 · 本地评测机
- 轮询 Submission 表中 status=-1 的提交
- 用 gcc/g++ 编译，隔离进程 + rlimit 运行，逐点比对
- 结果直接写回 Submission，并同步题目/用户统计
"""
import os
import sys
import json
import time
import math
import shutil
import signal
import resource
import pymysql
import pwd

CODE_PATH = '/var/www/fortuna-oj-data/code/'
DATA_PATH = '/var/www/fortuna-oj-data/data/'
WORK_ROOT = '/tmp/foj-judge'
RUNDIR = '/tmp/foj-run'
_j = pwd.getpwnam('ojjudge')
JUDGE_UID = _j.pw_uid
JUDGE_GID = _j.pw_gid
OUTPUT_LIMIT = 64 * 1024 * 1024

DB_PASS = open('/etc/foj-judge/dbpass').read().strip()
DB = dict(host='127.0.0.1', user='oj', password=DB_PASS, database='oj',
          charset='utf8mb4', autocommit=True)

LANG = {
    'c':      ('C',      ['gcc', '-O2', '-std=c99', '-pipe', '-o', 'EXE', 'SRC.c', '-lm']),
    'cpp':    ('C++',    ['g++', '-O2', '-pipe', '-o', 'EXE', 'SRC.cpp']),
    'cpp11':  ('C++11',  ['g++', '-O2', '-std=c++11', '-pipe', '-o', 'EXE', 'SRC.cpp']),
    'cpp14':  ('C++14',  ['g++', '-O2', '-std=c++14', '-pipe', '-o', 'EXE', 'SRC.cpp']),
    'cpp17':  ('C++17',  ['g++', '-O2', '-std=c++17', '-pipe', '-o', 'EXE', 'SRC.cpp']),
}

VERDICT_TO_ID = {
    'accepted': 0,
    'presentation error': 1,
    'wrong answer': 2,
    'runtime error': 7,
    'compile error': 8,
    'output limit exceeded': 4,
    'memory limit exceeded': 5,
    'time limit exceeded': 6,
}
ID_TO_VERDICT = {v: k for k, v in VERDICT_TO_ID.items()}


def log(msg):
    sys.stdout.write('[%s] %s\n' % (time.strftime('%Y-%m-%d %H:%M:%S'), msg))
    sys.stdout.flush()


def drop_privs():
    try:
        os.setgroups([])
    except Exception:
        pass
    os.setgid(JUDGE_GID)
    os.setuid(JUDGE_UID)


def run_bounded(argv, stdin_path, stdout_path, stderr_path, cwd, tl_ms, ml_kb, extra_env=None):
    """fork + rlimit + 执行，返回 (signal, exitcode, utime, stime, maxrss_kb, wall_ms, timedout)"""
    pid = os.fork()
    if pid == 0:
        try:
            os.setsid()
            if stdin_path:
                fd = os.open(stdin_path, os.O_RDONLY)
                os.dup2(fd, 0)
                os.close(fd)
            else:
                fd = os.open(os.devnull, os.O_RDONLY)
                os.dup2(fd, 0)
                os.close(fd)
            fd = os.open(stdout_path, os.O_WRONLY | os.O_CREAT | os.O_TRUNC, 0o600)
            os.dup2(fd, 1)
            os.close(fd)
            fd = os.open(stderr_path, os.O_WRONLY | os.O_CREAT | os.O_TRUNC, 0o600)
            os.dup2(fd, 2)
            os.close(fd)
            os.chdir(cwd)
            env = {'PATH': '/usr/local/bin:/usr/bin:/bin', 'LANG': 'C', 'HOME': cwd}
            if extra_env:
                env.update(extra_env)
            drop_privs()
            cpu_sec = max(1, int(math.ceil(tl_ms / 1000.0)) + 1)
            resource.setrlimit(resource.RLIMIT_CPU, (cpu_sec, cpu_sec + 1))
            mem_bytes = int(ml_kb) * 1024
            resource.setrlimit(resource.RLIMIT_AS, (mem_bytes, mem_bytes))
            resource.setrlimit(resource.RLIMIT_FSIZE, (OUTPUT_LIMIT, OUTPUT_LIMIT))
            resource.setrlimit(resource.RLIMIT_NPROC, (64, 64))
            resource.setrlimit(resource.RLIMIT_CORE, (0, 0))
            os.execvpe(argv[0], argv, env)
        except Exception:
            os._exit(127)

    start = time.time()
    deadline = start + tl_ms / 1000.0 + 1.0
    timedout = False
    status = None
    rusage = None
    while True:
        wpid, st, ru = os.wait4(pid, os.WNOHANG)
        if wpid == pid:
            status, rusage = st, ru
            break
        if time.time() > deadline:
            timedout = True
            try:
                os.killpg(pid, signal.SIGKILL)
            except Exception:
                try:
                    os.kill(pid, signal.SIGKILL)
                except Exception:
                    pass
            try:
                wpid, st, ru = os.wait4(pid, 0)
                status, rusage = st, ru
            except Exception:
                pass
            break
        time.sleep(0.004)

    wall_ms = int((time.time() - start) * 1000)
    if rusage is None:
        return (9, 0, 0.0, 0.0, 0, wall_ms, timedout)
    sig = status & 0x7f if status is not None else 9
    code = (status >> 8) & 0xff if status is not None else 0
    return (sig, code, rusage.ru_utime, rusage.ru_stime, rusage.ru_maxrss, wall_ms, timedout)


def normalize(data):
    data = data.replace(b'\r\n', b'\n').replace(b'\r', b'\n')
    lines = [l.rstrip() for l in data.split(b'\n')]
    while lines and not lines[-1]:
        lines.pop()
    return b'\n'.join(lines)


def token_form(data):
    return b' '.join(data.split())


def load_conf(conn, pid):
    cur = conn.cursor(pymysql.cursors.DictCursor)
    cur.execute("SELECT confCache, dataConfiguration, dataGroup FROM ProblemSet WHERE pid=%s", (pid,))
    row = cur.fetchone()
    conf = {}
    try:
        if row and row['confCache']:
            conf = json.loads(row['confCache'])
    except Exception:
        conf = {}
    group_map = {}
    try:
        if row and row['dataGroup']:
            groups = json.loads(row['dataGroup'])
            for gi, tests in enumerate(groups):
                for t in tests:
                    group_map[int(t)] = gi
    except Exception:
        pass
    tl_map, ml_map, score_map = {}, {}, {}
    if isinstance(conf, list) and len(conf) > 4 and isinstance(conf[4], dict):
        exe = conf[4].get('EXE', {}) or {}
        tl_map = exe.get('time', {}) or {}
        ml_map = exe.get('memory', {}) or {}
    elif isinstance(conf, dict):
        exe = (conf.get('4', {}) or {}).get('EXE', {})
        tl_map = exe.get('time', {}) or {}
        ml_map = exe.get('memory', {}) or {}
    try:
        if row and row['dataConfiguration']:
            dc = json.loads(row['dataConfiguration'])
            idx = 0
            for case in dc.get('cases', []):
                case_score = float(case.get('score', 0) or 0)
                tests = case.get('tests', [])
                for t in tests:
                    score_map[idx] = case_score
                    idx += 1
    except Exception:
        pass
    return tl_map, ml_map, score_map, group_map


def prepare_tests(pid):
    d = os.path.join(DATA_PATH, str(pid))
    if not os.path.isdir(d):
        return []
    ins = sorted([f for f in os.listdir(d) if f.endswith('.in')],
                 key=lambda x: (len(x), x))
    tests = []
    for f in ins:
        out = f[:-3] + '.out'
        if os.path.exists(os.path.join(d, out)):
            tests.append((os.path.join(d, f), os.path.join(d, out)))
    return tests


def judge_one(conn, sub):
    sid = sub['sid']
    pid = sub['pid']
    work = os.path.join(WORK_ROOT, str(sid))
    shutil.rmtree(work, ignore_errors=True)
    os.makedirs(work, exist_ok=True)
    os.chown(work, JUDGE_UID, JUDGE_GID)

    tests = prepare_tests(pid)
    if not tests:
        return dict(status=9, score=0, time=None, memory=None, codeLength=None,
                    judgeResult=json.dumps({'0': {'status': 'internal error',
                                                  'message': 'no test data', 'score': 0}}))

    try:
        detail = json.loads(sub['langDetail'] or '[]')
        src_name = detail[0]['source']
        lang = detail[0]['language'].lower()
    except Exception:
        return dict(status=8, score=0, time=None, memory=None, codeLength=None,
                    judgeResult=json.dumps({'0': {'status': 'compile error',
                                                  'message': 'language detail missing', 'score': 0}}))
    if lang == 'c++': lang = 'cpp'
    if lang == 'c++11': lang = 'cpp11'
    if lang not in LANG:
        msg = '编译器未安装或不支持该语言: %s' % lang
        return dict(status=8, score=0, time=None, memory=None, codeLength=None,
                    judgeResult=json.dumps({'0': {'status': 'compile error', 'message': msg, 'score': 0}}))

    label, argv = LANG[lang]
    code_src = os.path.join(CODE_PATH, str(sid // 10000), str(sid % 10000), src_name)
    if not os.path.exists(code_src):
        return dict(status=9, score=0, time=None, memory=None, codeLength=None,
                    judgeResult=json.dumps({'0': {'status': 'internal error', 'message': 'source not found', 'score': 0}}))

    ext = 'SRC.c' if lang == 'c' else 'SRC.cpp'
    shutil.copyfile(code_src, os.path.join(work, ext))
    os.chmod(os.path.join(work, ext), 0o644)
    code_len = os.path.getsize(code_src)

    argv2 = [ext if a in ('SRC.c', 'SRC.cpp') else a for a in argv]
    sig, code, ut, st, rss, wall, to = run_bounded(argv2, None,
                                                   os.path.join(work, 'compile.out'),
                                                   os.path.join(work, 'compile.err'),
                                                   work, 10000, 1048576)

    exe = os.path.join(work, 'EXE')
    if not os.path.exists(exe):
        err = ''
        try:
            with open(os.path.join(work, 'compile.err'), 'rb') as f:
                err = f.read().decode('utf-8', 'replace')[:4000]
        except Exception:
            pass
        return dict(status=8, score=0, time=None, memory=None, codeLength=code_len,
                    judgeResult=json.dumps({'0': {'status': 'compile error',
                                                  'message': err, 'score': 0,
                                                  'codeLength': {'SRC': code_len}}}))
    os.chmod(exe, 0o755)

    tl_map, ml_map, score_map, group_map = load_conf(conn, pid)
    n = len(tests)
    per_score = 100.0

    results = {}
    total = 0.0
    max_time = 0
    max_mem = 0
    first_bad = None
    for i, (inp, exp) in enumerate(tests):
        tl = int(float(tl_map.get(str(i), tl_map.get(i, 1000)) or 1000))
        ml = int(float(ml_map.get(str(i), ml_map.get(i, 262144)) or 262144))
        out_path = os.path.join(work, 'user%d.out' % i)
        err_path = os.path.join(work, 'user%d.err' % i)
        sig2, code2, ut2, st2, rss2, wall2, to2 = run_bounded(
            [exe], inp, out_path, err_path, work, tl, ml)

        t_ms = int((ut2 + st2) * 1000)
        mem_kb = int(rss2 or 0)
        verdict = 'accepted'
        message = ''
        if to2 or (sig2 in (signal.SIGXCPU, signal.SIGKILL) and wall2 >= tl):
            verdict = 'time limit exceeded'
            t_ms = max(t_ms, tl)
        elif mem_kb >= ml:
            verdict = 'memory limit exceeded'
        elif sig2 == signal.SIGXFSZ:
            verdict = 'output limit exceeded'
        elif sig2 != 0 or code2 != 0:
            verdict = 'runtime error'
        else:
            if os.path.getsize(out_path) > OUTPUT_LIMIT:
                verdict = 'output limit exceeded'
            else:
                try:
                    with open(out_path, 'rb') as f:
                        got = f.read()
                    with open(exp, 'rb') as f:
                        want = f.read()
                except Exception:
                    got, want = b'', b''
                if normalize(got) == normalize(want):
                    verdict = 'accepted'
                elif token_form(got) == token_form(want):
                    verdict = 'presentation error'
                else:
                    verdict = 'wrong answer'
                    message = diff_hint(got, want)
        if verdict == 'memory limit exceeded' and mem_kb > 0:
            mem_kb = min(mem_kb, ml)

        score = float(score_map.get(i, per_score)) if verdict == 'accepted' else 0.0
        total += score
        max_time = max(max_time, t_ms)
        max_mem = max(max_mem, mem_kb)
        if verdict != 'accepted' and first_bad is None:
            first_bad = verdict
        results[str(i)] = {
            'status': verdict,
            'score': round(score, 2),
            'message': message,
            'time': {'SRC': t_ms},
            'memory': {'SRC': mem_kb},
            'codeLength': {'SRC': code_len},
        }

    # 按数据组算分：每组取该组内最低分，再求和（与 OJ 的 push_submission 语义一致）
    group_scores = {}
    for i in results:
        gi = group_map.get(int(i), 0)
        s = results[i]['score']
        if gi in group_scores:
            group_scores[gi] = min(group_scores[gi], s)
        else:
            group_scores[gi] = s
    total = sum(group_scores.values())

    if total >= 100.0 - 1e-9:
        status_id = 0
        status_str = 'accepted'
    elif total > 0:
        status_id = -3
        status_str = 'partially accepted'
    else:
        status_str = first_bad or 'wrong answer'
        status_id = VERDICT_TO_ID.get(status_str, 9)

    return dict(status=status_id, score=round(total, 2), time=max_time,
                memory=max_mem, codeLength=code_len,
                judgeResult=json.dumps(results, ensure_ascii=False))


def diff_hint(got, want):
    try:
        g = got.decode('utf-8', 'replace').split('\n')[:3]
        w = want.decode('utf-8', 'replace').split('\n')[:3]
        return 'expected first line: %r, got: %r' % ((w[0][:40] if w else ''), (g[0][:40] if g else ''))
    except Exception:
        return ''


def apply_result(conn, sub, res):
    sid = sub['sid']
    pid = sub['pid']
    push_time = sub['pushTime']
    cur = conn.cursor()
    cur.execute("""UPDATE Submission SET status=%s, score=%s, time=%s, memory=%s,
                   codeLength=%s, judgeResult=%s, language=%s, ACCounted=1
                   WHERE sid=%s AND pushTime=%s""",
                (res['status'], res['score'], res['time'], res['memory'],
                 res['codeLength'], res['judgeResult'], res['language'], sid, str(push_time)))
    if cur.rowcount <= 0:
        return False
    cur.execute("SELECT uid FROM Submission WHERE sid=%s", (sid,))
    uid = cur.fetchone()[0]
    cur.execute("UPDATE ProblemSet SET scoreSum=scoreSum+%s, submitCount=submitCount+1 WHERE pid=%s",
                (res['score'], pid))
    cur.execute("UPDATE User SET submitCount=submitCount+1 WHERE uid=%s", (uid,))
    if res['status'] == 0:
        cur.execute("UPDATE User SET solvedCount=solvedCount+1 WHERE uid=%s", (uid,))
        cur.execute("UPDATE ProblemSet SET solvedCount=solvedCount+1 WHERE pid=%s", (pid,))
        # acCount = number of distinct problems solved; increment only on first AC for this uid+pid
        cur.execute("SELECT COUNT(*) FROM Submission WHERE uid=%s AND pid=%s AND status=0 AND sid<>%s",
                    (uid, pid, sid))
        if cur.fetchone()[0] == 0:
            cur.execute("UPDATE User SET acCount=acCount+1 WHERE uid=%s", (uid,))
    return True


def main():
    os.makedirs(WORK_ROOT, exist_ok=True)
    os.makedirs(RUNDIR, exist_ok=True)
    conn = pymysql.connect(**DB)
    # 启动时回收上次异常退出遗留的“判题中(-2)”提交：新进程没有在飞的抢占，统一放回队列(-1)
    try:
        _c = conn.cursor()
        _c.execute("UPDATE Submission SET status=-1 WHERE status=-2")
        _n = _c.rowcount
        conn.commit()
        if _n:
            log('requeued stale judging submissions: %d' % _n)
    except Exception as e:
        log('stale requeue skipped: %s' % str(e)[:120])
    log('judge started')
    while True:
        try:
            cur = conn.cursor(pymysql.cursors.DictCursor)
            cur.execute("""SELECT sid, pid, uid, name, pushTime, langDetail
                           FROM Submission WHERE status=-1 ORDER BY sid ASC LIMIT 5""")
            rows = cur.fetchall()
            for sub in rows:
                # 抢占：置为 running，避免重复
                cur2 = conn.cursor()
                cur2.execute("UPDATE Submission SET status=-2 WHERE sid=%s AND status=-1", (sub['sid'],))
                if cur2.rowcount <= 0:
                    continue
                log('judging sid=%s pid=%s' % (sub['sid'], sub['pid']))
                t0 = time.time()
                try:
                    res = judge_one(conn, sub)
                except Exception as e:
                    import traceback
                    traceback.print_exc()
                    res = dict(status=9, score=0, time=None, memory=None, codeLength=None,
                               judgeResult=json.dumps({'0': {'status': 'internal error',
                                                             'message': str(e)[:300], 'score': 0}}))
                try:
                    detail = json.loads(sub['langDetail'] or '[]')
                    lang = detail[0]['language'].lower()
                except Exception:
                    lang = 'cpp'
                res['language'] = {'c': 'C', 'cpp': 'C++', 'cpp11': 'C++11', 'cpp14': 'C++14',
                                   'cpp17': 'C++17', 'pascal': 'Pascal'}.get(lang, lang.upper())
                ok = apply_result(conn, sub, res)
                log('sid=%s done status=%s score=%s in %.1fs%s' %
                    (sub['sid'], res['status'], res['score'], time.time() - t0,
                     '' if ok else ' (stale, ignored)'))
                shutil.rmtree(os.path.join(WORK_ROOT, str(sub['sid'])), ignore_errors=True)
        except Exception as e:
            import traceback
            traceback.print_exc()
            try:
                conn.close()
            except Exception:
                pass
            time.sleep(2)
            conn = pymysql.connect(**DB)
        time.sleep(0.4)


if __name__ == '__main__':
    main()
