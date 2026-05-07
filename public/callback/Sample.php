<?php
// 企业微信回调统一处理脚本
// 支持：URL验证(GET) + 业务数据接收(POST)
// 修复：CorpID校验失败问题

// 引入企业微信官方加解密库
require_once "WXBizMsgCrypt.php";
require_once '../utils/HttpUtils.class.php';

// 配置日志记录
function logEvent($message, $level = 'INFO') {
    $log = sprintf("[%s] %s: %s\n", date('Y-m-d H:i:s'), $level, $message);
    file_put_contents('wx_callback.log', $log, FILE_APPEND);
    
    // 同时输出到控制台用于调试
    if (php_sapi_name() == 'cli') {
        echo $log;
    }
}

// 假设企业号在公众平台上设置的参数如下
$encodingAesKey = "1111111";
$token = "11111111";
$corpId = "1111111111";
// $corpId=$_GET['id'];

// CORP FIX: 添加调试日志显示CorpID
$maskedCorpId = substr($corpId, 0, 4) . '****' . substr($corpId, -4);
logEvent("初始化配置: AESKey: ****, Token: ****, CorpID: {$maskedCorpId}");

// 安全增强：企业微信官方IP白名单
$wxValidIpRanges = [
    '121.51.128.0/24', 
    '183.3.226.0/24',
    '43.132.0.0/16',
    '43.132.30.0/24',    // 新增企业微信IP段
    '121.51.0.0/16',     // 扩大IP范围
    '43.128.0.0/16'
];

// 验证请求来源IP
$remoteIp = $_SERVER['REMOTE_ADDR'];
$isValidIp = false;

foreach ($wxValidIpRanges as $cidr) {
    if (ipInCidr($remoteIp, $cidr)) {
        $isValidIp = true;
        break;
    }
}

// if (!$isValidIp) {
//     logEvent("非法IP访问: $remoteIp", 'WARNING');
//     header('HTTP/1.1 403 Forbidden');
//     exit('Access Denied');
// }

// 初始化加解密对象
$wxcpt = new WXBizMsgCrypt($token, $encodingAesKey, $corpId);

try {
    // 处理GET请求：回调URL验证
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        logEvent("接收到GET验证请求");
        
        // 检查必需参数
        $requiredParams = ['msg_signature', 'timestamp', 'nonce', 'echostr'];
        foreach ($requiredParams as $param) {
            if (!isset($_GET[$param])) {
                throw new Exception("缺少GET参数: $param");
            }
        }
        
        $sVerifyMsgSig = $_GET['msg_signature'];
        $sVerifyTimeStamp = $_GET['timestamp'];
        $sVerifyNonce = $_GET['nonce'];
        $sVerifyEchoStr = $_GET['echostr'];
        
        // 执行URL验证
        $sEchoStr = '';
        $errCode = $wxcpt->VerifyURL(
            $sVerifyMsgSig,
            $sVerifyTimeStamp,
            $sVerifyNonce,
            $sVerifyEchoStr,
            $sEchoStr
        );
        
        // 处理验证结果
        if ($errCode == 0) {
            logEvent("URL验证成功: $sEchoStr");
            header('Content-Type: text/plain');
            echo $sEchoStr;
        } else {
            $errorMsg = getWXError($errCode);
            throw new Exception("验证失败 ($errCode): $errorMsg");
        }
    }
    // 处理POST请求：业务数据接收
    elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
        logEvent("接收到POST业务数据");
        
        // 检查必需参数
        $requiredParams = ['msg_signature', 'timestamp', 'nonce'];
        foreach ($requiredParams as $param) {
            if (!isset($_GET[$param])) {
                throw new Exception("缺少URL参数: $param");
            }
        }
        
        // 获取URL参数
        $sMsgSignature = $_GET['msg_signature'];
        $sTimeStamp = $_GET['timestamp'];
        $sNonce = $_GET['nonce'];
        
        // 获取POST原始数据
        $sPostData = file_get_contents('php://input');
        logEvent("原始POST数据: " . substr($sPostData, 0, 200) . "...");
        
        // 解密消息
        $sDecryptMsg = "";
        $errCode = $wxcpt->DecryptMsg(
            $sMsgSignature,
            $sTimeStamp,
            $sNonce,
            $sPostData,
            $sDecryptMsg
        );
        
        if ($errCode !== 0) {
            $errorMsg = getWXError($errCode);
            
            // CORP FIX: 特别处理CorpID校验失败
            if ($errCode == -40005) {
                logEvent("CORP FIX: 尝试提取实际CorpID", 'DEBUG');
                
                // 尝试解析原始XML数据查找实际CorpID
                preg_match('/<ToUserName><!$$CDATA\[(.*?)$$\]><\/ToUserName>/', $sDecryptMsg ?: $sPostData, $matches);
                $actualCorpId = $matches[1] ?? '未找到';
                
                logEvent("发现实际CorpID: $actualCorpId", 'DEBUG');
                logEvent("请注意：配置的CorpID($corpId)与实际CorpID($actualCorpId)不匹配", 'CRITICAL');
            }
            
            throw new Exception("消息解密失败 ($errCode): $errorMsg");
        }
        
        logEvent("解密后消息: " . $sDecryptMsg);
        
        // 解析XML事件
        $xml = simplexml_load_string($sDecryptMsg, 'SimpleXMLElement', LIBXML_NOCDATA);
        $event = json_decode(json_encode($xml), true);
        
        if (!$event) {
            throw new Exception("XML解析失败: " . $sDecryptMsg);
        }
        
        logEvent("解析后事件数据: " . print_r($event, true));
        
        // 处理不同类型的业务事件
        $response = handleBusinessEvent($event);
        
        // 如果需要响应特定XML格式数据
        if ($response) {
            logEvent("返回业务响应: " . $response);
            header('Content-Type: application/xml');
            echo $response;
        } else {
            // 默认返回success表示接收成功
            logEvent("返回默认success响应");
            echo "success";
        }
    }
    // 其他请求方法
    else {
        throw new Exception("不支持的请求方法: " . $_SERVER['REQUEST_METHOD']);
    }
} catch (Exception $e) {
    logEvent("处理异常: " . $e->getMessage(), 'ERROR');
    header('HTTP/1.1 500 Internal Server Error');
    echo 'ERROR: ' . $e->getMessage();
}

