<?php
$database = require 'db.php';

require_once 'hook.php';
header('Content-Type: application/json; charset=utf-8');

$user_ip = $_SERVER['REMOTE_ADDR'];
$ipurl = "https://ip9.com.cn/get?ip=" . $user_ip;
$ipresponse = file_get_contents($ipurl);
$ipdata = json_decode($ipresponse, true);

// 提取IP信息
$province = $ipdata['data']['prov'] ?? '';
$city = $ipdata['data']['city'] ?? '';
$isp = $ipdata['data']['isp'] ?? '';

// 获取POST参数
$type = $_POST['type'] ?? '';
$phone = $_POST['phone'] ?? '';
$content = $_POST['content'] ?? '';
$pic = $_POST['pic'] ?? '';
$entry_code = $_POST['spt'] ?? '';
$openuserid = $_POST['random'] ?? '';

// 使用Medoo查询密钥
$keyData = $database->get('fa_enterprise', [
    'bot_key',
    'domain',
    'vip_expires'
], [
    'entry_code' => $entry_code
]);

if ($keyData) {
    $secret_key = $keyData['bot_key'];
    $domainname = $keyData['domain'];
    $expiry_date = $keyData['vip_expires'];

    // 检查密钥是否过期
    $current_time = date("Y-m-d H:i:s");
    if ($current_time > $expiry_date) {
        echo json_encode([
            'status' => 0,
            'msg' => '卡密过期.库时间：'.$expiry_date.'现在时间：'.$current_time
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 完整的投诉类型映射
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
    $b = $complaintTypes[$type] ?? "未知类型";

    // 使用Medoo插入投诉数据
    $insertResult = $database->insert('fa_complaints', [
        'type' => $b,
        'phone' => $phone,
        'content' => $content,
        'pic' => $pic,
        'entry_code' => $entry_code,
        'openuserid' => $openuserid,
        'tsip' => $user_ip,
        'province' => $province,
        'city' => $city,
        'isp' => $isp
    ]);

    if (!$insertResult) {
        echo json_encode([
            'status' => 0,
            'msg' => '投诉提交失败: ' . $database->error()[2]
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 获取最后插入的ID（投诉ID）
    $complaint_id = $database->id();

    // 构建投诉详情页面的URL
    $view_url = "http://" . $domainname . "/view_complaint.php?id=" . $complaint_id;

    // 发送企业微信通知
    $robotKey = $secret_key;
    $messageData = [
        'title' => "您有新的投诉",
        'description' => "员工ID: " . $openuserid . "\n投诉类别: " . $b,
        'url' => $view_url,
        'picurl' => "http://" . $domainname . "/kesu/img/logo1.png" // 替换为实际URL
    ];

    $result = sendQywxNews(
        $robotKey,
        $messageData['title'],
        $messageData['description'],
        $messageData['url'],
        $messageData['picurl']
    );

    // 返回结果
    if ($result['error']) {
        echo json_encode([
            'status' => 0,
            'msg' => $result['message']
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode([
            'status' => 1,
            'msg' => '投诉已成功提交',
            'data' => [
                'complaint_id' => $complaint_id,
                'view_url' => $view_url
            ]
        ], JSON_UNESCAPED_UNICODE);
    }

} else {
    echo json_encode([
        'status' => 0,
        'msg' => '用户未授权'
    ], JSON_UNESCAPED_UNICODE);
}