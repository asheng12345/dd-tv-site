/*!
 * 多多同款播放器（duoduo 模板专用）：ArtPlayer + artplayer-plugin-danmuku
 *  - 引擎：ArtPlayer v5（金黄主题 #eab308，与站点黑金主题一致）
 *  - HLS：hls.js v1.5.17（/static/js/hls.min.js，customType 挂载）
 *  - 弹幕：自建弹幕池 /danmaku.php（GET 拉取 / beforeEmit POST 提交）
 *  - 兜底：上游 CDN 个别节点缺失 CORS 头 → manifest 加载失败自动改走 /vproxy.php 重试
 * 独立静态文件，避免 maccms 模板引擎解析 JS 字面量（{url:...} 等）
 */
(function () {
  'use strict';

  var VER = '20261113a';

  /* ---------- 上一集 / 下一集 地址规范化 ---------- */
  function normJump(u) {
    if (!u) { return ''; }
    u = String(u);
    if (/^(https?:)?\/\//i.test(u)) { return u; }
    if (u.charAt(0) !== '/') { u = '/' + u; }
    return u;
  }

  var SVG_NEXT = '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' +
    '<path d="M5 5v14l10.5-7L5 5z"/><path d="M16.2 5h2.3v14h-2.3z"/></svg>';
  var SVG_PREV = '<svg width="22" height="22" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">' +
    '<path d="M19 5v14L8.5 12 19 5z"/><path d="M5.5 5h2.3v14H5.5z"/></svg>';

  function intToHex(n) {
    return '#' + ('000000' + (Number(n) >>> 0).toString(16)).slice(-6);
  }

  function hexToInt(s) {
    var v = parseInt(String(s).replace('#', ''), 16);
    return isNaN(v) ? 16777215 : v;
  }

  function boot() {
    var pa = (typeof player_aaaa !== 'undefined' && player_aaaa) ? player_aaaa : null;
    var box0 = document.querySelector('.dd-playerbox');
    if (!pa || !pa.url) { console.error('dd:' + VER + ':no-url'); return; }
    var box = document.getElementById('dd-dplayer');
    if (!box) { console.error('dd:' + VER + ':no-box'); return; }
    if (typeof Artplayer === 'undefined') { console.error('dd:' + VER + ':no-artplayer'); return; }
    // 进入播放页默认"点集数才播"：无 dd_play=1 不初始化播放器，由 play.html 显示封面
    if (!/[?&]dd_play=1/.test(location.search)) { return; }

    /* ---------- 第三方解析源（iframe 内嵌）：官方解析(guancai) 见下方 4 线路切换；其余 TXNP/闪电/m1907 ---------- */
    /* 这些值对应 vodplayer.php 中 ps=1 的解析播放器；播放时把当前直链 m3u8 透传给解析站 iframe。 */
    var PARSE_IFRAME = {
      p_svip:  'https://svip.qlplayer.cyou/?url=',
      p_txnp:  'https://art.txnp.cn/?url=',
      p_shan:  'https://bfq.txnp.cn/excessive?url=',
      p_m1907: 'https://im1907.top/?jx='
    };
    /* 官方解析（guancai）：同一采集地址 pa.url，4 条解析线路在播放器内切换，复用同一地址，无需多源/改库。 */
    var GUANCAI_PARSERS = [
      { name: '官方解析1', url: 'https://www.playm3u8.cn/jiexi.php?url=' },
      { name: '官方解析2', url: 'https://www.8090g.cn/?url=' },
      { name: '官方解析3', url: 'https://www.ckplayer.vip/jiexi/?url=' },
      { name: '官方解析4', url: 'https://jx.m3u8.tv/jiexi/?url=' }
    ];
    function mountParseIframe(api, url) {
      var f = document.createElement('iframe');
      f.setAttribute('allow', 'autoplay; fullscreen; encrypted-media; picture-in-picture; clipboard-write');
      f.setAttribute('allowfullscreen', 'true');
      f.setAttribute('scrolling', 'no');
      f.setAttribute('frameborder', '0');
      f.style.cssText = 'width:100%;height:100%;border:0;background:#000';
      f.src = api + encodeURIComponent(url);
      return f;
    }
    /* ---------- JSON 型解析接口（2026-11-06） ----------
       某些解析站（如 api.xnuw.cloud）返回 JSON {code,url} 而不是 HTML 播放页，
       直接塞 iframe 只会显示一段 JSON。这里改为 fetch 取 url 字段，替换 pa.url 后
       重新走主流程 boot()，用原生 HLS 播放。白名单之外的（如 aa.ilaien.com）保持原 iframe 行为。 */
    var JSON_PARSE_HOSTS = ['api.xnuw.cloud'];
    function isJsonParseApi(u) {
      // 本站服务端代理（key 藏在服务器，前端不暴露）
      if (u && u.indexOf('xnuw.php') >= 0) { return true; }
      try {
        var h = new URL(u).hostname;
        for (var i = 0; i < JSON_PARSE_HOSTS.length; i++) {
          var d = JSON_PARSE_HOSTS[i];
          if (h === d || h.slice(-(d.length + 1)) === '.' + d) { return true; }
        }
      } catch (eH) {}
      return false;
    }
    function jsonParseThenPlay(api, pa, box) {
      var ctl = window.AbortController ? new AbortController() : null;
      var timer = setTimeout(function () { if (ctl) { ctl.abort(); } }, 4000);
      window.__ddparse = { on: true, url: pa.url, api: 'backend', mode: 'json-pending' };
      box.innerHTML = '<div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;background:#000;color:#eab308;font-size:13px">解析中…</div>';
      fetch(api + encodeURIComponent(pa.url), { credentials: 'omit', mode: 'cors', signal: ctl ? ctl.signal : undefined })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          if (!j || !j.url) { throw new Error('no-url'); }
          clearTimeout(timer);
          pa.url = j.url;
          pa.__jsonParsed = 1;
          try { window.player_aaaa.url = j.url; } catch (eW) {}
          window.__ddparse = { on: true, url: j.url, api: 'backend', mode: 'json', play: j.url };
          if (window.console) { console.log('dd:' + VER + ':json-parse ' + j.url); }
          box.innerHTML = '';
          boot();
        })
        .catch(function (e) {
          clearTimeout(timer);
          box.innerHTML = '';
          box.appendChild(mountParseIframe(api, pa.url));
          window.__ddp = null;
          window.__ddparse = { on: true, url: pa.url, api: 'backend', mode: 'iframe-fallback' };
          if (window.console) { console.warn('dd:' + VER + ':json-parse-fail -> iframe', e); }
        });
    }
    /* ---------- 官方解析（guancai） ----------
       当 pa.url 是「官方播放页」（如 https://v.qq.com/x/cover/<cid>/<vid>.html）时，
       交给本站自建网关 /jx.php 解析成真实 m3u8，再走下方原生 HLS 播放。
       自建网关走 789jiexi 链路（已验证可拿 1080P），外部公共解析站对腾讯页全部失效。
       若 pa.url 本身已是 m3u8/mp4 直链（当前全库绝大多数），直接原生播放，不套解析。 */
    var GC_DIRECT = /\.m3u8(\?|#|$)|\.mp4(\?|#|$)|application\/vnd\.apple\.mpegurl/i.test(pa.url || '');
    if (pa.from === 'guancai' && !GC_DIRECT && !pa.__gcDone) {
      if (!document.getElementById('dd-gc-style')) {
        var st = document.createElement('style');
        st.id = 'dd-gc-style';
        st.textContent = '@keyframes ddgcspin{to{transform:rotate(360deg)}}';
        document.head.appendChild(st);
      }
      var gcBox = '<div style="height:100%;min-height:300px;display:flex;align-items:center;' +
        'justify-content:center;flex-direction:column;gap:14px;background:#000;color:#eab308;' +
        'font-size:14px;letter-spacing:.5px">' +
        '<div style="width:34px;height:34px;border:3px solid rgba(234,179,8,.22);' +
        'border-top-color:#eab308;border-radius:50%;animation:ddgcspin .9s linear infinite"></div>' +
        '<div class="dd-gctip">官方解析中，请稍候…</div></div>';
      box.innerHTML = gcBox;

      var gcT0 = Date.now();
      var gcAbort = null, gcTimer = null;
      try {
        gcAbort = new AbortController();
        gcTimer = setTimeout(function () { gcAbort.abort(); }, 30000);
      } catch (eA) {}

      function gcFail(msg) {
        if (window.console) { console.warn('dd:' + VER + ':gc-fail ' + msg); }
        box.innerHTML = '<div style="height:100%;min-height:300px;display:flex;align-items:center;' +
          'justify-content:center;flex-direction:column;gap:10px;background:#000;color:#e5e5e5;' +
          'font-size:14px;padding:20px;text-align:center">' +
          '<div>. 官方解析失败</div>' +
          '<div style="color:#9ca3af;font-size:12.5px;line-height:1.7">' +
          '原因：' + msg + '<br>可点击右下角「线路」切换其他播放源，或稍后重试</div>' +
          '<button type="button" onclick="location.reload()" style="margin-top:6px;padding:8px 20px;' +
          'background:#eab308;color:#111;border:0;border-radius:6px;font-size:13px;cursor:pointer">' +
          '重新解析</button></div>';
        window.__ddparse = { on: true, url: pa.url, api: 'guancai', fail: msg };
      }

      fetch('/jx.php?url=' + encodeURIComponent(pa.url), { signal: gcAbort ? gcAbort.signal : undefined })
        .then(function (r) { return r.json(); })
        .then(function (d) {
          if (gcTimer) { clearTimeout(gcTimer); }
          if (d && Number(d.code) === 200 && d.url) {
            pa.__gcDone = true;
            pa.url = d.url;
            try { window.player_aaaa.url = d.url; } catch (eW) {}
            if (window.console) { console.log('dd:' + VER + ':gc-ok ' + (Date.now() - gcT0) + 'ms ' + d.url); }
            box.innerHTML = '';
            boot();
          } else {
            gcFail((d && d.msg) ? String(d.msg) : '网关未返回地址');
          }
        })
        .catch(function (e) {
          if (gcTimer) { clearTimeout(gcTimer); }
          gcFail(e && e.name === 'AbortError' ? '解析超时（30s）' : '网络错误');
        });
      return;
    }
    /* ---------- yyzy 分享页解析（第三方分享播放页 -> m3u8 直连） ----------
       pa.url 形如 https://yzzy.play-cdnN.com/share/<hash>（域名会轮换，不硬编码）
       分享页内 <script>const url = "/<date>/<id>/index.m3u8?sign=..."</script>（相对路径）
       CORS 全开、sign 30 天有效 → 浏览器 fetch 分享页拿相对 m3u8，按分享页自身 origin
       拼成绝对地址后，原生 hls.js 播放（无需服务端代理）。 */
    var isYyzy = /yzzy/i.test(pa.url || '') && /\/share\//i.test(pa.url || '');
    if (isYyzy && !pa.__yyDone) {
      if (!document.getElementById('dd-gc-style')) {
        var yst = document.createElement('style');
        yst.id = 'dd-gc-style';
        yst.textContent = '@keyframes ddgcspin{to{transform:rotate(360deg)}}';
        document.head.appendChild(yst);
      }
      function yySpinner(tip) {
        box.innerHTML = '<div style="height:100%;min-height:300px;display:flex;align-items:center;' +
          'justify-content:center;flex-direction:column;gap:14px;background:#000;color:#eab308;' +
          'font-size:14px;letter-spacing:.5px">' +
          '<div style="width:34px;height:34px;border:3px solid rgba(234,179,8,.22);' +
          'border-top-color:#eab308;border-radius:50%;animation:ddgcspin .9s linear infinite"></div>' +
          '<div class="dd-gctip">' + (tip || 'yyzy 解析中，请稍候…') + '</div></div>';
      }
      yySpinner();

      var yyAbort = null, yyTimer = null;
      function yyAbortReset() {
        try { if (yyAbort) { yyAbort.abort(); } } catch (e) {}
        yyAbort = new AbortController();
        try { yyTimer = setTimeout(function () { if (yyAbort) { yyAbort.abort(); } }, 30000); } catch (e) {}
      }
      function yyFail(msg) {
        if (window.console) { console.warn('dd:' + VER + ':yy-fail ' + msg); }
        if (yyTimer) { clearTimeout(yyTimer); }
        box.innerHTML = '<div style="height:100%;min-height:300px;display:flex;align-items:center;' +
          'justify-content:center;flex-direction:column;gap:10px;background:#000;color:#e5e5e5;' +
          'font-size:14px;padding:20px;text-align:center">' +
          '<div>. yyzy 解析失败</div>' +
          '<div style="color:#9ca3af;font-size:12.5px;line-height:1.7">' +
          '原因：' + msg + '<br>可点击右下角「线路」切换其他播放源，或稍后重试</div>' +
          '<button type="button" class="dd-yyretry" style="margin-top:6px;padding:8px 20px;' +
          'background:#eab308;color:#111;border:0;border-radius:6px;font-size:13px;cursor:pointer">' +
          '重新解析</button></div>';
        window.__ddparse = { on: true, url: pa.url, api: 'yyzy', fail: msg };
      }
      function yyFetch() {
        yyAbortReset();
        fetch(pa.url, { credentials: 'omit', signal: yyAbort ? yyAbort.signal : undefined })
          .then(function (r) {
            if (r.status !== 200) { throw new Error('HTTP ' + r.status); }
            return r.text();
          })
          .then(function (html) {
            if (yyTimer) { clearTimeout(yyTimer); }
            var m = html.match(/const\s+url\s*=\s*["']([^"']+)["']/);
            if (!m) { yyFail('未找到 m3u8 地址（分享页可能改版）'); return; }
            var rel = m[1];
            var origin = '';
            try { var _u = new URL(pa.url); origin = _u.protocol + '//' + _u.host; } catch (eU) {}
            var abs = /^https?:\/\//i.test(rel) ? rel : (origin + rel);
            if (!/^https?:\/\//i.test(abs)) { yyFail('地址格式异常'); return; }
            pa.__yyDone = true;
            pa.url = abs;
            try { window.player_aaaa.url = abs; } catch (eW) {}
            if (window.console) { console.log('dd:' + VER + ':yy-ok ' + abs); }
            box.innerHTML = '';
            boot();
          })
          .catch(function (e) {
            if (yyTimer) { clearTimeout(yyTimer); }
            yyFail(e && e.name === 'AbortError' ? '解析超时（30s）' : '网络错误');
          });
      }
      if (!box.getAttribute('data-yy-bound')) {
        box.setAttribute('data-yy-bound', '1');
        box.addEventListener('click', function (ev) {
          var b = (ev.target && ev.target.closest) ? ev.target.closest('.dd-yyretry') : null;
          if (!b) { return; }
          ev.stopPropagation();
          pa.__yyDone = false;
          yySpinner('yyzy 重新解析中…');
          yyFetch();
        });
      }
      yyFetch();
      return;
    }

    /* 后台「是否解析(ps)」对接：该线路 ps=1 且填了解析地址 → 用后台解析地址 iframe 透传当前直链。
       放在 guancai/yyzy 特殊逻辑之后、p_* 硬编码兜底之前；guancai/yyzy 保持各自已验证逻辑。 */
    if (pa.from !== 'guancai' && pa.from !== 'yyzy') {
      try {
        var _secEl = document.querySelector('.dd-srcitem[data-sid="' + (pa.sid || '') + '"]')
                  || document.querySelector('.dd-srcitem[data-from="' + (pa.from || '') + '"]');
        var _bps = _secEl ? (_secEl.getAttribute('data-ps') || '') : '';
        var _bparse = _secEl ? (_secEl.getAttribute('data-parse') || '') : '';
        // ps=1 但未填解析地址 → 默认走本站服务端代理（key 只在服务器，前台不暴露）
        if (_bps === '1' && !_bparse) { _bparse = '/xnuw.php?url='; }
        if (_bps === '1' && _bparse && !pa.__jsonParsed) {
          if (isJsonParseApi(_bparse)) {
            jsonParseThenPlay(_bparse, pa, box);
            return;
          }
          box.innerHTML = '';
          box.appendChild(mountParseIframe(_bparse, pa.url));
          window.__ddp = null;
          window.__ddparse = { on: true, url: pa.url, api: 'backend' };
          if (window.console) { console.log('dd:' + VER + ':backend-parse ' + pa.from); }
          return;
        }
      } catch (eBP) { if (window.console) { console.warn('dd:backend-parse-err', eBP); } }
    }

    if (Object.prototype.hasOwnProperty.call(PARSE_IFRAME, pa.from)) {
      try {
        var api = PARSE_IFRAME[pa.from];
        var ifr = document.createElement('iframe');
        ifr.setAttribute('allow', 'autoplay; fullscreen; encrypted-media; picture-in-picture; clipboard-write');
        ifr.setAttribute('allowfullscreen', 'true');
        ifr.setAttribute('scrolling', 'no');
        ifr.setAttribute('frameborder', '0');
        ifr.style.cssText = 'width:100%;height:100%;border:0;background:#000';
        ifr.src = api + encodeURIComponent(pa.url);
        box.innerHTML = '';
        box.appendChild(ifr);
        window.__ddp = null;
        window.__ddparse = { on: true, url: pa.url, api: pa.from };
        if (window.console) { console.log('dd:' + VER + ':iframe-parse ' + pa.from + ' ' + pa.url); }
        return;
      } catch (e) {
        console.error('dd:' + VER + ':iframe-parse-err', e);
      }
    }

    var isM3u8 = /\.m3u8(\?|$)/i.test(pa.url) || /^\/stream\.php/i.test(pa.url) || /application\/vnd\.apple\.mpegurl/i.test(pa.url);

    /* ---------- dd-antiad v1：剔除 m3u8 里拼接进来的插播广告分段（360zy 等） ---------- */
    /* 仅在有明确拼接特征时生效；干净源原样透传，零误伤。 */
    function ddCleanAds(text) {
      try {
        if (!text || text.indexOf('#EXT-X-DISCONTINUITY') < 0) { return null; }
        if (text.indexOf('#EXT-X-STREAM-INF') >= 0) { return null; } /* master 不动 */
        var lines = text.split('\n');
        function dirOf(u) {
          var m = u.match(/(\d{8}\/[^\/?#\s]+)/);          /* 日期/hash 目录 */
          if (m) { return m[1]; }
          var mm = u.match(/https?:\/\/[^\/]+\/([^?#\s]+)/); /* 退化: host+前两级 */
          return mm ? mm[1].split('/').slice(0, 2).join('/') : u;
        }
        var cnt = {}, total = 0;
        for (var i = 0; i < lines.length; i++) {
          var t = lines[i].trim();
          if (t && t.charAt(0) !== '#') { var d = dirOf(t); cnt[d] = (cnt[d] || 0) + 1; total++; }
        }
        var dirs = Object.keys(cnt);
        if (dirs.length < 2 || total < 10) { return null; }
        var maj = dirs[0], mn = 0;
        dirs.forEach(function (d) { if (cnt[d] > mn) { mn = cnt[d]; maj = d; } });
        if (mn < total * 0.6) { return null; }               /* 无明显主目录, 放弃 */
        /* 只丢占比 <15% 的少数目录(广告量级); 大占比第二目录视为正片, 不丢 */
        var drop = {};
        dirs.forEach(function (d) { if (cnt[d] < total * 0.15) { drop[d] = 1; } });
        var anyDrop = false, k;
        for (k in drop) { if (drop.hasOwnProperty(k)) { anyDrop = true; break; } }
        if (!anyDrop) { return null; }
        var out = [], dropped = 0, pendingInf = false;
        for (var j = 0; j < lines.length; j++) {
          var L = lines[j], s = L.trim();
          if (s === '#EXT-X-DISCONTINUITY') { continue; }     /* 去掉拼接边界 */
          if (s === '') { out.push(L); continue; }
          if (s.charAt(0) === '#') {
            if (s.indexOf('#EXTINF:') === 0) { pendingInf = true; }
            out.push(L); continue;
          }
          if (dirOf(s) === maj || !drop[dirOf(s)]) { out.push(L); pendingInf = false; }
          else {
            if (pendingInf && out.length && out[out.length - 1].trim().indexOf('#EXTINF:') === 0) { out.pop(); }
            dropped++; pendingInf = false;
          }
        }
        if (!dropped) { return null; }
        return out.join('\n');
      } catch (e) { return null; }
    }
    function ddMakeCleanLoader() {
      var Hls = window.Hls;
      if (!Hls || !Hls.DefaultConfig || !Hls.DefaultConfig.loader) { return null; }
      var Def = Hls.DefaultConfig.loader;
      function CleanLoader(cfg) { this._i = new Def(cfg); }
      CleanLoader.prototype.load = function (ctx, cfg, cb) {
        var w = {
          onSuccess: function (resp, stats, context, net) {
            try {
              if (resp && typeof resp.data === 'string') {
                var cl = ddCleanAds(resp.data);
                if (cl) { resp.data = cl; }
              }
            } catch (e) {}
            cb.onSuccess(resp, stats, context, net);
          },
          onError: function (err, context, net) { cb.onError(err, context, net); },
          onTimeout: function (stats, context, net) { cb.onTimeout(stats, context, net); }
        };
        this._i.load(ctx, cfg, w);
      };
      CleanLoader.prototype.abort = function () { if (this._i.abort) { this._i.abort(); } };
      CleanLoader.prototype.destroy = function () { if (this._i.destroy) { this._i.destroy(); } };
      return CleanLoader;
    }

    /* ---------- HLS 装载（含反代兜底），由 customType 调用 ---------- */
    var hlsInstance = null;
    function attachHls(art, video, url) {
      var Hls = window.Hls;
      if (!Hls || typeof Hls.isSupported !== 'function' || !Hls.isSupported()) {
        video.src = url;
        return;
      }
      var triedProxy = false;
      function build(src) {
        try { if (hlsInstance) { hlsInstance.destroy(); } } catch (e0) {}
        var _ddCfg = {}; var _ddCL = (typeof ddMakeCleanLoader === 'function') ? ddMakeCleanLoader() : null;
        if (_ddCL) { _ddCfg.pLoader = _ddCL; }
        var hls = new Hls(_ddCfg);
        hlsInstance = hls;
        hls.on(Hls.Events.ERROR, function (e, data) {
          if (!data || !data.fatal) { return; }
          if (data.details === 'manifestLoadError' && !triedProxy) {
            triedProxy = true;
            build('/vproxy.php?u=' + encodeURIComponent(src));
            return;
          }
          if (data.type === Hls.ErrorTypes.MEDIA_ERROR) { hls.recoverMediaError(); return; }
          try { hls.destroy(); } catch (e2) {}
        });
        hls.loadSource(src);
        hls.attachMedia(video);
      }
      build(url);
      art.on('destroy', function () { try { hlsInstance && hlsInstance.destroy(); } catch (e3) {} });
    }

    /* ---------- 弹幕池对接 ---------- */
    var vid = pa.id != null ? pa.id : 0;
    var sid = pa.sid != null ? pa.sid : 0;
    var nid = pa.nid != null ? pa.nid : 0;
    var dmId = String(vid) + '-' + String(sid) + '-' + String(nid);
    var dmEnabled = !!(dmId && dmId !== '0-0-0');

    // 片名（弹幕池按片名搜源站弹幕）来自 pa.vod_data.vod_name
    var vodName = (pa.vod_data && pa.vod_data.vod_name) ? String(pa.vod_data.vod_name) : '';

    // 弹幕速度记忆：用户在弹幕设置里拖动「速度」后写入 localStorage，刷新不再回退到代码默认值
    var dmSpeed = 2;
    try {
      var _ds = parseInt(localStorage.getItem('dd_dm_speed'), 10);
      if (_ds >= 1 && _ds <= 10) { dmSpeed = _ds; }
    } catch (e) {}

function loadDanmaku() {
  /* 2026-11-14 撤掉弹幕池（danmu-api 占 150MiB，命中率有限），只保留本站用户弹幕 */
  return fetch('/danmaku.php?id=' + encodeURIComponent(dmId), { credentials: 'same-origin' })
    .then(function (r) { return r.json(); })
    .then(function (a) {
      if (a && (a.code === 0 || a.code === '0' || Number(a.code) === 0) && a.data && Array.isArray(a.data)) {
        return a.data.map(function (row) {
          return { time: Number(row[0]) || 0, mode: Number(row[1]) || 0, color: intToHex(row[2]), text: String(row[4] || '') };
        });
      }
      return [];
    })
    .catch(function () { return []; });
}

    function postDanmaku(dm, currentTime) {
      try {
        var body = [
          'id=' + encodeURIComponent(dmId),
          'time=' + encodeURIComponent(String(currentTime || 0)),
          'text=' + encodeURIComponent(String(dm.text || '')),
          'type=' + encodeURIComponent(String(Number(dm.mode) || 0)),
          'color=' + encodeURIComponent(String(hexToInt(dm.color || '#FFFFFF'))),
          'author=' + encodeURIComponent('游客')
        ].join('&');
        fetch('/danmaku.php', {
          method: 'POST',
          credentials: 'same-origin',
          headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
          body: body
        });
      } catch (e) {}
    }

    /* ---------- 上一集 / 下一集 ---------- */
    function withPlay(u){ if(!u){ return u; } if(/[?&]dd_play=1/.test(u)){ return u; } return u + (u.indexOf('?')>=0?'&':'?') + 'dd_play=1'; }
    /* next/prev 是「当前线路」的下一集/上一集。同页换源后线路会变，这两个值必须跟着变，
       否则点「下一集」会跳回换源前那条线路（2026-11-11 修复）。 */
    var nextUrl = withPlay(normJump(pa.link_next));
    var prevUrl = withPlay(normJump(pa.link_pre));
    var jumped = false;
    var maskTimer = null;

    /* ---------- 解析源（BB蓝光 等） ---------- */
    var art = null;
    var PARSE_ON = false;
    try { PARSE_ON = (sessionStorage.getItem('dd_parse') === '1'); } catch (eS) {}
    var PARSE_PROXY = '/jqproxy.php?u=';
    var playUrl = pa.url;
    var isParse = false;

    function goTo(u, tip) {
      if (!u || jumped || window.__ddLite) { return; }
      jumped = true;
      try { if (art && art.notice) { art.notice.show = (tip || '加载中') + '…'; } } catch (e) {}
      try { if (hlsInstance) { hlsInstance.destroy(); } } catch (e0) {}
      setTimeout(function () { window.location.href = u; }, 80);
    }

    /* 播放结束 -> 倒计时自动连播遮罩 */
    function showNextMask() {
      if (!nextUrl || jumped || window.__ddLite) { return; }
      if (box.querySelector('.dd-nextmask')) { return; }
      var m = document.createElement('div');
      m.className = 'dd-nextmask';
      m.innerHTML =
        '<div class="dd-nextbox">' +
        '<div class="dd-nextti">本集已播完</div>' +
        '<div class="dd-nextct"><b class="dd-nextsec">5</b> 秒后自动播放下一集</div>' +
        '<div class="dd-nextbtns">' +
        '<button type="button" class="dd-nbtn dd-nbtn-main" data-a="now">立即播放下一集</button>' +
        '<button type="button" class="dd-nbtn" data-a="replay">重新播放本集</button>' +
        '<button type="button" class="dd-nbtn" data-a="stay">留在本页</button>' +
        '</div></div>';
      box.appendChild(m);

      var sec = 5;
      var elSec = m.querySelector('.dd-nextsec');
      function stopTick() {
        if (maskTimer) { clearInterval(maskTimer); maskTimer = null; }
      }
      maskTimer = setInterval(function () {
        sec -= 1;
        if (elSec) { elSec.textContent = String(sec); }
        if (sec <= 0) { stopTick(); goTo(nextUrl, '下一集'); }
      }, 1000);

      m.addEventListener('click', function (ev) {
        var b = (ev.target && ev.target.closest) ? ev.target.closest('[data-a]') : null;
        if (!b) { return; }
        ev.stopPropagation();
        stopTick();
        var a = b.getAttribute('data-a');
        if (a === 'now') { goTo(nextUrl, '下一集'); }
        else if (a === 'replay') {
          try { m.remove(); } catch (e1) {}
          try { art.currentTime = 0; art.play(); } catch (e2) {}
        } else {
          try { m.remove(); } catch (e3) {}
        }
      });
    }

    var plugins = [];
    if (dmEnabled && typeof artplayerPluginDanmuku === 'function') {
      var lastDmSend = 0;
      var DM_COOLDOWN = 3000;
      plugins.push(artplayerPluginDanmuku({
        danmuku: loadDanmaku,
        speed: dmSpeed,
        margin: [10, '25%'],
        opacity: 1,
        color: '#FFFFFF',
        mode: 0,
        fontSize: 22,
        syncPlayback: true,
        antiOverlap: true,
        useWorker: false,
        emitter: true,
        beforeEmit: function (dm) {
          var now = Date.now();
          if (now - lastDmSend < DM_COOLDOWN) {
            try { if (art && art.notice && art.notice.show) { art.notice.show('弹幕发送过快，请 ' + ((DM_COOLDOWN - (now - lastDmSend)) / 1000).toFixed(1) + 's 后再试'); } } catch (e) {}
            return false;
          }
          lastDmSend = now;
          postDanmaku(dm, art ? art.currentTime : 0);
          return true;
        }
      }));
    }

    /* ---------- ArtPlayer 构造（多多同款） ---------- */
    var options = {
      container: box,
      url: playUrl,
      type: isM3u8 ? 'm3u8' : 'mp4',
      customType: {
        m3u8: function (video, url, artInstance) { attachHls(artInstance, video, url); }
      },
      autoplay: true,
      muted: false,
      volume: 0.7,
      theme: '#eab308',
      setting: true,
      playbackRate: true,
      aspectRatio: true,
      flip: true,
      pip: true,
      fullscreen: true,
      fullscreenWeb: true,
      screenshot: false,
      hotkey: true,
      lock: false,
      miniProgressBar: false,
      moreVideoAttr: { playsInline: true, 'webkit-playsinline': true, preload: 'metadata' }
    };
    if (plugins.length) { options.plugins = plugins; }

    function startPlayer() {
      options.url = playUrl;
      options.type = (/\.m3u8(\?|$)/i.test(playUrl) || /^\/stream\.php/i.test(playUrl)) ? 'm3u8' : 'mp4';
      try {
        art = new Artplayer(options);
        // 弹幕设置（速度/字号/透明度）改动后持久化，刷新不再回退
        try {
          art.on('artplayerPluginDanmuku:config', function (opt) {
            try { if (opt && opt.speed) { localStorage.setItem('dd_dm_speed', String(opt.speed)); } } catch (e) {}
          });
        } catch (eCfg) {}
      } catch (e) {
        if (window.console && console.error) { console.error('dd-artplayer init error', e); }
        console.error('dd:' + VER + ':arterr');
        return;
      }
    window.__ddp = art;

    /* 方案 B：同页无刷换源接口（2026-11-06 注入） */
    window.__ddSwitchTo = function (url, isM3u8, isParse) {
      return new Promise(function (resolve, reject) {
        if (!window.__ddp || !window.__ddp.switch) { reject('no-player'); return; }
        function doSwitch(u) {
          try {
            if (typeof hlsInstance !== 'undefined' && hlsInstance) { try { hlsInstance.destroy(); } catch (e) {} }
            window.__ddp.switch(u, isM3u8 ? 'm3u8' : 'mp4');
            resolve(u);
          } catch (e) { reject(e); }
        }
        if (isParse) {
          fetch('/xnuw.php?url=' + encodeURIComponent(url))
            .then(function (r) { return r.json(); })
            .then(function (d) {
              if (d && Number(d.code) === 200 && d.url) { doSwitch(d.url); }
              else { reject('parse-fail'); }
            }).catch(reject);
        } else { doSwitch(url); }
      });
    };

    window.__ddnext = { next: nextUrl, prev: prevUrl, ver: VER };
    window.__ddparse = pa.__jsonParsed
      ? { on: true, url: playUrl, api: 'backend', mode: 'json', play: playUrl }
      : { on: isParse, url: playUrl, api: PARSE_ON };

    /* ---------- 上一集 / 下一集 控制条按钮（支持换源后动态增删） ---------- */
    function addNavControl(name, idx, tip, attr, svg) {
      try {
        if (art.controls && art.controls[name]) { return; }
        art.controls.add({
          name: name,
          position: 'right',
          index: idx,
          tooltip: tip,
          html: '<div class="dd-ctl dd-ctl-' + attr + '" data-' + attr + '="1" role="button" aria-label="' + tip + '" tabindex="0">' + svg + '</div>'
        });
      } catch (eAdd) {}
    }
    function removeNavControl(name) {
      try {
        if (art.controls && art.controls[name] && art.controls.remove) { art.controls.remove(name); }
      } catch (eRm) {}
    }
    /* 换源后由 play.html 调用：按新线路重算上一集/下一集，并同步按钮的有无 */
    window.__ddSetNav = function (next, prev) {
      try {
        nextUrl = withPlay(normJump(next || ''));
        prevUrl = withPlay(normJump(prev || ''));
        window.__ddnext = { next: nextUrl, prev: prevUrl, ver: VER };
        if (prevUrl) { addNavControl('dd-prev', 10, '上一集', 'dd-prev', SVG_PREV); }
        else { removeNavControl('dd-prev'); }
        if (nextUrl) { addNavControl('dd-next', 11, '下一集', 'dd-next', SVG_NEXT); }
        else { removeNavControl('dd-next'); }
        bindNextControls();
      } catch (eSet) {}
    };

    /* 注册「上一集 / 下一集」控制条按钮 */
    if (prevUrl) { addNavControl('dd-prev', 10, '上一集', 'dd-prev', SVG_PREV); }
    if (nextUrl) { addNavControl('dd-next', 11, '下一集', 'dd-next', SVG_NEXT); }

    /* 绑定点击 + 调整按钮位置（置于全屏按钮之前） */
    function bindNextControls() {
      try {
        var p = box.querySelector('[data-dd-prev]');
        var n = box.querySelector('[data-dd-next]');
        if (p && !p.getAttribute('data-dd-bound')) {
          p.setAttribute('data-dd-bound', '1');
          p.addEventListener('click', function (ev) { ev.stopPropagation(); goTo(prevUrl, '上一集'); });
        }
        if (n && !n.getAttribute('data-dd-bound')) {
          n.setAttribute('data-dd-bound', '1');
          n.addEventListener('click', function (ev) { ev.stopPropagation(); goTo(nextUrl, '下一集'); });
        }
        var full = box.querySelector('.art-control-fullscreen') ||
                   box.querySelector('[class*="art-control-fullscreen"]');
        var host = full && full.parentElement;
        if (host) {
          var pw = p ? p.parentElement : null;
          var nw = n ? n.parentElement : null;
          if (pw && pw.parentElement === host) { host.insertBefore(pw, full); }
          if (nw && nw.parentElement === host) { host.insertBefore(nw, full); }
        }
      } catch (e5) {}
    }
    art.on('ready', bindNextControls);
    setTimeout(bindNextControls, 0);
    setTimeout(bindNextControls, 300);

    /* 播放结束 -> 下一集连播（nextUrl 可能因换源而变化，事件要始终注册） */
    art.on('ended', function () { if (nextUrl) { showNextMask(); } });
    art.on('video:ended', function () { if (nextUrl) { showNextMask(); } });

    } /* end startPlayer */

    /* 解析源：先经 jqproxy 解析真实地址，再启动播放器 */
    if (PARSE_ON && pa.url) {
      fetch(PARSE_PROXY + encodeURIComponent(pa.url), { credentials: 'same-origin' })
        .then(function (r) { return r.json(); })
        .then(function (j) {
          var u = (j && typeof j === 'object') ? (j.url || (j.data && j.data.url) || '') : '';
          if (u && /^https?:\/\//i.test(u)) { playUrl = u; isParse = true; }
          startPlayer();
        })
        .catch(function () { startPlayer(); });
    } else {
      startPlayer();
    }
  }

  /* ---------- 换集 / 换源：不整页跳转，局部重播当前播放器 ---------- */
  window.__ddReplay = function (pa) {
    try {
      if (window.__ddp && typeof window.__ddp.destroy === 'function') {
        try { window.__ddp.destroy(); } catch (e) {}
      }
    } catch (e) {}
    var box = document.getElementById('dd-dplayer');
    if (box) { try { box.innerHTML = ''; } catch (e) {} }
    window.player_aaaa = pa || null;
    if (/[?&]dd_play=1/.test(location.search)) { boot(); }
    else if (window.console) { console.log('dd:' + VER + ':replay-skip-no-dd_play'); }
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', boot);
  } else {
    boot();
  }
})();
