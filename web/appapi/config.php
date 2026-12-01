<?php
// appapi 配置
return array(
    'db' => array(
        'host'    => (getenv('DB_HOST') ?: 'db'),
        'port'    => (getenv('DB_PORT') ?: '3306'),
        'name'    => (getenv('DB_NAME') ?: 'maccms'),
        'user'    => (getenv('DB_USER') ?: 'maccms'),
        'pass'    => (getenv('DB_PASSWORD') ?: ''),
        'charset' => 'utf8mb4',
    ),

    // 线路白名单来源：站点自己的 vodplayer.php（后台改线路后此处自动跟随，无需改代码）
    'vodplayer_file' => dirname(__DIR__) . '/application/extra/vodplayer.php',

    // 缓存目录（需 666）
    'cache_dir' => __DIR__ . '/cache',

    'cache_ttl' => array(
        'config'  => 600,
        'players' => 600,
        'home'    => 300,
        'list'    => 600,
        'detail'  => 1800,
        'rank'    => 900,
    ),

    // 线路优先级（数字越小越靠前）
    // 原则：ps=0 免费直连优先（不烧 xnuw 额度），同档再按覆盖率
    // 实测覆盖率 dytt 82.7% / bfzy 37.8% / xigua 37.8% / 360 26.6%
    // 线路展示顺序：自营资源【高清无广】→ 暴风资源 → 西瓜资源 → 电影天堂 → 360资源
    'line_order' => array(
        'bfzym3u8'  => 10,
        'xiguam3u8' => 20,
        'dyttm3u8'  => 30,
        '360zy'     => 40,
    ),

    // 2026-11-21：暴风资源/西瓜资源改回 ps=0 直连，移除解析覆盖；仅 tw 保留 xnuw。
    'line_parse' => array(
    ),

    // 站点基础信息
    'site_name' => '看了么',
    'site_url'  => getenv('DD_SITE_URL') ?: 'http://localhost:8080',
    'logo'      => '/static/images/logo.png',

    // 首页区块（2.0.9）：全部改成「热搜榜」结构，按频道整理
    // rank = 榜单频道（all/tv/movie/variety/anime），排序 = 夸克词表命中优先 + 站内热度
    'home_blocks' => array(
        array('key' => 'top',    'title' => '热门推荐',   'rank' => 'all',     'type_id' => 0,  'limit' => 10),
        // 2.1.34：按用户要求撤掉 2.1.33 新增的「最近更新」区块，首页回到纯「夸克热搜」口径
        // array('key' => 'newest', 'title' => '最近更新', 'rank' => '', 'type_id' => 0, 'limit' => 12),
        array('key' => 'tv_hot', 'title' => '电视剧热搜', 'rank' => 'tv',      'type_id' => 21, 'limit' => 6),
        array('key' => 'mv_hot', 'title' => '电影热搜',   'rank' => 'movie',   'type_id' => 20, 'limit' => 6),
        array('key' => 'va_hot', 'title' => '综艺热搜',   'rank' => 'variety', 'type_id' => 22, 'limit' => 6),
        array('key' => 'an_hot', 'title' => '动漫热搜',   'rank' => 'anime',   'type_id' => 23, 'limit' => 6),
    ),

    // 榜单频道 -> mac_type 一级类目
    'rank_cats' => array(
        'tv'      => 21,
        'movie'   => 20,
        'variety' => 22,
        'anime'   => 23,
    ),

    // 「夸克热搜」词表（片名对齐用；命中的片优先排到榜单前面）
    // 维护方式：改这里 → 清 appapi 缓存（key 前缀 home_/rank_）即可生效
    'quark_hot' => array(
        'tv'      => array('尚公主', '八仙！', '伟大的长征', '兰香如故', '玫瑰战争', '斗罗大陆Ⅱ绝世唐门'),
        'movie'   => array('走马上任', '铁证', '空枪', '谷雨', '美人余', '醉梦'),
        'variety' => array('现在就出发 第4季', '奔跑吧', '现在就出发'),
        'anime'   => array('斗破苍穹年番', '仙逆', '完美世界', '斗罗大陆', '斗破苍穹剧场版 双帝之战'),
    ),

    // 海报走本站代理缓存（2.0.9）：第三方图床跨域且慢，代理后同源 + 本地磁盘缓存 30 天
    'img_proxy' => array(
        'enable' => true,
        'path'   => '/img.php',
        'hosts'  => array('bfvp26.com', 'xiguazyimg.com', 'imgzy360.com', 'dytt-tupian.com',
                          'zimgs.cn', 'doubanio.com', 'gtimg.com', 'bqrdm.com', 'mtyy.org'),
    ),

    // 分类入口 —— 与参照 App「首页/连续剧/电影/动漫/综艺」一致，剧集在电影前
    'home_cats' => array(
        array('type_id' => 21, 'name' => '剧集'),
        array('type_id' => 20, 'name' => '电影'),
        array('type_id' => 23, 'name' => '动漫'),
        array('type_id' => 22, 'name' => '综艺'),
    ),

    // 腾讯视频首页焦点图（2026-11-07 从 v.qq.com SSR focusList 抓取，1800x750，已下载到 /static/slide/）
    // pic 为站点内相对路径；wd 用于在本站检索同名影片（点击轮播时跳转）
    'slide_banners' => array(
        array('pic' => '/static/slide/dd_01.jpg', 'name' => '斗罗大陆Ⅱ绝世唐门', 'wd' => '斗罗大陆Ⅱ绝世唐门'),
        array('pic' => '/static/slide/dd_02.jpg', 'name' => '现在就出发 第4季',   'wd' => '现在就出发'),
        array('pic' => '/static/slide/dd_03.jpg', 'name' => '走马上任',           'wd' => '走马上任'),
        array('pic' => '/static/slide/dd_04.jpg', 'name' => '遮天',               'wd' => '遮天'),
        array('pic' => '/static/slide/dd_05.jpg', 'name' => '尚公主',             'wd' => '尚公主'),
        array('pic' => '/static/slide/dd_06.jpg', 'name' => '仙逆',               'wd' => '仙逆'),
        array('pic' => '/static/slide/dd_07.jpg', 'name' => '八仙！',             'wd' => '八仙'),
        array('pic' => '/static/slide/dd_08.jpg', 'name' => '玫瑰战争[普通话版]', 'wd' => '玫瑰战争'),
        array('pic' => '/static/slide/dd_09.jpg', 'name' => '大王饶命 第3季',     'wd' => '大王饶命'),
        array('pic' => '/static/slide/dd_10.jpg', 'name' => '奇迹少女第六季',     'wd' => '奇迹少女'),
        array('pic' => '/static/slide/dd_11.jpg', 'name' => '伟大的长征',         'wd' => '伟大的长征'),
        array('pic' => '/static/slide/dd_12.jpg', 'name' => '美人余',             'wd' => '美人余'),
        array('pic' => '/static/slide/dd_13.jpg', 'name' => '兰香如故',           'wd' => '兰香如故'),
        array('pic' => '/static/slide/dd_14.jpg', 'name' => '醉梦',               'wd' => '醉梦'),
        array('pic' => '/static/slide/dd_15.jpg', 'name' => '斗破苍穹年番',       'wd' => '斗破苍穹年番'),
    ),

    // 腾讯视频热门搜索词（2026-11-07 实测 getSearchHotListHttp TOP20，静态固化）
    'hot_words' => array(
        '走马上任', '现在就出发 第4季', '八仙！', '尚公主', '铁证',
        '空枪', '兰香如故', '玫瑰战争', '伟大的长征', '斗破苍穹年番',
        '斗罗大陆Ⅱ绝世唐门', '斗破苍穹剧场版 双帝之战', '仙逆', '完美世界', '现在就出发',
        '嫁金枝', '谷雨', '奔跑吧', '斗罗大陆', '美人余',
    ),

    // 首页高清海报白名单（由 _build_hd.py 离线探测生成；不在白名单内的影片不出现在首页）
    'hd' => array(
        'file'  => __DIR__ . '/data/hd.json',
        'min_w' => 300,
        'min_h' => 420,
    ),

    // 评论（对齐 CMS application/extra/maccms.php 的 comment 配置）
    'comment' => array(
        'timespan'  => 3,
        'max_chars' => 200,
        'page_size' => 20,
    ),
);
