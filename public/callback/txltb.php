<?php
// 引入官方解密库（确保WXBizMsgCrypt.php在相同目录）
require_once 'WXBizMsgCrypt.php';
require_once '../db.php';

$fwsxx=$database->get('fws', '*', ['txtsq_suite_id' => "ww41aa6411eef897c4"]);
// 配置参数
$config = [
    'token'          =>  $fwsxx['txtsq_token'],
    'encodingAesKey' =>  $fwsxx['txtsq_encodingaeskey'],
    'corpId'         => $fwsxx['txtsq_suite_id'],//通讯录编辑SuiteID
    'suite_secret'   =>  $fwsxx['txtsq_suite_secret'],//通讯录编辑Secret
    'dataDir'        => __DIR__ . '/data/', // JSON存储目录
    'logFile'        => __DIR__ . '/callback.log',// 日志文件路径
    'qycorpId'         =>  $fwsxx['fws_id']//企业id
];
logMessage("aa". $fwsxx['txtsq_suite_secret']);
// 创建目录（如果不存在）
@mkdir($config['dataDir'], 0777, true);

// 主处理逻辑
try {
    // 记录原始请求
    logMessage("Received request: " . file_get_contents('php://input'));
    
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        // URL验证处理
        handleVerifyRequest($config);
    } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // 事件回调处理
        handleEventCallback($config);
    }
} catch (Exception $e) {
    logMessage("Error: " . $e->getMessage());
    http_response_code(500);
    echo 'Internal Server Error';
}

/**
 * 处理URL验证请求
 */
function handleVerifyRequest(array $config) {
    $sVerifyMsgSig = $_GET['msg_signature'] ?? '';
    $sVerifyTimeStamp = $_GET['timestamp'] ?? '';
    $sVerifyNonce = $_GET['nonce'] ?? '';
    $sVerifyEchoStr = $_GET['echostr'] ?? '';

    $crypt = new WXBizMsgCrypt($config['token'], $config['encodingAesKey'], $config['qycorpId']);
    $sEchoStr = '';
    $errCode = $crypt->VerifyURL($sVerifyMsgSig, $sVerifyTimeStamp, $sVerifyNonce, $sVerifyEchoStr, $sEchoStr);

    if ($errCode == 0) {
        logMessage("URL验证成功: " . $sEchoStr);
        echo $sEchoStr;
    } else {
        logMessage("URL验证失败: " . $errCode);
        throw new Exception("VerifyURL failed: " . $errCode);
    }
}

/**
 * 处理事件回调
 */
function handleEventCallback(array $config) {
    $sMsgSignature = $_GET['msg_signature'] ?? '';
    $sTimeStamp = $_GET['timestamp'] ?? '';
    $sNonce = $_GET['nonce'] ?? '';
    $postData = file_get_contents('php://input');

    // 实例化解密对象
    $crypt = new WXBizMsgCrypt($config['token'], $config['encodingAesKey'], $config['corpId']);
    $sMsg = '';
    $errCode = $crypt->DecryptMsg($sMsgSignature, $sTimeStamp, $sNonce, $postData, $sMsg);

    if ($errCode != 0) {
        throw new Exception("DecryptMsg failed: " . $errCode);
    }

    logMessage("Decrypted XML: " . $sMsg);
    
    // XML转数组
    $xmlObj = simplexml_load_string($sMsg, 'SimpleXMLElement', LIBXML_NOCDATA);
    $eventData = json_decode(json_encode($xmlObj), true);
    
    // 存储JSON数据
    saveEventData($eventData, $config['dataDir']);
    
    
        // echo 'success';
        // // --- 新增：将数据 POST 到远程服务器 ---
          $jsonData = json_encode($eventData);
          $ch = curl_init('http://ks.1111111111111.com.cn/wecom.php');
          curl_setopt_array($ch, [
              CURLOPT_RETURNTRANSFER => true,
              CURLOPT_POST => true,
             CURLOPT_POSTFIELDS => $jsonData,
              CURLOPT_HTTPHEADER => [
                  'Content-Type: application/json',
                  'Content-Length: ' . strlen($jsonData)
          ],
              CURLOPT_TIMEOUT => 3  // 3秒超时
          ]);
          $response = curl_exec($ch);
          if (curl_errno($ch)) {
              logMessage('POST Error: ' . curl_error($ch));
          } else {
              logMessage('POST Success: ' . $response);
          }
          curl_close($ch);
        // --- 结束新增代码 ---
    
    echo 'success';
}

/**
 * 保存事件数据到JSON文件
 */
function saveEventData(array $data, string $dataDir) {
    // 使用企业ID和事件类型构造文件名
    $fileName = sprintf(
        "%s/%s_%s_%s.json",
        rtrim($dataDir, '/'),
        $data['ToUserName'] ?? 'unknown',
        $data['Event'] ?? 'unknown',
        date('YmdHis')
    );
    
    file_put_contents($fileName, json_encode($data, JSON_PRETTY_PRINT));
    logMessage("Data saved: " . $fileName);
}

/**
 * 记录日志
 */
function logMessage(string $message) {
    global $config;
    $log = sprintf(
        "[%s] %s\n",
        date('Y-m-d H:i:s'),
        $message
    );
    file_put_contents($config['logFile'], $log, FILE_APPEND);
}









