<?php
// /mail-tracking/database.php

require_once 'config.php';

class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        if ($this->conn->connect_error) {
            die(json_encode(['error' => '数据库连接失败: ' . $this->conn->connect_error]));
        }
        $this->conn->set_charset('utf8mb4');
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConn() {
        return $this->conn;
    }

    // 获取包裹信息
    public function getPackage($trackingNo) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM packages WHERE tracking_no = ? LIMIT 1"
        );
        $stmt->bind_param('s', $trackingNo);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // 获取物流轨迹
    public function getTrackingHistory($packageId) {
        $stmt = $this->conn->prepare(
            "SELECT * FROM tracking_history 
             WHERE package_id = ? 
             ORDER BY event_time DESC"
        );
        $stmt->bind_param('i', $packageId);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // 获取所有包裹（管理后台）
    public function getAllPackages($page = 1, $limit = 20, $search = '') {
        $offset = ($page - 1) * $limit;
        $searchParam = "%{$search}%";

        if ($search) {
            $stmt = $this->conn->prepare(
                "SELECT * FROM packages 
                 WHERE tracking_no LIKE ? OR sender_name LIKE ? OR receiver_name LIKE ?
                 ORDER BY created_at DESC LIMIT ? OFFSET ?"
            );
            $stmt->bind_param('sssii', $searchParam, $searchParam, $searchParam, $limit, $offset);
        } else {
            $stmt = $this->conn->prepare(
                "SELECT * FROM packages ORDER BY created_at DESC LIMIT ? OFFSET ?"
            );
            $stmt->bind_param('ii', $limit, $offset);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_all(MYSQLI_ASSOC);
    }

    // 获取包裹总数
    public function getPackageCount($search = '') {
        if ($search) {
            $searchParam = "%{$search}%";
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) as count FROM packages 
                 WHERE tracking_no LIKE ? OR sender_name LIKE ? OR receiver_name LIKE ?"
            );
            $stmt->bind_param('sss', $searchParam, $searchParam, $searchParam);
        } else {
            $stmt = $this->conn->prepare("SELECT COUNT(*) as count FROM packages");
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        return $row['count'];
    }

    // 创建包裹
    public function createPackage($data) {
        $stmt = $this->conn->prepare(
            "INSERT INTO packages 
             (tracking_no, sender_name, sender_phone, sender_address, 
              receiver_name, receiver_phone, receiver_address, 
              weight, service_type, status, remarks) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'sssssssssss',
            $data['tracking_no'],
            $data['sender_name'],
            $data['sender_phone'],
            $data['sender_address'],
            $data['receiver_name'],
            $data['receiver_phone'],
            $data['receiver_address'],
            $data['weight'],
            $data['service_type'],
            $data['status'],
            $data['remarks']
        );
        if ($stmt->execute()) {
            return $this->conn->insert_id;
        }
        return false;
    }

    // 添加物流轨迹
    public function addTrackingEvent($packageId, $status, $location, $description, $operator = '系统') {
        $stmt = $this->conn->prepare(
            "INSERT INTO tracking_history 
             (package_id, status, location, description, operator, event_time) 
             VALUES (?, ?, ?, ?, ?, NOW())"
        );
        $stmt->bind_param('issss', $packageId, $status, $location, $description, $operator);
        return $stmt->execute();
    }

    // 更新包裹状态
    public function updatePackageStatus($packageId, $status) {
        $stmt = $this->conn->prepare(
            "UPDATE packages SET status = ?, updated_at = NOW() WHERE id = ?"
        );
        $stmt->bind_param('si', $status, $packageId);
        return $stmt->execute();
    }

    // 删除包裹
    public function deletePackage($packageId) {
        $stmt = $this->conn->prepare("DELETE FROM tracking_history WHERE package_id = ?");
        $stmt->bind_param('i', $packageId);
        $stmt->execute();

        $stmt = $this->conn->prepare("DELETE FROM packages WHERE id = ?");
        $stmt->bind_param('i', $packageId);
        return $stmt->execute();
    }

    // 获取统计数据
    public function getStatistics() {
        $stats = [];
        $statusList = array_keys(STATUS_LIST);

        foreach ($statusList as $status) {
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) as count FROM packages WHERE status = ?"
            );
            $stmt->bind_param('s', $status);
            $stmt->execute();
            $result = $stmt->get_result();
            $row = $result->fetch_assoc();
            $stats[$status] = $row['count'];
        }

        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM packages");
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stats['total'] = $row['total'];

        return $stats;
    }

    // 生成唯一运单号
    public function generateTrackingNo() {
        do {
            $trackingNo = 'ML' . date('Ymd') . strtoupper(substr(md5(uniqid()), 0, 8));
            $existing = $this->getPackage($trackingNo);
        } while ($existing);
        return $trackingNo;
    }
}
