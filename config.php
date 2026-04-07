<?php
// /mail-tracking/config.php

define('DB_HOST', 'localhost');
define('DB_USER', 'wuliu');
define('DB_PASS', 'erRbcKcatPhSK32h');
define('DB_NAME', 'wuliu');
define('SITE_NAME', '邮件物流查询系统');
define('SITE_VERSION', '1.0.0');

// 时区设置
date_default_timezone_set('Asia/Shanghai');

// 物流状态定义
define('STATUS_LIST', [
    'created'       => '已创建',
    'collected'     => '已揽件',
    'in_transit'    => '运输中',
    'arrived'       => '已到达',
    'out_delivery'  => '派送中',
    'delivered'     => '已签收',
    'failed'        => '派送失败',
    'returned'      => '已退回',
    'exception'     => '异常',
]);

// 状态对应颜色
define('STATUS_COLORS', [
    'created'       => '#6c757d',
    'collected'     => '#17a2b8',
    'in_transit'    => '#007bff',
    'arrived'       => '#fd7e14',
    'out_delivery'  => '#ffc107',
    'delivered'     => '#28a745',
    'failed'        => '#dc3545',
    'returned'      => '#6c757d',
    'exception'     => '#dc3545',
]);
