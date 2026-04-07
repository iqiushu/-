<?php
// /mail-tracking/track.php

require_once 'config.php';
require_once 'database.php';

$trackingNo = trim($_GET['no'] ?? '');
$package = null;
$history = [];
$error = '';

if (empty($trackingNo)) {
    header('Location: index.php');
    exit;
}

// 防止XSS
$trackingNo = htmlspecialchars(strip_tags($trackingNo));

try {
    $db = Database::getInstance();
    $package = $db->getPackage($trackingNo);

    if ($package) {
        $history = $db->getTrackingHistory($package['id']);
    } else {
        $error = "未找到运单号 <strong>{$trackingNo}</strong> 的物流信息，请检查运单号是否正确。";
    }
} catch (Exception $e) {
    $error = '系统错误，请稍后重试。';
}

$statusList = STATUS_LIST;
$statusColors = STATUS_COLORS;
$siteName = SITE_NAME;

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
    <title>
        <?= $package ? "运单 {$package['tracking_no']} - " : '' ?>
        <?= htmlspecialchars($siteName) ?>
    </title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- 导航栏 -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <a href="index.php" style="color:inherit;text-decoration:none;display:flex;align-items:center;gap:8px">
                    <i class="fas fa-shipping-fast"></i>
                    <span><?= htmlspecialchars($siteName) ?></span>
                </a>
            </div>
            <div class="navbar-links">
                <a href="index.php"><i class="fas fa-search"></i> 查询</a>
                <a href="admin.php"><i class="fas fa-cog"></i> 管理后台</a>
            </div>
        </div>
    </nav>

    <div class="track-page">
        <div class="container">
            <!-- 搜索栏 -->
            <div class="track-search-bar">
                <form action="track.php" method="GET">
                    <div class="search-input-group compact">
                        <i class="fas fa-barcode search-icon"></i>
                        <input 
                            type="text" 
                            name="no" 
                            value="<?= htmlspecialchars($trackingNo) ?>"
                            placeholder="输入运单号查询" 
                            class="search-input"
                        >
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i> 查询
                        </button>
                    </div>
                </form>
            </div>

            <?php if ($error): ?>
            <!-- 错误提示 -->
            <div class="error-card">
                <div class="error-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="error-content">
                    <h3>查询失败</h3>
                    <p><?= $error ?></p>
                    <a href="index.php" class="btn btn-primary">
                        <i class="fas fa-arrow-left"></i> 返回首页
                    </a>
                </div>
            </div>

            <?php elseif ($package): ?>
            <!-- 包裹基本信息卡片 -->
            <div class="package-header-card">
                <div class="package-header-left">
                    <div class="tracking-no-display">
                        <span class="label">运单号</span>
                        <span class="value"><?= htmlspecialchars($package['tracking_no']) ?></span>
                        <button class="copy-btn" onclick="copyText('<?= htmlspecialchars($package['tracking_no']) ?>')">
                            <i class="fas fa-copy"></i>
                        </button>
                    </div>
                    <div class="package-meta">
                        <span class="meta-item">
                            <i class="fas fa-concierge-bell"></i>
                            <?= htmlspecialchars($serviceTypeMap[$package['service_type']] ?? $package['service_type']) ?>
                        </span>
                        <span class="meta-item">
                            <i class="fas fa-weight-hanging"></i>
                            <?= htmlspecialchars($package['weight']) ?> kg
                        </span>
                        <span class="meta-item">
                            <i class="fas fa-calendar-alt"></i>
                            <?= date('Y-m-d', strtotime($package['created_at'])) ?>
                        </span>
                    </div>
                </div>
                <div class="package-header-right">
                    <?php
                    $currentStatus = $package['status'];
                    $statusColor = $statusColors[$currentStatus] ?? '#6c757d';
                    $statusText = $statusList[$currentStatus] ?? $currentStatus;
                    ?>
                    <div class="status-badge-large" style="background: <?= $statusColor ?>15; border: 2px solid <?= $statusColor ?>; color: <?= $statusColor ?>">
                        <i class="fas <?= getStatusIcon($currentStatus) ?>"></i>
                        <span><?= htmlspecialchars($statusText) ?></span>
                    </div>
                </div>
            </div>

            <!-- 收寄信息 -->
            <div class="address-cards">
                <div class="address-card sender">
                    <div class="address-card-header">
                        <i class="fas fa-map-marker-alt"></i> 寄件信息
                    </div>
                    <div class="address-card-body">
                        <div class="person-info">
                            <i class="fas fa-user"></i>
                            <strong><?= htmlspecialchars($package['sender_name']) ?></strong>
                            <span><?= htmlspecialchars($package['sender_phone']) ?></span>
                        </div>
                        <div class="address-info">
                            <i class="fas fa-home"></i>
                            <?= htmlspecialchars($package['sender_address']) ?>
                        </div>
                    </div>
                </div>
                <div class="address-arrow">
                    <i class="fas fa-arrow-right"></i>
                </div>
                <div class="address-card receiver">
                    <div class="address-card-header">
                        <i class="fas fa-flag-checkered"></i> 收件信息
                    </div>
                    <div class="address-card-body">
                        <div class="person-info">
                            <i class="fas fa-user"></i>
                            <strong><?= htmlspecialchars($package['receiver_name']) ?></strong>
                            <span><?= htmlspecialchars($package['receiver_phone']) ?></span>
                        </div>
                        <div class="address-info">
                            <i class="fas fa-home"></i>
                            <?= htmlspecialchars($package['receiver_address']) ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($package['remarks']): ?>
            <!-- 备注 -->
            <div class="remarks-card">
                <i class="fas fa-sticky-note"></i>
                <strong>备注：</strong><?= htmlspecialchars($package['remarks']) ?>
            </div>
            <?php endif; ?>

            <!-- 物流时间线 -->
            <div class="tracking-timeline-card">
                <h3><i class="fas fa-route"></i> 物流轨迹</h3>
                <?php if (empty($history)): ?>
                <div class="no-history">
                    <i class="fas fa-inbox"></i>
                    <p>暂无物流信息</p>
                </div>
                <?php else: ?>
                <div class="timeline">
                    <?php foreach ($history as $index => $event): ?>
                    <?php
                    $isLatest = ($index === 0);
                    $evtColor = $statusColors[$event['status']] ?? '#6c757d';
                    $evtStatusText = $statusList[$event['status']] ?? $event['status'];
                    ?>
                    <div class="timeline-item <?= $isLatest ? 'latest' : '' ?>">
                        <div class="timeline-dot" style="background: <?= $evtColor ?>; box-shadow: 0 0 0 3px <?= $evtColor ?>30">
                            <i class="fas <?= getStatusIcon($event['status']) ?>"></i>
                        </div>
                        <div class="timeline-content">
                            <div class="timeline-header">
                                <span class="timeline-status" style="color: <?= $evtColor ?>">
                                    <?= htmlspecialchars($evtStatusText) ?>
                                </span>
                                <span class="timeline-time">
                                    <?= date('Y-m-d H:i', strtotime($event['event_time'])) ?>
                                </span>
                            </div>
                            <div class="timeline-desc">
                                <?= htmlspecialchars($event['description']) ?>
                            </div>
                            <div class="timeline-meta">
                                <span><i class="fas fa-map-pin"></i> <?= htmlspecialchars($event['location']) ?></span>
                                <span><i class="fas fa-user-tie"></i> <?= htmlspecialchars($event['operator']) ?></span>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
            <?php endif; ?>

            <div class="back-link">
                <a href="index.php"><i class="fas fa-arrow-left"></i> 返回首页</a>
            </div>
        </div>
    </div>

    <!-- 页脚 -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?>. 客服电话：400-123-4567</p>
            </div>
        </div>
    </footer>

    <div class="toast" id="toast"></div>
    <script src="assets/script.js"></script>
</body>
</html>

<?php
function getStatusIcon($status) {
    $icons = [
        'created'      => 'fa-file-alt',
        'collected'    => 'fa-box',
        'in_transit'   => 'fa-truck-moving',
        'arrived'      => 'fa-warehouse',
        'out_delivery' => 'fa-motorcycle',
        'delivered'    => 'fa-check-circle',
        'failed'       => 'fa-times-circle',
        'returned'     => 'fa-undo',
        'exception'    => 'fa-exclamation-triangle',
    ];
    return $icons[$status] ?? 'fa-circle';
}
?>
