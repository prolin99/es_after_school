<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-05-01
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
    echo json_encode(['status' => 'error', 'message' => '您沒有編輯權限。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$month_data = get_month_list();
$month_id   = (int) ($month_data['month_id'] ?? 0);
if (!$isAdmin && ($month_id <= 0 || empty($month_data['cando']))) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => '目前已超過填報截止時間，無法編輯資料。'], JSON_UNESCAPED_UNICODE);
    exit;
}

/*-----------查詢待編輯資料----------*/
$id    = Request::getInt('id', 0, 'POST');
$row_i = Request::getInt('row_i', 0, 'POST');

if ($id <= 0) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => '無效的資料編號。'], JSON_UNESCAPED_UNICODE);
    exit;
}

if ($isAdmin) {
    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `id` = ? LIMIT 1';
    $result = Utility::query($sql, 'i', [$id]);
} else {
    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `id` = ? AND `class_id_base` = ? AND `month_id` = ? LIMIT 1';
    $result = Utility::query($sql, 'isi', [$id, $my_class_id, $month_id]);
}

$data = $result ? $xoopsDB->fetchArray($result) : false;
if (empty($data)) {
    http_response_code(404);
    echo json_encode(['status' => 'error', 'message' => '找不到該筆報名資料或無權限編輯。'], JSON_UNESCAPED_UNICODE);
    exit;
}

$class_list_c_s = es_class_name_list_c();
$e_id           = (int) $data['id'];
$e_class_base   = htmlspecialchars((string) $data['class_id_base'], ENT_QUOTES, 'UTF-8');
$e_class_label  = htmlspecialchars((string) ($class_list_c_s[$data['class_id_base']] ?? $data['class_id_base']), ENT_QUOTES, 'UTF-8');
$e_stud_name    = htmlspecialchars((string) $data['stud_name'], ENT_QUOTES, 'UTF-8');
$e_ps           = htmlspecialchars((string) $data['ps'], ENT_QUOTES, 'UTF-8');

$main  = "<td colspan='9' class='bg-light p-3'>";
$main .= "<form id='form_{$e_id}' class='es-inline-edit-form row g-2 align-items-end' method='post' action='ajax_as_save.php'>";

// 年段
$main .= "<div class='col-6 col-md-1'>";
$main .= "<label class='form-label small mb-1' for='edit_grade_{$e_id}'>年段</label>";
$main .= "<select id='edit_grade_{$e_id}' class='form-select form-select-sm' name='grade_year' aria-label='移動年段（併班情形下使用）'>";
foreach ($AS_SET['grade_set'] as $v) {
    $ev       = htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $selected = ((string) $data['grade_year'] === (string) $v) ? ' selected' : '';
    $main    .= "<option value='{$ev}'{$selected}>{$ev}</option>";
}
$main .= '</select></div>';

// 原班與學生姓名（唯讀顯示）
$main .= "<div class='col-6 col-md-2'>";
$main .= "<div class='small text-muted mb-1'>原班 / 姓名</div>";
$main .= "<div class='fw-bold py-1'>{$e_class_label} {$e_stud_name}</div>";
$main .= '</div>';

// 班別
$main .= "<div class='col-6 col-md-1'>";
$main .= "<label class='form-label small mb-1' for='edit_class_{$e_id}'>班別</label>";
$main .= "<select id='edit_class_{$e_id}' class='form-select form-select-sm' name='class_id_set' aria-label='指定班別（限多班情形下）'>";
foreach ($AS_SET['class_set'] as $k => $v) {
    $ek       = (int) $k;
    $ev       = htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $selected = ((int) $data['class_id'] === $ek) ? ' selected' : '';
    $main    .= "<option value='{$ek}'{$selected}>{$ev}</option>";
}
$main .= '</select></div>';

// 時段
$main .= "<div class='col-6 col-md-2'>";
$main .= "<label class='form-label small mb-1' for='edit_time_{$e_id}'>時段</label>";
$main .= "<select id='edit_time_{$e_id}' class='form-select form-select-sm' name='time_mode' aria-label='調整時段'>";
foreach ($AS_SET['time'] as $k => $v) {
    $ek       = (int) $k;
    $ev       = htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $selected = ((int) $data['time_mode'] === $ek) ? ' selected' : '';
    $main    .= "<option value='{$ek}'{$selected}>{$ev}</option>";
}
$main .= '</select></div>';

// 減免身份
$main .= "<div class='col-12 col-md-2'>";
$main .= "<label class='form-label small mb-1' for='edit_spec_{$e_id}'>減免身份</label>";
$main .= "<select id='edit_spec_{$e_id}' class='form-select form-select-sm' name='spec' aria-label='修改減免身份'>";
foreach ($AS_SET['decrease_set'] as $k => $v) {
    $ek       = (int) $k;
    $ev       = htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    $selected = ((int) $data['spec'] === $ek) ? ' selected' : '';
    $main    .= "<option value='{$ek}'{$selected}>{$ev}</option>";
}
$main .= '</select></div>';

// 備註
$main .= "<div class='col-12 col-md-2'>";
$main .= "<label class='form-label small mb-1' for='edit_ps_{$e_id}'>備註</label>";
$main .= "<input id='edit_ps_{$e_id}' type='text' class='form-control form-control-sm' maxlength='80' placeholder='備註說明文字' value='{$e_ps}' name='ps'>";
$main .= '</div>';

// 隱藏欄位與操作按鈕
$main .= "<div class='col-12 col-md-2 d-flex gap-1'>";
$main .= "<input type='hidden' value='{$e_id}' name='id'>";
$main .= "<input type='hidden' value='{$row_i}' name='row_i'>";
$main .= "<button type='submit' class='btn btn-sm btn-success save' aria-label='儲存 {$e_stud_name} 的變更'><i class='fa fa-check' aria-hidden='true'></i> 儲存</button>";
$main .= "<button type='button' class='btn btn-sm btn-secondary cancel-edit' aria-label='取消編輯 {$e_stud_name}'><i class='fa fa-times' aria-hidden='true'></i> 取消</button>";
$main .= '</div>';

$main .= '</form></td>';

echo json_encode(['status' => 'ok', 'html' => $main], JSON_UNESCAPED_UNICODE);
exit;
