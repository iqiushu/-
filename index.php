<?php
// /mail-tracking/index.php

require_once 'config.php';
$siteName = SITE_NAME;
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($siteName) ?></title>
    <link rel="stylesheet" href="assets/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <!-- 导航栏 -->
    <nav class="navbar">
        <div class="container">
            <div class="navbar-brand">
                <i class="fas fa-shipping-fast"></i>
                <span><?= htmlspecialchars($siteName) ?></span>
            </div>
            <div class="navbar-links">
                <a href="index.php" class="active"><i class="fas fa-search"></i> 查询</a>
                <a href="admin.php"><i class="fas fa-cog"></i> 管理后台</a>
            </div>
        </div>
    </nav>

    <!-- 英雄区域 -->
    <section class="hero">
        <div class="hero-content">
            <h1><i class="fas fa-box-open"></i> 邮件物流实时查询</h1>
            <p>输入运单号，即时获取您的包裹物流信息</p>
            <div class="search-box">
                <form id="trackingForm" action="track.php" method="GET">
                    <div class="search-input-group">
                        <i class="fas fa-barcode search-icon"></i>
                        <input 
                            type="text" 
                            name="no" 
                            id="trackingInput"
                            placeholder="请输入运单号，例如：ML20240101DEMO01" 
                            class="search-input"
                            autocomplete="off"
                            maxlength="30"
                        >
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i> 立即查询
                        </button>
                    </div>
                </form>
            </div>
            <div class="demo-hints">
                <span>演示运单：</span>
                <a href="track.php?no=ML20240101DEMO01" class="demo-link">ML20240101DEMO01</a>
                <a href="track.php?no=ML20240101DEMO02" class="demo-link">ML20240101DEMO02</a>
                <a href="track.php?no=ML20240101DEMO03" class="demo-link">ML20240101DEMO03</a>
            </div>
        </div>
    </section>

    <!-- 服务特色 -->
    <section class="features">
        <div class="container">
            <h2 class="section-title">我们的服务</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon" style="background:#e3f2fd">
                        <i class="fas fa-bolt" style="color:#1976d2"></i>
                    </div>
                    <h3>实时追踪</h3>
                    <p>全程实时更新物流状态，让您随时掌握包裹动向</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon" style="background:#e8f5e9">
                        <i class="fas fa-shield-alt" style="color:#388e3c"></i>
                    </div>
                    <h3>安全保障</h3>
                    <p>全程保险保障，确保您的包裹安全送达</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon" style="background:#fff3e0">
                        <i class="fas fa-clock" style="color:#f57c00"></i>
                    </div>
                    <h3>准时送达</h3>
                    <p>承诺准时送达，特快专递最快次日达</p>
                </div>
                <div class="feature-card">
                    <div class="feature-icon" style="background:#fce4ec">
                        <i class="fas fa-headset" style="color:#c62828"></i>
                    </div>
                    <h3>7×24客服</h3>
                    <p>全天候客服支持，随时解答您的疑问</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 服务类型 -->
    <section class="service-types">
        <div class="container">
            <h2 class="section-title">服务类型</h2>
            <div class="service-grid">
                <div class="service-card">
                    <i class="fas fa-fighter-jet"></i>
                    <h3>特快专递</h3>
                    <p>次日达 / 隔日达</p>
                    <span class="service-tag">推荐</span>
                </div>
                <div class="service-card">
                    <i class="fas fa-truck"></i>
                    <h3>标准快递</h3>
                    <p>3-5个工作日</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-leaf"></i>
                    <h3>经济快递</h3>
                    <p>5-7个工作日</p>
                </div>
                <div class="service-card">
                    <i class="fas fa-industry"></i>
                    <h3>大件物流</h3>
                    <p>重货 / 大件专线</p>
                </div>
            </div>
        </div>
    </section>

    <!-- 页脚 -->
    <footer class="footer">
        <div class="container">
            <div class="footer-content">
                <div class="footer-brand">
                    <i class="fas fa-shipping-fast"></i>
                    <span><?= htmlspecialchars($siteName) ?></span>
                </div>
                <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($siteName) ?>. All rights reserved.</p>
                <p>客服电话：400-123-4567 | 工作时间：周一至周日 8:00-22:00</p>
            </div>
        </div>
    </footer>

    <script src="assets/script.js"></script>
</body>
</html>
