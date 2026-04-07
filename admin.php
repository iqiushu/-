<?php
// /mail-tracking/admin.php

require_once 'config.php';
require_once 'database.php';

$db = Database::getInstance();
$message = '';
$messageType = '';

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        // 创建包裹
        $data = [
            'tracking_no'      => $db->generateTrackingNo(),
            'sender_name'      => trim($_POST['sender_name'] ?? ''),
            'sender_phone'     => trim($_POST['sender_phone'] ?? ''),
            'sender_address'   => trim($_POST['sender_address'] ?? ''),
            'receiver_name'    => trim($_POST['receiver_name'] ?? ''),
            'receiver_phone'   => trim($_POST['receiver_phone'] ?? ''),
            'receiver_address' => trim($_POST['receiver_address'] ?? ''),
            'weight'           => floatval($_POST['weight'] ?? 0),
            'service_type'     => $_POST['service_type'] ?? 'standard',
            'status'           => 'created',
            'remarks'          => trim($_POST['remarks'] ?? ''),
        ];

        if (empty($data['sender_name']) || empty($data['receiver_name'])) {
            $message = '请填写完整的寄收件人信息';
            $messageType = 'error';
        } else {
            $packageId = $db->createPackage($data);
            if ($packageId) {
                $db->addTrackingEvent(
                    $packageId,
                    'created',
                    '营业部',
                    '运单已创建，等待揽收',
                    '系统'
                );
                $message = "包裹创建成功！运单号：{$data['tracking_no']}";
                $messageType = 'success';
            } else {
                $message = '创建失败，请重试';
                $messageType = 'error';
            }
        }
    }

    if ($action === 'add_event') {
        // 添加物流事件
        $packageId  = intval($_POST['package_id'] ?? 0);
        $status     = trim($_POST['status'] ?? '');
        $location   = trim($_POST['location'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $operator   = trim($_POST['operator'] ?? '系统');

        if ($packageId && $status && $location && $description) {
            $db->addTrackingEvent($packageId, $status, $location, $description, $operator);
            $db->updatePackageStatus($packageId, $status);
            $message = '物流事件添加成功';
            $messageType = 'success';
        } else {
            $message = '请填写完整信息';
            $messageType = 'error';
        }
    }

    if ($action === 'delete') {
        $packageId = intval($_POST['package_id'] ?? 0);
        if ($packageId && $db->deletePackage($packageId)) {
            $message = '包裹删除成功';
            $messageType = 'success';
        } else {
            $message = '删除失败';
            $messageType = 'error';
        }
    }
}

// 获取数据
$search  = trim($_GET['search'] ?? '');
$page    = max(1, intval($_GET['page'] ?? 1));
$limit   = 15;
$packages = $db->getAllPackages($page, $limit, $search);
$total   = $db->getPackageCount($search);
$totalPages = ceil($total / $limit);
$stats   = $db->getStatistics();

$statusList   = STATUS_LIST;
$statusColors = STATUS_COLORS;
$siteName     = SITE_NAME;

$serviceTypeMap = [
    'express'  => '特快专递',
    'standard' => '标准快递',
    'economy'  => '经济快递',
    'freight'  => '大件物流',
];
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>管理后台 - <?= htmlspecialchars($siteName) ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="admin-body">
    <!-- 管理导航 -->
    <nav class="navbar admin-navbar">
        <div class="container">
            <div class="navbar-brand">
                <i class="fas fa-cog"></i>
                <span>管理后台</span>
            </div>
            <div class="navbar-links">
                <a href="index.php"><i class="fas fa-home"></i> 前台首页</a>
            </div>
        </div>
    </nav>

    <div class="admin-layout">
        <div class="container">
            <!-- 消息提示 -->
            <?php if ($message): ?>
            <div class="alert alert-<?= $messageType ?>">
                <i class="fas fa-<?= $messageType === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i>
                <?= htmlspecialchars($message) ?>
            </div>
            <?php endif; ?>

            <!-- 统计卡片 -->
            <div class="stats-grid">
                <div class="stat-card" style="border-left: 4px solid #007bff">
                    <div class="stat-number"><?= $stats['total'] ?></div>
                    <div class="stat-label">总包裹数</div>
                    <i class="fas fa-boxes stat-icon"></i>
                </div>
                <div class="stat-card" style="border-left: 4px solid #28a745">
                    <div class="stat-number"><?= $stats['delivered'] ?></div>
                    <div class="stat-label">已签收</div>
                    <i class="fas fa-check-circle stat-icon"></i>
                </div>
                <div class="stat-card" style="border-left: 4px solid #17a2b8">
                    <div class="stat-number"><?= $stats['in_transit'] ?></div>
                    <div class="stat-label">运输中</div>
                    <i class="fas fa-truck stat-icon"></i>
                </div>
                <div class="stat-card" style="border-left: 4px solid #ffc107">
                    <div class="stat-number"><?= $stats['out_delivery'] ?></div>
                    <div class="stat-label">派送中</div>
                    <i class="fas fa-motorcycle stat-icon"></i>
                </div>
                <div class="stat-card" style="border-left: 4px solid #dc3545">
                    <div class="stat-number"><?= ($stats['failed'] + $stats['exception']) ?></div>
                    <div class="stat-label">异常/失败</div>
                    <i class="fas fa-exclamation-triangle stat-icon"></i>
                </div>
            </div>

            <div class="admin-content-grid">
                <!-- 左侧：创建包裹 -->
                <div class="admin-sidebar">
                    <div class="admin-card">
                        <h3><i class="fas fa-plus-circle"></i> 创建新包裹</h3>
                        <form method="POST">
                            <input type="hidden" name="action" value="create">
                            <div class="form-section">
                                <h4><i class="fas fa-user"></i> 寄件人信息</h4>
                                <div class="form-group">
                                    <label>姓名 *</label>
                                    <input type="text" name="sender_name" required placeholder="寄件人姓名" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>电话 *</label>
                                    <input type="text" name="sender_phone" required placeholder="寄件人电话" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>地址 *</label>
                                    <textarea name="sender_address" required placeholder="寄件人详细地址" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                            <div class="form-section">
                                <h4><i class="fas fa-user-check"></i> 收件人信息</h4>
                                <div class="form-group">
                                    <label>姓名 *</label>
                                    <input type="text" name="receiver_name" required placeholder="收件人姓名" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>电话 *</label>
                                    <input type="text" name="receiver_phone" required placeholder="收件人电话" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>地址 *</label>
                                    <textarea name="receiver_address" required placeholder="收件人详细地址" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                            <div class="form-section">
                                <h4><i class="fas fa-info-circle"></i> 包裹信息</h4>
                                <div class="form-group">
                                    <label>重量（kg）</label>
                                    <input type="number" name="weight" step="0.1" min="0" value="1.0" class="form-control">
                                </div>
                                <div class="form-group">
                                    <label>服务类型</label>
                                    <select name="service_type" class="form-control">
                                        <option value="express">特快专递</option>
                                        <option value="standard" selected>标准快递</option>
                                        <option value="economy">经济快递</option>
                                        <option value="freight">大件物流</option>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label>备注</label>
                                    <textarea name="remarks" placeholder="特殊要求、备注信息" class="form-control" rows="2"></textarea>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary btn-block">
                                <i class="fas fa-plus"></i> 创建包裹
                            </button>
                        </form>
                    </div>
                </div>

                <!-- 右侧：包裹列表 -->
                <div class="admin-main">
                    <div class="admin-card">
                        <div class="card-header-row">
                            <h3><i class="fas fa-list"></i> 包裹列表</h3>
                            <form method="GET" class="search-form-small">
                                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                                       placeholder="搜索运单号/姓名" class="form-control search-sm">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="fas fa-search"></i>
                                </button>
                                <?php if ($search): ?>
                                <a href="admin.php" class="btn btn-sm btn-secondary">
                                    <i class="fas fa-times"></i>
                                </a>
                                <?php endif; ?>
                            </form>
                        </div>

                        <?php if (empty($packages)): ?>
                        <div class="no-data">
                            <i class="fas fa-inbox"></i>
                            <p>暂无包裹数据</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive">
                            <table class="admin-table">
                                <thead>
                                    <tr>
                                        <th>运单号</th>
                                        <th>寄件人</th>
                                        <th>收件人</th>
                                        <th>服务类型</th>
                                        <th>状态</th>
                                        <th>创建时间</th>
                                        <th>操作</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($packages as $pkg): ?>
                                    <?php
                                    $pkgStatus = $pkg['status'];
                                    $pkgColor  = $statusColors[$pkgStatus] ?? '#6c757d';
                                    $pkgStatusText = $statusList[$pkgStatus] ?? $pkgStatus;
                                    ?>
                                    <tr>
                                        <td>
                                            <a href="track.php?no=<?= urlencode($pkg['tracking_no']) ?>" 
                                               target="_blank" class="tracking-link">
                                                <?= htmlspecialchars($pkg['tracking_no']) ?>
                                            </a>
                                        </td>
                                        <td><?= htmlspecialchars($pkg['sender_name']) ?></td>
                                        <td><?= htmlspecialchars($pkg['receiver_name']) ?></td>
                                        <td><?= htmlspecialchars($serviceTypeMap[$pkg['service_type']] ?? $pkg['service_type']) ?></td>
                                        <td>
                                            <span class="status-badge" style="background:<?= $pkgColor ?>20;color:<?= $pkgColor ?>;border:1px solid <?= $pkgColor ?>">
                                                <?= htmlspecialchars($pkgStatusText) ?>
                                            </span>
                                        </td>
                                        <td><?= date('m-d H:i', strtotime($pkg['created_at'])) ?></td>
                                        <td>
                                            <div class="action-btns">
                                                <button class="btn btn-sm btn-info" 
                                                        onclick="showAddEvent(<?= $pkg['id'] ?>, '<?= htmlspecialchars(addslashes($pkg['tracking_no'])) ?>')">
                                                    <i class="fas fa-plus"></i> 更新
                                                </button>
                                                <a href="track.php?no=<?= urlencode($pkg['tracking_no']) ?>" 
                                                   target="_blank" class="btn btn-sm btn-secondary">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <button class="btn btn-sm btn-danger" 
                                                        onclick="confirmDelete(<?= $pkg['id'] ?>, '<?= htmlspecialchars(addslashes($pkg['tracking_no'])) ?>')">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- 分页 -->
                        <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <a href="?page=<?= $i ?><?= $search ? '&search=' . urlencode($search) : '' ?>" 
                               class="page-btn <?= $i === $page ? 'active' : '' ?>">
                                <?= $i ?>
                            </a>
                            <?php endfor; ?>
                        </div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 添加物流事件模态框 -->
    <div class="modal-overlay" id="eventModal">
        <div class="modal">
            <div class="modal-header">
                <h3><i class="fas fa-plus-circle"></i> 添加物流事件</h3>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <form method="POST" id="eventForm">
                <input type="hidden" name="action" value="add_event">
                <input type="hidden" name="package_id" id="modalPackageId">
                <div class="modal-body">
                    <p class="modal-tracking">运单号：<strong id="modalTrackingNo"></strong></p>
                    <div class="form-group">
                        <label>物流状态 *</label>
                        <select name="status" class="form-control" required>
                            <?php foreach ($statusList as $key => $label): ?>
                            <option value="<?= $key ?>"><?= $label ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>当前位置 *</label>
                        <input type="text" name="location" class="form-control" 
                               placeholder="例如：上海浦东分拨中心" required>
                    </div>
                    <div class="form-group">
                        <label>事件描述 *</label>
                        <textarea name="description" class="form-control" rows="3" 
                                  placeholder="详细描述物流状态" required></textarea>
                    </div>
                    <div class="form-group">
                        <label>操作员</label>
                        <input type="text" name="operator" class="form-control" 
                               placeholder="操作员姓名" value="系统">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">取消</button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-check"></i> 确认添加
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 删除确认模态框 -->
    <div class="modal-overlay" id="deleteModal">
        <div class="modal modal-sm">
            <div class="modal-header">
                <h3><i class="fas fa-exclamation-triangle" style="color:#dc3545"></i> 确认删除</h3>
                <button class="modal-close" onclick="closeDeleteModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <p>确定要删除运单 <strong id="deleteTrackingNo"></strong> 吗？</p>
                <p style="color:#dc3545;font-size:14px">此操作不可撤销，将同时删除所有物流轨迹！</p>
            </div>
            <div class="modal-footer">
                <form method="POST" id="deleteForm">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="package_id" id="deletePackageId">
                    <button type="button" class="btn btn-secondary" onclick="closeDeleteModal()">取消</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-trash"></i> 确认删除
                    </button>
                </form>
            </div>
        </div>
    </div>

    <script src="assets/script.js"></script>
</body>
</html>
