#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""首页幻灯片：抓腾讯视频首页轮播位海报 → 下载压缩为本地 webp → 生成 hero_block.html

- 只用标准库（服务器无 requests）
- DB 走 docker exec（与 collect_xgzy.py 一致）
- 任一步失败不写 hero_block.html，保留上一版
"""
import dd_config as _cfg
import html
import json
import os
import subprocess
import sys
import time
import urllib.parse
import urllib.request

BASE = _cfg.BASE_DIR
SRC = BASE + "/maccms10"
TPL = SRC + "/template/duoduo"
HERO_DIR = TPL + "/images/hero"
BLOCK = TPL + "/html/index/hero_block.html"
LOG = BASE + "/sync_hero_tx.log"
TMP = "/tmp"

API = ("https://pbaccess.video.qq.com/trpc.vector_layout.page_view.PageService/getPage"
       "?video_appid=3000010&vversion_platform=2")
BODY = {
    "page_params": {"page_type": "channel", "page_id": "100101", "scene": "channel",
                    "new_mark_label_enabled": "1", "vl_to_mvl": "", "ad_exp_ids": "",
                    "ams_cookies": "", "skip_privacy_types": "0", "support_click_scan": "1"},
    "page_bypass_params": {"params": {"platform_id": "2", "caller_id": "3000010",
                                      "data_mode": "default", "user_mode": "default",
                                      "specified_strategy": "", "page_type": "channel",
                                      "page_id": "100101", "scene": "channel",
                                      "new_mark_label_enabled": "1"},
                           "scene": "channel", "app_version": "", "abtest_bypass_id": ""},
    "page_context": None,
}
UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36")
IMG_Q = "?imageMogr2/crop/1600x550/gravity/center/quality/80/format/webp"
N = 5
PIN_FIRST = "走马上任"   # 指定排在第一张的片名；不在候选中则按原顺序
MIN_BYTES = 30000

DB_USER = _cfg.DB_USER
DB_PASS = _cfg.DB_PASS
DB_NAME = _cfg.DB_NAME
def log(msg):
    line = "[%s] %s" % (time.strftime("%F %T"), msg)
    print(line, flush=True)
    try:
        with open(LOG, "a", encoding="utf-8") as f:
            f.write(line + "\n")
    except OSError:
        pass


def sql(q):
    cmd = ["/usr/bin/sudo", "/usr/bin/docker", "exec", "-i", DOCKER_DB,
           "mysql", "-u" + DB_USER, "-p" + DB_PASS,
           "--default-character-set=utf8mb4", "-N", "-B", DB_NAME]
    p = subprocess.run(cmd, input=q.encode("utf-8"),
                       stdout=subprocess.PIPE, stderr=subprocess.PIPE)
    if p.returncode != 0:
        raise RuntimeError("mysql rc=%s %s" % (p.returncode, p.stderr.decode("utf-8", "replace")[:200]))
    return p.stdout.decode("utf-8", "replace")


def fetch_items():
    req = urllib.request.Request(
        API, data=json.dumps(BODY).encode("utf-8"),
        headers={"Content-Type": "application/json", "Referer": "https://v.qq.com/",
                 "Origin": "https://v.qq.com", "User-Agent": UA})
    with urllib.request.urlopen(req, timeout=35) as r:
        j = json.loads(r.read().decode("utf-8"))
    if j.get("ret") != 0:
        raise RuntimeError("api ret=%s msg=%s" % (j.get("ret"), j.get("msg")))
    for c in (j.get("data") or {}).get("CardList") or []:
        if c.get("type") != "pc_carousel":
            continue
        lst = ((c.get("children_list") or {}).get("list") or {}).get("cards")
        if lst:
            return lst
    raise RuntimeError("未找到 pc_carousel 内容")


def pick(items, n):
    out = []
    for it in items:
        p = it.get("params") or {}
        title = (p.get("title") or p.get("mz_title") or "").strip()
        img = (p.get("pic_1920x800") or p.get("image_url") or "").strip()
        if not title or not img.startswith("http"):
            continue
        sub = " · ".join([x for x in ((p.get("main_genre") or "").strip(),
                                      (p.get("area_name") or "").strip()) if x])
        if not sub:
            sub = (p.get("material_video_subtitle") or "").strip() or "腾讯热播"
        out.append({"title": title, "img": img, "sub": sub[:40]})
        if len(out) >= n:
            break
    return out


def esc(s):
    return html.escape(s, quote=True).replace("{", "&#123;").replace("}", "&#125;")


def vod_id(title):
    t = title.replace("\\", "\\\\").replace("'", "''")
    out = sql("SELECT vod_id FROM mac_vod WHERE vod_status=1 AND vod_name='%s' "
              "ORDER BY vod_hits DESC LIMIT 1;\n" % t).strip()
    if out:
        return out.splitlines()[0].strip()
    out = sql("SELECT vod_id FROM mac_vod WHERE vod_status=1 AND REPLACE(vod_name,' ','')='%s' "
              "ORDER BY vod_hits DESC LIMIT 1;\n" % t.replace(" ", "")).strip()
    if out:
        return out.splitlines()[0].strip()
    return ""


def download(url, path):
    req = urllib.request.Request(url + IMG_Q,
                                 headers={"User-Agent": UA, "Referer": "https://v.qq.com/"})
    with urllib.request.urlopen(req, timeout=45) as r:
        data = r.read()
    if len(data) < MIN_BYTES:
        raise RuntimeError("图片过小 %d B" % len(data))
    with open(path, "wb") as f:
        f.write(data)
    return len(data)


def build(slides, ver):
    out = []
    for i, s in enumerate(slides, 1):
        img = "{$maccms.path_tpl}images/hero/tx-%d.webp?v=%s" % (i, ver)
        if i == 1:
            a = ' style="background-image:url(%s)"' % img
            b = ""
        else:
            a = ""
            b = ' data-bg="%s"' % img
        vid = s["vid"]
        if vid:
            href = "{$maccms.path}index.php/vod/detail/id/%s.html" % vid
        else:
            href = ("{$maccms.path}index.php/vod/search/wd/%s.html"
                    % urllib.parse.quote(s["title"]))
        out.append(
            '<div class="dd-hero-slide">'
            '<div class="dd-hs-bg"%s%s></div>'
            '<div class="dd-hs-img"%s%s></div>'
            '<a class="dd-hs-link" href="%s">'
            '<span class="dd-hs-title">%s</span>'
            '<span class="dd-hs-sub">%s</span></a>'
            '</div>' % (a, b, a, b, href, esc(s["title"]), esc(s["sub"]))
        )
    return "\n".join(out) + "\n"


def main():
    started = time.time()
    log("===== 开始同步腾讯轮播海报 =====")
    items = fetch_items()
    log("接口返回 %d 条轮播" % len(items))
    cand = pick(items, max(N, 12))
    pinned = [s for s in cand if s["title"].strip() == PIN_FIRST]
    others = [s for s in cand if s["title"].strip() != PIN_FIRST]
    slides = (pinned + others)[:N]
    if pinned:
        log("置顶：%s" % PIN_FIRST)
    if len(slides) < N:
        raise RuntimeError("可用轮播不足 %d 条（实际 %d）" % (N, len(slides)))

    saved = []
    for i, s in enumerate(slides, 1):
        tmp = "%s/hero_tx_%d.webp" % (TMP, i)
        size = download(s["img"], tmp)
        s["tmp"] = tmp
        saved.append((tmp, size))
        log("下载 %d/%d %s (%d B)" % (i, len(slides), s["title"], size))

    for s in slides:
        s["vid"] = vod_id(s["title"])
        log("匹配 %-24s -> %s" % (s["title"], ("vod_id=" + s["vid"]) if s["vid"] else "站内搜索"))

    ver = time.strftime("%Y%m%d%H%M")
    page = build(slides, ver)
    tmp_block = TMP + "/hero_block.html"
    with open(tmp_block, "w", encoding="utf-8") as f:
        f.write(page)

    cmds = ["/usr/bin/sudo /usr/bin/mkdir -p %s" % HERO_DIR]
    for i, (tmp, _) in enumerate(saved, 1):
        cmds.append("/usr/bin/sudo /usr/bin/cp -f %s %s/tx-%d.webp" % (tmp, HERO_DIR, i))
    cmds += [
        "/usr/bin/sudo /usr/bin/cp -f %s %s" % (tmp_block, BLOCK),
        "/usr/bin/sudo /usr/bin/chown www-data:www-data %s/tx-*.webp %s" % (HERO_DIR, BLOCK),
        "/usr/bin/sudo /usr/bin/chmod 644 %s/tx-*.webp %s" % (HERO_DIR, BLOCK),
        "/usr/bin/sudo /usr/bin/find %s/runtime/cache %s/runtime/temp -name '*.php' -delete" % (SRC, SRC),
    ]
    for c in cmds:
        p = subprocess.run(c, shell=True, stdout=subprocess.PIPE, stderr=subprocess.PIPE)
        if p.returncode != 0:
            raise RuntimeError("命令失败: %s | %s" % (c, p.stderr.decode("utf-8", "replace")[:200]))
    log("已写入 %d 张图 + hero_block.html，模板缓存已清" % len(saved))
    log("===== 完成，用时 %.1fs =====" % (time.time() - started))
    return 0


if __name__ == "__main__":
    try:
        sys.exit(main())
    except Exception as e:
        log("!! 失败：%s（保留上一版 hero_block.html）" % e)
        sys.exit(1)
