<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-02-16
// $Id:$
// ------------------------------------------------------------------------- //

use XoopsModules\Tadtools\Utility;

// 需要單位名稱模組(e_stud_import)1.9
if (!file_exists(XOOPS_ROOT_PATH . '/modules/e_stud_import/es_comm_function.php')) {
    redirect_header('http://campus-xoops.tn.edu.tw/modules/tad_modules/index.php?module_sn=33', 3, '需要單位名稱模組(e_stud_import)1.9以上');
}
require_once XOOPS_ROOT_PATH . '/modules/e_stud_import/es_comm_function.php';

/********************* 自訂參數初始化 *********************/
$AS_SET = [
    'decrease_set'  => [],
    'time'          => [],
    'time_cost_set' => [],
    'grade_set'     => [],
    'class_set'     => [],
    'dc_set'        => 0.7,
    'studs'         => 25,
    'stud_down'     => [],
];

// 身份
$posit_raw         = (string) ($xoopsModuleConfig['es_as_posit'] ?? '');
$decrease_set_list = preg_split("/\r\n|\r|\n/", $posit_raw);
$i                 = 0;
if (is_array($decrease_set_list)) {
    foreach ($decrease_set_list as $v) {
        $v = trim($v);
        if ('' !== $v) {
            $AS_SET['decrease_set'][$i++] = $v;
        }
    }
}

// 時段，金額
$timesect_raw = (string) ($xoopsModuleConfig['es_as_timesect'] ?? '');
$time_set_def = preg_split('/[;]/', $timesect_raw);
$i            = 0;
if (is_array($time_set_def)) {
    foreach ($time_set_def as $v) {
        $v = trim($v);
        if ('' === $v) {
            continue;
        }
        $i++;
        $split_data                   = preg_split('/[,]/', $v);
        $AS_SET['time'][$i]           = trim((string) ($split_data[0] ?? ''));
        $AS_SET['time_cost_set'][$i]  = (float) trim((string) ($split_data[1] ?? 0));
    }
}

// 開課年級
$grade_raw = (string) ($xoopsModuleConfig['es_as_grade'] ?? '');
$grade_set = preg_split('/[,;]/', $grade_raw);
if (is_array($grade_set)) {
    foreach ($grade_set as $v) {
        $v = trim($v);
        if ('' !== $v) {
            $AS_SET['grade_set'][$v] = $v;
        }
    }
}

// 開班
$class_raw = (string) ($xoopsModuleConfig['es_as_class'] ?? '');
$class_arr = preg_split('/[,]/', $class_raw);
if (is_array($class_arr)) {
    foreach ($class_arr as $k => $v) {
        $AS_SET['class_set'][$k] = trim($v);
    }
}

// 預設成數
$dc_val           = (float) ($xoopsModuleConfig['es_as_percent'] ?? 0.7);
$AS_SET['dc_set'] = $dc_val > 0 ? $dc_val : 0.7;

// 預設最多幾人
$studs_val       = (int) ($xoopsModuleConfig['es_as_studs_in'] ?? 25);
$AS_SET['studs'] = $studs_val > 0 ? $studs_val : 25;

// 未滿 15 人折扣
$stud_down_raw = (string) ($xoopsModuleConfig['es_as_studs_down'] ?? '');
$stud_down_arr = preg_split('/[,]/', $stud_down_raw);
if (is_array($stud_down_arr)) {
    foreach ($stud_down_arr as $k => $v) {
        $AS_SET['stud_down'][$k] = (float) trim($v);
    }
}

/********************* 共同函數 *********************/

/**
 * 防止 Excel 公式注入（以 = + - @ 開頭的字串改以單引號前綴）
 */
function es_excel_safe_str($value)
{
    $str = (string) $value;
    if ('' !== $str && in_array($str[0], ['=', '+', '-', '@'], true)) {
        return "'" . $str;
    }

    return $str;
}

/**
 * 取得最近的期別
 *
 * @return array
 */
function get_month_list()
{
    global $xoopsDB;
    $data = [
        'month_id' => 0,
        'monthdoc' => '',
        'deadline' => '',
        'cando'    => 0,
    ];

    $sql    = 'SELECT *, (deadline >= (NOW() - INTERVAL 1 DAY)) AS cando FROM `' . $xoopsDB->prefix('afdb_month') . '` ORDER BY month_id DESC LIMIT 0, 1';
    $result = Utility::query($sql);
    if ($result) {
        $row = $xoopsDB->fetchArray($result);
        if (is_array($row)) {
            $data = $row;
        }
    }

    return $data;
}

