<?php
require_once 'db.php';

// 获取入口码参数
$entry_code = $_GET['entry_code'] ?? '';

// 验证入口码有效性
$keyData = $database->get('fa_enterprise', '*', ['entry_code' => $entry_code]);
if (!$keyData) {
    die("无效的入口码");
}

// 获取所有相关投诉数据（最近优先）
$complaints = $database->select('fa_complaints', '*', [
    'entry_code' => $entry_code,
    'ORDER' => ['created_at' => 'DESC']
]);

// 投诉状态映射
$statusText = [
    0 => '未处理',
    1 => '处理中',
    2 => '已处理'
];

// 处理表单提交（更新状态和备注）
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $complaint_id = $_POST['id'];
    $status = $_POST['status'];
    $remark = $_POST['remark'] ?? '';
    
    $database->update('fa_complaints', [
        'status' => $status,
        'remark' => $remark
    ], [
        'id' => $complaint_id
    ]);
    
    // 刷新页面
    header("Location: manage_complaints.php?entry_code=" . $entry_code);
    exit;
}

// 计算投诉统计数据
$stats = [
    'total' => count($complaints),
    'pending' => 0,
    'processing' => 0,
    'resolved' => 0
];

// 按类型统计
$typeStats = [];

foreach ($complaints as $c) {
    // 统计状态
    switch ($c['status']) {
        case 0: $stats['pending']++; break;
        case 1: $stats['processing']++; break;
        case 2: $stats['resolved']++; break;
    }
    
    // 统计类型
    $type = $c['type'];
    if (!isset($typeStats[$type])) {
        $typeStats[$type] = 0;
    }
    $typeStats[$type]++;
}

