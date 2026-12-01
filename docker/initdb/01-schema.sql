/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dd_app_event` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `ts` int(10) unsigned NOT NULL,
  `eid` varchar(32) NOT NULL,
  `did` varchar(64) NOT NULL DEFAULT '',
  `ver` varchar(32) NOT NULL DEFAULT '',
  `model` varchar(64) NOT NULL DEFAULT '',
  `os` varchar(32) NOT NULL DEFAULT '',
  `ip` varchar(45) NOT NULL DEFAULT '',
  `p` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `idx_ts` (`ts`),
  KEY `idx_eid` (`eid`),
  KEY `idx_did` (`did`)
) ENGINE=InnoDB AUTO_INCREMENT=399 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dd_app_history` (
  `user_id` int(11) NOT NULL,
  `vod_id` int(11) NOT NULL,
  `line_from` varchar(64) NOT NULL DEFAULT '',
  `ep_url` varchar(512) NOT NULL DEFAULT '',
  `ep_n` int(11) NOT NULL DEFAULT 0,
  `point` int(11) NOT NULL DEFAULT 0,
  `duration` int(11) NOT NULL DEFAULT 0,
  `updated_at` bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`,`vod_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_360zy_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='360资源采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_actor` (
  `actor_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type_id` smallint(6) unsigned NOT NULL DEFAULT 0,
  `type_id_1` smallint(6) unsigned NOT NULL DEFAULT 0,
  `actor_name` varchar(255) NOT NULL DEFAULT '',
  `actor_en` varchar(255) NOT NULL DEFAULT '',
  `actor_alias` varchar(255) NOT NULL DEFAULT '',
  `actor_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `actor_lock` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `actor_letter` char(1) NOT NULL DEFAULT '',
  `actor_sex` char(1) NOT NULL DEFAULT '',
  `actor_color` varchar(6) NOT NULL DEFAULT '',
  `actor_pic` varchar(1024) NOT NULL DEFAULT '',
  `actor_blurb` varchar(255) NOT NULL DEFAULT '',
  `actor_remarks` varchar(100) NOT NULL DEFAULT '',
  `actor_area` varchar(20) NOT NULL DEFAULT '',
  `actor_height` varchar(10) NOT NULL DEFAULT '',
  `actor_weight` varchar(10) NOT NULL DEFAULT '',
  `actor_birthday` varchar(10) NOT NULL DEFAULT '',
  `actor_birtharea` varchar(20) NOT NULL DEFAULT '',
  `actor_blood` varchar(10) NOT NULL DEFAULT '',
  `actor_starsign` varchar(10) NOT NULL DEFAULT '',
  `actor_school` varchar(20) NOT NULL DEFAULT '',
  `actor_works` varchar(255) NOT NULL DEFAULT '',
  `actor_tag` varchar(255) NOT NULL DEFAULT '',
  `actor_class` varchar(255) NOT NULL DEFAULT '',
  `actor_level` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `actor_time` int(10) unsigned NOT NULL DEFAULT 0,
  `actor_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `actor_time_hits` int(10) unsigned NOT NULL DEFAULT 0,
  `actor_time_make` int(10) unsigned NOT NULL DEFAULT 0,
  `actor_hits` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `actor_hits_day` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `actor_hits_week` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `actor_hits_month` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `actor_score` decimal(3,1) unsigned NOT NULL DEFAULT 0.0,
  `actor_score_all` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `actor_score_num` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `actor_up` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `actor_down` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `actor_tpl` varchar(30) NOT NULL DEFAULT '',
  `actor_jumpurl` varchar(150) NOT NULL DEFAULT '',
  `actor_content` text NOT NULL,
  PRIMARY KEY (`actor_id`),
  KEY `type_id` (`type_id`) USING BTREE,
  KEY `type_id_1` (`type_id_1`) USING BTREE,
  KEY `actor_name` (`actor_name`) USING BTREE,
  KEY `actor_en` (`actor_en`) USING BTREE,
  KEY `actor_letter` (`actor_letter`) USING BTREE,
  KEY `actor_level` (`actor_level`) USING BTREE,
  KEY `actor_time` (`actor_time`) USING BTREE,
  KEY `actor_time_add` (`actor_time_add`) USING BTREE,
  KEY `actor_sex` (`actor_sex`),
  KEY `actor_area` (`actor_area`),
  KEY `actor_up` (`actor_up`),
  KEY `actor_down` (`actor_down`),
  KEY `actor_tag` (`actor_tag`),
  KEY `actor_class` (`actor_class`),
  KEY `actor_score` (`actor_score`),
  KEY `actor_score_all` (`actor_score_all`),
  KEY `actor_score_num` (`actor_score_num`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_admin` (
  `admin_id` smallint(6) unsigned NOT NULL AUTO_INCREMENT,
  `admin_name` varchar(30) NOT NULL DEFAULT '',
  `admin_pwd` varchar(255) NOT NULL DEFAULT '',
  `admin_random` char(32) NOT NULL DEFAULT '',
  `admin_status` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `admin_auth` text NOT NULL,
  `admin_login_time` int(10) unsigned NOT NULL DEFAULT 0,
  `admin_login_ip` int(10) unsigned NOT NULL DEFAULT 0,
  `admin_login_num` int(10) unsigned NOT NULL DEFAULT 0,
  `admin_last_login_time` int(10) unsigned NOT NULL DEFAULT 0,
  `admin_last_login_ip` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`admin_id`),
  KEY `admin_name` (`admin_name`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_admin_audit_log` (
  `audit_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` int(10) unsigned NOT NULL DEFAULT 0,
  `admin_name` varchar(60) NOT NULL DEFAULT '',
  `audit_time` int(10) unsigned NOT NULL DEFAULT 0,
  `audit_ip` varchar(45) NOT NULL DEFAULT '',
  `audit_method` varchar(10) NOT NULL DEFAULT '',
  `audit_route` varchar(128) NOT NULL DEFAULT '',
  `audit_uri` varchar(2048) NOT NULL DEFAULT '',
  `audit_http_code` smallint(5) unsigned NOT NULL DEFAULT 0,
  `audit_payload` mediumtext DEFAULT NULL,
  PRIMARY KEY (`audit_id`),
  KEY `idx_admin_time` (`admin_id`,`audit_time`),
  KEY `idx_time` (`audit_time`),
  KEY `idx_route` (`audit_route`(64))
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_analytics_content_day` (
  `stat_date` date NOT NULL,
  `mid` tinyint(3) unsigned NOT NULL COMMENT '1视频2文章8漫画',
  `content_id` int(10) unsigned NOT NULL,
  `type_id` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '分类，冗余便于按类分析',
  `view_pv` bigint(20) unsigned NOT NULL DEFAULT 0,
  `view_uv` bigint(20) unsigned NOT NULL DEFAULT 0,
  `play_or_read_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '播放/阅读次数（按业务定义）',
  `avg_stay_ms` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '平均停留',
  `bounce_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '仅访问该内容即离开的会话数（任务算）',
  `collect_add` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '收藏新增',
  `want_add` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '想看新增',
  `order_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '关联订单数（付费转化）',
  `order_amount` decimal(14,2) unsigned NOT NULL DEFAULT 0.00,
  `updated_at` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`stat_date`,`mid`,`content_id`),
  KEY `idx_date_type` (`stat_date`,`type_id`),
  KEY `idx_hot` (`stat_date`,`view_pv`),
  KEY `idx_mid_content_date` (`mid`,`content_id`,`stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='运营统计-内容按日效果';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_analytics_day_dim` (
  `analytics_day_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stat_date` date NOT NULL,
  `dim_type` varchar(32) NOT NULL COMMENT '维度类型',
  `dim_key` varchar(128) NOT NULL COMMENT '维度取值',
  `pv` bigint(20) unsigned NOT NULL DEFAULT 0,
  `uv` bigint(20) unsigned NOT NULL DEFAULT 0,
  `session_cnt` int(10) unsigned NOT NULL DEFAULT 0,
  `new_reg` int(10) unsigned NOT NULL DEFAULT 0,
  `dau` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '该切片下日活（定义与任务一致即可）',
  `order_paid_cnt` int(10) unsigned NOT NULL DEFAULT 0,
  `order_paid_amount` decimal(14,2) unsigned NOT NULL DEFAULT 0.00,
  `ad_click` bigint(20) unsigned NOT NULL DEFAULT 0,
  `updated_at` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`analytics_day_id`),
  UNIQUE KEY `uk_date_dim` (`stat_date`,`dim_type`,`dim_key`),
  KEY `idx_dim_type_date` (`dim_type`,`stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='运营统计-按日多维切片';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_analytics_day_overview` (
  `stat_date` date NOT NULL COMMENT '统计日（站点时区日历日）',
  `pv` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '页面浏览量',
  `uv` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '独立访客（按 visitor_id/cookie 去重，由任务写入）',
  `session_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '会话数',
  `new_reg` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '新注册用户数',
  `user_login_dau` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '登录日活（当日有登录行为的用户数）',
  `user_active_mau` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '月活（自然月内去重活跃，可月末回填或滚动窗口）',
  `order_paid_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '已支付订单笔数',
  `order_paid_amount` decimal(14,2) unsigned NOT NULL DEFAULT 0.00 COMMENT '已支付订单金额',
  `recharge_amount` decimal(14,2) unsigned NOT NULL DEFAULT 0.00 COMMENT '充值类金额（可与订单拆分或等于 order 中充值类型汇总）',
  `ad_impression` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '广告曝光',
  `ad_click` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '广告点击',
  `avg_session_duration_sec` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '平均会话时长（秒）',
  `bounce_rate` decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '跳出率 0-100（单页会话/总会话）',
  `retention_d1` decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '次日留存率 0-100（按 cohort 任务写入）',
  `retention_d7` decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '7日留存率',
  `retention_d30` decimal(6,2) NOT NULL DEFAULT 0.00 COMMENT '30日留存率',
  `pv_web` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Web 端 PV',
  `pv_h5` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'H5 端 PV',
  `pv_android` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'Android PV',
  `pv_ios` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT 'iOS PV',
  `pv_other` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '未知/其它端 PV',
  `updated_at` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本条汇总更新时间 UNIX',
  PRIMARY KEY (`stat_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='运营统计-全站按日汇总';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_analytics_event` (
  `analytics_event_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_code` varchar(48) NOT NULL COMMENT '事件编码 ad_click / pay_intent / ...',
  `session_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `visitor_id` varchar(64) NOT NULL DEFAULT '',
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `device_type` varchar(16) NOT NULL DEFAULT '',
  `region_code` varchar(16) NOT NULL DEFAULT '',
  `mid` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `rid` int(10) unsigned NOT NULL DEFAULT 0,
  `props` varchar(2048) NOT NULL DEFAULT '' COMMENT 'JSON 扩展字段,5.7+ 环境可改为 JSON 类型更优',
  `ts` int(10) unsigned NOT NULL DEFAULT 0,
  `stat_date` date NOT NULL,
  PRIMARY KEY (`analytics_event_id`),
  KEY `idx_event_ts` (`event_code`,`ts`),
  KEY `idx_ts` (`ts`),
  KEY `idx_stat_date` (`stat_date`),
  KEY `idx_session_id` (`session_id`),
  KEY `idx_user_ts` (`user_id`,`ts`)
) ENGINE=InnoDB AUTO_INCREMENT=7147 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='运营统计-通用事件';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_analytics_hour_dim` (
  `analytics_hour_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `stat_hour` datetime NOT NULL COMMENT '整点时间，如 2026-04-15 08:00:00',
  `dim_type` varchar(32) NOT NULL DEFAULT 'all' COMMENT '同 day_dim，all 表示全站',
  `dim_key` varchar(128) NOT NULL DEFAULT '',
  `pv` bigint(20) unsigned NOT NULL DEFAULT 0,
  `uv` bigint(20) unsigned NOT NULL DEFAULT 0,
  `session_cnt` int(10) unsigned NOT NULL DEFAULT 0,
  `updated_at` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`analytics_hour_id`),
  UNIQUE KEY `uk_hour_dim` (`stat_hour`,`dim_type`,`dim_key`),
  KEY `idx_hour` (`stat_hour`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='运营统计-按小时多维';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_analytics_pageview` (
  `analytics_pageview_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `session_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `visitor_id` varchar(64) NOT NULL DEFAULT '',
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `path` varchar(512) NOT NULL DEFAULT '' COMMENT '路径或路由',
  `mid` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT '模块 1视频2文章8漫画等，0非内容页',
  `rid` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '内容ID',
  `type_id` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '分类ID，便于关联多维',
  `stay_ms` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '停留毫秒（离开页或心跳上报）',
  `prev_path` varchar(512) NOT NULL DEFAULT '' COMMENT '上一页路径，构路径漏斗',
  `referer_host` varchar(255) NOT NULL DEFAULT '',
  `ts` int(10) unsigned NOT NULL DEFAULT 0,
  `stat_date` date NOT NULL,
  PRIMARY KEY (`analytics_pageview_id`),
  KEY `idx_session_ts` (`session_id`,`ts`),
  KEY `idx_ts` (`ts`),
  KEY `idx_stat_date` (`stat_date`),
  KEY `idx_content` (`mid`,`rid`,`ts`),
  KEY `idx_type_ts` (`type_id`,`ts`)
) ENGINE=InnoDB AUTO_INCREMENT=752593 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='运营统计-页面浏览明细';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_analytics_retention_cohort` (
  `cohort_date` date NOT NULL COMMENT 'cohort 基准日（常用：注册日）',
  `cohort_type` varchar(16) NOT NULL DEFAULT 'register',
  `return_day` smallint(5) unsigned NOT NULL COMMENT '回访间隔天 0=当日 1=次日',
  `user_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '该日仍活跃用户数',
  `updated_at` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`cohort_date`,`cohort_type`,`return_day`),
  KEY `idx_cohort` (`cohort_date`,`cohort_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='运营统计-留存 cohort';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_analytics_session` (
  `session_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `session_key` varchar(64) NOT NULL COMMENT '服务端生成或客户端上报的会话ID',
  `visitor_id` varchar(64) NOT NULL DEFAULT '' COMMENT '匿名访客标识（cookie/device）',
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `device_type` varchar(16) NOT NULL DEFAULT '' COMMENT 'web/h5/android/ios',
  `os` varchar(32) NOT NULL DEFAULT '',
  `browser` varchar(32) NOT NULL DEFAULT '',
  `app_version` varchar(32) NOT NULL DEFAULT '',
  `region_code` varchar(16) NOT NULL DEFAULT '' COMMENT '省/国家等简码',
  `channel` varchar(64) NOT NULL DEFAULT '' COMMENT '渠道：utm、应用市场等',
  `entry_path` varchar(512) NOT NULL DEFAULT '' COMMENT '落地路径',
  `exit_path` varchar(512) NOT NULL DEFAULT '' COMMENT '离开前最后路径',
  `page_count` smallint(5) unsigned NOT NULL DEFAULT 0,
  `duration_sec` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '会话时长',
  `is_bounce` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否跳出会话(仅1次浏览即离开)',
  `started_at` int(10) unsigned NOT NULL DEFAULT 0,
  `ended_at` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`session_id`),
  UNIQUE KEY `uk_session_key` (`session_key`),
  KEY `idx_started` (`started_at`),
  KEY `idx_user` (`user_id`),
  KEY `idx_visitor` (`visitor_id`),
  KEY `idx_device_date` (`device_type`,`started_at`)
) ENGINE=InnoDB AUTO_INCREMENT=165596 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='运营统计-会话';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_annex` (
  `annex_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `annex_time` int(10) unsigned NOT NULL DEFAULT 0,
  `annex_file` varchar(255) NOT NULL DEFAULT '',
  `annex_size` int(10) unsigned NOT NULL DEFAULT 0,
  `annex_type` varchar(8) NOT NULL DEFAULT '',
  PRIMARY KEY (`annex_id`),
  KEY `annex_time` (`annex_time`),
  KEY `annex_file` (`annex_file`),
  KEY `annex_type` (`annex_type`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_art` (
  `art_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type_id` smallint(6) unsigned NOT NULL DEFAULT 0,
  `type_id_1` smallint(6) unsigned NOT NULL DEFAULT 0,
  `group_id` smallint(6) unsigned NOT NULL DEFAULT 0,
  `art_name` varchar(255) NOT NULL DEFAULT '',
  `art_sub` varchar(255) NOT NULL DEFAULT '',
  `art_en` varchar(255) NOT NULL DEFAULT '',
  `art_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `art_letter` char(1) NOT NULL DEFAULT '',
  `art_color` varchar(6) NOT NULL DEFAULT '',
  `art_from` varchar(30) NOT NULL DEFAULT '',
  `art_author` varchar(30) NOT NULL DEFAULT '',
  `art_tag` varchar(100) NOT NULL DEFAULT '',
  `art_class` varchar(255) NOT NULL DEFAULT '',
  `art_pic` varchar(1024) NOT NULL DEFAULT '',
  `art_pic_thumb` varchar(1024) NOT NULL DEFAULT '',
  `art_pic_slide` varchar(1024) NOT NULL DEFAULT '',
  `art_pic_screenshot` text DEFAULT NULL,
  `art_blurb` varchar(255) NOT NULL DEFAULT '',
  `art_remarks` varchar(100) NOT NULL DEFAULT '',
  `art_jumpurl` varchar(150) NOT NULL DEFAULT '',
  `art_tpl` varchar(30) NOT NULL DEFAULT '',
  `art_level` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `art_lock` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `art_points` smallint(6) unsigned NOT NULL DEFAULT 0,
  `art_points_detail` smallint(6) unsigned NOT NULL DEFAULT 0,
  `art_up` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `art_down` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `art_hits` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `art_hits_day` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `art_hits_week` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `art_hits_month` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `art_time` int(10) unsigned NOT NULL DEFAULT 0,
  `art_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `art_time_hits` int(10) unsigned NOT NULL DEFAULT 0,
  `art_time_make` int(10) unsigned NOT NULL DEFAULT 0,
  `art_recycle_time` int(10) unsigned NOT NULL DEFAULT 0,
  `art_check_state` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '资源检测 0未检测 1正常 2失败 3已自动停用',
  `art_check_reason` varchar(255) NOT NULL DEFAULT '' COMMENT '资源检测原因',
  `art_check_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '资源检测时间',
  `art_score` decimal(3,1) unsigned NOT NULL DEFAULT 0.0,
  `art_score_all` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `art_score_num` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `art_rel_art` varchar(255) NOT NULL DEFAULT '',
  `art_rel_vod` varchar(255) NOT NULL DEFAULT '',
  `art_pwd` varchar(10) NOT NULL DEFAULT '',
  `art_pwd_url` varchar(255) NOT NULL DEFAULT '',
  `art_title` mediumtext NOT NULL,
  `art_note` mediumtext NOT NULL,
  `art_content` mediumtext NOT NULL,
  PRIMARY KEY (`art_id`),
  KEY `type_id` (`type_id`) USING BTREE,
  KEY `type_id_1` (`type_id_1`) USING BTREE,
  KEY `art_level` (`art_level`) USING BTREE,
  KEY `art_hits` (`art_hits`) USING BTREE,
  KEY `art_time` (`art_time`) USING BTREE,
  KEY `art_letter` (`art_letter`) USING BTREE,
  KEY `art_down` (`art_down`) USING BTREE,
  KEY `art_up` (`art_up`) USING BTREE,
  KEY `art_tag` (`art_tag`) USING BTREE,
  KEY `art_name` (`art_name`) USING BTREE,
  KEY `art_enn` (`art_en`) USING BTREE,
  KEY `art_hits_day` (`art_hits_day`) USING BTREE,
  KEY `art_hits_week` (`art_hits_week`) USING BTREE,
  KEY `art_hits_month` (`art_hits_month`) USING BTREE,
  KEY `art_time_add` (`art_time_add`) USING BTREE,
  KEY `art_time_make` (`art_time_make`) USING BTREE,
  KEY `art_check_state` (`art_check_state`),
  KEY `art_lock` (`art_lock`),
  KEY `art_score` (`art_score`),
  KEY `art_score_all` (`art_score_all`),
  KEY `art_score_num` (`art_score_num`),
  KEY `idx_status_time_add` (`art_status`,`art_time_add`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_bdzy_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='BDZY资源采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_bfzy_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='BFZY暴风资源采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_card` (
  `card_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `card_no` varchar(16) NOT NULL DEFAULT '',
  `card_pwd` varchar(8) NOT NULL DEFAULT '',
  `card_money` smallint(6) unsigned NOT NULL DEFAULT 0,
  `card_points` smallint(6) unsigned NOT NULL DEFAULT 0,
  `card_use_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `card_sale_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `card_add_time` int(10) unsigned NOT NULL DEFAULT 0,
  `card_use_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`card_id`),
  KEY `user_id` (`user_id`) USING BTREE,
  KEY `card_add_time` (`card_add_time`) USING BTREE,
  KEY `card_use_time` (`card_use_time`) USING BTREE,
  KEY `card_no` (`card_no`),
  KEY `card_pwd` (`card_pwd`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_cash` (
  `cash_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `cash_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `cash_points` smallint(6) unsigned NOT NULL DEFAULT 0,
  `cash_money` decimal(12,2) unsigned NOT NULL DEFAULT 0.00,
  `cash_bank_name` varchar(60) NOT NULL DEFAULT '',
  `cash_bank_no` varchar(30) NOT NULL DEFAULT '',
  `cash_payee_name` varchar(30) NOT NULL DEFAULT '',
  `cash_time` int(10) unsigned NOT NULL DEFAULT 0,
  `cash_time_audit` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`cash_id`),
  KEY `user_id` (`user_id`),
  KEY `cash_status` (`cash_status`) USING BTREE
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_chatroom` (
  `chat_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '影片ID(聊天室房间)',
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '用户ID',
  `user_name` varchar(30) NOT NULL DEFAULT '' COMMENT '用户昵称',
  `chat_content` varchar(500) NOT NULL DEFAULT '' COMMENT '聊天内容',
  `chat_ip` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'IP',
  `chat_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '发送时间',
  `chat_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '状态 0=禁用 1=正常',
  `chat_report` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '举报次数',
  PRIMARY KEY (`chat_id`),
  KEY `vod_id` (`vod_id`),
  KEY `user_id` (`user_id`),
  KEY `chat_time` (`chat_time`),
  KEY `chat_status` (`chat_status`),
  KEY `vod_chat` (`vod_id`,`chat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='聊天室消息表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_cj_content` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nodeid` int(10) unsigned NOT NULL DEFAULT 0,
  `status` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `url` char(255) NOT NULL,
  `title` char(100) NOT NULL,
  `data` mediumtext NOT NULL,
  PRIMARY KEY (`id`),
  KEY `nodeid` (`nodeid`),
  KEY `status` (`status`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_cj_history` (
  `md5` char(32) NOT NULL,
  PRIMARY KEY (`md5`),
  KEY `md5` (`md5`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_cj_node` (
  `nodeid` smallint(6) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(20) NOT NULL,
  `lastdate` int(10) unsigned NOT NULL DEFAULT 0,
  `sourcecharset` varchar(8) NOT NULL,
  `sourcetype` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `urlpage` text NOT NULL,
  `pagesize_start` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `pagesize_end` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `page_base` char(255) NOT NULL,
  `par_num` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `url_contain` char(100) NOT NULL,
  `url_except` char(100) NOT NULL,
  `url_start` char(100) NOT NULL DEFAULT '',
  `url_end` char(100) NOT NULL DEFAULT '',
  `title_rule` char(100) NOT NULL,
  `title_html_rule` text NOT NULL,
  `type_rule` char(100) NOT NULL,
  `type_html_rule` text NOT NULL,
  `content_rule` char(100) NOT NULL,
  `content_html_rule` text NOT NULL,
  `content_page_start` char(100) NOT NULL,
  `content_page_end` char(100) NOT NULL,
  `content_page_rule` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `content_page` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `content_nextpage` char(100) NOT NULL,
  `down_attachment` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `watermark` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `coll_order` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `customize_config` text NOT NULL,
  `program_config` text NOT NULL,
  `mid` tinyint(1) unsigned NOT NULL DEFAULT 1,
  PRIMARY KEY (`nodeid`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_collect` (
  `collect_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `collect_name` varchar(30) NOT NULL DEFAULT '',
  `collect_url` varchar(255) NOT NULL DEFAULT '',
  `collect_type` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `collect_mid` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `collect_appid` varchar(30) NOT NULL DEFAULT '',
  `collect_appkey` varchar(30) NOT NULL DEFAULT '',
  `collect_param` varchar(100) NOT NULL DEFAULT '',
  `collect_filter` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `collect_filter_from` varchar(255) NOT NULL DEFAULT '',
  `collect_filter_year` varchar(255) NOT NULL DEFAULT '' COMMENT '采集时，过滤年份',
  `collect_opt` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `collect_sync_pic_opt` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '同步图片选项，0-跟随全局，1-开启，2-关闭',
  PRIMARY KEY (`collect_id`)
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_comment` (
  `comment_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `comment_mid` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `comment_rid` int(10) unsigned NOT NULL DEFAULT 0,
  `comment_pid` int(10) unsigned NOT NULL DEFAULT 0,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `comment_status` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `comment_name` varchar(60) NOT NULL DEFAULT '',
  `comment_ip` int(10) unsigned NOT NULL DEFAULT 0,
  `comment_time` int(10) unsigned NOT NULL DEFAULT 0,
  `comment_content` varchar(255) NOT NULL DEFAULT '',
  `comment_up` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `comment_down` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `comment_reply` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `comment_report` mediumint(8) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`comment_id`),
  KEY `comment_mid` (`comment_mid`) USING BTREE,
  KEY `comment_rid` (`comment_rid`) USING BTREE,
  KEY `comment_time` (`comment_time`) USING BTREE,
  KEY `comment_pid` (`comment_pid`),
  KEY `user_id` (`user_id`),
  KEY `comment_reply` (`comment_reply`)
) ENGINE=MyISAM AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_content_ai_annotation` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `mid` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '模块 1=视频 2=文章',
  `content_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '内容 ID',
  `ai_tags` varchar(500) NOT NULL DEFAULT '' COMMENT 'AI 建议标签，逗号分隔',
  `ai_summary` varchar(1000) NOT NULL DEFAULT '' COMMENT 'AI 建议摘要',
  `ai_type_id` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT 'AI 建议分类，0=无建议',
  `ai_confidence` decimal(4,3) unsigned NOT NULL DEFAULT 0.000 COMMENT '模型自评置信度 0-1',
  `source_hash` char(40) NOT NULL DEFAULT '' COMMENT '源文本 SHA1，用于变更检测',
  `status` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '0=待采纳 1=已采纳 2=已拒绝 3=生成失败',
  `provider` varchar(32) NOT NULL DEFAULT '',
  `model` varchar(64) NOT NULL DEFAULT '',
  `error_msg` varchar(255) NOT NULL DEFAULT '',
  `time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `time_update` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_obj` (`mid`,`content_id`),
  KEY `idx_status` (`status`),
  KEY `idx_time_update` (`time_update`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='内容 AI 标注结果（待采纳队列）';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_content_lang` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `content_type` varchar(20) NOT NULL DEFAULT '' COMMENT 'vod|art',
  `content_id` int(10) unsigned NOT NULL DEFAULT 0,
  `lang_code` varchar(10) NOT NULL DEFAULT '' COMMENT '如 en-us、ja-jp',
  `data` mediumtext DEFAULT NULL COMMENT 'JSON: {vod_name, vod_sub, vod_blurb, vod_content, ...}',
  `status` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '0=机翻未校对 1=已人工校对',
  `source` varchar(10) NOT NULL DEFAULT 'manual' COMMENT 'manual|mt',
  `update_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_item_lang` (`content_type`,`content_id`,`lang_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_content_quality` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `mid` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '模块 1=视频 2=文章',
  `content_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '内容 ID',
  `type_id` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '分类，冗余便于按类分析',
  `score_total` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT '综合质量分',
  `score_behavior` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT '行为分',
  `score_interact` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT '互动分',
  `score_complete` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT '完整度分',
  `score_fresh` decimal(5,2) NOT NULL DEFAULT 0.00 COMMENT '新鲜度分',
  `is_cold_start` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否冷启动内容',
  `calc_date` date NOT NULL DEFAULT '1970-01-01' COMMENT '计算日期',
  `time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `time_update` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_obj` (`mid`,`content_id`),
  KEY `idx_score` (`mid`,`score_total`),
  KEY `idx_type` (`type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='内容质量分';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_coupon` (
  `coupon_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `coupon_name` varchar(100) NOT NULL DEFAULT '',
  `coupon_type` varchar(20) NOT NULL DEFAULT 'amount',
  `coupon_value` decimal(10,2) unsigned NOT NULL DEFAULT 0.00,
  `coupon_min_price` decimal(10,2) unsigned NOT NULL DEFAULT 0.00,
  `coupon_scene` varchar(20) NOT NULL DEFAULT 'all',
  `coupon_target` text NOT NULL,
  `coupon_total` int(10) unsigned NOT NULL DEFAULT 0,
  `coupon_received` int(10) unsigned NOT NULL DEFAULT 0,
  `coupon_used` int(10) unsigned NOT NULL DEFAULT 0,
  `coupon_per_user` int(10) unsigned NOT NULL DEFAULT 1,
  `coupon_start_time` int(10) unsigned NOT NULL DEFAULT 0,
  `coupon_end_time` int(10) unsigned NOT NULL DEFAULT 0,
  `coupon_status` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `coupon_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`coupon_id`),
  KEY `coupon_time` (`coupon_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_coupon_user` (
  `coupon_user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `coupon_id` int(10) unsigned NOT NULL DEFAULT 0,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `coupon_user_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `coupon_user_time` int(10) unsigned NOT NULL DEFAULT 0,
  `coupon_user_use_time` int(10) unsigned NOT NULL DEFAULT 0,
  `order_id` int(10) unsigned NOT NULL DEFAULT 0,
  `order_code` varchar(30) NOT NULL DEFAULT '',
  PRIMARY KEY (`coupon_user_id`),
  UNIQUE KEY `uk_coupon_user` (`coupon_id`,`user_id`),
  KEY `order_code` (`order_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_danmaku` (
  `danmaku_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '影片ID',
  `vod_sid` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT '播放源ID',
  `vod_nid` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '集数ID',
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '用户ID',
  `user_name` varchar(30) NOT NULL DEFAULT '' COMMENT '用户昵称',
  `danmaku_time` float unsigned NOT NULL DEFAULT 0 COMMENT '弹幕出现的影片时间点(秒)',
  `danmaku_type` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '弹幕类型 0=滚动 1=顶部 2=底部',
  `danmaku_color` varchar(10) NOT NULL DEFAULT '#FFFFFF' COMMENT '弹幕颜色',
  `danmaku_text` varchar(200) NOT NULL DEFAULT '' COMMENT '弹幕内容',
  `danmaku_ip` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'IP',
  `danmaku_send_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '发送时间戳',
  `danmaku_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '状态 0=禁用 1=正常',
  `danmaku_report` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '举报次数',
  PRIMARY KEY (`danmaku_id`),
  KEY `vod_id` (`vod_id`),
  KEY `vod_episode` (`vod_id`,`vod_sid`,`vod_nid`),
  KEY `user_id` (`user_id`),
  KEY `danmaku_send_time` (`danmaku_send_time`),
  KEY `danmaku_status` (`danmaku_status`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='弹幕表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_danmaku_badword` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `word` varchar(60) NOT NULL DEFAULT '',
  `action` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '0=转待审 1=直接拒绝',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_word` (`word`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='弹幕敏感词';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_danmaku_pool` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `dm_id` varchar(191) NOT NULL DEFAULT '',
  `author` varchar(64) NOT NULL DEFAULT '游客',
  `time` float NOT NULL DEFAULT 0,
  `text` varchar(255) NOT NULL DEFAULT '',
  `color` int(10) unsigned NOT NULL DEFAULT 16777215,
  `type` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `ip` varchar(45) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_dm` (`dm_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_dynamics` (
  `dynamics_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '行为人(产生动态的用户)',
  `dynamics_type` varchar(20) NOT NULL DEFAULT '' COMMENT '动态类型 fav/comment/reply/follow/share/danmaku/chat',
  `dyn_mid` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '关联内容模块(1=vod 2=art 等,跟随/私信类为0)',
  `dyn_rid` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '关联内容ID',
  `dyn_pid` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '关联父ID(如回复的评论ID)',
  `dyn_text` varchar(500) NOT NULL DEFAULT '' COMMENT '动态摘要文本',
  `dyn_extra` varchar(500) NOT NULL DEFAULT '' COMMENT '扩展JSON',
  `dyn_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '动态时间',
  PRIMARY KEY (`dynamics_id`),
  KEY `idx_user_time` (`user_id`,`dyn_time`),
  KEY `dynamics_type` (`dynamics_type`),
  KEY `dyn_mid_rid` (`dyn_mid`,`dyn_rid`),
  KEY `dyn_time` (`dyn_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='用户动态事件表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_dytt_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='今日更新采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ext_provider` (
  `provider_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `provider_code` varchar(32) NOT NULL DEFAULT '',
  `provider_name` varchar(80) NOT NULL DEFAULT '',
  `provider_enabled` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `provider_type` varchar(32) NOT NULL DEFAULT 'api',
  `provider_conf` mediumtext NOT NULL,
  `provider_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `provider_time_update` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`provider_id`),
  UNIQUE KEY `provider_code` (`provider_code`),
  KEY `provider_enabled` (`provider_enabled`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='External source provider config';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ext_search_cache` (
  `cache_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `cache_key` char(40) NOT NULL DEFAULT '',
  `query_word` varchar(255) NOT NULL DEFAULT '',
  `query_mid` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `provider_code` varchar(32) NOT NULL DEFAULT '',
  `result_total` int(10) unsigned NOT NULL DEFAULT 0,
  `result_payload` mediumtext NOT NULL,
  `expire_time` int(10) unsigned NOT NULL DEFAULT 0,
  `cache_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `cache_time_update` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`cache_id`),
  UNIQUE KEY `uk_cache_key` (`cache_key`),
  KEY `idx_query` (`query_word`,`query_mid`),
  KEY `idx_expire` (`expire_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='External search cache';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ext_source_item` (
  `item_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `provider_code` varchar(32) NOT NULL DEFAULT '',
  `item_key` varchar(128) NOT NULL DEFAULT '',
  `item_mid` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `item_title` varchar(255) NOT NULL DEFAULT '',
  `item_subtitle` varchar(255) NOT NULL DEFAULT '',
  `item_snippet` varchar(500) NOT NULL DEFAULT '',
  `item_url` varchar(500) NOT NULL DEFAULT '',
  `item_cover` varchar(500) NOT NULL DEFAULT '',
  `item_score` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `item_release_date` varchar(20) NOT NULL DEFAULT '',
  `item_payload` mediumtext NOT NULL,
  `item_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `item_time_update` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`item_id`),
  UNIQUE KEY `uk_provider_item` (`provider_code`,`item_key`),
  KEY `idx_mid_score` (`item_mid`,`item_score`),
  KEY `idx_title` (`item_title`),
  KEY `idx_time_update` (`item_time_update`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='External source normalized items';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ext_source_map` (
  `map_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `provider_code` varchar(32) NOT NULL DEFAULT '',
  `item_key` varchar(128) NOT NULL DEFAULT '',
  `cms_mid` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `cms_id` int(10) unsigned NOT NULL DEFAULT 0,
  `map_confidence` decimal(8,4) NOT NULL DEFAULT 0.0000,
  `map_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `map_time_update` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`map_id`),
  UNIQUE KEY `uk_map` (`provider_code`,`item_key`,`cms_mid`,`cms_id`),
  KEY `idx_cms_obj` (`cms_mid`,`cms_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='External source to CMS mapping';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ext_sync_job` (
  `job_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `provider_code` varchar(32) NOT NULL DEFAULT '',
  `job_type` varchar(32) NOT NULL DEFAULT 'feed_recent',
  `job_status` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `job_param` varchar(1000) NOT NULL DEFAULT '',
  `job_last_run` int(10) unsigned NOT NULL DEFAULT 0,
  `job_next_run` int(10) unsigned NOT NULL DEFAULT 0,
  `job_interval` int(10) unsigned NOT NULL DEFAULT 3600,
  `job_retry` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `job_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `job_time_update` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`job_id`),
  KEY `idx_status_next` (`job_status`,`job_next_run`),
  KEY `idx_provider` (`provider_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='External source sync jobs';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ext_sync_log` (
  `log_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `job_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `provider_code` varchar(32) NOT NULL DEFAULT '',
  `log_status` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `log_msg` varchar(1000) NOT NULL DEFAULT '',
  `log_total` int(10) unsigned NOT NULL DEFAULT 0,
  `log_success` int(10) unsigned NOT NULL DEFAULT 0,
  `log_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`log_id`),
  KEY `idx_provider_time` (`provider_code`,`log_time_add`),
  KEY `idx_job` (`job_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='External source sync logs';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_feedback` (
  `feedback_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `feedback_type` varchar(20) NOT NULL DEFAULT 'other' COMMENT 'bug/play/content/feature/other',
  `feedback_content` text NOT NULL,
  `feedback_contact` varchar(60) NOT NULL DEFAULT '',
  `feedback_vod_id` int(10) unsigned NOT NULL DEFAULT 0,
  `feedback_vod_name` varchar(100) NOT NULL DEFAULT '',
  `feedback_ep` varchar(60) NOT NULL DEFAULT '',
  `feedback_url` varchar(255) NOT NULL DEFAULT '',
  `feedback_ua` varchar(255) NOT NULL DEFAULT '',
  `feedback_ip` int(10) unsigned NOT NULL DEFAULT 0,
  `feedback_user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `feedback_user_name` varchar(30) NOT NULL DEFAULT '',
  `feedback_status` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '0待处理 1已处理',
  `feedback_reply` varchar(500) NOT NULL DEFAULT '',
  `feedback_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`feedback_id`),
  KEY `idx_status` (`feedback_status`),
  KEY `idx_time` (`feedback_time`)
) ENGINE=MyISAM AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ffzy_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='非凡影视采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_gbook` (
  `gbook_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `gbook_rid` int(10) unsigned NOT NULL DEFAULT 0,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `gbook_status` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `gbook_name` varchar(60) NOT NULL DEFAULT '',
  `gbook_ip` int(10) unsigned NOT NULL DEFAULT 0,
  `gbook_time` int(10) unsigned NOT NULL DEFAULT 0,
  `gbook_reply_time` int(10) unsigned NOT NULL DEFAULT 0,
  `gbook_content` varchar(255) NOT NULL DEFAULT '',
  `gbook_reply` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`gbook_id`),
  KEY `gbook_rid` (`gbook_rid`) USING BTREE,
  KEY `gbook_time` (`gbook_time`) USING BTREE,
  KEY `gbook_reply_time` (`gbook_reply_time`) USING BTREE,
  KEY `user_id` (`user_id`),
  KEY `gbook_reply` (`gbook_reply`)
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_group` (
  `group_id` smallint(6) NOT NULL AUTO_INCREMENT,
  `group_name` varchar(30) NOT NULL DEFAULT '',
  `group_status` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `group_type` text NOT NULL,
  `group_popedom` text NOT NULL,
  `group_points_day` smallint(6) unsigned NOT NULL DEFAULT 0,
  `group_points_week` smallint(6) NOT NULL DEFAULT 0,
  `group_points_month` smallint(6) unsigned NOT NULL DEFAULT 0,
  `group_points_year` smallint(6) unsigned NOT NULL DEFAULT 0,
  `group_points_free` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `group_activity_points_day` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_points_week` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_points_month` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_points_year` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_start_time_day` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_start_time_week` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_start_time_month` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_start_time_year` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_end_time_day` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_end_time_week` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_end_time_month` int(10) unsigned NOT NULL DEFAULT 0,
  `group_activity_end_time_year` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`group_id`),
  KEY `group_status` (`group_status`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_line_backfill_log` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `batch_id` varchar(32) NOT NULL DEFAULT '',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0,
  `src` varchar(16) NOT NULL DEFAULT '',
  `src_id` int(10) unsigned NOT NULL DEFAULT 0,
  `line` varchar(32) NOT NULL DEFAULT '',
  `action` varchar(12) NOT NULL DEFAULT '',
  `old_seg_url` mediumtext DEFAULT NULL,
  `old_seg_server` varchar(64) NOT NULL DEFAULT '',
  `old_seg_note` text DEFAULT NULL,
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `batch_id` (`batch_id`),
  KEY `vod_id` (`vod_id`),
  KEY `src_line` (`src`,`line`)
) ENGINE=InnoDB AUTO_INCREMENT=123106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='四源并线变更日志（按段可回滚）';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_link` (
  `link_id` smallint(6) unsigned NOT NULL AUTO_INCREMENT,
  `link_type` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `link_name` varchar(60) NOT NULL DEFAULT '',
  `link_sort` smallint(6) NOT NULL DEFAULT 0,
  `link_add_time` int(10) unsigned NOT NULL DEFAULT 0,
  `link_time` int(10) unsigned NOT NULL DEFAULT 0,
  `link_url` varchar(255) NOT NULL DEFAULT '',
  `link_logo` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`link_id`),
  KEY `link_sort` (`link_sort`) USING BTREE,
  KEY `link_type` (`link_type`) USING BTREE,
  KEY `link_add_time` (`link_add_time`),
  KEY `link_time` (`link_time`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_live` (
  `live_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '直播ID',
  `cate_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '分类ID',
  `live_name` varchar(255) NOT NULL DEFAULT '' COMMENT '频道名称',
  `live_sub` varchar(255) NOT NULL DEFAULT '' COMMENT '频道副标题',
  `live_en` varchar(255) NOT NULL DEFAULT '' COMMENT '频道英文名',
  `live_pic` varchar(1024) NOT NULL DEFAULT '' COMMENT '频道图片/LOGO',
  `live_url` text DEFAULT NULL COMMENT '播放地址,多线路用#分隔,格式:清晰度名$地址',
  `live_play_from` varchar(255) NOT NULL DEFAULT 'hls' COMMENT '播放来源/协议 hls/flv/rtmp',
  `live_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '状态 0禁用 1启用',
  `live_lock` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '锁定 0否 1是',
  `live_sort` smallint(5) unsigned NOT NULL DEFAULT 0 COMMENT '排序',
  `live_level` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '推荐等级',
  `live_hits` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '总点击',
  `live_hits_day` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '日点击',
  `live_hits_week` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '周点击',
  `live_hits_month` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '月点击',
  `live_time_add` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '添加时间',
  `live_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '更新时间',
  `live_time_hits` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '最近点击时间',
  `live_blurb` varchar(255) NOT NULL DEFAULT '' COMMENT '简要描述',
  `live_content` text DEFAULT NULL COMMENT '频道介绍',
  PRIMARY KEY (`live_id`),
  KEY `cate_id` (`cate_id`),
  KEY `live_name` (`live_name`(100)),
  KEY `live_status` (`live_status`),
  KEY `live_sort` (`live_sort`),
  KEY `live_level` (`live_level`),
  KEY `live_hits` (`live_hits`),
  KEY `live_time` (`live_time`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='直播频道表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_live_category` (
  `cate_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '分类ID',
  `cate_name` varchar(100) NOT NULL DEFAULT '' COMMENT '分类名称',
  `cate_en` varchar(100) NOT NULL DEFAULT '' COMMENT '分类英文名',
  `cate_pic` varchar(1024) NOT NULL DEFAULT '' COMMENT '分类图片',
  `cate_sort` smallint(5) unsigned NOT NULL DEFAULT 0 COMMENT '排序',
  `cate_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '状态 0禁用 1启用',
  `cate_time_add` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '添加时间',
  `cate_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`cate_id`),
  KEY `cate_sort` (`cate_sort`),
  KEY `cate_status` (`cate_status`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='直播分类表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_malicious_domain` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `domain` varchar(190) NOT NULL DEFAULT '' COMMENT '恶意域名或特征',
  `type` tinyint(1) NOT NULL DEFAULT 1 COMMENT '类型：1=域名 2=IP 3=JS特征',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：1=启用 0=禁用',
  `remark` varchar(255) NOT NULL DEFAULT '' COMMENT '备注',
  `addtime` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '添加时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_domain` (`domain`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='恶意域名黑名单';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_mall_goods` (
  `mall_goods_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mall_goods_name` varchar(100) NOT NULL DEFAULT '',
  `mall_goods_type` varchar(20) NOT NULL DEFAULT '',
  `mall_goods_points` int(10) unsigned NOT NULL DEFAULT 0,
  `mall_goods_stock` int(10) unsigned NOT NULL DEFAULT 0,
  `mall_goods_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `mall_goods_sort` int(10) NOT NULL DEFAULT 0,
  `mall_goods_ext` text NOT NULL,
  `mall_goods_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `mall_goods_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`mall_goods_id`),
  KEY `mall_goods_type` (`mall_goods_type`),
  KEY `mall_goods_status` (`mall_goods_status`),
  KEY `mall_goods_sort` (`mall_goods_sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_mall_order` (
  `mall_order_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `mall_goods_id` int(10) unsigned NOT NULL DEFAULT 0,
  `mall_goods_name` varchar(100) NOT NULL DEFAULT '',
  `mall_goods_type` varchar(20) NOT NULL DEFAULT '',
  `mall_order_points` int(10) unsigned NOT NULL DEFAULT 0,
  `mall_order_quantity` int(10) unsigned NOT NULL DEFAULT 1,
  `mall_order_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `mall_order_snapshot` text NOT NULL,
  `mall_order_delivery` text NOT NULL,
  `mall_order_remarks` varchar(255) NOT NULL DEFAULT '',
  `mall_order_time` int(10) unsigned NOT NULL DEFAULT 0,
  `mall_order_complete_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`mall_order_id`),
  KEY `user_id` (`user_id`),
  KEY `mall_goods_id` (`mall_goods_id`),
  KEY `mall_goods_type` (`mall_goods_type`),
  KEY `mall_order_status` (`mall_order_status`),
  KEY `mall_order_time` (`mall_order_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_manga` (
  `manga_id` int(10) unsigned NOT NULL AUTO_INCREMENT COMMENT '漫画ID',
  `type_id` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '主分类ID',
  `type_id_1` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '副分类ID',
  `group_id` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '会员组ID',
  `manga_name` varchar(255) NOT NULL DEFAULT '' COMMENT '漫画名称',
  `manga_sub` varchar(255) NOT NULL DEFAULT '' COMMENT '副标题',
  `manga_en` varchar(255) NOT NULL DEFAULT '' COMMENT '英文名',
  `manga_status` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '状态(0=锁定,1=正常)',
  `manga_letter` char(1) NOT NULL DEFAULT '' COMMENT '首字母',
  `manga_color` varchar(6) NOT NULL DEFAULT '' COMMENT '标题颜色',
  `manga_from` varchar(30) NOT NULL DEFAULT '' COMMENT '来源',
  `manga_author` varchar(255) NOT NULL DEFAULT '' COMMENT '作者',
  `manga_tag` varchar(100) NOT NULL DEFAULT '' COMMENT '标签',
  `manga_class` varchar(255) NOT NULL DEFAULT '' COMMENT '扩展分类',
  `manga_pic` varchar(1024) NOT NULL DEFAULT '' COMMENT '封面图',
  `manga_pic_thumb` varchar(1024) NOT NULL DEFAULT '' COMMENT '封面缩略图',
  `manga_pic_slide` varchar(1024) NOT NULL DEFAULT '' COMMENT '封面幻灯图',
  `manga_pic_screenshot` text DEFAULT NULL COMMENT '内容截图',
  `manga_blurb` varchar(255) NOT NULL DEFAULT '' COMMENT '简介',
  `manga_remarks` varchar(100) NOT NULL DEFAULT '' COMMENT '备注(例如：更新至xx话)',
  `manga_jumpurl` varchar(150) NOT NULL DEFAULT '' COMMENT '跳转URL',
  `manga_tpl` varchar(30) NOT NULL DEFAULT '' COMMENT '独立模板',
  `manga_level` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '推荐级别',
  `manga_lock` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '锁定状态(0=未锁,1=已锁)',
  `manga_points` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '点播所需积分',
  `manga_points_detail` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '每章所需积分',
  `manga_up` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '顶数',
  `manga_down` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '踩数',
  `manga_hits` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '总点击数',
  `manga_hits_day` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '日点击数',
  `manga_hits_week` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '周点击数',
  `manga_hits_month` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '月点击数',
  `manga_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '更新时间',
  `manga_time_add` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '添加时间',
  `manga_time_hits` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '点击时间',
  `manga_time_make` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '生成时间',
  `manga_score` decimal(3,1) unsigned NOT NULL DEFAULT 0.0 COMMENT '平均评分',
  `manga_score_all` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '总评分',
  `manga_score_num` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '评分次数',
  `manga_rel_manga` varchar(255) NOT NULL DEFAULT '' COMMENT '关联漫画',
  `manga_rel_vod` varchar(255) NOT NULL DEFAULT '' COMMENT '关联视频',
  `manga_pwd` varchar(10) NOT NULL DEFAULT '' COMMENT '访问密码',
  `manga_pwd_url` varchar(255) NOT NULL DEFAULT '' COMMENT '密码跳转URL',
  `manga_content` mediumtext DEFAULT NULL COMMENT '详细介绍',
  `manga_serial` varchar(20) NOT NULL DEFAULT '0' COMMENT '连载状态(文字)',
  `manga_total` mediumint(8) unsigned NOT NULL DEFAULT 0 COMMENT '总章节数',
  `manga_chapter_from` varchar(255) NOT NULL DEFAULT '' COMMENT '章节来源',
  `manga_chapter_url` mediumtext DEFAULT NULL COMMENT '章节URL列表',
  `manga_last_update_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '最后更新时间戳',
  `manga_age_rating` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '年龄分级(0=全年龄,1=12+,2=18+)',
  `manga_orientation` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '阅读方向(1=左到右,2=右到左,3=垂直)',
  `manga_is_vip` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否VIP(0=否,1=是)',
  `manga_copyright_info` varchar(255) NOT NULL DEFAULT '' COMMENT '版权信息',
  `manga_recycle_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '回收站时间戳，0=正常',
  `manga_check_state` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '资源检测 0未检测 1正常 2失败 3已自动停用',
  `manga_check_reason` varchar(255) NOT NULL DEFAULT '' COMMENT '资源检测原因',
  `manga_check_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '资源检测时间',
  PRIMARY KEY (`manga_id`),
  KEY `type_id` (`type_id`) USING BTREE,
  KEY `type_id_1` (`type_id_1`) USING BTREE,
  KEY `manga_level` (`manga_level`) USING BTREE,
  KEY `manga_hits` (`manga_hits`) USING BTREE,
  KEY `manga_time` (`manga_time`) USING BTREE,
  KEY `manga_letter` (`manga_letter`) USING BTREE,
  KEY `manga_down` (`manga_down`) USING BTREE,
  KEY `manga_up` (`manga_up`) USING BTREE,
  KEY `manga_tag` (`manga_tag`) USING BTREE,
  KEY `manga_name` (`manga_name`) USING BTREE,
  KEY `manga_en` (`manga_en`) USING BTREE,
  KEY `manga_hits_day` (`manga_hits_day`) USING BTREE,
  KEY `manga_hits_week` (`manga_hits_week`) USING BTREE,
  KEY `manga_hits_month` (`manga_hits_month`) USING BTREE,
  KEY `manga_time_add` (`manga_time_add`) USING BTREE,
  KEY `manga_time_make` (`manga_time_make`) USING BTREE,
  KEY `manga_check_state` (`manga_check_state`),
  KEY `manga_lock` (`manga_lock`),
  KEY `manga_score` (`manga_score`),
  KEY `manga_score_all` (`manga_score_all`),
  KEY `manga_score_num` (`manga_score_num`),
  KEY `idx_status_time_add` (`manga_status`,`manga_time_add`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci COMMENT='漫画表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_modu_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='今日更新采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_monitor_abnormal_access` (
  `access_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `access_ip` varchar(45) NOT NULL DEFAULT '' COMMENT '来源IP，__overflow 表示超出追踪基数的聚合项',
  `stat_min` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '分钟起点 UNIX',
  `hit_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '该分钟该IP总请求数',
  `err4_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '4xx 次数',
  `err5_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '5xx 次数',
  `scan_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '命中扫描路径特征次数',
  `bad_ua_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'UA为空或命中扫描器特征次数',
  `blocked_cnt` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '被防爬虫限流拦截(429)次数',
  `risk_score` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT '风险分 0-100',
  `access_level` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '0低 1中 2高',
  `last_ua` varchar(255) NOT NULL DEFAULT '',
  `last_path` varchar(255) NOT NULL DEFAULT '',
  `updated_at` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`access_id`),
  UNIQUE KEY `uk_ip_min` (`access_ip`,`stat_min`),
  KEY `idx_min_level` (`stat_min`,`access_level`),
  KEY `idx_score` (`risk_score`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='监控-异常访问(IP×分钟聚合)';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_monitor_alert_event` (
  `event_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rule_id` int(10) unsigned NOT NULL DEFAULT 0,
  `rule_name` varchar(100) NOT NULL DEFAULT '' COMMENT '规则名快照，规则删除后历史仍可读',
  `event_metric` varchar(64) NOT NULL DEFAULT '',
  `event_severity` tinyint(1) unsigned NOT NULL DEFAULT 2,
  `event_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '1触发中 2已恢复 3已确认',
  `event_value` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT '触发时的实际值',
  `event_baseline` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT '基线值(数据异常检测用)',
  `event_threshold` decimal(18,4) NOT NULL DEFAULT 0.0000,
  `event_summary` varchar(500) NOT NULL DEFAULT '',
  `event_fingerprint` char(32) NOT NULL DEFAULT '' COMMENT 'md5(rule_id|metric|dim)',
  `event_start_ts` int(10) unsigned NOT NULL DEFAULT 0,
  `event_last_ts` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '最近一次仍满足条件',
  `event_end_ts` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '0=活跃中；>0=恢复时间',
  `event_notify_ts` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '上次外发通知时间',
  `event_notify_cnt` smallint(5) unsigned NOT NULL DEFAULT 0,
  `event_notify_result` varchar(500) NOT NULL DEFAULT '',
  PRIMARY KEY (`event_id`),
  UNIQUE KEY `uk_active` (`event_fingerprint`,`event_end_ts`),
  KEY `idx_rule_start` (`rule_id`,`event_start_ts`),
  KEY `idx_status_start` (`event_status`,`event_start_ts`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='监控-告警事件';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_monitor_alert_rule` (
  `rule_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rule_name` varchar(100) NOT NULL DEFAULT '' COMMENT '规则名称',
  `rule_status` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '0停用 1启用',
  `rule_source` varchar(16) NOT NULL DEFAULT 'metric' COMMENT '数据源 metric|analytics',
  `rule_metric` varchar(64) NOT NULL DEFAULT '' COMMENT '指标键',
  `rule_agg` varchar(8) NOT NULL DEFAULT 'avg' COMMENT 'avg|max|min|sum|last|p95',
  `rule_window_min` smallint(5) unsigned NOT NULL DEFAULT 5 COMMENT '评估窗口(分钟)',
  `rule_op` varchar(4) NOT NULL DEFAULT 'gt' COMMENT 'gt|gte|lt|lte',
  `rule_threshold` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT '阈值',
  `rule_for_min` smallint(5) unsigned NOT NULL DEFAULT 3 COMMENT '持续N分钟才触发',
  `rule_severity` tinyint(1) unsigned NOT NULL DEFAULT 2 COMMENT '1提示 2警告 3严重',
  `rule_silence_min` smallint(5) unsigned NOT NULL DEFAULT 30 COMMENT '同一事件重复通知的最小间隔(分钟)',
  `rule_recover_min` smallint(5) unsigned NOT NULL DEFAULT 3 COMMENT '连续N分钟不满足才判恢复',
  `rule_channels` varchar(255) NOT NULL DEFAULT '' COMMENT '逗号分隔 notify,email,webhook,telegram,dingtalk,wecom,serverchan',
  `rule_detect_mode` varchar(16) NOT NULL DEFAULT 'threshold' COMMENT 'threshold|yoy|mom|zscore|zerodrop',
  `rule_detect_param` varchar(500) NOT NULL DEFAULT '' COMMENT 'JSON 检测参数',
  `rule_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `rule_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`rule_id`),
  KEY `idx_status_source` (`rule_status`,`rule_source`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='监控-告警规则';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_monitor_metric_hour` (
  `metric_key` varchar(64) NOT NULL COMMENT '指标键',
  `stat_hour` int(10) unsigned NOT NULL COMMENT '整点起点 UNIX',
  `metric_type` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '1=gauge 2=counter',
  `val_avg` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT '该小时均值',
  `val_max` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT '该小时峰值',
  `val_min` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT '该小时谷值',
  `val_sum` decimal(20,4) NOT NULL DEFAULT 0.0000 COMMENT '该小时总和（counter 用）',
  `sample_cnt` smallint(5) unsigned NOT NULL DEFAULT 0 COMMENT '该小时实际落库的分钟数（<60 表示 cron 有漏跑）',
  `updated_at` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '写入时间 UNIX',
  PRIMARY KEY (`metric_key`,`stat_hour`),
  KEY `idx_hour` (`stat_hour`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='监控-小时级时序指标';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_monitor_metric_min` (
  `metric_key` varchar(64) NOT NULL COMMENT '指标键，含维度：sys.cpu.pct / sys.disk.used_pct|/ / http.lat.b3',
  `stat_min` int(10) unsigned NOT NULL COMMENT '分钟起点 UNIX（floor(ts/60)*60）',
  `metric_type` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '1=gauge 2=counter',
  `metric_value` decimal(18,4) NOT NULL DEFAULT 0.0000 COMMENT '指标值',
  `updated_at` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '写入时间 UNIX',
  PRIMARY KEY (`metric_key`,`stat_min`),
  KEY `idx_min` (`stat_min`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='监控-分钟级时序指标';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_monitor_state` (
  `state_key` varchar(64) NOT NULL COMMENT '状态键',
  `state_num` bigint(20) NOT NULL DEFAULT 0 COMMENT '数值槽（时间戳/累计值/计数器），用于原子 CAS',
  `state_val` varchar(1024) NOT NULL DEFAULT '' COMMENT '文本槽（JSON）',
  `updated_at` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '写入时间 UNIX',
  PRIMARY KEY (`state_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='监控-运行期状态（cron 心跳/due-gate/counter 基准/告警 pending）';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_msg` (
  `msg_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `msg_type` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `msg_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `msg_to` varchar(30) NOT NULL DEFAULT '',
  `msg_code` varchar(10) NOT NULL DEFAULT '',
  `msg_content` varchar(255) NOT NULL DEFAULT '',
  `msg_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`msg_id`),
  KEY `msg_code` (`msg_code`),
  KEY `msg_time` (`msg_time`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_notify` (
  `notify_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `notify_type` varchar(20) NOT NULL DEFAULT '',
  `notify_title` varchar(255) NOT NULL DEFAULT '',
  `notify_content` text DEFAULT NULL,
  `notify_read` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `notify_time` int(10) unsigned NOT NULL DEFAULT 0,
  `notify_link` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`notify_id`),
  KEY `user_read` (`user_id`,`notify_read`),
  KEY `notify_time` (`notify_time`),
  KEY `notify_type` (`notify_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_notify_read` (
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `notify_id` int(10) unsigned NOT NULL DEFAULT 0,
  `read_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`,`notify_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ops_config` (
  `k` varchar(64) NOT NULL,
  `v` text DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `operator` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ops_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `operator` varchar(64) DEFAULT NULL,
  `action` varchar(64) NOT NULL,
  `detail` text DEFAULT NULL,
  `ip` varchar(64) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_time` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=94 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ops_release` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `version_code` int(11) NOT NULL,
  `version_name` varchar(32) NOT NULL,
  `url` varchar(255) NOT NULL,
  `changelog` text DEFAULT NULL,
  `force_update` tinyint(4) NOT NULL DEFAULT 0,
  `min_code` int(11) NOT NULL DEFAULT 0,
  `gray_pct` int(11) NOT NULL DEFAULT 100,
  `size` bigint(20) NOT NULL DEFAULT 0,
  `md5` varchar(40) DEFAULT NULL,
  `published_at` datetime NOT NULL DEFAULT current_timestamp(),
  `operator` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_code` (`version_code`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ops_user` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(64) NOT NULL,
  `pass_hash` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'admin',
  `last_login_at` datetime DEFAULT NULL,
  `last_login_ip` varchar(64) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_order` (
  `order_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `order_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `order_code` varchar(30) NOT NULL DEFAULT '',
  `order_price` decimal(12,2) unsigned NOT NULL DEFAULT 0.00,
  `order_time` int(10) unsigned NOT NULL DEFAULT 0,
  `order_points` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `order_pay_type` varchar(10) NOT NULL DEFAULT '',
  `order_pay_time` int(10) unsigned NOT NULL DEFAULT 0,
  `order_remarks` text NOT NULL,
  PRIMARY KEY (`order_id`),
  KEY `order_code` (`order_code`) USING BTREE,
  KEY `user_id` (`user_id`) USING BTREE,
  KEY `order_time` (`order_time`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_plog` (
  `plog_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `user_id_1` int(10) NOT NULL DEFAULT 0,
  `plog_type` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `plog_points` smallint(6) unsigned NOT NULL DEFAULT 0,
  `plog_time` int(10) unsigned NOT NULL DEFAULT 0,
  `plog_remarks` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`plog_id`),
  KEY `user_id` (`user_id`),
  KEY `plog_type` (`plog_type`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_push_queue` (
  `queue_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL DEFAULT '',
  `body` varchar(255) NOT NULL DEFAULT '',
  `url` varchar(512) NOT NULL DEFAULT '',
  `icon` varchar(255) NOT NULL DEFAULT '',
  `sent` int(10) unsigned NOT NULL DEFAULT 0,
  `failed` int(10) unsigned NOT NULL DEFAULT 0,
  `last_id` int(10) unsigned NOT NULL DEFAULT 0,
  `status` tinyint(1) NOT NULL DEFAULT 0,
  `create_time` int(10) unsigned NOT NULL DEFAULT 0,
  `update_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`queue_id`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_push_subscription` (
  `subscription_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `endpoint` varchar(512) NOT NULL DEFAULT '',
  `p256dh` varchar(255) NOT NULL DEFAULT '',
  `auth` varchar(255) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `create_time` int(10) unsigned NOT NULL DEFAULT 0,
  `update_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`subscription_id`),
  UNIQUE KEY `user_endpoint` (`user_id`,`endpoint`(191)),
  KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_quantum_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='量子资源采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_role` (
  `role_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `role_rid` int(10) unsigned NOT NULL DEFAULT 0,
  `role_name` varchar(255) NOT NULL DEFAULT '',
  `role_en` varchar(255) NOT NULL DEFAULT '',
  `role_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `role_lock` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `role_letter` char(1) NOT NULL DEFAULT '',
  `role_color` varchar(6) NOT NULL DEFAULT '',
  `role_actor` varchar(255) NOT NULL DEFAULT '',
  `role_remarks` varchar(100) NOT NULL DEFAULT '',
  `role_pic` varchar(1024) NOT NULL DEFAULT '',
  `role_sort` smallint(6) unsigned NOT NULL DEFAULT 0,
  `role_level` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `role_time` int(10) unsigned NOT NULL DEFAULT 0,
  `role_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `role_time_hits` int(10) unsigned NOT NULL DEFAULT 0,
  `role_time_make` int(10) unsigned NOT NULL DEFAULT 0,
  `role_hits` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `role_hits_day` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `role_hits_week` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `role_hits_month` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `role_score` decimal(3,1) unsigned NOT NULL DEFAULT 0.0,
  `role_score_all` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `role_score_num` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `role_up` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `role_down` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `role_tpl` varchar(30) NOT NULL DEFAULT '',
  `role_jumpurl` varchar(150) NOT NULL DEFAULT '',
  `role_content` text NOT NULL,
  PRIMARY KEY (`role_id`),
  KEY `role_rid` (`role_rid`),
  KEY `role_name` (`role_name`),
  KEY `role_en` (`role_en`),
  KEY `role_letter` (`role_letter`),
  KEY `role_actor` (`role_actor`),
  KEY `role_level` (`role_level`),
  KEY `role_time` (`role_time`),
  KEY `role_time_add` (`role_time_add`),
  KEY `role_score` (`role_score`),
  KEY `role_score_all` (`role_score_all`),
  KEY `role_score_num` (`role_score_num`),
  KEY `role_up` (`role_up`),
  KEY `role_down` (`role_down`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_search_query_log` (
  `log_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `mid` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `keyword` varchar(128) NOT NULL DEFAULT '',
  `log_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`log_id`),
  KEY `idx_user_time` (`user_id`,`log_time`),
  KEY `idx_time` (`log_time`),
  KEY `idx_keyword` (`keyword`(32))
) ENGINE=InnoDB AUTO_INCREMENT=408 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='前台搜索关键词日志（热门词/用户历史）';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_seckill` (
  `seckill_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `seckill_name` varchar(100) NOT NULL DEFAULT '',
  `seckill_target_type` varchar(20) NOT NULL DEFAULT 'vip_group',
  `seckill_target_id` int(10) unsigned NOT NULL DEFAULT 0,
  `seckill_target_long` varchar(10) NOT NULL DEFAULT 'month',
  `seckill_origin_points` int(10) unsigned NOT NULL DEFAULT 0,
  `seckill_price_points` int(10) unsigned NOT NULL DEFAULT 0,
  `seckill_total` int(10) unsigned NOT NULL DEFAULT 0,
  `seckill_sold` int(10) unsigned NOT NULL DEFAULT 0,
  `seckill_per_user` int(10) unsigned NOT NULL DEFAULT 1,
  `seckill_start_time` int(10) unsigned NOT NULL DEFAULT 0,
  `seckill_end_time` int(10) unsigned NOT NULL DEFAULT 0,
  `seckill_status` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `seckill_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`seckill_id`),
  KEY `seckill_time` (`seckill_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_seckill_user` (
  `seckill_user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `seckill_id` int(10) unsigned NOT NULL DEFAULT 0,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `order_code` varchar(30) NOT NULL DEFAULT '',
  `seckill_user_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`seckill_user_id`),
  UNIQUE KEY `uk_seckill_user` (`seckill_id`,`user_id`),
  KEY `order_code` (`order_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_seo_ai_result` (
  `seo_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `seo_mid` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `seo_obj_id` int(10) unsigned NOT NULL DEFAULT 0,
  `seo_obj_uuid` char(36) NOT NULL DEFAULT '',
  `seo_title` varchar(255) NOT NULL DEFAULT '',
  `seo_keywords` varchar(500) NOT NULL DEFAULT '',
  `seo_description` varchar(500) NOT NULL DEFAULT '',
  `seo_provider` varchar(32) NOT NULL DEFAULT '',
  `seo_model` varchar(64) NOT NULL DEFAULT '',
  `seo_source_hash` char(40) NOT NULL DEFAULT '',
  `seo_error` varchar(255) NOT NULL DEFAULT '',
  `seo_status` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `seo_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `seo_time_update` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`seo_id`),
  UNIQUE KEY `seo_obj` (`seo_mid`,`seo_obj_id`),
  UNIQUE KEY `seo_obj_uuid` (`seo_mid`,`seo_obj_uuid`),
  KEY `seo_time_update` (`seo_time_update`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_seo_script` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL DEFAULT '' COMMENT '脚本名称',
  `content` text NOT NULL COMMENT '脚本内容',
  `status` tinyint(1) NOT NULL DEFAULT 1 COMMENT '状态：1=启用 0=禁用',
  `addtime` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '添加时间',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='移动端SEO统计脚本';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_share_log` (
  `share_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '用户ID',
  `share_mid` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '内容模块 1=vod 2=art 3=topic 8=actor 12=manga',
  `share_rid` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '内容ID',
  `share_platform` varchar(30) NOT NULL DEFAULT '' COMMENT '分享平台(weixin/qq/weibo/douyin/bilibili等)',
  `share_ip` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'IP',
  `share_day` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '分享日期(Ymd,用于按天去重)',
  `share_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '分享时间',
  PRIMARY KEY (`share_id`),
  UNIQUE KEY `uk_user_content_day` (`user_id`,`share_mid`,`share_rid`,`share_day`),
  KEY `share_mid_rid` (`share_mid`,`share_rid`),
  KEY `user_id` (`user_id`),
  KEY `share_time` (`share_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='内容分享日志表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_sign_log` (
  `sign_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '用户ID',
  `sign_date` date NOT NULL COMMENT '签到日期',
  `sign_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '签到时间戳',
  `sign_points` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '获得积分',
  `sign_serial_days` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '连续签到天数',
  PRIMARY KEY (`sign_id`),
  UNIQUE KEY `user_date` (`user_id`,`sign_date`),
  KEY `user_id` (`user_id`),
  KEY `sign_date` (`sign_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='签到记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_sign_milestone` (
  `milestone_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `milestone_name` varchar(100) NOT NULL DEFAULT '' COMMENT '里程碑名称',
  `milestone_days` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '所需连续签到天数',
  `milestone_points` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '奖励积分',
  `milestone_icon` varchar(255) NOT NULL DEFAULT '' COMMENT '里程碑图标',
  `milestone_desc` varchar(255) NOT NULL DEFAULT '' COMMENT '里程碑描述',
  `milestone_sort` int(10) NOT NULL DEFAULT 0 COMMENT '排序',
  `milestone_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '状态 0=禁用 1=启用',
  `milestone_time_add` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '创建时间',
  `milestone_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`milestone_id`),
  KEY `milestone_days` (`milestone_days`),
  KEY `milestone_status` (`milestone_status`),
  KEY `milestone_sort` (`milestone_sort`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='签到里程碑定义表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_sign_milestone_log` (
  `log_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '用户ID',
  `milestone_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '里程碑ID',
  `milestone_days` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '里程碑所需天数',
  `log_points` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '获得积分',
  `log_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '领取时间',
  PRIMARY KEY (`log_id`),
  UNIQUE KEY `user_milestone` (`user_id`,`milestone_id`),
  KEY `user_id` (`user_id`),
  KEY `milestone_id` (`milestone_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='签到里程碑领取记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_task` (
  `task_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_name` varchar(100) NOT NULL DEFAULT '' COMMENT '任务名称',
  `task_type` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '任务类型 1=每日任务 2=新手任务',
  `task_action` varchar(50) NOT NULL DEFAULT '' COMMENT '任务动作标识',
  `task_icon` varchar(255) NOT NULL DEFAULT '' COMMENT '任务图标',
  `task_desc` varchar(255) NOT NULL DEFAULT '' COMMENT '任务描述',
  `task_points` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '奖励积分',
  `task_target` int(10) unsigned NOT NULL DEFAULT 1 COMMENT '目标次数',
  `task_sort` int(10) NOT NULL DEFAULT 0 COMMENT '排序',
  `task_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '状态 0=禁用 1=启用',
  `task_time_add` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '创建时间',
  `task_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '更新时间',
  PRIMARY KEY (`task_id`),
  UNIQUE KEY `task_action` (`task_action`),
  KEY `task_type` (`task_type`),
  KEY `task_status` (`task_status`),
  KEY `task_sort` (`task_sort`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='任务定义表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_task_log` (
  `log_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '用户ID',
  `task_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '任务ID',
  `task_action` varchar(50) NOT NULL DEFAULT '' COMMENT '任务动作标识',
  `log_progress` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '当前进度',
  `log_status` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '状态 0=进行中 1=已完成待领取 2=已领取',
  `log_points` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '获得积分',
  `log_date` date NOT NULL COMMENT '任务日期',
  `log_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '记录时间',
  `log_claim_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '领取奖励时间',
  PRIMARY KEY (`log_id`),
  UNIQUE KEY `user_task_date` (`user_id`,`task_id`,`log_date`),
  KEY `user_id` (`user_id`),
  KEY `task_id` (`task_id`),
  KEY `log_status` (`log_status`),
  KEY `log_date` (`log_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='用户任务记录表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_today_log_360zy` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='今日更新采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_today_log_bdzy` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='今日更新采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_today_log_ffzy` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='今日更新采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_today_log_lz` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='今日更新采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_today_log_yaya` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='今日更新采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_topic` (
  `topic_id` smallint(6) unsigned NOT NULL AUTO_INCREMENT,
  `topic_name` varchar(255) NOT NULL DEFAULT '',
  `topic_en` varchar(255) NOT NULL DEFAULT '',
  `topic_sub` varchar(255) NOT NULL DEFAULT '',
  `topic_status` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `topic_sort` smallint(6) unsigned NOT NULL DEFAULT 0,
  `topic_letter` char(1) NOT NULL DEFAULT '',
  `topic_color` varchar(6) NOT NULL DEFAULT '',
  `topic_tpl` varchar(30) NOT NULL DEFAULT '',
  `topic_type` varchar(255) NOT NULL DEFAULT '',
  `topic_pic` varchar(1024) NOT NULL DEFAULT '',
  `topic_pic_thumb` varchar(1024) NOT NULL DEFAULT '',
  `topic_pic_slide` varchar(1024) NOT NULL DEFAULT '',
  `topic_key` varchar(255) NOT NULL DEFAULT '',
  `topic_des` varchar(255) NOT NULL DEFAULT '',
  `topic_title` varchar(255) NOT NULL DEFAULT '',
  `topic_blurb` varchar(255) NOT NULL DEFAULT '',
  `topic_remarks` varchar(100) NOT NULL DEFAULT '',
  `topic_level` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `topic_up` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `topic_down` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `topic_score` decimal(3,1) unsigned NOT NULL DEFAULT 0.0,
  `topic_score_all` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `topic_score_num` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `topic_hits` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `topic_hits_day` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `topic_hits_week` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `topic_hits_month` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `topic_time` int(10) unsigned NOT NULL DEFAULT 0,
  `topic_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `topic_time_hits` int(10) unsigned NOT NULL DEFAULT 0,
  `topic_time_make` int(10) unsigned NOT NULL DEFAULT 0,
  `topic_tag` varchar(255) NOT NULL DEFAULT '',
  `topic_rel_vod` text NOT NULL,
  `topic_rel_art` text NOT NULL,
  `topic_content` text NOT NULL,
  `topic_extend` text NOT NULL,
  PRIMARY KEY (`topic_id`),
  KEY `topic_sort` (`topic_sort`) USING BTREE,
  KEY `topic_level` (`topic_level`) USING BTREE,
  KEY `topic_score` (`topic_score`) USING BTREE,
  KEY `topic_score_all` (`topic_score_all`) USING BTREE,
  KEY `topic_score_num` (`topic_score_num`) USING BTREE,
  KEY `topic_hits` (`topic_hits`) USING BTREE,
  KEY `topic_hits_day` (`topic_hits_day`) USING BTREE,
  KEY `topic_hits_week` (`topic_hits_week`) USING BTREE,
  KEY `topic_hits_month` (`topic_hits_month`) USING BTREE,
  KEY `topic_time_add` (`topic_time_add`) USING BTREE,
  KEY `topic_time` (`topic_time`) USING BTREE,
  KEY `topic_time_hits` (`topic_time_hits`) USING BTREE,
  KEY `topic_name` (`topic_name`),
  KEY `topic_en` (`topic_en`),
  KEY `topic_up` (`topic_up`),
  KEY `topic_down` (`topic_down`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_tw_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `src_id` int(11) NOT NULL,
  `vod_id` int(11) NOT NULL,
  `src_type_id` int(11) DEFAULT NULL,
  `local_type_id` int(11) DEFAULT NULL,
  `vod_name` varchar(255) DEFAULT NULL,
  `add_time` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_src` (`src_id`)
) ENGINE=InnoDB AUTO_INCREMENT=295565 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_type` (
  `type_id` smallint(6) unsigned NOT NULL AUTO_INCREMENT,
  `type_name` varchar(60) NOT NULL DEFAULT '',
  `type_en` varchar(60) NOT NULL DEFAULT '',
  `type_sort` smallint(6) unsigned NOT NULL DEFAULT 0,
  `type_mid` smallint(6) unsigned NOT NULL DEFAULT 1,
  `type_pid` smallint(6) unsigned NOT NULL DEFAULT 0,
  `type_status` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `type_tpl` varchar(30) NOT NULL DEFAULT '',
  `type_tpl_list` varchar(30) NOT NULL DEFAULT '',
  `type_tpl_detail` varchar(30) NOT NULL DEFAULT '',
  `type_tpl_play` varchar(30) NOT NULL DEFAULT '',
  `type_tpl_down` varchar(30) NOT NULL DEFAULT '',
  `type_key` varchar(255) NOT NULL DEFAULT '',
  `type_des` varchar(255) NOT NULL DEFAULT '',
  `type_title` varchar(255) NOT NULL DEFAULT '',
  `type_union` varchar(255) NOT NULL DEFAULT '',
  `type_extend` text NOT NULL,
  `type_logo` varchar(255) NOT NULL DEFAULT '',
  `type_pic` varchar(1024) NOT NULL DEFAULT '',
  `type_jumpurl` varchar(150) NOT NULL DEFAULT '',
  PRIMARY KEY (`type_id`),
  KEY `type_sort` (`type_sort`) USING BTREE,
  KEY `type_pid` (`type_pid`) USING BTREE,
  KEY `type_name` (`type_name`),
  KEY `type_en` (`type_en`),
  KEY `type_mid` (`type_mid`)
) ENGINE=MyISAM AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_ulog` (
  `ulog_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0,
  `ulog_mid` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `ulog_type` tinyint(1) unsigned NOT NULL DEFAULT 1,
  `ulog_rid` int(10) unsigned NOT NULL DEFAULT 0,
  `ulog_sid` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `ulog_nid` smallint(6) unsigned NOT NULL DEFAULT 0,
  `ulog_points` smallint(6) unsigned NOT NULL DEFAULT 0,
  `ulog_point` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '已观看秒数',
  `ulog_duration` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '影片总时长(秒)',
  `ulog_time` int(10) unsigned NOT NULL DEFAULT 0,
  `ulog_touch` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '最近到访微秒序号',
  PRIMARY KEY (`ulog_id`),
  KEY `user_id` (`user_id`),
  KEY `ulog_mid` (`ulog_mid`),
  KEY `ulog_type` (`ulog_type`),
  KEY `ulog_rid` (`ulog_rid`),
  KEY `idx_user_mid_type_time` (`user_id`,`ulog_mid`,`ulog_type`,`ulog_time`),
  KEY `idx_read_chapter` (`user_id`,`ulog_mid`,`ulog_type`,`ulog_rid`,`ulog_sid`,`ulog_nid`)
) ENGINE=MyISAM AUTO_INCREMENT=6976 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_user` (
  `user_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `group_id` varchar(255) NOT NULL DEFAULT '0' COMMENT '会员组ID,多个用逗号分隔',
  `user_name` varchar(30) NOT NULL DEFAULT '',
  `user_pwd` varchar(255) NOT NULL DEFAULT '',
  `user_nick_name` varchar(30) NOT NULL DEFAULT '',
  `user_qq` varchar(16) NOT NULL DEFAULT '',
  `user_email` varchar(30) NOT NULL DEFAULT '',
  `user_phone` varchar(16) NOT NULL DEFAULT '',
  `user_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `user_portrait` varchar(100) NOT NULL DEFAULT '',
  `user_portrait_thumb` varchar(100) NOT NULL DEFAULT '',
  `user_openid_qq` varchar(40) NOT NULL DEFAULT '',
  `user_openid_weixin` varchar(40) NOT NULL DEFAULT '',
  `user_question` varchar(255) NOT NULL DEFAULT '',
  `user_answer` varchar(255) NOT NULL DEFAULT '',
  `user_points` int(10) unsigned NOT NULL DEFAULT 0,
  `user_points_froze` int(10) unsigned NOT NULL DEFAULT 0,
  `user_down_quota` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '下载额度',
  `user_reg_time` int(10) unsigned NOT NULL DEFAULT 0,
  `user_reg_ip` int(10) unsigned NOT NULL DEFAULT 0,
  `user_login_time` int(10) unsigned NOT NULL DEFAULT 0,
  `user_login_ip` int(10) unsigned NOT NULL DEFAULT 0,
  `user_last_login_time` int(10) unsigned NOT NULL DEFAULT 0,
  `user_last_login_ip` int(10) unsigned NOT NULL DEFAULT 0,
  `user_login_num` smallint(6) unsigned NOT NULL DEFAULT 0,
  `user_extend` smallint(6) unsigned NOT NULL DEFAULT 0,
  `user_random` varchar(32) NOT NULL DEFAULT '',
  `user_end_time` int(10) unsigned NOT NULL DEFAULT 0,
  `user_pid` int(10) unsigned NOT NULL DEFAULT 0,
  `user_pid_2` int(10) unsigned NOT NULL DEFAULT 0,
  `user_pid_3` int(10) unsigned NOT NULL DEFAULT 0,
  `user_invite_code` varchar(20) NOT NULL DEFAULT '' COMMENT '邀请码',
  `user_invite_count` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '邀请人数',
  `user_invite_reward_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '最后一次发放奖励时间',
  `user_invite_reward_level` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '已发放奖励档次(避免重复发放)',
  `user_app_token` varchar(64) NOT NULL DEFAULT '',
  PRIMARY KEY (`user_id`),
  KEY `user_invite_code` (`user_invite_code`),
  KEY `type_id` (`group_id`) USING BTREE,
  KEY `user_name` (`user_name`),
  KEY `user_reg_time` (`user_reg_time`),
  KEY `idx_user_invite_code` (`user_invite_code`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_user_access_log` (
  `log_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '用户ID，0=未登录',
  `user_name` varchar(60) NOT NULL DEFAULT '' COMMENT '登录/失败尝试的账号名',
  `log_action` varchar(20) NOT NULL DEFAULT '' COMMENT '事件:login/login_fail/register/play/down/fav/want/buy/api_token/comment',
  `log_mid` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT '模块ID',
  `log_rid` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '内容ID',
  `log_ip` varchar(45) NOT NULL DEFAULT '' COMMENT '来源IP(匿名化后为/24网段)',
  `log_ip_long` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'IPv4的ip2long,匿名化后置0',
  `log_ua` varchar(255) NOT NULL DEFAULT '' COMMENT '原始UA(截断),匿名化后清空',
  `log_ua_hash` char(32) NOT NULL DEFAULT '' COMMENT 'UA指纹md5,用于关联比对',
  `log_device` varchar(20) NOT NULL DEFAULT '' COMMENT '解析设备类型',
  `log_os` varchar(30) NOT NULL DEFAULT '' COMMENT '解析操作系统',
  `log_browser` varchar(30) NOT NULL DEFAULT '' COMMENT '解析浏览器',
  `log_path` varchar(255) NOT NULL DEFAULT '' COMMENT '请求路径',
  `log_anonymized` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否已匿名化',
  `log_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '记录时间',
  PRIMARY KEY (`log_id`),
  KEY `idx_user_time` (`user_id`,`log_time`),
  KEY `idx_ip_time` (`log_ip`,`log_time`),
  KEY `idx_uahash_time` (`log_ua_hash`,`log_time`),
  KEY `idx_action_time` (`log_action`,`log_time`),
  KEY `idx_time` (`log_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='用户访问风控日志(IP/UA)';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_user_follow` (
  `follow_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '关注者(发起关注的用户)',
  `follow_uid` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '被关注者',
  `follow_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '状态 0=已取消 1=正常',
  `follow_mutual` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否互关 0=否 1=是',
  `follow_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '关注时间',
  PRIMARY KEY (`follow_id`),
  UNIQUE KEY `uk_user_follow` (`user_id`,`follow_uid`),
  KEY `follow_uid` (`follow_uid`),
  KEY `follow_status` (`follow_status`),
  KEY `follow_time` (`follow_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='用户关注关系表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_user_pm` (
  `pm_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `from_uid` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '发信人',
  `to_uid` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '收信人',
  `pm_content` varchar(500) NOT NULL DEFAULT '' COMMENT '私信内容',
  `pm_ip` int(10) unsigned NOT NULL DEFAULT 0 COMMENT 'IP',
  `pm_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '发送时间',
  `pm_read` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '是否已读 0=未读 1=已读',
  `pm_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '状态 0=禁用 1=正常',
  PRIMARY KEY (`pm_id`),
  KEY `idx_to_read_time` (`to_uid`,`pm_read`,`pm_time`),
  KEY `from_uid` (`from_uid`),
  KEY `pm_time` (`pm_time`),
  KEY `pm_status` (`pm_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='用户私信表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_user_profile` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '用户ID',
  `prefer_types` varchar(500) NOT NULL DEFAULT '' COMMENT '偏好分类 JSON [{type_id,w}] Top-N',
  `prefer_tags` varchar(1000) NOT NULL DEFAULT '' COMMENT '偏好标签 JSON Top-N',
  `avg_completion_rate` decimal(5,4) NOT NULL DEFAULT 0.0000 COMMENT '平均完播率 0-1',
  `watch_cnt_window` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '窗口内播放次数',
  `pay_amount_window` decimal(10,2) NOT NULL DEFAULT 0.00 COMMENT '窗口内消费金额',
  `activity_level` tinyint(1) NOT NULL DEFAULT 0 COMMENT '活跃度 0沉睡 1低 2中 3高',
  `last_active_time` int(10) NOT NULL DEFAULT 0 COMMENT '最后活跃时间戳',
  `calc_date` date NOT NULL DEFAULT '1970-01-01' COMMENT '计算日期',
  `time_add` int(10) NOT NULL DEFAULT 0,
  `time_update` int(10) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_user` (`user_id`),
  KEY `idx_activity` (`activity_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='用户画像';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_visit` (
  `visit_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT 0,
  `visit_ip` int(10) unsigned NOT NULL DEFAULT 0,
  `visit_ly` varchar(100) NOT NULL DEFAULT '',
  `visit_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`visit_id`),
  KEY `user_id` (`user_id`),
  KEY `visit_time` (`visit_time`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_vod` (
  `vod_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type_id` smallint(6) NOT NULL DEFAULT 0,
  `type_id_1` smallint(6) unsigned NOT NULL DEFAULT 0,
  `group_id` smallint(6) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `vod_sub` varchar(255) NOT NULL DEFAULT '',
  `vod_en` varchar(255) NOT NULL DEFAULT '',
  `vod_status` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '0待审 1已审 2驳回 3草稿 4定时',
  `vod_audit_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '审核备注(驳回理由)',
  `vod_letter` char(1) NOT NULL DEFAULT '',
  `vod_color` varchar(6) NOT NULL DEFAULT '',
  `vod_tag` varchar(100) NOT NULL DEFAULT '',
  `vod_class` varchar(255) NOT NULL DEFAULT '',
  `vod_pic` varchar(1024) NOT NULL DEFAULT '',
  `vod_pic_thumb` varchar(1024) NOT NULL DEFAULT '',
  `vod_pic_slide` varchar(1024) NOT NULL DEFAULT '',
  `vod_pic_original` varchar(1024) NOT NULL DEFAULT '',
  `vod_pic_screenshot` text DEFAULT NULL,
  `vod_actor` varchar(255) NOT NULL DEFAULT '',
  `vod_director` varchar(255) NOT NULL DEFAULT '',
  `vod_writer` varchar(100) NOT NULL DEFAULT '',
  `vod_behind` varchar(100) NOT NULL DEFAULT '',
  `vod_blurb` varchar(255) NOT NULL DEFAULT '',
  `vod_remarks` varchar(100) NOT NULL DEFAULT '',
  `vod_pubdate` varchar(100) NOT NULL DEFAULT '',
  `vod_publish_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '定时上架时间戳',
  `vod_total` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `vod_serial` varchar(20) NOT NULL DEFAULT '0',
  `vod_tv` varchar(30) NOT NULL DEFAULT '',
  `vod_weekday` varchar(30) NOT NULL DEFAULT '',
  `vod_area` varchar(20) NOT NULL DEFAULT '',
  `vod_lang` varchar(10) NOT NULL DEFAULT '',
  `vod_year` varchar(10) NOT NULL DEFAULT '',
  `vod_version` varchar(30) NOT NULL DEFAULT '',
  `vod_state` varchar(30) NOT NULL DEFAULT '',
  `vod_author` varchar(60) NOT NULL DEFAULT '',
  `vod_jumpurl` varchar(150) NOT NULL DEFAULT '',
  `vod_tpl` varchar(30) NOT NULL DEFAULT '',
  `vod_tpl_play` varchar(30) NOT NULL DEFAULT '',
  `vod_tpl_down` varchar(30) NOT NULL DEFAULT '',
  `vod_isend` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `vod_lock` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `vod_level` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `vod_copyright` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `vod_points` smallint(6) unsigned NOT NULL DEFAULT 0,
  `vod_points_play` smallint(6) unsigned NOT NULL DEFAULT 0,
  `vod_points_down` smallint(6) unsigned NOT NULL DEFAULT 0,
  `vod_hits` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `vod_hits_day` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `vod_hits_week` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `vod_hits_month` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `vod_duration` varchar(10) NOT NULL DEFAULT '',
  `vod_up` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `vod_down` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `vod_score` decimal(3,1) unsigned NOT NULL DEFAULT 0.0,
  `vod_score_all` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `vod_score_num` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `vod_time` int(10) unsigned NOT NULL DEFAULT 0,
  `vod_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `vod_time_hits` int(10) unsigned NOT NULL DEFAULT 0,
  `vod_time_make` int(10) unsigned NOT NULL DEFAULT 0,
  `vod_recycle_time` int(10) unsigned NOT NULL DEFAULT 0,
  `vod_check_state` tinyint(1) unsigned NOT NULL DEFAULT 0 COMMENT '资源检测 0未检测 1正常 2失败 3已自动停用',
  `vod_check_reason` varchar(255) NOT NULL DEFAULT '' COMMENT '资源检测原因',
  `vod_check_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '资源检测时间',
  `vod_trysee` smallint(6) unsigned NOT NULL DEFAULT 0,
  `vod_douban_id` int(10) unsigned NOT NULL DEFAULT 0,
  `vod_douban_score` decimal(3,1) unsigned NOT NULL DEFAULT 0.0,
  `vod_reurl` varchar(255) NOT NULL DEFAULT '',
  `vod_rel_vod` varchar(255) NOT NULL DEFAULT '',
  `vod_rel_art` varchar(255) NOT NULL DEFAULT '',
  `vod_pwd` varchar(10) NOT NULL DEFAULT '',
  `vod_pwd_url` varchar(255) NOT NULL DEFAULT '',
  `vod_pwd_play` varchar(10) NOT NULL DEFAULT '',
  `vod_pwd_play_url` varchar(255) NOT NULL DEFAULT '',
  `vod_pwd_down` varchar(10) NOT NULL DEFAULT '',
  `vod_pwd_down_url` varchar(255) NOT NULL DEFAULT '',
  `vod_content` mediumtext NOT NULL,
  `vod_play_from` varchar(255) NOT NULL DEFAULT '',
  `vod_play_server` varchar(255) NOT NULL DEFAULT '',
  `vod_play_note` mediumtext NOT NULL,
  `vod_play_url` mediumtext NOT NULL,
  `vod_down_from` varchar(255) NOT NULL DEFAULT '',
  `vod_down_server` varchar(255) NOT NULL DEFAULT '',
  `vod_down_note` varchar(255) NOT NULL DEFAULT '',
  `vod_down_url` mediumtext NOT NULL,
  `vod_plot` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `vod_plot_name` mediumtext NOT NULL,
  `vod_plot_detail` mediumtext NOT NULL,
  `vod_share_count` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '分享次数',
  PRIMARY KEY (`vod_id`),
  KEY `type_id` (`type_id`) USING BTREE,
  KEY `type_id_1` (`type_id_1`) USING BTREE,
  KEY `vod_level` (`vod_level`) USING BTREE,
  KEY `vod_hits` (`vod_hits`) USING BTREE,
  KEY `vod_letter` (`vod_letter`) USING BTREE,
  KEY `vod_name` (`vod_name`) USING BTREE,
  KEY `vod_year` (`vod_year`) USING BTREE,
  KEY `vod_area` (`vod_area`) USING BTREE,
  KEY `vod_lang` (`vod_lang`) USING BTREE,
  KEY `vod_tag` (`vod_tag`) USING BTREE,
  KEY `vod_class` (`vod_class`) USING BTREE,
  KEY `vod_lock` (`vod_lock`) USING BTREE,
  KEY `vod_up` (`vod_up`) USING BTREE,
  KEY `vod_down` (`vod_down`) USING BTREE,
  KEY `vod_en` (`vod_en`) USING BTREE,
  KEY `vod_hits_day` (`vod_hits_day`) USING BTREE,
  KEY `vod_hits_week` (`vod_hits_week`) USING BTREE,
  KEY `vod_hits_month` (`vod_hits_month`) USING BTREE,
  KEY `vod_plot` (`vod_plot`) USING BTREE,
  KEY `vod_points_play` (`vod_points_play`) USING BTREE,
  KEY `vod_points_down` (`vod_points_down`) USING BTREE,
  KEY `group_id` (`group_id`) USING BTREE,
  KEY `vod_time_add` (`vod_time_add`) USING BTREE,
  KEY `vod_time` (`vod_time`) USING BTREE,
  KEY `vod_publish_time` (`vod_publish_time`) USING BTREE,
  KEY `vod_time_make` (`vod_time_make`) USING BTREE,
  KEY `vod_check_state` (`vod_check_state`),
  KEY `vod_actor` (`vod_actor`) USING BTREE,
  KEY `vod_director` (`vod_director`) USING BTREE,
  KEY `vod_score_all` (`vod_score_all`) USING BTREE,
  KEY `vod_score_num` (`vod_score_num`) USING BTREE,
  KEY `vod_total` (`vod_total`) USING BTREE,
  KEY `vod_score` (`vod_score`) USING BTREE,
  KEY `vod_version` (`vod_version`),
  KEY `vod_state` (`vod_state`),
  KEY `vod_isend` (`vod_isend`),
  KEY `idx_status_time_add` (`vod_status`,`vod_time_add`),
  KEY `idx_tst` (`type_id`,`vod_status`,`vod_time_add`,`vod_id`),
  KEY `idx_tsh` (`type_id`,`vod_status`,`vod_hits`,`vod_id`)
) ENGINE=MyISAM AUTO_INCREMENT=457137 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_vod_audit_rule` (
  `rule_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `rule_name` varchar(100) NOT NULL DEFAULT '' COMMENT '规则名称',
  `rule_type` varchar(20) NOT NULL DEFAULT 'title_keyword' COMMENT 'title_keyword|pic_empty|pic_invalid',
  `rule_pattern` varchar(500) NOT NULL DEFAULT '' COMMENT '关键词(每行或|分隔)',
  `rule_action` tinyint(1) unsigned NOT NULL DEFAULT 2 COMMENT '0待审 1通过 2驳回',
  `rule_remark` varchar(255) NOT NULL DEFAULT '' COMMENT '命中时写入的审核备注',
  `rule_status` tinyint(1) unsigned NOT NULL DEFAULT 1 COMMENT '0禁用 1启用',
  `rule_sort` int(10) NOT NULL DEFAULT 0,
  `rule_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `rule_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`rule_id`),
  KEY `rule_status` (`rule_status`),
  KEY `rule_sort` (`rule_sort`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='视频审核自动规则';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_vod_hit` (
  `vod_id` int(10) unsigned NOT NULL,
  `cnt` int(10) unsigned NOT NULL DEFAULT 0,
  `synced` int(10) unsigned NOT NULL DEFAULT 0,
  `last_ts` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`vod_id`),
  KEY `idx_last` (`last_ts`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_vod_linebak_dytt` (
  `vod_id` int(10) unsigned NOT NULL,
  `vod_play_from` varchar(512) NOT NULL DEFAULT '',
  `vod_play_url` mediumtext DEFAULT NULL,
  `vod_play_server` varchar(512) NOT NULL DEFAULT '',
  `vod_play_note` mediumtext DEFAULT NULL,
  `bak_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`vod_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='并线前原线路备份';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_vod_linebak_yyzy_today` (
  `vod_id` int(10) unsigned NOT NULL,
  `vod_play_from` varchar(512) NOT NULL DEFAULT '',
  `vod_play_url` mediumtext DEFAULT NULL,
  `vod_play_server` varchar(512) NOT NULL DEFAULT '',
  `vod_play_note` mediumtext DEFAULT NULL,
  `bak_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`vod_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='yyzy今日更新前原线路备份';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_vod_play_fail` (
  `fail_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '影片ID',
  `vod_sid` tinyint(3) unsigned NOT NULL DEFAULT 0 COMMENT '线路序号(第几个播放源)',
  `vod_nid` smallint(6) unsigned NOT NULL DEFAULT 0 COMMENT '集数序号(0=整条线路)',
  `play_from` varchar(30) NOT NULL DEFAULT '' COMMENT '播放器标识(dplayer/videojs等)',
  `vod_name` varchar(255) NOT NULL DEFAULT '' COMMENT '影片名称(冗余,便于后台列表显示)',
  `fail_count` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '累计失败次数',
  `switch_count` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '成功切换到下一线路次数',
  `first_fail_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '首次失败时间',
  `last_fail_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '最近失败时间',
  `last_fail_ip` varchar(45) NOT NULL DEFAULT '' COMMENT '最近失败IP',
  PRIMARY KEY (`fail_id`),
  UNIQUE KEY `uk_vod_sid_nid` (`vod_id`,`vod_sid`,`vod_nid`),
  KEY `fail_count` (`fail_count`),
  KEY `last_fail_time` (`last_fail_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='视频线路播放失败统计';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_vod_search` (
  `search_key` char(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT '搜索键（关键词md5）',
  `search_word` varchar(128) NOT NULL COMMENT '搜索关键词',
  `search_field` varchar(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT '搜索字段名（可有多个，用|分隔）',
  `search_hit_count` bigint(20) unsigned NOT NULL DEFAULT 0 COMMENT '搜索命中次数',
  `search_last_hit_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '最近命中时间',
  `search_update_time` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '添加时间',
  `search_result_count` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '结果Id数量',
  `search_result_ids` mediumtext CHARACTER SET ascii COLLATE ascii_bin NOT NULL COMMENT '搜索结果Id列表，英文半角逗号分隔',
  PRIMARY KEY (`search_key`),
  KEY `search_field` (`search_field`),
  KEY `search_update_time` (`search_update_time`),
  KEY `search_hit_count` (`search_hit_count`),
  KEY `search_last_hit_time` (`search_last_hit_time`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='vod搜索缓存表';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_vod_sidx` (
  `vod_id` int(10) unsigned NOT NULL,
  `vod_status` tinyint(4) NOT NULL DEFAULT 0,
  `vod_recycle_time` int(10) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `vod_en` varchar(255) NOT NULL DEFAULT '',
  `vod_sub` varchar(255) NOT NULL DEFAULT '',
  PRIMARY KEY (`vod_id`),
  KEY `idx_name` (`vod_name`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_vod_typebak` (
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0,
  `type_id` smallint(6) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_website` (
  `website_id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `type_id_1` smallint(5) unsigned NOT NULL DEFAULT 0,
  `website_name` varchar(60) NOT NULL DEFAULT '',
  `website_sub` varchar(255) NOT NULL DEFAULT '',
  `website_en` varchar(255) NOT NULL DEFAULT '',
  `website_status` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `website_letter` char(1) NOT NULL DEFAULT '',
  `website_color` varchar(6) NOT NULL DEFAULT '',
  `website_lock` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `website_sort` int(10) NOT NULL DEFAULT 0,
  `website_jumpurl` varchar(255) NOT NULL DEFAULT '',
  `website_pic` varchar(1024) NOT NULL DEFAULT '',
  `website_pic_screenshot` text DEFAULT NULL,
  `website_logo` varchar(255) NOT NULL DEFAULT '',
  `website_area` varchar(20) NOT NULL DEFAULT '',
  `website_lang` varchar(10) NOT NULL DEFAULT '',
  `website_level` tinyint(1) unsigned NOT NULL DEFAULT 0,
  `website_time` int(10) unsigned NOT NULL DEFAULT 0,
  `website_time_add` int(10) unsigned NOT NULL DEFAULT 0,
  `website_time_hits` int(10) unsigned NOT NULL DEFAULT 0,
  `website_time_make` int(10) unsigned NOT NULL DEFAULT 0,
  `website_time_referer` int(10) unsigned NOT NULL DEFAULT 0,
  `website_hits` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_hits_day` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_hits_week` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_hits_month` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_score` decimal(3,1) unsigned NOT NULL DEFAULT 0.0,
  `website_score_all` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_score_num` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_up` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_down` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_referer` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_referer_day` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_referer_week` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_referer_month` mediumint(8) unsigned NOT NULL DEFAULT 0,
  `website_tag` varchar(100) NOT NULL DEFAULT '',
  `website_class` varchar(255) NOT NULL DEFAULT '',
  `website_remarks` varchar(100) NOT NULL DEFAULT '',
  `website_tpl` varchar(30) NOT NULL DEFAULT '',
  `website_blurb` varchar(255) NOT NULL DEFAULT '',
  `website_content` mediumtext NOT NULL,
  PRIMARY KEY (`website_id`),
  KEY `type_id` (`type_id`),
  KEY `type_id_1` (`type_id_1`),
  KEY `website_name` (`website_name`),
  KEY `website_en` (`website_en`),
  KEY `website_letter` (`website_letter`),
  KEY `website_sort` (`website_sort`),
  KEY `website_lock` (`website_lock`),
  KEY `website_time` (`website_time`),
  KEY `website_time_add` (`website_time_add`),
  KEY `website_time_referer` (`website_time_referer`),
  KEY `website_hits` (`website_hits`),
  KEY `website_hits_day` (`website_hits_day`),
  KEY `website_hits_week` (`website_hits_week`),
  KEY `website_hits_month` (`website_hits_month`),
  KEY `website_time_make` (`website_time_make`),
  KEY `website_score` (`website_score`),
  KEY `website_score_all` (`website_score_all`),
  KEY `website_score_num` (`website_score_num`),
  KEY `website_up` (`website_up`),
  KEY `website_down` (`website_down`),
  KEY `website_level` (`website_level`),
  KEY `website_tag` (`website_tag`),
  KEY `website_class` (`website_class`),
  KEY `website_referer` (`website_referer`),
  KEY `website_referer_day` (`website_referer_day`),
  KEY `website_referer_week` (`website_referer_week`),
  KEY `website_referer_month` (`website_referer_month`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_xgzy_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='XGZY西瓜资源采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_yaya_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='鸭鸭资源采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mac_yyzy_log` (
  `src_id` int(10) unsigned NOT NULL COMMENT '源站vod_id',
  `vod_id` int(10) unsigned NOT NULL DEFAULT 0 COMMENT '本地vod_id',
  `src_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `local_type_id` smallint(5) unsigned NOT NULL DEFAULT 0,
  `vod_name` varchar(255) NOT NULL DEFAULT '',
  `add_time` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`src_id`),
  KEY `vod_id` (`vod_id`),
  KEY `local_type_id` (`local_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci COMMENT='yyzy资源采集记录';
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
