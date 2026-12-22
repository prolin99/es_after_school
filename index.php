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

// 必須登入才可存取課後照顧報名系統（保護學生個資）
if (empty($xoopsUser)) {
    redirect_header(XOOPS_URL . '/user.php', 3, _NOPERM);
}

$xoopsOption['template_main'] = 'as_index.tpl';
require_once XOOPS_ROOT_PATH . '/header.php';

/*-----------初始化資料區--------------*/
$data                    = [];
$data['class_list_c']    = es_class_name_list_c('long');
$data['class_list_c_s']  = es_class_name_list_c();
$data['month_data']      = get_month_list();
$month_id                = (int) ($data['month_data']['month_id'] ?? 0);
$my_class_id             = get_my_class_id();
$class_id                = $my_class_id;
$data['admin']           = (bool) $isAdmin;
$data['class_list']      = [];
$data['can_access']      = ($isAdmin || '' !== $my_class_id);

if ($isAdmin) {
    // 管理者可以選取多班
    $data['class_list']          = get_class_list();
    $req_class_id                = Request::getString('admin_class_id', '');
    if ('' !== $req_class_id && isset($data['class_list'][$req_class_id])) {
        $class_id = $req_class_id;
    } elseif ('' === $class_id) {
        $class_id = (string) (array_key_first($data['class_list']) ?? '101');
    }
    $data['month_data']['cando'] = ($month_id > 0) ? 1 : 0;
}

/*-----------執行動作判斷區----------*/
// 增加學生（僅接受 POST，並驗證 CSRF Token 與權限）
if ('POST' === Request::getMethod() && '' !== Request::getString('ADD', '', 'POST')) {
    Utility::xoops_security_check();

    if (!$data['can_access']) {
        redirect_header($_SERVER['PHP_SELF'], 3, _NOPERM);
    }

    if ($month_id <= 0 || empty($data['month_data']['cando'])) {
        redirect_header($_SERVER['PHP_SELF'], 3, '目前已超過填報截止時間，無法新增報名資料。');
    }

    $sel_stud = Request::getString('sel_stud', '', 'POST');
    if ('' !== $sel_stud) {
        // 非管理者強制使用自己的任教班級，避免跨班偽造
        $target_class_id = $isAdmin ? Request::getString('OCLASS_ID', $class_id, 'POST') : $my_class_id;
        if ($isAdmin && !isset($data['class_list'][$target_class_id])) {
            redirect_header($_SERVER['PHP_SELF'], 3, '班級資料不正確。');
        }

        $parts   = explode(',', $sel_stud, 3);
        $sit     = (int) ($parts[0] ?? 0);
        $name    = trim((string) ($parts[1] ?? ''));
        $stud_id = trim((string) ($parts[2] ?? ''));

        if ('' === $name) {
            redirect_header($_SERVER['PHP_SELF'], 3, '學生資料不完整。');
        }

        // 驗證各項選單參數是否在合法設定值內
        $grade_year   = Request::getInt('grade_year', 0, 'POST');
        $class_id_set = Request::getInt('class_id_set', 0, 'POST');
        $time_mode    = Request::getInt('time_mode', 0, 'POST');
        $spec         = Request::getInt('spec', 0, 'POST');
        $ps           = mb_substr(trim(Request::getString('ps', '', 'POST')), 0, 80, 'UTF-8');

        if (!isset($AS_SET['grade_set'][(string) $grade_year])) {
            $grade_year = (int) substr($target_class_id, 0, 1);
        }
        if (!isset($AS_SET['class_set'][$class_id_set])) {
            $class_id_set = 0;
        }
        if (!isset($AS_SET['time'][$time_mode])) {
            $time_mode = count($AS_SET['time']);
        }
        if (!isset($AS_SET['decrease_set'][$spec])) {
            $spec = 0;
        }

        $redirect_url = $_SERVER['PHP_SELF'] . ($isAdmin ? '?admin_class_id=' . rawurlencode($target_class_id) : '');

        // 檢查是否已存在
        $sql    = 'SELECT id FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE month_id = ? AND class_id_base = ? AND stud_name = ? LIMIT 1';
        $result = Utility::query($sql, 'iss', [$month_id, $target_class_id, $name]);
        $row    = $result ? $xoopsDB->fetchArray($result) : false;
        if (!empty($row['id'])) {
            redirect_header($redirect_url, 3, htmlspecialchars($name, ENT_QUOTES, 'UTF-8') . ' 已加入');
        } else {
            // 新增一筆
            $sql = 'INSERT INTO `' . $xoopsDB->prefix('afdb_sign') . '` (`month_id`, `grade_year`, `class_id`, `class_id_base`, `stud_name`, `stud_sex`, `time_mode`, `spec`, `ps`, `stud_id`, `class_sit_num`) VALUES (?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?)';
            Utility::query($sql, 'iiissiissi', [
                $month_id,
                $grade_year,
                $class_id_set,
                $target_class_id,
                $name,
                $time_mode,
                $spec,
                $ps,
                $stud_id,
                $sit,
            ]);
            header('Location: ' . $redirect_url);
            exit;
        }
    }
}

// 取得現在班級學生姓名
$data['class_stud']    = $data['can_access'] ? get_class_students($class_id) : [];
$data['sel_class']     = $class_id;
$data['grade_year']    = '' !== $class_id ? substr($class_id, 0, 1) : '';

// 取得各班別資料
$grade_data            = get_month_grade($month_id);

// 取得報名學生資料
$data['sign_studs']    = $data['can_access'] ? get_as_signs($month_id, $class_id, $grade_data, $isAdmin) : [];

// 預設為最後一個時段
$data['def_time_mode'] = count($AS_SET['time']);

/*-----------秀出結果區--------------*/
Utility::get_jquery();
Utility::token_form();
$xoopsTpl->assign('csrf_token', $GLOBALS['xoopsSecurity']->createToken());
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
$xoopsTpl->assign('AS_SET', $AS_SET);
$xoopsTpl->assign('data', $data);

require_once XOOPS_ROOT_PATH . '/footer.php';