// 按数量倒序排序类型统计
arsort($typeStats);
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>投诉管理系统 - <?= htmlspecialchars($keyData['domainname'] ?? '') ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body {
            background-color: #f8f9fa;
            padding-bottom: 3rem;
        }
        
        .header-bg {
            background: linear-gradient(135deg, #0d6efd, #0b5ed7);
        }
        
        .stat-card {
            border-radius: 0.75rem;
            border-top: 4px solid;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15) !important;
        }
        
        .stat-total { border-color: #0d6efd; }
        .stat-pending { border-color: #fd7e14; }
        .stat-processing { border-color: #20c997; }
        .stat-resolved { border-color: #198754; }
        
        .chart-container {
            background: white;
            border-radius: 0.75rem;
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
            padding: 1.5rem;
            height: 400px;
            margin-bottom: 2rem;
        }
        
        .card-shadow {
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.05);
        }
        
        .status-tag {
            padding: 0.25rem 0.5rem;
            border-radius: 0.25rem;
            font-size: 0.8rem;
            font-weight: 500;
            display: inline-block;
        }
        
        .status-0 { background: #fff0f0; color: #dc3545; }
        .status-1 { background: #fff7e6; color: #fd7e14; }
        .status-2 { background: #f0fdf4; color: #198754; }
        
        .table-hover tbody tr:hover {
            background-color: rgba(13, 110, 253, 0.05);
        }
        
        .sticky-table-header {
            position: sticky;
            top: 0;
            background-color: white;
            z-index: 10;
        }
        
        .icon-circle {
            width: 46px;
            height: 46px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
        }
        
        .bg-primary-light { background-color: rgba(13, 110, 253, 0.1); }
        .bg-warning-light { background-color: rgba(253, 126, 20, 0.1); }
        .bg-info-light { background-color: rgba(32, 201, 151, 0.1); }
        .bg-success-light { background-color: rgba(25, 135, 84, 0.1); }
    </style>
</head>
<body>
    <!-- 页眉 -->
    <header class="header-bg text-white py-4">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h1 class="fs-3 fw-bold mb-0">投诉管理系统</h1>
                    <p class="mb-0">入口码: <?= htmlspecialchars($entry_code) ?></p>
                </div>
                <div>
                    <span class="badge bg-light text-dark fs-6 fw-normal">当前域名: <?= htmlspecialchars($keyData['domain'] ?? '') ?></span>
                </div>
            </div>
        </div>
    </header>
    
    <div class="container mt-4">
        <!-- 统计卡片 -->
        <div class="row g-4 mb-4">
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card card-body h-100 stat-total">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase text-muted mb-2">总投诉量</h6>
                            <h3 class="mb-0"><?= $stats['total'] ?></h3>
                        </div>
                        <div class="icon-circle bg-primary-light">
                            <i class="bi bi-file-earmark-bar-graph fs-3 text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card card-body h-100 stat-pending">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase text-muted mb-2">待处理</h6>
                            <h3 class="mb-0"><?= $stats['pending'] ?></h3>
                        </div>
                        <div class="icon-circle bg-warning-light">
                            <i class="bi bi-hourglass-split fs-3 text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card card-body h-100 stat-processing">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase text-muted mb-2">处理中</h6>
                            <h3 class="mb-0"><?= $stats['processing'] ?></h3>
                        </div>
                        <div class="icon-circle bg-info-light">
                            <i class="bi bi-gear fs-3 text-info"></i>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-xl-3 col-md-6">
                <div class="stat-card card card-body h-100 stat-resolved">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-uppercase text-muted mb-2">已处理</h6>
                            <h3 class="mb-0"><?= $stats['resolved'] ?></h3>
                        </div>
                        <div class="icon-circle bg-success-light">
                            <i class="bi bi-check-circle fs-3 text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- 图表区 -->
        <div class="row g-4 mb-4">
            <div class="col-lg-6">
                <div class="chart-container card-shadow">
                    <h5 class="text-center mb-4">投诉状态分布</h5>
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="chart-container card-shadow">
                    <h5 class="text-center mb-4">投诉类型分布</h5>
                    <canvas id="typeChart"></canvas>
                </div>
            </div>
        </div>
        
        <!-- 投诉列表 -->
        <div class="card card-shadow">
            <div class="card-header d-flex justify-content-between align-items-center py-3 bg-light">
                <h5 class="card-title mb-0">投诉记录列表</h5>
                <div>
                    <span class="badge bg-primary">总数: <?= $stats['total'] ?></span>
                    <span class="badge bg-warning ms-2">未处理: <?= $stats['pending'] ?></span>
                </div>
            </div>
            
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light sticky-table-header">
                        <tr>
                            <th class="text-center">#ID</th>
                            <th>员工ID</th>
                            <th>投诉类型</th>
                            <th class="text-center">状态</th>
                            <th>投诉时间</th>
                            <th>投诉人电话</th>
                            <th class="text-end">操作</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($complaints as $complaint): ?>
                        <tr data-id="<?= $complaint['id'] ?>" data-status="<?= $complaint['status'] ?>">
                            <td class="text-center fw-semibold"><?= $complaint['id'] ?></td>
                            <td><?= htmlspecialchars($complaint['openuserid']) ?></td>
                            <td><?= htmlspecialchars($complaint['type']) ?></td>
                            <td class="text-center">
                                <span class="status-tag status-<?= $complaint['status'] ?>">
                                    <?= $statusText[$complaint['status']] ?>
                                </span>
                            </td>
                            <td><?= date('Y-m-d H:i', strtotime($complaint['created_at'])) ?></td>
                            <td><?= htmlspecialchars($complaint['phone']) ?></td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-2">
                                    <a href="view_complaint.php?id=<?= $complaint['id'] ?>" 
                                       class="btn btn-sm btn-outline-secondary">
                                        <i class="bi bi-eye me-1"></i>查看
                                    </a>
                                    <button class="btn btn-sm btn-primary edit-btn" 
                                        data-bs-toggle="modal" 
                                        data-bs-target="#editModal"
                                        data-id="<?= $complaint['id'] ?>"
                                        data-status="<?= $complaint['status'] ?>"
                                        data-remark="<?= htmlspecialchars($complaint['remark'] ?? '') ?>">
                                        <i class="bi bi-pencil-square me-1"></i>处理
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <?php if (empty($complaints)): ?>
            <div class="card-body text-center py-5">
                <i class="bi bi-search-heart display-5 text-muted mb-3"></i>
                <h4 class="mb-3">暂无投诉记录</h4>
                <p class="text-muted">当前入口码下没有相关投诉数据</p>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- 处理投诉模态框 -->
    <div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="post" id="complaintForm">
                    <input type="hidden" name="update_status" value="1">
                    <input type="hidden" name="id" id="complaintId">
                    
                    <div class="modal-header bg-primary text-white">
                        <h5 class="modal-title">处理投诉</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label fw-semibold">投诉状态</label>
                            <select class="form-select" name="status" id="statusSelect" required>
                                <option value="0">未处理</option>
                                <option value="1">处理中</option>
                                <option value="2">已处理</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label fw-semibold">处理结果备注</label>
                            <textarea class="form-control" name="remark" id="remarkText" rows="4" placeholder="请输入处理结果和意见..."></textarea>
                        </div>
                    </div>
                    
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">取消</button>
                        <button type="submit" class="btn btn-primary">保存更改</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // 图表初始化
            const statusCtx = document.getElementById('statusChart').getContext('2d');
            new Chart(statusCtx, {
                type: 'doughnut',
                data: {
                    labels: ['未处理', '处理中', '已处理'],
                    datasets: [{
                        data: [<?= $stats['pending'] ?>, <?= $stats['processing'] ?>, <?= $stats['resolved'] ?>],
                        backgroundColor: ['#fd7e14', '#20c997', '#198754'],
                        borderWidth: 0
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            position: 'right',
                        },
                        tooltip: {
                            callbacks: {
                                label: function(context) {
                                    const label = context.label || '';
                                    const value = context.raw || 0;
                                    const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                    const percentage = Math.round((value / total) * 100);
                                    return `${label}: ${value} (${percentage}%)`;
                                }
                            }
                        }
                    }
                }
            });
            
            // 类型分布图
            const typeLabels = <?= json_encode(array_keys($typeStats)) ?>;
            const typeData = <?= json_encode(array_values($typeStats)) ?>;
            
            const typeCtx = document.getElementById('typeChart').getContext('2d');
            new Chart(typeCtx, {
                type: 'bar',
                data: {
                    labels: typeLabels,
                    datasets: [{
                        label: '投诉数量',
                        data: typeData,
                        backgroundColor: '#0d6efd',
                        borderWidth: 0
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            display: false
                        }
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            grid: {
                                display: false
                            }
                        },
                        y: {
                            grid: {
                                display: false
                            }
                        }
                    }
                }
            });
            
            // 处理投诉模态框初始化
            const editModal = document.getElementById('editModal');
            const complaintId = document.getElementById('complaintId');
            const statusSelect = document.getElementById('statusSelect');
            const remarkText = document.getElementById('remarkText');
            
            // 设置模态框显示时的回调
            editModal.addEventListener('show.bs.modal', function(event) {
                const button = event.relatedTarget;
                const id = button.getAttribute('data-id');
                const status = button.getAttribute('data-status');
                const remark = button.getAttribute('data-remark');
                
                // 设置表单值
                complaintId.value = id;
                statusSelect.value = status;
                remarkText.value = remark;
                
                // 根据状态更改模态框标题颜色
                let titleColorClass = 'bg-primary';
                if (status == 0) titleColorClass = 'bg-danger';
                if (status == 2) titleColorClass = 'bg-success';
                
                // 更新模态框标题
                const modalHeader = editModal.querySelector('.modal-header');
                modalHeader.className = 'modal-header text-white ' + titleColorClass;
            });
        });
    </script>
</body>
</html>