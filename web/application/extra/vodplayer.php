<?php
return array (
  'dplayer' => 
  array (
    'status' => '0',
    'from' => 'dplayer',
    'show' => 'DPlayer-H5播放器',
    'des' => 'dplayer.js.org',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '908',
    'tip' => '无需安装任何插件',
    'id' => 'dplayer',
  ),
  'videojs' => 
  array (
    'status' => '0',
    'from' => 'videojs',
    'show' => 'videojs-H5播放器',
    'des' => 'videojs.com',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '907',
    'tip' => '无需安装任何插件',
    'id' => 'videojs',
  ),
  'iva' => 
  array (
    'status' => '0',
    'from' => 'iva',
    'show' => 'iva-H5播放器',
    'des' => 'videojj.com',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '906',
    'tip' => '无需安装任何插件',
    'id' => 'iva',
  ),
  'iframe' => 
  array (
    'status' => '0',
    'from' => 'iframe',
    'show' => 'iframe外链数据',
    'des' => 'iframe外链数据',
    'ps' => '0',
    'parse' => '',
    'sort' => '905',
    'tip' => '无需安装任何插件',
    'id' => 'iframe',
  ),
  'link' => 
  array (
    'status' => '0',
    'sort' => '904',
    'from' => 'link',
    'show' => '外链数据',
    'des' => '外部网站播放链接',
    'ps' => '0',
    'parse' => '',
    'tip' => '无需安装任何插件',
    'id' => 'link',
  ),
  'swf' => 
  array (
    'status' => '0',
    'sort' => '903',
    'from' => 'swf',
    'show' => 'Flash文件',
    'des' => 'swf',
    'parse' => '',
    'ps' => '0',
    'tip' => '无需安装任何插件',
    'id' => 'swf',
  ),
  'flv' => 
  array (
    'status' => '0',
    'from' => 'flv',
    'show' => 'Flv文件',
    'des' => 'flv',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '902',
    'tip' => '无需安装任何插件',
    'id' => 'flv',
  ),
  'xigua' => 
  array (
    'status' => '0',
    'from' => 'xigua',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '807',
    'show' => '西瓜',
    'des' => '',
    'tip' => '',
    'content_lang' => 
    array (
    ),
  ),
  'bfzym3u8' => 
  array (
    'status' => '1',
    'from' => 'bfzym3u8',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '803',
    'show' => '暴风资源',
    'des' => '暴风 m3u8 直链',
    'tip' => '无需安装任何插件',
    'id' => 'bfzym3u8',
    'content_lang' => 
    array (
    ),
  ),
  'xiguam3u8' => 
  array (
    'status' => '1',
    'from' => 'xiguam3u8',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '802',
    'show' => '西瓜资源',
    'des' => '西瓜 m3u8 直链',
    'tip' => '无需安装任何插件',
    'id' => 'xiguam3u8',
    'content_lang' => 
    array (
    ),
  ),
  '360zy' => 
  array (
    'status' => '1',
    'from' => '360zy',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '801',
    'show' => '360资源',
    'des' => '360资源站',
    'tip' => '无需安装任何插件',
    'id' => '360zy',
    'content_lang' => 
    array (
    ),
  ),
  'hnyun' => 
  array (
    'status' => '0',
    'from' => 'hnyun',
    'show' => 'hnyun播放器',
    'des' => '自动添加',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '799',
    'tip' => '自动配置',
    'id' => 'hnyun',
  ),
  'dyttm3u8' => 
  array (
    'status' => '1',
    'from' => 'dyttm3u8',
    'target' => '_self',
    'ps' => '0',
    'parse' => '',
    'sort' => '797',
    'show' => '电影天堂',
    'des' => 'dytt m3u8 直链',
    'tip' => '无需安装任何插件',
    'id' => 'dyttm3u8',
    'content_lang' => 
    array (
    ),
  ),
  /* ---- 天微自营线路（2026-11-13）----
     采集侧 vod_play_from 统一写 'tw'；解析层 xnuw.php 按官方页域名自动分流：
       腾讯 v.qq.com  -> xnuw（H.264 1080P，PC 浏览器可播）
       其他平台        -> wuleiyun（4K/HEVC）
     sort 810 = 全站最高，播放页默认线路就是这条。 */
  'tw' => 
  array (
    'status' => '1',
    'from' => 'tw',
    'target' => '_self',
    'ps' => '1',
    'parse' => '/xnuw.php?url=',
    'sort' => '810',
    'show' => '自营线路',
    'des' => '官方页·自动解析',
    'tip' => '',
    'id' => 'tw',
    'content_lang' => 
    array (
    ),
  ),
);
