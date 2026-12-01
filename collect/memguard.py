import dd_config as _cfg
#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""
内存守卫（memguard）—— 供重型脚本在每批/每步前调用。
2GB 小机器上，任何批量写操作都必须先过这道门：内存不足就等待，超时则让调用方安全中止（保留进度可续跑）。
部署: /home/ubuntu/maccms/memguard.py
"""


def _read_kb(key):
    try:
        with open("/proc/meminfo") as f:
            for line in f:
                if line.startswith(key):
                    return int(line.split()[1])
    except Exception:
        pass
    return 0


def mem_available_mb():
    """当前真实可用内存（MB，已扣除不可回收部分）。"""
    return _read_kb("MemAvailable:") // 1024


def swap_free_mb():
    try:
        with open("/proc/meminfo") as f:
            for line in f:
                if line.startswith("SwapFree:"):
                    return int(line.split()[1]) // 1024
    except Exception:
        pass
    return 0


def require(need_mb=300, max_wait_sec=900, log=None, tag=""):
    """
    确保可用内存 >= need_mb。
    - 足够：立即返回 True
    - 不足：每 15s 重试，直到 max_wait_sec 超时，返回 False（调用方应安全退出并保存进度）
    """
    def _log(m):
        if log:
            log(m)
        else:
            print(m, flush=True)

    deadline = _now() + max_wait_sec
    while True:
        avail = mem_available_mb()
        if avail >= need_mb:
            return True
        if _now() >= deadline:
            _log("[memguard%s] 可用内存 %dMB < %dMB，等待超时 → 安全中止（可续跑）" % (tag, avail, need_mb))
            return False
        _log("[memguard%s] 可用内存 %dMB < %dMB，暂停 15s 等待..." % (tag, avail, need_mb))
        _sleep(15)


def _now():
    import time
    return time.time()


def _sleep(s):
    import time
    time.sleep(s)
