<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-03-01
// $Id:$
// ------------------------------------------------------------------------- //
/*-----------引入檔案區--------------*/
use Xmf\Request;
use XoopsModules\Tadtools\Utility;

require_once __DIR__ . '/header.php';

// 關閉除錯訊息並設定 JSON 回應標頭
$xoopsLogger->activated = false;
header('Content-Type: application/json; charset=utf-8');

/*-----------安全性與權限檢查----------*/
if ('POST' !== Request::getMethod()) {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => '不支援的請求方式。'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!$GLOBALS['xoopsSecurity']->check(false)) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => '安全驗證失敗（Token 逾時或無效），請重新整理頁面。'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (empty($xoopsUser)) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => '請先登入系統。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$my_class_id = get_my_class_id();
if (!$isAdmin && '' === $my_class_id) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => '您沒有刪除權限。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$month_data = get_month_list();
$month_id   = (int) ($month_data['month_id'] ?? 0);
if (!$isAdmin && ($month_id <= 0 || empty($month_data['cando']))) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => '目前已超過填報截止時間，無法刪除資料。'], JSON_UNESCAPED_UNICODE);
    exit;
}

/*-----------執行刪除動作----------*/
$id = Request::getInt('id', 0, 'POST');
if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => '無效的資料編號。'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($isAdmin) {
    $sql = 'DELETE FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `id` = ?';
    $affected = Utility::query($sql, 'i', [$id], true, false, null, true);
} else {
    $sql = 'DELETE FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `id` = ? AND `class_id_base` = ? AND `month_id` = ?';
    $affected = Utility::query($sql, 'isi', [$id, $my_class_id, $month_id], true, false, null, true);
}

if ($affected > 0) {
    echo json_encode(['status' => 'ok', 'message' => '已成功刪除該筆報名資料。'], JSON_UNESCAPED_UNICODE);
} else {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => '找不到可刪除的資料或無權限操作。'], JSON_UNESCAPED_UNICODE);
}
exit;
