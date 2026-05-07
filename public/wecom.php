<?php
require_once 'db.php';
require_once 'log.php';
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Medoo\Medoo;
use GuzzleHttp\Client;
$db = require 'db.php';
$log = require 'log.php';
// 回调处理入口
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 获取原始POST数据
    $postData = file_get_contents('php://input');

    // 确保数据不为空
    if (empty($postData)) {
        http_response_code(400);
        exit('Invalid request: 没有post数据');
    }

    // JSON解码
    $data = json_decode($postData, true);
    $log->info('接受post请求', $data);
    if (json_last_error() !== JSON_ERROR_NONE) {
        http_response_code(400);
        exit('Invalid JSON: ' . json_last_error_msg());
    }

    // 验证必要字段
    if (empty($data['InfoType'])) {
        http_response_code(400);
        exit('Missing InfoType field');
    }

    // 根据InfoType路由处理
    switch ($data['InfoType']) {
        case 'suite_ticket':
            handleSuiteTicket($data,$db,$log);
            break;
        case 'change_contact':
            handleChangeContact($data,$db,$log);
            break;
        case 'create_auth':
            handleCreateAuth($data,$db,$log);
            break;
        case 'cancel_auth':
            handleCancelAuth($data,$db,$log);
            break;
        case 'ceshi':
            handleUpdateAuth($data['suite_id'],$data['id'],$db,$log);
            break;
        default:
            // 记录未知类型日志
            error_log("Unhandled InfoType: " . $data['InfoType']);
    }

    // 企业微信要求返回明文success
    echo 'success';
} else {
    http_response_code(405);
    exit('Method Not Allowed');
}

// 处理suite_ticket事件
function handleSuiteTicket(array $data,Medoo $db,Logger $log) {

    $log->info('handleSuiteTicket处理');
    // 验证必要字段
    $required = ['SuiteId', 'SuiteTicket'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            $log->error("Missing field '$field' in suite_ticket event");
            return;
        }
    }
    $suiteId = $data['SuiteId'];
    $ticket = $data['SuiteTicket'];
    $log->info('处理suite_ticket事件 提取成功：SuiteId：'.$suiteId.' SuiteTicket：'.$ticket);

    //更新计数
    $ticketnum=$db->select('fa_suitetoken',['count'],['suite_id'=>$suiteId]);
    $count1=$ticketnum[0]['count'];
    // 1. 存储/更新suite_ticket（通常需要存数据库或缓存）
    $aaa= $db->update('fa_suitetoken',['suite_ticket'=>$ticket,'count'=>$count1+1],['suite_id'=>$suiteId]);
    $log->info('更新suite_ticket 影响了'.$aaa->rowCount().'行');

    if($count1>10){
        $aaa= $db->update('fa_suitetoken',['count'=>0],['suite_id'=>$suiteId]);
        $log->info('设置fa_suitetoken次数0，影响了'.$aaa->rowCount().'行');

        $suiteSecret=$db->select('fws',['txtsq_suite_secret'],['txtsq_suite_id'=>$suiteId]);
        $log->info('数据库取txtsq_suite_secret：'.$suiteSecret[0]['txtsq_suite_secret']);

        $client = new Client([
            'timeout' => 15.0,
            'verify' => false, // 生产环境应启用SSL验证
            'http_errors' => false // 不抛出HTTP错误异常
        ]);
        $url = "https://qyapi.weixin.qq.com/cgi-bin/service/get_suite_token";
        $postData = [
            'suite_id'     => $suiteId,
            'suite_secret' => $suiteSecret[0]['txtsq_suite_secret'],
            'suite_ticket' => $ticket
        ];
        // 发送请求
        $response = $client->post($url, ['json'  => $postData]);
        $statusCode = $response->getStatusCode();
        $body = $response->getBody()->getContents();

        // 检查HTTP状态码
        if ($statusCode !== 200) {
            $log->info("API请求失败: HTTP {$statusCode}");
        }

        // 解析响应体
        $result = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $log->info('API响应解析失败: ' . json_last_error_msg());
        }

        // 检查业务错误码
        if (isset($result['errcode']) && $result['errcode'] !== 0) {
            $errorMsg = $result['errmsg'] ?? '未知错误';
            $log->info("企业微信API错误: {$errorMsg} (errcode: {$result['errcode']})",$result);
        }
        $log->info('微信api获取suite_access_token成功'.$result['suite_access_token']);
        $aaa= $db->update('fa_suitetoken',['suite_access_token'=>$result['suite_access_token'],'expires_in'=>time()+7200],['suite_id'=>$suiteId]);
        $log->info('suite_access_token写入数据库 影响了'.$aaa->rowCount().'行');
    }else{
        $log->info('当前计数：'.$count1.'小于10不更新');
    }

}


