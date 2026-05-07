<?php
require_once 'db.php';
header('Content-Type: application/json; charset=utf-8');

// 允许的图片类型
$allowedMimeTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['file'])) {
    $file = $_FILES['file'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        echo json_encode(['status' => 0, 'msg' => '文件上传失败']);
        exit;
    }

    // 获取文件信息
    $fileMimeType = mime_content_type($file['tmp_name']);
    $fileInfo = pathinfo($file['name']);
    $fileExtension = strtolower($fileInfo['extension']);

    // 验证文件类型
    if (!in_array($fileMimeType, $allowedMimeTypes) || !in_array($fileExtension, $allowedExtensions)) {
        echo json_encode(['status' => 0, 'msg' => '只允许上传图片文件'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // 构建日期目录 (格式: uploads/年/月/日/)
    $datePath = date('Y') . '/' . date('m') . '/' . date('d') . '/';
    $fullDir = 'uploads/' . $datePath;
    
    // 递归创建目录 (权限0777)
    if (!is_dir($fullDir)) {
        mkdir($fullDir, 0777, true);
    }

    // 生成时间戳文件名 (格式: 时-分-秒-随机4位)
    $timePart = date('H-i-s');
    $randPart = str_pad(mt_rand(0, 9999), 4, '0', STR_PAD_LEFT); // 保证4位数字
    $newFileName = "{$timePart}-{$randPart}.{$fileExtension}";
    $uploadPath = $fullDir . $newFileName;

    // 移动文件
    if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
        echo json_encode([
            'status' => 1,
            'msg' => '上传成功',
            'url' =>  $webdemo.$uploadPath // 返回完整URL
        ], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['status' => 0, 'msg' => '文件移动失败'], JSON_UNESCAPED_UNICODE);
    }
} else {
    echo json_encode(['status' => 0, 'msg' => '没有上传文件'], JSON_UNESCAPED_UNICODE);
}
?>