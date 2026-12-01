/* duoduo 模板交互：搜索下拉(历史+热门) */
$(function(){
  var $wrap = $('.dd-searchwrap'), $inp = $('#dd-wd');
  if(!$wrap.length){ return; }

  function getHist(){
    try{
      var a = JSON.parse(localStorage.getItem('dd_hist') || '[]');
      return (a instanceof Array) ? a : [];
    }catch(e){ return []; }
  }
  function esc(s){ return String(s == null ? '' : s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
  function renderHist(){
    var h = getHist(), s = '';
    if(!h.length){ $('.dd-sp-hist').hide(); return; }
    $('.dd-sp-hist').show();
    for(var i=0;i<h.length;i++){
      s += '<a class="dd-sp-tag" data-wd="' + esc(h[i]) + '">' + esc(h[i]) + '<i data-i="' + i + '">×</i></a>';
    }
    $('.dd-sp-tags').html(s);
  }

  $inp.on('focus click', function(e){
    if(e && e.stopPropagation){ e.stopPropagation(); }
    $wrap.addClass('open');
    if($.trim($inp.val())){ doSuggest(); } else { renderHist(); }
  });

  $(document).on('click', function(e){
    if($(e.target).closest('.dd-searchwrap').length === 0){
      $wrap.removeClass('open');
    }
  });

  $(document).on('click', '.dd-sp-tag i', function(e){
    e.stopPropagation();
    var i = parseInt($(this).attr('data-i'), 10), h = getHist();
    h.splice(i, 1);
    localStorage.setItem('dd_hist', JSON.stringify(h));
    renderHist();
  });

  /* 点击历史标签 → 填入搜索词并搜索 */
  $(document).on('click', '.dd-sp-tag', function(e){
    if($(e.target).is('i')){ return; }
    var wd = $(this).attr('data-wd') || '';
    if(!wd){ return; }
    $inp.val(wd);
    $wrap.removeClass('open');
    $inp.closest('form').trigger('submit');
  });

  $('.dd-sp-clear').on('click', function(e){
    e.stopPropagation();
    localStorage.removeItem('dd_hist');
    renderHist();
  });

  $inp.closest('form').on('submit', function(){
    var v = $.trim($inp.val());
    if(v){
      var h = getHist().filter(function(x){ return x !== v; });
      h.unshift(v);
      h = h.slice(0, 8);
      localStorage.setItem('dd_hist', JSON.stringify(h));
    }
  });

  /* ===== 输入联想（图2：片名匹配 + 年·类型·演员 + 类型标签） ===== */
  var $sug = $('.dd-sp-sug');
  if(!$sug.length){ $sug = $('<div class="dd-sp-sug"></div>'); $('.dd-spop').append($sug); }
  var sugT = null, sugSeq = 0;
  var TAGCLS = {'动漫':'t-dm','电影':'t-dy','综艺':'t-zy','剧集':'t-jj'};
  function renderSug(list){
    var s = '';
    if(!list || !list.length){
      s = '<div class="dd-sug-empty">没有找到相关影片</div>';
    }else{
      for(var i=0;i<list.length;i++){
        var it = list[i] || {};
        var tc = TAGCLS[it.tag] || 't-qt';
        s += '<a class="dd-sug" href="' + esc(it.url) + '">'
           +   '<span class="dd-sug-t">'
           +     '<em class="dd-sug-name">' + esc(it.name) + '</em>'
           +     '<span class="dd-sug-meta">' + esc(it.meta) + '</span>'
           +   '</span>'
           +   '<span class="dd-sug-tag ' + tc + '">' + esc(it.tag) + '</span>'
           + '</a>';
      }
    }
    $sug.html(s);
  }
  function doSuggest(){
    var wd = $.trim($inp.val());
    if(!wd){ $wrap.removeClass('sug'); $sug.html(''); return; }
    $wrap.addClass('open').addClass('sug');
    var seq = ++sugSeq;
    // 新输入时终止旧请求，避免并发慢查询堆积（mac_vod 为 MyISAM 表级锁）
    if (window.__sugXHR) { window.__sugXHR.abort(); }
    window.__sugXHR = $.getJSON('/suggest.php', { wd: wd }, function(list){
      if(seq !== sugSeq){ return; }
      renderSug(list);
    }).fail(function(){ if(seq === sugSeq){ renderSug([]); } });
  }
  $inp.on('input', function(){ if(sugT){ clearTimeout(sugT); } sugT = setTimeout(doSuggest, 260); });
});

/* ===== 观看记录面板（本地历史，对齐多多） ===== */
$(function(){
  var $btn = $('#dd-his-btn'), $panel = $('#dd-hispanel');
  if(!$btn.length || !$panel.length){ return; }

  function getHist(){
    try{ var a = JSON.parse(localStorage.getItem('dd_play_hist') || '[]'); return (a instanceof Array) ? a : []; }
    catch(e){ return []; }
  }
  function esc(s){
    return String(s == null ? '' : s)
      .replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }
  function render(){
    var h = getHist().slice(0, 8), s = '';
    s += '<div class="dd-hp-head"><svg class="dd-hico" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/></svg>我的观影记录</div>';
    if(h.length){
      s += '<div class="dd-hp-list">';
      for(var i=0;i<h.length;i++){
        var it = h[i] || {};
        var ep = it.ep || '';
        var prog = (it.prog && it.prog>0) ? it.prog : 0;
        var sub = (ep ? ep + ' · ' : '') + (prog>0 ? '观看至 ' + prog + '%' : (it.badge || '未播放'));
        var _t=(it.t&&it.t>0)?Math.floor(it.t):0;
        var _lk=String(it.link||'');
        if(!/[?&]dd_play=1/.test(_lk)){ _lk += (_lk.indexOf('?')>=0?'&':'?')+'dd_play=1'; }
        var _href=esc(_lk)+(_t?((_lk.indexOf('#')>=0?'&':'#')+'ddt='+_t):'');
        s += '<a class="dd-hp-item" href="' + _href + '">'
           +   '<span class="dd-hp-pic" style="background-image:url(' + esc(it.pic) + ')"></span>'
           +   '<span class="dd-hp-main">'
           +     '<em class="dd-hp-name">' + esc(it.name) + '</em>'
           +     '<span class="dd-hp-sub">' + esc(sub) + '</span>'
           +     '<span class="dd-hp-bar"><i style="width:' + prog + '%"></i></span>'
           +   '</span>'
           + '</a>';
      }
      s += '</div>';
      s += '<a href="javascript:;" class="dd-hp-clear">清空</a>';
    }else{
      s += '<div class="dd-hp-empty">暂无观看记录</div>';
    }
    $panel.html(s);
  }

  var hideT = null;
  var canHover = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
  function openPanel(){ if(hideT){ clearTimeout(hideT); hideT=null; } $('.dd-searchwrap').removeClass('open'); render(); $panel.addClass('show'); }
  function closePanel(){ if(hideT){ clearTimeout(hideT); } hideT = setTimeout(function(){ $panel.removeClass('show'); }, 220); }
  function closeNow(){ if(hideT){ clearTimeout(hideT); hideT=null; } $panel.removeClass('show'); }
  function togglePanel(){ if($panel.hasClass('show')){ closeNow(); } else { openPanel(); } }
  if(canHover){
    $btn.on('mouseenter', openPanel).on('mouseleave', closePanel)
        .on('click', function(e){ e.preventDefault(); e.stopPropagation(); openPanel(); });
    $panel.on('mouseenter', openPanel).on('mouseleave', closePanel);
  }else{
    $btn.on('click', function(e){ e.preventDefault(); e.stopPropagation(); togglePanel(); });
    $panel.on('click', function(e){ e.stopPropagation(); });
    $(document).on('click', function(e){
      if($(e.target).closest('#dd-hispanel, #dd-his-btn').length === 0){ closeNow(); }
    });
  }
  $('#dd-wd').on('focus', function(){ if(hideT){ clearTimeout(hideT); } $panel.removeClass('show'); });

  $(document).on('click', '.dd-hp-clear', function(e){
    e.preventDefault(); e.stopPropagation();
    try{ localStorage.removeItem('dd_play_hist'); }catch(err){}
    render();
  });
});

/* 前台去重：同一网格内同名影片只保留第一个
   注意：只做去重，不再按 6 张裁剪（曾导致排行榜/相关推荐只剩 6 条）；
   分类列表页（.dd-list）由服务端分页渲染，同样保持原样 */
$(function(){
  $(".dd-grid").each(function(){
    if($(this).closest(".dd-list").length){ return; }
    var seen = {}, kept = 0;
    $(this).children(".dd-card").each(function(){
      var t = $.trim($(this).find(".dd-name").text());
      if(!t){ return; }
      if(seen[t]){ $(this).remove(); return; }
      seen[t] = 1; kept++;
    });
  });
});

/* 首页板块：渲染 xds 片单（热门推荐/电影/剧集/动漫/综艺） */
$(function(){
  var box = document.getElementById("dd-xds-sections");
  if(!box){ return; }
  if(box.children.length){ return; } /* 服务端已直出，跳过 AJAX */
  function esc(s){ return String(s==null?"":s).replace(/&/g,"&amp;").replace(/</g,"&lt;").replace(/>/g,"&gt;").replace(/"/g,"&quot;"); }
  var MORE = {"热门推荐":"/index.php/vod/show/order/time.html","电影":"/index.php/vod/show/type/20.html","剧集":"/index.php/vod/show/type/21.html","动漫":"/index.php/vod/show/type/23.html","综艺":"/index.php/vod/show/type/22.html"};
  $.getJSON("/home_xds.php", function(secs){
    var h="";
    for(var title in secs){
      var arr = secs[title]||[]; if(!arr.length){ continue; }
      var more = MORE[title] || "/index.php/vod/show.html";
      h += "<div class=\"dd-sec\"><div class=\"dd-sechead\"><h2><i></i>"+esc(title)+"</h2><a class=\"dd-more\" href=\""+more+"\">更多 ›</a></div><div class=\"dd-grid\">";
      for(var i=0;i<arr.length;i++){ var it=arr[i];
        h += "<a class=\"dd-card\" href=\""+esc(it.url)+"\" title=\""+esc(it.name)+"\"><div class=\"dd-poster\"><img src=\""+esc(it.poster)+"\" alt=\""+esc(it.name)+"\" loading=\"lazy\" />"+(it.remarks?"<div class=\"dd-st\">"+esc(it.remarks)+"</div>":"")+"<div class=\"dd-play\">▶</div></div><div class=\"dd-name\">"+esc(it.name)+"</div></a>";
      }
      h += "</div></div>";
    }
    box.innerHTML = h;
  });
});

/* ===== 播放页"报错"弹窗（页内深色，对齐参考站 2026-11-06） ===== */
$(function(){
  function ddRptOpen(id, name){
    if($('#dd-rpt-mask').length){ return; }
    function esc(s){ return String(s==null?'':s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;'); }
    var srcName = $.trim($('.dd-srcname').first().text()) || '';
    var info = (srcName ? esc(srcName) + ' - ' : '') + '《' + esc(name) + '》'
             + '<br><span class="dd-rpt-mv-url">' + esc(location.href) + '</span>';
    var html =
      '<div id="dd-rpt-mask" class="dd-rpt-mask">'
      + '<div class="dd-rpt-box">'
      +   '<div class="dd-rpt-head"><span>我要报错</span><a class="dd-rpt-x" href="javascript:;">×</a></div>'
      +   '<div class="dd-rpt-body">'
      +     '<div class="dd-rpt-mv"><div class="dd-rpt-mv-l">报错影片</div><div class="dd-rpt-mv-v">' + info + '</div></div>'
      +     '<div class="dd-rpt-type-l">请选择遇到的问题类型:</div>'
      +     '<div class="dd-rpt-types">'
      +       '<label class="dd-rpt-type"><input type="radio" name="dd_rpt_type" value="播放卡顿" checked><span>播放卡顿</span></label>'
      +       '<label class="dd-rpt-type"><input type="radio" name="dd_rpt_type" value="加载不出视频"><span>加载不出视频</span></label>'
      +       '<label class="dd-rpt-type"><input type="radio" name="dd_rpt_type" value="其他"><span>其他</span></label>'
      +     '</div>'
      +     '<textarea class="dd-rpt-area" name="gbook_content" placeholder="请描述您遇到的其他问题..."></textarea>'
      +     '<div class="dd-rpt-verify">'
      +       '<input type="text" name="verify" class="dd-rpt-vin" placeholder="验证码" maxlength="4" autocomplete="off">'
      +       '<img class="mac_verify_img" src="/index.php/verify/index.html" title="看不清？点击换一张" alt="验证码">'
      +     '</div>'
      +     '<div class="dd-rpt-msg"></div>'
      +     '<button type="button" class="dd-rpt-sub">确认无误，提交</button>'
      +   '</div>'
      + '</div></div>';
    $('body').append(html);
    var $m = $('#dd-rpt-mask');
    function close(){ $m.remove(); }
    $m.on('click','.dd-rpt-x', close);
    $m.on('click', function(e){ if(e.target === $m[0]) close(); });
    $m.on('click','.mac_verify_img', function(){ this.src='/index.php/verify/index.html?'+Date.now(); });
    $m.on('click','.dd-rpt-sub', function(){
      var $btn = $(this);
      var type = $m.find('input[name=dd_rpt_type]:checked').val();
      var desc = $.trim($m.find('.dd-rpt-area').val());
      var verify = $.trim($m.find('[name=verify]').val());
      var $msg = $m.find('.dd-rpt-msg');
      if(!verify){ $msg.text('请输入验证码').addClass('err'); return; }
      $msg.removeClass('err').text('');
      $btn.prop('disabled',true).text('提交中...');
      var content = '【'+type+'】'+(desc||'(用户未补充描述)');
      var api = (window.maccms && maccms.path ? maccms.path : '') + '/index.php/gbook/saveData';
      $.ajax({
        type:'post', url: api, dataType:'json',
        data: { gbook_content: content, verify: verify },
        success:function($r){
          if($r && $r.code==1){
            $m.remove();
            var tip = $('<div class="dd-rpt-toast">'+ ($r.msg||'提交成功，感谢反馈') +'</div>');
            $('body').append(tip);
            setTimeout(function(){ tip.fadeOut(300,function(){ tip.remove(); }); }, 1600);
          } else {
            $btn.prop('disabled',false).text('确认无误，提交');
            $msg.text(($r&&$r.msg)||'提交失败').addClass('err');
            $m.find('.mac_verify_img').attr('src','/index.php/verify/index.html?'+Date.now());
          }
        },
        error:function(){
          $btn.prop('disabled',false).text('确认无误，提交');
          $msg.text('网络异常，请重试').addClass('err');
        }
      });
    });
  }
  $('.dd-ep-report').on('click', function(e){
    e.preventDefault();
    ddRptOpen($(this).data('id'), $(this).data('name'));
  });
});