// 处理通讯录变更事件
function handleChangeContact(array $data,Medoo $db,Logger $log) {

    $log->info('成员变更处理');
//    $suiteaccesstoken1=$db->select('fa_suitetoken',['suite_access_token'],['suite_id'=>$data['SuiteId']]);
//    $suiteaccesstoken=$suiteaccesstoken1[0]['suite_access_token'];
//    $log->info('数据库取suite_access_token成功：'.$suiteaccesstoken);

    $timeout=$db->select('fa_enterprise',['access_token','access_token_expires','domain','entry_code','url_name','url_title'],['corp_id'=>$data['AuthCorpId']]);
//    $log->info($timeout[0]['access_token_expires']);
    // 假设从数据库获取的字符串
    $dbDateString = $timeout[0]['access_token_expires'];
    $access_token=$timeout[0]['access_token'];
    $domain=$timeout[0]['domain'];
    $entry_code=$timeout[0]['entry_code'];
    $url_name=$timeout[0]['url_name'];
    $url_title=$timeout[0]['url_title'];
    // 转换为 DateTime 对象
    $dbDate = new DateTime($dbDateString);
    $currentDate = new DateTime(); // 当前日期时间
// 比较逻辑
    $log->info("记录时间".$dbDateString);
    if ($currentDate > $dbDate) {
        $log->info("过期，更新企业".$data['AuthCorpId']."的token");
        handleUpdateAuth($data['SuiteId'],$data['AuthCorpId'],$db,$log);
        handleChangeContact($data,$db,$log);
    } else{
        $log->info("没过期");

        // 根据变更类型处理
        $changeType = $data['ChangeType'] ?? '';
        $userId = $data['UserID'] ?? '';

        switch ($changeType) {
            case 'create_user':
                // 处理新建成员
                $log->info('处理新建成员');
                $client = new Client([
                    'timeout' => 15.0,
                    'verify' => false, // 生产环境应启用SSL验证
                    'http_errors' => false // 不抛出HTTP错误异常
                ]);
                $url = "https://qyapi.weixin.qq.com/cgi-bin/user/update?access_token=".$access_token;
                $postData = [
                    'userid' => $data['UserID'],
                    'external_profile' => [
                        'external_attr' => [
                            [
                                'type' => 1,
                                'name' => $url_name,
                                'web' => [
                                    'url'   => 'http://'.$domain.'/kesu/?spt='.$entry_code."&random=".$userId,
                                    'title' => $url_title
                                ]
                            ]
                        ]
                    ]
                ];
                // 发送请求
                $response = $client->post($url, ['json'  => $postData]);
                $statusCode = $response->getStatusCode();
                $body = $response->getBody()->getContents();

                // 检查HTTP状态码
                if ($statusCode !== 200) {
                    $log->info("API请求失败: HTTP {$statusCode}");
                }

                // 解析响应体
                $result = json_decode($body, true);

                if (json_last_error() !== JSON_ERROR_NONE) {
                    $log->info('API响应解析失败: ' . json_last_error_msg());
                }

                // 检查业务错误码
                if (isset($result['errcode']) && $result['errcode'] !== 0) {
                    $errorMsg = $result['errmsg'] ?? '未知错误';
                    $log->info("企业微信API错误: {$errorMsg} (errcode: {$result['errcode']})",$result);
                }
                $log->info('更新成功', $result);



                break;
            case 'update_user':
                // 处理更新成员
                $log->info('处理更新成员');
                break;
            case 'delete_user':
                // 处理删除成员
                $log->info('处理删除成员');
                break;
            default:
                error_log("Unhandled change_contact type: {$changeType}");
        }


    }







}

// 处理授权创建事件
function handleCreateAuth(array $data,Medoo $db,Logger $log) {
    $log->info('企业授权handleCreateAuth处理');

    $suiteaccesstoken1=$db->select('fa_suitetoken',['suite_access_token'],['suite_id'=>$data['SuiteId']]);
    $suiteaccesstoken=$suiteaccesstoken1[0]['suite_access_token'];
    $log->info('数据库取suite_access_token成功：'.$suiteaccesstoken);

    $authCode = $data['AuthCode'] ?? '';
    if (empty($authCode)) {
        $log->info("没有 create_auth 字段");
    }

        $client = new Client([
            'timeout' => 15.0,
            'verify' => false, // 生产环境应启用SSL验证
            'http_errors' => false // 不抛出HTTP错误异常
        ]);
        $url = "https://qyapi.weixin.qq.com/cgi-bin/service/v2/get_permanent_code?suite_access_token=".$suiteaccesstoken;
        $postData = [
            'auth_code'     => $authCode
        ];
        // 发送请求
        $response = $client->post($url, ['json'  => $postData]);
        $statusCode = $response->getStatusCode();
        $body = $response->getBody()->getContents();

        // 检查HTTP状态码
        if ($statusCode !== 200) {
            $log->info("API请求失败: HTTP {$statusCode}");
        }

        // 解析响应体
        $result = json_decode($body, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            $log->info('API响应解析失败: ' . json_last_error_msg());
        }

        // 检查业务错误码
        if (isset($result['errcode']) && $result['errcode'] !== 0) {
            $errorMsg = $result['errmsg'] ?? '未知错误';
            $log->info("企业微信API错误: {$errorMsg} (errcode: {$result['errcode']})",$result);
        }
        $log->info('获取永久信息成功');




        $data=[
            'name'=>$result['auth_corp_info']['corp_name'],
            'corp_id'=>$result['auth_corp_info']['corpid'],
            'permanent_secret'=>$result['permanent_code'],
            'entry_code'=>md5($result['auth_corp_info']['corpid']),
            'auth_code'=>$authCode
        ];
        $aaa= $db->insert('fa_enterprise',$data);
        $log->info('企业信息写入数据库 影响了'.$aaa->rowCount().'行',$data);
//        handleUpdateAuth($result['auth_corp_info']['corpid'],$db,$log);


    // 使用auth_code换取企业永久授权码
    // exchangePermanentCode($authCode);
}

