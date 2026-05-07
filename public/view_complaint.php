<?php
require_once 'db.php'; // 包含数据库连接文件
$complaint_id = $_GET['id'] ?? 0;

// 从数据库获取投诉数据
$complaint = $database->get('fa_complaints', '*', ['id' => $complaint_id]);

if (!$complaint) {
    die('投诉记录不存在');
}

// 投诉状态映射
$statusText = [
    0 => '未处理',
    1 => '处理中',
    2 => '已处理'
];

// 投诉类型映射（与提交接口一致）
$complaintTypes = [
    0 => "此账号可能被盗用",
    1 => "存在侵权行为",
    2 => "发布仿冒品信息",
    3 => "冒充他人",
    4 => "侵犯未成年人权益",
    5 => "色情",
    6 => "违法犯罪及违禁品",
    7 => "赌博",
    8 => "政治谣言",
    9 => "暴恐血腥",
    10 => "其他违规内容",
    11 => "金融诈骗（贷款/提额/代开/套现等）",
    12 => "网络兼职刷单诈骗",
    13 => "返利诈骗",
    14 => "网络交友诈骗",
    15 => "虚假投资理财诈骗",
    16 => "赌博诈骗",
    17 => "收款不发货",
    18 => "仿冒他人诈骗",
    19 => "免费送诈骗",
    20 => "游戏相关诈骗（代练/充值等）",
    21 => "其他诈骗行为",
    22 => "粉丝无底线追星行为"
];