/**
 * 取得各年級的設定
 *
 * @param int $month_id
 * @return array
 */
function get_month_grade($month_id)
{
    global $xoopsDB;
    $month_id = (int) $month_id;
    $data     = [];
    if ($month_id <= 0) {
        return $data;
    }

    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_grade') . '` WHERE `month_id` = ? ORDER BY month_id, grade_year, time_mode';
    $result = Utility::query($sql, 'i', [$month_id]);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $k        = $row['grade_year'] . '_' . $row['time_mode'];
            $data[$k] = $row;
        }
    }

    return $data;
}

/**
 * 取得各班人數
 *
 * @param int $month_id
 * @return array
 */
function get_month_sign_team($month_id)
{
    global $xoopsDB, $AS_SET;
    $month_id  = (int) $month_id;
    $data      = [];
    $max_studs = max(1, (int) ($AS_SET['studs'] ?? 25));

    if ($month_id <= 0) {
        return $data;
    }

    $sql    = 'SELECT month_id, grade_year, time_mode, COUNT(*) AS cc FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `month_id` = ? GROUP BY month_id, grade_year, time_mode ORDER BY time_mode DESC';
    $result = Utility::query($sql, 'i', [$month_id]);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $row['cc']        = (int) $row['cc'];
            $row['class_num'] = (int) floor($row['cc'] / $max_studs) + 1;
            $k                = $row['grade_year'] . '_' . $row['time_mode'];
            $data[$k]         = $row;
        }
    }

    foreach ($data as $k => $row) {
        $time_mode = (int) ($row['time_mode'] ?? 0);
        $cc        = (int) ($row['cc'] ?? 0);
        if ($cc > 0 && $time_mode > 1) {
            // 比較早時段人數要加入後面時段者
            $k_b                    = $row['grade_year'] . '_' . ($time_mode - 1);
            $prev_cc                = (int) ($data[$k_b]['cc'] ?? 0);
            $row_b                  = $row;
            $row_b['time_mode']     = $time_mode - 1;
            $row_b['cc']            = $prev_cc + $cc;
            $row_b['class_num']     = (int) floor($row_b['cc'] / $max_studs) + 1;
            $row_b['stud_num_show'] = " {$prev_cc} + {$cc} ";
            $data[$k_b]             = $row_b;
        }
    }

    return $data;
}

/**
 * 取得全校班級列表
 *
 * @return array
 */
function get_class_list()
{
    global $xoopsDB;
    $data = [];

    $sql    = 'SELECT class_id FROM `' . $xoopsDB->prefix('e_student') . '` GROUP BY class_id ORDER BY class_id';
    $result = Utility::query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $data[$row['class_id']] = $row['class_id'];
        }
    }

    return $data;
}

/**
 * 取得該班的學生姓名資料
 *
 * @param string $class_id
 * @param string $mode class|grade|all
 * @return array
 */
function get_class_students($class_id, $mode = 'class')
{
    global $xoopsDB;
    $data     = [];
    $class_id = (string) $class_id;

    if ('all' === $mode) {
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('e_student') . '` ORDER BY class_id, `class_sit_num`';
        $result = Utility::query($sql);
    } elseif ('grade' === $mode) {
        $grade  = substr($class_id, 0, 1) . '%';
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('e_student') . '` WHERE class_id LIKE ? ORDER BY class_id, `class_sit_num`';
        $result = Utility::query($sql, 's', [$grade]);
    } else {
        if ('' === $class_id) {
            return $data;
        }
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('e_student') . '` WHERE class_id = ? ORDER BY `class_sit_num`';
        $result = Utility::query($sql, 's', [$class_id]);
    }

    if ($result) {
        while ($stud = $xoopsDB->fetchArray($result)) {
            $data[$stud['stud_id']] = $stud;
        }
    }

    return $data;
}

/**
 * 取得目前已報名資料
 *
 * @param int    $month_id
 * @param string $class_id
 * @param array  $grade_data
 * @param bool|int $isAdmin
 * @return array
 */
