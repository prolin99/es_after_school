<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-03-01
// $Id:$
// ------------------------------------------------------------------------- //
/*-----------引入檔案區--------------*/
use Xmf\Request;
use XoopsModules\Tadtools\Utility;

require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
require_once dirname(__DIR__) . '/function.php';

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

if (empty($xoopsUser) || !is_object($xoopsModule) || !$xoopsUser->isAdmin($xoopsModule->getVar('mid'))) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => '僅限管理員操作。'], JSON_UNESCAPED_UNICODE);
    exit;
}

/*-----------執行更新節數----------*/
$month_id  = Request::getInt('month_id', 0, 'POST');
$grade     = Request::getInt('grade', 0, 'POST');
$time_mode = Request::getInt('time_mode', 0, 'POST');
$sect_num  = Request::getInt('input', -1, 'POST');

// 向下相容舊版 id="sect_{grade}_{time_mode}" 格式
if (($grade <= 0 || $time_mode <= 0) && '' !== Request::getString('id', '', 'POST')) {
    $parts = explode('_', Request::getString('id', '', 'POST'));
    if (count($parts) >= 3) {
        $grade     = (int) $parts[1];
        $time_mode = (int) $parts[2];
    }
}

if ($month_id <= 0 || $grade <= 0 || $time_mode <= 0 || $sect_num < 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => '參數不正確，節數須為 0 以上的整數。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$sql = 'UPDATE `' . $xoopsDB->prefix('afdb_grade') . '` SET `sect_num` = ? WHERE `month_id` = ? AND `grade_year` = ? AND `time_mode` = ?';
Utility::query($sql, 'iiii', [$sect_num, $month_id, $grade, $time_mode]);

echo json_encode([
    'status'    => 'ok',
    'month_id'  => $month_id,
    'grade'     => $grade,
    'time_mode' => $time_mode,
    'sect_num'  => $sect_num,
    'message'   => "{$grade} 年級時段 {$time_mode} 節數已更新為 {$sect_num} 節。",
], JSON_UNESCAPED_UNICODE);
exit;
