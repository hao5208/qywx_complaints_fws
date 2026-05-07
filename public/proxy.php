<?php
// 严格指定允许的源
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

// 处理预检请求
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

// 请求日志记录
//file_put_contents('proxy.log', date('Y-m-d H:i:s')." [{$_SERVER['REMOTE_ADDR']}] {$_SERVER['REQUEST_URI']}\n", FILE_APPEND);

$validEndpoints = [
    'gettoken' => [
        'url' => 'https://qyapi.weixin.qq.com/cgi-bin/gettoken',
        'method' => 'GET'
    ],
    'user_list' => [
        'url' => 'https://qyapi.weixin.qq.com/cgi-bin/user/list_id',
        'method' => 'POST'
    ],
    'user_update' => [
        'url' => 'https://qyapi.weixin.qq.com/cgi-bin/user/update',
        'method' => 'POST'
    ]
];

try {
    $target = $_GET['target'] ?? '';
    
    // 验证接口白名单
    if (!isset($validEndpoints[$target])) {
        throw new Exception('Invalid API endpoint', 400);
    }

    $endpoint = $validEndpoints[$target];
    $queryParams = $_GET;

    // 构建请求URL
    $url = $endpoint['url'];
    if ($target === 'gettoken') {
        $url .= '?' . http_build_query([
            'corpid' => $queryParams['corpid'] ?? '',
            'corpsecret' => $queryParams['corpsecret'] ?? ''
        ]);
    } else {
        if (isset($queryParams['access_token'])) {
            $url .= '?access_token=' . urlencode($queryParams['access_token']);
        }
    }

    // 初始化cURL
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_CONNECTTIMEOUT => 3
    ]);

    // 处理POST请求
    if ($endpoint['method'] === 'POST') {
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => file_get_contents('php://input'),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json']
        ]);
    }

    // 执行请求
    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($error) {
        throw new Exception("cURL Error: $error", 500);
    }

    // 返回响应
    http_response_code($httpCode);
    echo $response;

} catch (Exception $e) {
    http_response_code($e->getCode() ?: 500);
    echo json_encode([
        'errcode' => $e->getCode(),
        'errmsg' => $e->getMessage()
    ]);
}
