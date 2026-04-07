<?php
// /mail-tracking/setup.php

$host = 'localhost';
$user = 'wuliu';
$pass = 'erRbcKcatPhSK32h';
$dbname = 'wuliu';

$conn = new mysqli($host, $user, $pass);
if ($conn->connect_error) {
    die("连接失败: " . $conn->connect_error);
}

// 创建数据库
$conn->query("CREATE DATABASE IF NOT EXISTS `{$dbname}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->select_db($dbname);
$conn->set_charset('utf8mb4');

// 创建包裹表
$conn->query("
    CREATE TABLE IF NOT EXISTS `packages` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `tracking_no` VARCHAR(30) NOT NULL UNIQUE,
        `sender_name` VARCHAR(50) NOT NULL,
        `sender_phone` VARCHAR(20) NOT NULL,
        `sender_address` VARCHAR(200) NOT NULL,
        `receiver_name` VARCHAR(50) NOT NULL,
        `receiver_phone` VARCHAR(20) NOT NULL,
        `receiver_address` VARCHAR(200) NOT NULL,
        `weight` DECIMAL(10,2) DEFAULT 0,
        `service_type` VARCHAR(30) DEFAULT 'standard',
        `status` VARCHAR(20) DEFAULT 'created',
        `remarks` TEXT,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_tracking_no` (`tracking_no`),
        INDEX `idx_status` (`status`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// 创建物流轨迹表
$conn->query("
    CREATE TABLE IF NOT EXISTS `tracking_history` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `package_id` INT NOT NULL,
        `status` VARCHAR(20) NOT NULL,
        `location` VARCHAR(100) NOT NULL,
        `description` VARCHAR(500) NOT NULL,
        `operator` VARCHAR(50) DEFAULT '系统',
        `event_time` DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX `idx_package_id` (`package_id`),
        FOREIGN KEY (`package_id`) REFERENCES `packages`(`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
");

// 插入演示数据
$packages = [
    [
        'tracking_no' => 'ML20240101DEMO01',
        'sender_name' => '张三',
        'sender_phone' => '13800138001',
        'sender_address' => '北京市朝阳区建国门外大街1号',
        'receiver_name' => '李四',
        'receiver_phone' => '13900139001',
        'receiver_address' => '上海市浦东新区陆家嘴环路1000号',
        'weight' => 2.5,
        'service_type' => 'express',
        'status' => 'delivered',
        'remarks' => '易碎品，请轻拿轻放',
    ],
    [
        'tracking_no' => 'ML20240101DEMO02',
        'sender_name' => '王五',
        'sender_phone' => '13700137001',
        'sender_address' => '广州市天河区天河路100号',
        'receiver_name' => '赵六',
        'receiver_phone' => '13600136001',
        'receiver_address' => '深圳市南山区科技园南区',
        'weight' => 5.0,
        'service_type' => 'standard',
        'status' => 'in_transit',
        'remarks' => '',
    ],
    [
        'tracking_no' => 'ML20240101DEMO03',
        'sender_name' => '孙七',
        'sender_phone' => '13500135001',
        'sender_address' => '成都市武侯区天府大道北段1700号',
        'receiver_name' => '周八',
        'receiver_phone' => '13400134001',
        'receiver_address' => '重庆市渝中区解放碑步行街',
        'weight' => 1.2,
        'service_type' => 'economy',
        'status' => 'out_delivery',
        'remarks' => '请联系收件人预约送货时间',
    ],
];

$trackingHistory = [
    'ML20240101DEMO01' => [
        ['in_transit', '上海浦东分拨中心', '快件已到达上海浦东分拨中心', '2024-01-05 14:30:00'],
        ['arrived', '上海浦东新区派送站', '快件已到达派送站，即将安排派送', '2024-01-05 09:15:00'],
        ['out_delivery', '上海浦东新区', '快件正在派送中，派送员：陈师傅，电话：13800000001', '2024-01-05 10:20:00'],
        ['delivered', '上海市浦东新区陆家嘴环路1000号', '快件已签收，签收人：李四本人', '2024-01-05 16:45:00'],
        ['in_transit', '北京首都机场转运中心', '快件已发出，正在运输中', '2024-01-03 22:10:00'],
        ['collected', '北京市朝阳区建国门外大街1号', '快件已揽收，揽收员：王师傅', '2024-01-03 15:00:00'],
        ['created', '北京朝阳营业部', '运单已创建', '2024-01-03 10:00:00'],
    ],
    'ML20240101DEMO02' => [
        ['created', '广州天河营业部', '运单已创建', '2024-01-04 09:00:00'],
        ['collected', '广州市天河区天河路100号', '快件已揽收', '2024-01-04 11:30:00'],
        ['in_transit', '广州转运中心', '快件已到达广州转运中心，正在分拣', '2024-01-04 16:00:00'],
        ['in_transit', '广深高速公路途中', '快件正在运输中', '2024-01-04 20:00:00'],
    ],
    'ML20240101DEMO03' => [
        ['created', '成都武侯营业部', '运单已创建', '2024-01-05 08:00:00'],
        ['collected', '成都市武侯区天府大道北段1700号', '快件已揽收', '2024-01-05 10:00:00'],
        ['in_transit', '成都转运中心', '快件已到达成都转运中心', '2024-01-05 14:00:00'],
        ['in_transit', '成渝高速公路途中', '快件正在运往重庆途中', '2024-01-05 18:00:00'],
        ['arrived', '重庆渝中区派送站', '快件已到达重庆渝中区派送站', '2024-01-06 08:30:00'],
        ['out_delivery', '重庆市渝中区', '快件正在派送中，请保持电话畅通', '2024-01-06 10:00:00'],
    ],
];

foreach ($packages as $pkg) {
    $checkStmt = $conn->prepare("SELECT id FROM packages WHERE tracking_no = ?");
    $checkStmt->bind_param('s', $pkg['tracking_no']);
    $checkStmt->execute();
    if ($checkStmt->get_result()->num_rows > 0) continue;

    $stmt = $conn->prepare(
        "INSERT INTO packages 
         (tracking_no, sender_name, sender_phone, sender_address, 
          receiver_name, receiver_phone, receiver_address, 
          weight, service_type, status, remarks) 
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    $stmt->bind_param(
        'sssssssssss',
        $pkg['tracking_no'], $pkg['sender_name'], $pkg['sender_phone'],
        $pkg['sender_address'], $pkg['receiver_name'], $pkg['receiver_phone'],
        $pkg['receiver_address'], $pkg['weight'], $pkg['service_type'],
        $pkg['status'], $pkg['remarks']
    );
    $stmt->execute();
    $packageId = $conn->insert_id;

    if (isset($trackingHistory[$pkg['tracking_no']])) {
        foreach ($trackingHistory[$pkg['tracking_no']] as $event) {
            $histStmt = $conn->prepare(
                "INSERT INTO tracking_history (package_id, status, location, description, event_time) 
                 VALUES (?, ?, ?, ?, ?)"
            );
            $histStmt->bind_param('issss', $packageId, $event[0], $event[1], $event[2], $event[3]);
            $histStmt->execute();
        }
    }
}

echo "✅ 数据库初始化成功！<br>";
echo "演示运单号：<br>";
echo "- ML20240101DEMO01（已签收）<br>";
echo "- ML20240101DEMO02（运输中）<br>";
echo "- ML20240101DEMO03（派送中）<br>";
echo '<br><a href="index.php">前往查询页面</a> | <a href="admin.php">前往管理后台</a>';
$conn->close();