function get_as_signs($month_id, $class_id, $grade_data, $isAdmin = 0)
{
    global $xoopsDB;
    $month_id = (int) $month_id;
    $class_id = (string) $class_id;
    $data     = [];

    if ($month_id <= 0) {
        return $data;
    }

    if ($isAdmin) {
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE month_id = ? ORDER BY grade_year, class_id, time_mode, class_id_base, stud_name';
        $result = Utility::query($sql, 'i', [$month_id]);
    } else {
        if ('' === $class_id) {
            return $data;
        }
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE month_id = ? AND class_id_base = ? ORDER BY stud_name';
        $result = Utility::query($sql, 'is', [$month_id, $class_id]);
    }

    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $grade_time     = $row['grade_year'] . '_' . $row['time_mode'];
            $row['pay_sum'] = $grade_data[$grade_time]['pay_sum'] ?? 0;
            // 如果年級和年段不同做提醒
            $row['joinfg'] = ((string) $row['grade_year'] !== substr((string) $row['class_id_base'], 0, 1));
            $data[]        = $row;
        }
    }

    return $data;
}

/**
 * 取得目前已報名資料並串接郵局扣款帳戶資料
 *
 * @param int      $month_id
 * @param string   $class_id
 * @param array    $grade_data
 * @param bool|int $isAdmin
 * @return array
 */
function get_as_signs_join_charge($month_id, $class_id, $grade_data, $isAdmin = 0)
{
    global $xoopsDB;
    $month_id = (int) $month_id;
    $class_id = (string) $class_id;
    $data     = [];

    if ($month_id <= 0) {
        return $data;
    }

    if ($isAdmin) {
        $sql = 'SELECT a.*, c.*, a.stud_name AS oname FROM `' . $xoopsDB->prefix('afdb_sign') . '` a LEFT JOIN `' . $xoopsDB->prefix('charge_account') . '` c ON (a.stud_id = c.stud_sn) WHERE a.month_id = ? ORDER BY a.grade_year, a.class_id, a.time_mode, a.class_id_base, a.stud_name';
        $result = Utility::query($sql, 'i', [$month_id]);
    } else {
        if ('' === $class_id) {
            return $data;
        }
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE month_id = ? AND class_id_base = ? ORDER BY stud_name';
        $result = Utility::query($sql, 'is', [$month_id, $class_id]);
    }

    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $grade_time     = $row['grade_year'] . '_' . $row['time_mode'];
            $row['pay_sum'] = $grade_data[$grade_time]['pay_sum'] ?? 0;
            $row['joinfg']  = ((string) $row['grade_year'] !== substr((string) $row['class_id_base'], 0, 1));
            $data[]         = $row;
        }
    }

    return $data;
}

/**
 * 取得全部級任名冊
 *
 * @return array
 */
function get_class_teacher_list()
{
    global $xoopsDB;
    $class_id = [];

    $sql    = 'SELECT t.uid, t.class_id, u.name FROM `' . $xoopsDB->prefix('e_classteacher') . '` t, `' . $xoopsDB->prefix('users') . '` u WHERE t.uid = u.uid';
    $result = Utility::query($sql);
    if ($result) {
        while ($data_row = $xoopsDB->fetchArray($result)) {
            $class_id[$data_row['class_id']] = $data_row['name'];
        }
    }

    return $class_id;
}

/**
 * 取得 $uid 的任教班級
 *
 * @param int $uid
 * @return string
 */
function get_my_class_id($uid = 0)
{
    global $xoopsDB, $xoopsUser;
    $class_id = '';
    $uid      = (int) $uid;

    if ($uid <= 0) {
        if (empty($xoopsUser) || !is_object($xoopsUser)) {
            return $class_id;
        }
        $uid = (int) $xoopsUser->uid();
    }

    $sql    = 'SELECT class_id FROM `' . $xoopsDB->prefix('e_classteacher') . '` WHERE uid = ?';
    $result = Utility::query($sql, 'i', [$uid]);
    if ($result) {
        while ($data_row = $xoopsDB->fetchArray($result)) {
            $class_id = (string) $data_row['class_id'];
        }
    }

    return $class_id;
}

/**
 * 計算費用並選擇性寫入資料庫
 *
 * @param array $data
 * @param array $stud_count
 * @param bool  $save_fg
 * @return array
 */
