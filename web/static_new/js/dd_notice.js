/* 看了么 · 网站通知弹窗 · dd_notice.js
 *
 * 注入位置：template/duoduo/html/public/foot.html（</body> 前）
 * 数据来源：/notice.php（M-2 运营后台写入 overrides 后由该接口输出）
 *
 * 硬约束：
 * - 纯 ES5 语法：站点是 jQuery 1.8 + 老浏览器，不能用 let/const/箭头函数/模板串。
 * - 不依赖任何框架，独立自洽。
 * - 遮罩点击不关闭（避免误触丢失已读记录），只能点按钮或按 ESC。
 * - 已读记录存 localStorage，键 dd_notice_seen，格式 {"id":"...","date":"YYYY-MM-DD"}。
 */
(function (win, doc) {
    'use strict';

    /* dd_announce: 仅首页渲染；非首页直接退出，不发 XHR、不建 DOM */
    if (win.__DD_IS_HOME__ !== 1) return;

    var API = '/notice.php';
    var LS_KEY = 'dd_notice_seen';
    var mask = null;

    /* ---------- 工具 ---------- */

    function today() {
        var d = new Date();
        function p(n) { return (n < 10 ? '0' : '') + n; }
        return d.getFullYear() + '-' + p(d.getMonth() + 1) + '-' + p(d.getDate());
    }

    function readSeen() {
        try {
            var raw = win.localStorage.getItem(LS_KEY);
            if (!raw) return null;
            var o = JSON.parse(raw);
            return (o && typeof o === 'object') ? o : null;
        } catch (e) {
            return null;
        }
    }

    function writeSeen(id) {
        try {
            win.localStorage.setItem(LS_KEY, JSON.stringify({ id: id, date: today() }));
        } catch (e) {
            /* 隐私模式 / 存储被禁用：忽略，本次会话不再弹 */
        }
    }

    function isSeen(n) {
        var s = readSeen();
        if (!s) return false;
        if (s.id !== n.id) return false;
        // once_per_day=1：同一天只弹一次；=0：每次会话都弹（只在关掉时记 id 不记日期）
        if (n.once_per_day) return s.date === today();
        return false;
    }

    /* ---------- 渲染 ---------- */

    function build(n) {
        mask = doc.createElement('div');
        mask.className = 'ddn-mask';
        mask.setAttribute('role', 'dialog');
        mask.setAttribute('aria-modal', 'true');
        mask.setAttribute('aria-label', n.title || '站内通知');

        var box = doc.createElement('div');
        box.className = 'ddn-box ddn-' + n.type;

        if (n.title) {
            var h = doc.createElement('h3');
            h.className = 'ddn-title';
            h.textContent = n.title;
            box.appendChild(h);
        }

        if (n.body) {
            var b = doc.createElement('div');
            b.className = 'ddn-body';
            b.textContent = n.body;
            box.appendChild(b);
        }

        var act = doc.createElement('div');
        act.className = 'ddn-actions';

        if (n.link) {
            var a = doc.createElement('a');
            a.className = 'ddn-btn';
            a.href = n.link;
            a.target = '_blank';
            a.rel = 'noopener noreferrer';
            a.textContent = n.link_text || '查看详情';
            act.appendChild(a);
        }

        var ok = doc.createElement('button');
        ok.type = 'button';
        ok.className = 'ddn-btn' + (n.link ? ' ddn-btn-ghost' : '');
        ok.textContent = '我知道了';
        ok.onclick = function () {
            writeSeen(n.id);
            hide();
        };
        act.appendChild(ok);

        box.appendChild(act);
        mask.appendChild(box);
        doc.body.appendChild(mask);

        // ESC 关闭（与点按钮等价）
        doc.addEventListener('keydown', onKey);
    }

    function onKey(e) {
        if (e.keyCode === 27) {
            var n = win.__ddn_current;
            if (n) writeSeen(n.id);
            hide();
        }
    }

    function hide() {
        if (!mask) return;
        if (mask.parentNode) mask.parentNode.removeChild(mask);
        mask = null;
        win.__ddn_current = null;
        doc.removeEventListener('keydown', onKey);
    }

    function show(n) {
        if (isSeen(n)) return;
        build(n);
        win.__ddn_current = n;
        // 下一帧再加 .ddn-on，保证 CSS 入场动画能触发
        win.setTimeout(function () {
            if (mask) mask.className = 'ddn-mask ddn-on';
        }, 10);
    }

    /* ---------- 拉取 ---------- */

    function fetchNotice() {
        var xhr;
        try {
            xhr = new win.XMLHttpRequest();
        } catch (e) {
            return;
        }
        xhr.open('GET', API + '?_=' + (new Date()).getTime(), true);
        xhr.onreadystatechange = function () {
            if (xhr.readyState !== 4) return;
            if (xhr.status !== 200) return;
            var j;
            try {
                j = JSON.parse(xhr.responseText);
            } catch (e) {
                return;
            }
            if (!j || j.code !== 1 || !j.data) return;

            var n = j.data;
            var delay = parseInt(n.delay_ms, 10);
            if (isNaN(delay) || delay < 0) delay = 0;
            win.setTimeout(function () { show(n); }, delay);
        };
        try {
            xhr.send(null);
        } catch (e) {
            /* 网络异常静默忽略，绝不影响页面 */
        }
    }

    /* ---------- 启动 ---------- */

    function init() {
        if (doc.body) fetchNotice();
        else if (doc.addEventListener) doc.addEventListener('DOMContentLoaded', fetchNotice);
    }

    if (doc.readyState === 'loading' || doc.readyState === 'uninitialized') {
        init();
    } else {
        init();
    }
})(window, document);