// CORP FIX: IP检查辅助函数
function ipInCidr($ip, $cidr) {
    list($subnet, $mask) = explode('/', $cidr);
    $subnet = ip2long($subnet);
    $ip = ip2long($ip);
    $mask = -1 << (32 - $mask);
    return ($ip & $mask) == ($subnet & $mask);
}

// 获取企业微信错误描述
function getWXError($errCode) {
    $errorMap = [
        -40001 => '签名验证错误',
        -40002 => 'XML解析失败',
        -40003 => 'SHA加密生成签名失败',
        -40004 => 'AESKey非法',
        -40005 => 'CorpID校验失败 (常见问题：配置的企业ID与实际企业不匹配)',
        -40006 => 'AES加密失败',
        -40007 => 'AES解密失败',
        -40008 => '解密后得到的buffer非法',
        -40009 => 'Base64编码失败',
        -40010 => 'Base64解码失败',
        -40011 => '生成回包xml失败',
        -40012 => '官方解析XML内容为空',
    ];
    return $errorMap[$errCode] ?? "未知错误 (代码: $errCode)";
}

// 业务事件处理器
function handleBusinessEvent($event) {
    $eventType = $event['Event'] ?? $event['MsgType'] ?? 'unknown';
    $fromUser = $event['FromUserName'] ?? '';
    $createTime = $event['CreateTime'] ?? time();
    
    logEvent("处理事件: {$eventType} 来自: {$fromUser}");
    
    // 实际业务中应分发到不同的事件处理器
    switch ($eventType) {
        case 'text':
            // 文本消息处理示例
            $content = $event['Content'] ?? '';
            $response = "<xml>
                <ToUserName><![CDATA[{$fromUser}]]></ToUserName>
                <FromUserName><![CDATA[{$event['ToUserName']}]]></FromUserName>
                <CreateTime>{$createTime}</CreateTime>
                <MsgType><![CDATA[text]]></MsgType>
                <Content><![CDATA[已收到: {$content}]]></Content>
            </xml>";
            
            // 简化响应
            return $response;
            
        case 'event':
            // 事件类型处理
            return "";
            
        case 'unknown':
        default:
            logEvent("未知事件类型: " . print_r($event, true), 'WARNING');
            return "";
    }
}