function do_calc($data, $stud_count, $save_fg = false)
{
    global $xoopsDB, $AS_SET;
    if (!is_array($data)) {
        return [];
    }

    $grade_pay_sum = [];
    foreach ($data as $k => $v) {
        $grade      = (int) ($v['grade_year'] ?? 0);
        $cost       = (float) ($v['cost'] ?? 0);
        $sect_num   = (int) ($v['sect_num'] ?? 0);
        $teacher_dc = (float) ($v['teacher_dc'] ?? 0);

        // 人數
        $stud_num                 = (int) ($stud_count[$k]['cc'] ?? 0);
        $data[$k]['stud_num']     = $stud_num;
        $data[$k]['stud_num_show'] = (string) ($stud_count[$k]['stud_num_show'] ?? '');

        // 班數
        $class_num             = (int) ($stud_count[$k]['class_num'] ?? 0);
        $data[$k]['class_num'] = $class_num;

        // 計算折扣數
        $stud_in_class = 0;
        if ($class_num > 0) {
            $stud_in_class = (int) ceil($stud_num / $class_num);
        }
        $stud_dc = (float) ($AS_SET['stud_down'][$stud_in_class] ?? 0);
        if ($stud_dc <= 0) {
            $stud_dc = 1.0;
        }
        $data[$k]['stud_dc'] = $stud_dc;

        // 計算：鐘點費×鐘點折數×每期節數÷鐘點費佔成數×班級數÷學生數
        $pay = 0;
        if ($sect_num > 0 && $stud_num > 0 && $teacher_dc > 0) {
            $pay = (int) floor($cost * $stud_dc * $sect_num / $teacher_dc * $class_num / $stud_num);
        }
        $data[$k]['pay'] = $pay;

        if (!isset($grade_pay_sum[$grade])) {
            $grade_pay_sum[$grade] = 0;
        }
        $grade_pay_sum[$grade] += $pay;
        $data[$k]['pay_sum']   = $grade_pay_sum[$grade];

        // 寫入資料庫中
        if ($save_fg) {
            $sql = 'UPDATE `' . $xoopsDB->prefix('afdb_grade') . '` SET `stud_dc` = ?, `class_num` = ?, `stud_num` = ?, `pay` = ?, `pay_sum` = ? WHERE `id` = ?';
            Utility::query($sql, 'diiiii', [
                $stud_dc,
                $class_num,
                $stud_num,
                $pay,
                (int) $data[$k]['pay_sum'],
                (int) $data[$k]['id'],
            ]);
        }
    }

    return $data;
}

/**
 * 刪除 $month_id 之前的資料
 *
 * @param int $month_id
 */
function clear_data($month_id)
{
    global $xoopsDB;
    $month_id = (int) $month_id;
    if ($month_id <= 0) {
        return;
    }

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('afdb_grade') . '` WHERE `month_id` < ?';
    Utility::query($sql, 'i', [$month_id]);

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('afdb_month') . '` WHERE `month_id` < ?';
    Utility::query($sql, 'i', [$month_id]);

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `month_id` < ?';
    Utility::query($sql, 'i', [$month_id]);
}

/**
 * 自動補齊缺漏的 stud_id 與座號
 *
 * @param int $month_id
 */
function stud_id_fix($month_id)
{
    global $xoopsDB;
    $month_id = (int) $month_id;
    if ($month_id <= 0) {
        return;
    }

    $cc     = 0;
    $sql    = 'SELECT COUNT(`stud_id`) AS cc FROM `' . $xoopsDB->prefix('afdb_sign') . "` WHERE `month_id` = ? AND `stud_id` = ''";
    $result = Utility::query($sql, 'i', [$month_id]);
    if ($result) {
        $data_row = $xoopsDB->fetchArray($result);
        $cc       = (int) ($data_row['cc'] ?? 0);
    }

    if ($cc === 0) {
        return;
    }

    $sql = 'SELECT A.id, S.stud_id AS Ostud_id, S.class_sit_num AS Oclass_sit_num FROM `' . $xoopsDB->prefix('afdb_sign') . '` A LEFT JOIN `' . $xoopsDB->prefix('e_student') . "` S ON S.class_id = A.class_id_base AND S.name = A.stud_name WHERE A.month_id = ? AND A.stud_id = ''";
    $result = Utility::query($sql, 'i', [$month_id]);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $ostud_id = (string) ($row['Ostud_id'] ?? '');
            $osit_num = (int) ($row['Oclass_sit_num'] ?? 0);
            if ('' === $ostud_id) {
                continue;
            }
            $sql_U = 'UPDATE `' . $xoopsDB->prefix('afdb_sign') . '` SET `stud_id` = ?, `class_sit_num` = ? WHERE `id` = ?';
            Utility::query($sql_U, 'sii', [$ostud_id, $osit_num, (int) $row['id']]);
        }
    }
}
