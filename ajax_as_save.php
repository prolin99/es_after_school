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
    echo json_encode(['status' => 'error', 'message' => '您沒有修改權限。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$month_data = get_month_list();
$month_id   = (int) ($month_data['month_id'] ?? 0);
if (!$isAdmin && ($month_id <= 0 || empty($month_data['cando']))) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => '目前已超過填報截止時間，無法修改資料。'], JSON_UNESCAPED_UNICODE);
    exit;
}

/*-----------參數取得與驗證----------*/
$id           = Request::getInt('id', 0, 'POST');
$row_i        = Request::getInt('row_i', 0, 'POST');
$grade_year   = Request::getInt('grade_year', 0, 'POST');
$class_id_set = Request::getInt('class_id_set', 0, 'POST');
$time_mode    = Request::getInt('time_mode', 0, 'POST');
$spec         = Request::getInt('spec', 0, 'POST');
$ps           = mb_substr(trim(Request::getString('ps', '', 'POST')), 0, 80, 'UTF-8');

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => '無效的資料編號。'], JSON_UNESCAPED_UNICODE);
    exit;
}

// 確認原資料存在且具有權限
if ($isAdmin) {
    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `id` = ? LIMIT 1';
    $result = Utility::query($sql, 'i', [$id]);
} else {
    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `id` = ? AND `class_id_base` = ? AND `month_id` = ? LIMIT 1';
    $result = Utility::query($sql, 'isi', [$id, $my_class_id, $month_id]);
}

$orig = $result ? $xoopsDB->fetchArray($result) : false;
if (empty($orig)) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => '找不到該筆報名資料或無權限修改。'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($AS_SET['grade_set'][(string) $grade_year])) {
    $grade_year = (int) $orig['grade_year'];
}
if (!isset($AS_SET['class_set'][$class_id_set])) {
    $class_id_set = (int) $orig['class_id'];
}
if (!isset($AS_SET['time'][$time_mode])) {
    $time_mode = (int) $orig['time_mode'];
}
if (!isset($AS_SET['decrease_set'][$spec])) {
    $spec = (int) $orig['spec'];
}

/*-----------更新資料庫----------*/
$sql = 'UPDATE `' . $xoopsDB->prefix('afdb_sign') . '` SET `grade_year` = ?, `class_id` = ?, `time_mode` = ?, `spec` = ?, `ps` = ? WHERE `id` = ?';
Utility::query($sql, 'iiiisi', [$grade_year, $class_id_set, $time_mode, $spec, $ps, $id]);

// 重新讀取更新後資料與對應費用
$sql    = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `id` = ? LIMIT 1';
$result = Utility::query($sql, 'i', [$id]);
$data   = $result ? $xoopsDB->fetchArray($result) : $orig;

$grade_data     = get_month_grade((int) $data['month_id']);
$grade_time     = $data['grade_year'] . '_' . $data['time_mode'];
$pay_sum        = (int) ($grade_data[$grade_time]['pay_sum'] ?? 0);
$joinfg         = ((string) $data['grade_year'] !== substr((string) $data['class_id_base'], 0, 1));
$class_list_c_s = es_class_name_list_c();

$e_id          = (int) $data['id'];
$e_grade       = htmlspecialchars((string) $data['grade_year'], ENT_QUOTES, 'UTF-8');
$e_class_label = htmlspecialchars((string) ($class_list_c_s[$data['class_id_base']] ?? $data['class_id_base']), ENT_QUOTES, 'UTF-8');
$e_stud_name   = htmlspecialchars((string) $data['stud_name'], ENT_QUOTES, 'UTF-8');
$e_class_set   = htmlspecialchars((string) ($AS_SET['class_set'][$data['class_id']] ?? ''), ENT_QUOTES, 'UTF-8');
$e_time        = htmlspecialchars((string) ($AS_SET['time'][$data['time_mode']] ?? ''), ENT_QUOTES, 'UTF-8');
$e_spec        = htmlspecialchars((string) ($AS_SET['decrease_set'][$data['spec']] ?? ''), ENT_QUOTES, 'UTF-8');
$e_ps          = htmlspecialchars((string) $data['ps'], ENT_QUOTES, 'UTF-8');
$join_badge    = $joinfg ? " <span class='badge text-bg-warning'>併班</span>" : '';

$main = "
    <td class='text-nowrap'><span class='badge text-bg-success me-1'>{$row_i}</span>{$e_grade}{$join_badge}</td>
    <td class='text-nowrap'>{$e_class_label}</td>
    <td class='text-nowrap fw-semibold'>{$e_stud_name}</td>
    <td class='text-nowrap'>{$e_class_set}</td>
    <td class='text-nowrap'>{$e_time}</td>
    <td>{$e_spec}</td>
    <td class='text-end text-nowrap'>{$pay_sum}</td>
    <td>{$e_ps}</td>
    <td class='text-nowrap'>
        <button type='button' class='btn btn-sm btn-outline-primary edit me-1' data-id='{$e_id}' data-row='{$row_i}' aria-label='修改 {$e_stud_name}'>
            <i class='fa fa-pencil' aria-hidden='true'></i> 修改
        </button>
        <button type='button' class='btn btn-sm btn-outline-danger del' data-id='{$e_id}' data-name='{$e_stud_name}' aria-label='刪除 {$e_stud_name}'>
            <i class='fa fa-trash' aria-hidden='true'></i> 刪除
        </button>
    </td>
";

echo json_encode([
    'status'  => 'ok',
    'joinfg'  => $joinfg,
    'html'    => $main,
    'message' => '已儲存 ' . $data['stud_name'] . ' 的修改資料。',
], JSON_UNESCAPED_UNICODE);
exit;
