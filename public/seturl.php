<?php
require_once 'db.php';
require_once 'log.php';
// require_once 'wecom.php';

use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Medoo\Medoo;
use GuzzleHttp\Client;

try {
    // 初始化数据库和日志
    $db = require 'db.php';
    $log = require 'log.php';

    // 获取GET参数并验证
    $corp_id = $_GET['corp_id'] ?? null;

    if (!$corp_id) {
        http_response_code(400); // Bad Request
        echo json_encode(['status' => 'error', 'message' => 'corp_id 不能为空'],JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 调用函数并输出结果
    $aa= get($corp_id, $db, $log);
    if ($aa[0]['status']=='success'){
        $access_token=$aa[0]['data']['access_token'];
        $tsurl=$aa[0]['data']['url'];
        $url_title=$aa[0]['data']['url_title'];
        $url_name=$aa[0]['data']['url_name'];

    }else{
        echo json_encode(['status' => 'error', 'message' =>$aa[0]['message']],JSON_UNESCAPED_UNICODE);
        exit;
    }

} catch (Exception $e) {
    // 错误处理
    $log->error('Error occurred', [
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine(),
        'trace' => $e->getTraceAsString()
    ]);

    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'message' => 'Server error'
    ]);
}

function get(string $id, Medoo $db, Logger $log)
{
    // 查询数据库
    $results = $db->select('fa_enterprise', [
        'access_token',
        'access_token_expires',
        'domain',
        'entry_code',
        'url_name',
        'url_title'
    ], [
        'corp_id' => $id
    ]);

    // 验证查询结果
    if (empty($results)) {
        $log->warning('Enterprise not found', ['corp_id' => $id]);
        return array([
            'status' => 'error',
            'message' => '找不到信息'
        ]);
    }

    // 获取第一条记录（即使可能有多个）
    $enterprise = $results[0];

    $dbDateString = $enterprise['access_token_expires'];
    $access_token = $enterprise['access_token'];
    $domain = $enterprise['domain'];
    $entry_code = $enterprise['entry_code'];
    $url_name = $enterprise['url_name'];
    $url_title = $enterprise['url_title'];

    $log->info("Record timestamp: $dbDateString");

    // 处理日期比较
    $dbDate = new DateTime($dbDateString);
    $currentDate = new DateTime();

    // 构建URL
    $tsurl = "http://".$domain."/kesu/?spt=".$entry_code;

    // 比较日期
    if ($currentDate < $dbDate) {
        return array([
            'status' => 'success',
            'data' => [
                'access_token' => $access_token,
                'url' => $tsurl,
                'url_name' => $url_name,
                'url_title' => $url_title,
                'is_expired' => true,
                'expired_at' => $dbDateString
            ]
        ]);
    } else {
        $log->info("过期，更新企业".$id."的token");
//        echo handleUpdateAuth('ww41aa6411eef897c4',$id,$db,$log);
        return array([
            'status' => 'success',
            'data' => [
                'access_token' => handleUpdateAuth('ww41aa6411eef897c4',$id,$db,$log),
                'url' => $tsurl,
                'url_name' => $url_name,
                'url_title' => $url_title,
                'is_expired' => true,
                'expired_at' => $dbDateString
            ]
        ]);

    }
}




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
?>


<!DOCTYPE html>
<html>
<head>
    <title>企业微信配置</title>
    <link href="assets/kscss/bootstrap.min.css" rel="stylesheet">
    <style>
        .container { max-width: 600px; margin: 20px auto; }
        #result { max-height: 300px; overflow-y: auto; margin: 15px 0; }
    </style>
</head>
<body>
<div class="container">
    <div class="card p-3">
        <h4>🔄 成员信息批量设置</h4>

        <div class="my-3">
            <small>当前Token：</small>
            <code><?= substr($access_token, 0, 15) ?>...</code>
        </div>

        <div id="result" class="alert alert-secondary"></div>

        <form id="configForm">
            <input type="hidden" id="token" value="<?= $access_token ?>">

            <div class="mb-3">
                <label>链接名称</label>
                <input type="text" id="linkName" class="form-control" value="<?= $url_name ?>" required>
            </div>

            <div class="mb-3">
                <label>URL地址</label>
                <input type="url" id="urlTemplate" class="form-control"
                       value="<?= $tsurl ?>" required readonly="readonly">
            </div>

            <div class="mb-3">
                <label>链接标题</label>
                <input type="text" id="linkTitle" class="form-control" value="<?= $url_title ?>" required>
            </div>

            <button type="submit" class="btn btn-primary w-100">开始批量更新</button>
           
        </form>
    </div>
</div>
<script>
    const proxyBase = 'proxy.php';

    function showAlert(message, type = 'info') {
        const resultDiv = document.getElementById('result');
        resultDiv.innerHTML = `<div class="alert alert-${type}">${message}</div>`;
    }

    async function handleBatchUpdate() {
        const token = document.getElementById('token').value;
        const linkName = document.getElementById('linkName').value;
        const linkTitle = document.getElementById('linkTitle').value;
        const urlTemplate = document.getElementById('urlTemplate').value;

        showAlert('开始获取成员列表...', 'warning');

        try {
            // 获取所有成员ID
            let nextCursor = '';
            const allUserOpenIds = [];  // 修改变量名更符合使用场景

            do {
                const resp = await fetch(`${proxyBase}?target=user_list&access_token=${encodeURIComponent(token)}`, {
                    method: 'POST',
                    body: JSON.stringify({
                        cursor: nextCursor,
                        limit: 10000
                    })
                });

                const data = await resp.json();
                if (data.errcode !== 0) throw new Error(data.errmsg);

                // 使用open_userid代替原userid
                data.dept_user.forEach(user => {
                    if (user.open_userid && !allUserOpenIds.includes(user.open_userid)) {
                        allUserOpenIds.push(user.open_userid);
                    }
                });

                nextCursor = data.next_cursor || '';
            } while (nextCursor);

            // 批量更新处理
            let successCount = 0;
            const totalUsers = allUserOpenIds.length;

            for (const [index, openUserId] of allUserOpenIds.entries()) {
                try {
                    const userUrl = `${urlTemplate}&random=${openUserId}`;
                    const resp = await fetch(`${proxyBase}?target=user_update&access_token=${encodeURIComponent(token)}`, {
                        method: 'POST',
                        body: JSON.stringify({
                            // 使用open_userid传递用户标识
                            userid: openUserId,  // 关键修改：使用open_userid参数
                            external_profile: {
                                external_attr: [{
                                    type: 1,
                                    name: linkName,
                                    web: {
                                        url: userUrl,
                                        title: linkTitle
                                    }
                                }]
                            }
                        })
                    });

                    const result = await resp.json();
                    const progress = `${index + 1}/${totalUsers}`;

                    if (result.errcode === 0) {
                        successCount++;
                        showAlert(`${progress} ${openUserId} 更新成功`, 'success');
                    } else {
                        showAlert(`${progress} ${openUserId} 失败: ${result.errmsg}`, 'danger');
                    }

                    await new Promise(r => setTimeout(r, 300));
                } catch (error) {
                    showAlert(`${openUserId} 请求异常: ${error.message}`, 'danger');
                }
            }

            showAlert(`处理完成！成功 ${successCount}/${totalUsers} 个成员`,
                successCount === totalUsers ? 'success' : 'warning');

        } catch (error) {
            showAlert(`系统错误: ${error.message}`, 'danger');
        }
    }

    document.getElementById('configForm').addEventListener('submit', function(e) {
        e.preventDefault();
        handleBatchUpdate();
    });
</script>
</body>
</html>