// 处理图片数据
$images = [];
if (!empty($complaint['pic'])) {
    $imageLinks = explode(',', $complaint['pic']);
    foreach ($imageLinks as $imageLink) {
        $imageLink = trim($imageLink);
        if (!empty($imageLink)) {
            $images[] = $imageLink;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>投诉详情</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'PingFang SC', 'Microsoft YaHei', sans-serif;
        }
        
        body {
            background-color: #f8f9fa;
            padding: 20px;
            color: #333;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            background: #fff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            overflow: hidden;
        }
        
        .header {
            background: linear-gradient(135deg, #1890ff, #096dd9);
            color: #fff;
            padding: 25px 30px;
            position: relative;
        }
        
        .status-tag {
            position: absolute;
            top: 20px;
            right: 20px;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 500;
            background: rgba(255, 255, 255, 0.3);
            backdrop-filter: blur(4px);
        }
        
        .status-0 { background-color: #f5222d; }
        .status-1 { background-color: #fa8c16; }
        .status-2 { background-color: #52c41a; }
        
        h1 {
            font-size: 26px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        
        .id-label {
            font-size: 15px;
            opacity: 0.9;
        }
        
        .content {
            padding: 30px;
        }
        
        .section {
            margin-bottom: 25px;
            border-bottom: 1px solid #eee;
            padding-bottom: 20px;
        }
        
        .section:last-child {
            border-bottom: none;
            margin-bottom: 0;
            padding-bottom: 0;
        }
        
        h2 {
            font-size: 18px;
            color: #1890ff;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
        }
        
        h2::before {
            content: "";
            display: inline-block;
            width: 4px;
            height: 16px;
            background: #1890ff;
            margin-right: 10px;
            border-radius: 2px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 15px;
        }
        
        .info-item {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 12px 15px;
            transition: all 0.3s ease;
        }
        
        .info-item:hover {
            background: #f0f7ff;
            box-shadow: 0 2px 8px rgba(24, 144, 255, 0.1);
        }
        
        .info-label {
            font-size: 13px;
            color: #666;
            margin-bottom: 5px;
        }
        
        .info-value {
            font-size: 16px;
            font-weight: 500;
        }
        
        .content-box {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 15px;
            line-height: 1.6;
            font-size: 16px;
            min-height: 100px;
        }
        
        .images-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 15px;
            margin-top: 15px;
        }
        
        .image-item {
            border-radius: 8px;
            overflow: hidden;
            height: 160px;
            position: relative;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s ease;
        }
        
        .image-item:hover {
            transform: translateY(-3px);
        }
        
        .image-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            cursor: pointer;
        }
        
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            padding-top: 60px;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            overflow: auto;
            background-color: rgba(0,0,0,0.9);
        }
        
        .modal-content {
            margin: auto;
            display: block;
            max-width: 80%;
            max-height: 80%;
        }
        
        .close {
            position: absolute;
            top: 20px;
            right: 35px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }
        
        .footer {
            background: #f0f2f5;
            padding: 20px 30px;
            font-size: 14px;
            color: #666;
            display: flex;
            justify-content: space-between;
            border-top: 1px solid #eee;
        }
        
        .back-btn {
            position: absolute;
            top: 30px;
            left: 30px;
            background: rgba(255, 255, 255, 0.3);
            color: white;
            border: none;
            border-radius: 4px;
            padding: 8px 15px;
            cursor: pointer;
            font-weight: 500;
            backdrop-filter: blur(4px);
        }
        
        .back-btn:hover {
            background: rgba(255, 255, 255, 0.4);
        }
        
        @media (max-width: 600px) {
            .info-grid {
                grid-template-columns: 1fr;
            }
            
            .header, .content {
                padding: 20px;
            }
            
            .images-container {
                grid-template-columns: 1fr;
            }
            
            .back-btn {
                top: 15px;
                left: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <!--<a href="#" onclick="history.back()" class="back-btn">← 返回</a>-->
            <h1>投诉详情 - <?= htmlspecialchars($complaint['type'] ?? '未知类型') ?>
            <br>
            <div class="status-tag status-<?= $complaint['status'] ?>">
                <?= $statusText[$complaint['status']] ?>
            </div></h1>
            <div class="id-label">投诉ID: <?= $complaint['id'] ?></div>
        </div>
        
        <div class="content">
            <div class="section">
                <h2>基本信息</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">被投诉人ID</div>
                        <div class="info-value"><?= htmlspecialchars($complaint['openuserid']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">投诉人电话</div>
                        <div class="info-value"><?= htmlspecialchars($complaint['phone']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">投诉时间</div>
                        <div class="info-value"><?= htmlspecialchars($complaint['created_at']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">投诉类型</div>
                        <div class="info-value"><?= htmlspecialchars($complaint['type'] ?? '未知类型') ?></div>
                    </div>
                </div>
            </div>
            
            <div class="section">
                <h2>投诉内容</h2>
                <div class="content-box">
                    <?= nl2br(htmlspecialchars($complaint['content'])) ?>
                </div>
            </div>
            
            <?php if (!empty($images)): ?>
            <div class="section">
                <h2>证据图片 (<?= count($images) ?>)</h2>
                <div class="images-container">
                    <?php foreach ($images as $image): ?>
                    <div class="image-item">
                        <img src="<?= htmlspecialchars($image) ?>" alt="证据图片" onclick="openModal('<?= htmlspecialchars($image) ?>')">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>
            
            <div class="section">
                <h2>用户IP信息</h2>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">IP地址</div>
                        <div class="info-value"><?= htmlspecialchars($complaint['tsip']) ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">地理位置</div>
                        <div class="info-value">
                            <?= htmlspecialchars($complaint['province']) ?> 
                            <?= htmlspecialchars($complaint['city']) ?>
                        </div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">网络服务商</div>
                        <div class="info-value"><?= htmlspecialchars($complaint['isp']) ?></div>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($complaint['remark'])): ?>
            <div class="section">
                <h2>处理结果</h2>
                <div class="content-box">
                    <?= nl2br(htmlspecialchars($complaint['remark'])) ?>
                </div>
            </div>
            <?php endif; ?>
        </div>
        
        <div class="footer">
            <div>投诉编号：<?= $complaint['id'] ?></div>
            <div>投诉时间：<?= $complaint['created_at'] ?></div>
        </div>
    </div>
    
    <!-- 图片模态框 -->
    <div id="imageModal" class="modal">
        <span class="close" onclick="closeModal()">&times;</span>
        <img id="modalImage" class="modal-content">
    </div>
    
    <script>
        // 图片查看功能
        function openModal(src) {
            document.getElementById('modalImage').src = src;
            document.getElementById('imageModal').style.display = "block";
        }
        
        function closeModal() {
            document.getElementById('imageModal').style.display = "none";
        }
        
        // 点击模态框外区域关闭
        document.getElementById('imageModal').onclick = function(event) {
            if (event.target === this) {
                closeModal();
            }
        }
        
        // 支持键盘退出
        document.addEventListener('keydown', function(event) {
            if (event.key === "Escape") {
                closeModal();
            }
        });
    </script>
</body>
</html>