// 处理取消授权事件
function handleCancelAuth(array $data,Medoo $db,Logger $log) {
    $log->info('企业取消授权处理');

//    $suiteaccesstoken1=$db->select('fa_suitetoken',['suite_access_token'],['suite_id'=>$data['SuiteId']]);
//    $suiteaccesstoken=$suiteaccesstoken1[0]['suite_access_token'];
//    $log->info('数据库取suite_access_token成功：'.$suiteaccesstoken);
//

    $suiteId = $data['SuiteId'] ?? '';
    $corpId = $data['AuthCorpId'] ?? '';

    if (empty($suiteId) || empty($corpId)) {
        $log->info("Missing required fields in cancel_auth event");
        return;
    }
    $log->info("企业".$corpId."取消授权"."应用id：".$suiteId);
    // 执行取消授权相关清理
    $aaa= $db->update('fa_enterprise',['status'=>-1],['corp_id'=>$corpId]);
    $log->info('企业状态修改写入数据库 影响了'.$aaa->rowCount().'行');
    // revokeAccessTokens($suiteId, $corpId);
    // deleteCorpData($corpId);
}

//永久取acctoken
function handleUpdateAuth(string $suite_id,string $corp_id,Medoo $db,Logger $log) {
    $suiteaccesstoken1=$db->select('fa_suitetoken',['suite_access_token'],['suite_id'=>$suite_id]);
    $suiteaccesstoken=$suiteaccesstoken1[0]['suite_access_token'];
    $log->info('数据库取suite_access_token成功：'.$suiteaccesstoken);

    $permanent_code1=$db->select('fa_enterprise',['permanent_secret'],['corp_id'=>$corp_id]);
    $permanent_code=$permanent_code1[0]['permanent_secret'];
    $log->info('数据库取企业'.$corp_id.'的permanent_code成功：'.$permanent_code);



    $client = new Client([
        'timeout' => 15.0,
        'verify' => false, // 生产环境应启用SSL验证
        'http_errors' => false // 不抛出HTTP错误异常
    ]);
    $url = "https://qyapi.weixin.qq.com/cgi-bin/service/get_corp_token?suite_access_token=".$suiteaccesstoken;
    $postData = [
        'auth_corpid'     => $corp_id,
        'permanent_code'       => $permanent_code
    ];
    // 发送请求
    $response = $client->post($url, ['json'  => $postData]);
    $statusCode = $response->getStatusCode();
    $body = $response->getBody()->getContents();

    // 检查HTTP状态码
    if ($statusCode !== 200) {
        $log->info("API请求失败: HTTP {$statusCode}");
    }

    // 解析响应体
    $result = json_decode($body, true);

    if (json_last_error() !== JSON_ERROR_NONE) {
        $log->info('API响应解析失败: ' . json_last_error_msg());
    }

    // 检查业务错误码
    if (isset($result['errcode']) && $result['errcode'] !== 0) {
        $errorMsg = $result['errmsg'] ?? '未知错误';
        $log->info("企业微信API错误: {$errorMsg} (errcode: {$result['errcode']})",$result);
    }
    $log->info('企业'.$corp_id.'的acctoken获取成功'.$result['access_token']);

    // 获取当前时间戳并加上7200秒
    $futureTimestamp = time() + 7200;

    // 转换为MySQL DATETIME格式
    $mysqlDatetime = date('Y-m-d H:i:s', $futureTimestamp);

    $aaa= $db->update('fa_enterprise',['access_token'=>$result['access_token'],'access_token_expires'=>$mysqlDatetime],['corp_id'=>$corp_id]);
    $log->info('企业access_token写入数据库 影响了'.$aaa->rowCount().'行');

    return $result['access_token'];

}