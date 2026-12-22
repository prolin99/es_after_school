<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-03-01
// $Id:$
// ------------------------------------------------------------------------- //

/*-----------引入檔案區--------------*/
use Xmf\Request;
use XoopsModules\Tadtools\Utility;

// 樣版
$xoopsOption['template_main'] = 'ad_index_tpl.html';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';

/*-----------執行動作判斷區----------*/
if ('POST' === Request::getMethod()) {
    // 新建一期
    if ('' !== Request::getString('ADD', '', 'POST')) {
        Utility::xoops_security_check();

        $month_doc = mb_substr(trim(Request::getString('month_doc', '', 'POST')), 0, 40, 'UTF-8');
        $deadline  = trim(Request::getString('deadline', '', 'POST'));
        $oldmonth  = Request::getInt('oldmonth', 0, 'POST');

        if ('' === $month_doc) {
            redirect_header('main.php', 3, '請輸入期別代號。');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $deadline)) {
            redirect_header('main.php', 3, '報名截止日格式不正確（請使用 YYYY-MM-DD）。');
        }

        $sql = 'INSERT INTO `' . $xoopsDB->prefix('afdb_month') . '` (`monthdoc`, `deadline`) VALUES (?, ?)';
        Utility::query($sql, 'ss', [$month_doc, $deadline]);

        // 取得 month_id
        $month_id = (int) $xoopsDB->getInsertId();

        // 建立各年級、各時段設定
        $sql_grade = 'INSERT INTO `' . $xoopsDB->prefix('afdb_grade') . '` (`month_id`, `grade_year`, `time_mode`, `cost`, `stud_dc`, `sect_num`, `teacher_dc`, `class_num`, `stud_num`, `pay`, `pay_sum`) VALUES (?, ?, ?, ?, 0, 0, ?, 0, 0, 0, 0)';
        foreach ($AS_SET['grade_set'] as $y) {
            foreach ($AS_SET['time_cost_set'] as $tk => $time_cost) {
                Utility::query($sql_grade, 'iiiid', [
                    $month_id,
                    (int) $y,
                    (int) $tk,
                    (int) $time_cost,
                    (float) $AS_SET['dc_set'],
                ]);
            }
        }

        // 匯入上期資料
        if ($oldmonth > 0 && $month_id !== $oldmonth) {
            $sql_old = 'SELECT * FROM `' . $xoopsDB->prefix('afdb_sign') . '` WHERE `month_id` = ? ORDER BY grade_year, class_id, class_sit_num';
            $result  = Utility::query($sql_old, 'i', [$oldmonth]);
            if ($result) {
                $sql_ins = 'INSERT INTO `' . $xoopsDB->prefix('afdb_sign') . '` (`month_id`, `grade_year`, `class_id`, `class_id_base`, `stud_name`, `stud_sex`, `time_mode`, `spec`, `ps`, `stud_id`, `class_sit_num`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                while ($row = $xoopsDB->fetchArray($result)) {
                    Utility::query($sql_ins, 'iiissiiissi', [
                        $month_id,
                        (int) $row['grade_year'],
                        (int) $row['class_id'],
                        (string) $row['class_id_base'],
                        (string) $row['stud_name'],
                        (int) $row['stud_sex'],
                        (int) $row['time_mode'],
                        (int) $row['spec'],
                        (string) $row['ps'],
                        (string) $row['stud_id'],
                        (int) $row['class_sit_num'],
                    ]);
                }
            }
        }

        redirect_header('main.php', 2, '已成功新增期別：' . htmlspecialchars($month_doc, ENT_QUOTES, 'UTF-8'));
    }

    // 更改填報截止日期
    if ('' !== Request::getString('SetDate', '', 'POST')) {
        Utility::xoops_security_check();

        $new_deadline = trim(Request::getString('new_deadline', '', 'POST'));
        $oldmonth     = Request::getInt('oldmonth', 0, 'POST');
        if ($oldmonth <= 0 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $new_deadline)) {
            redirect_header('main.php', 3, '截止日期格式不正確（請使用 YYYY-MM-DD）。');
        }

        $sql = 'UPDATE `' . $xoopsDB->prefix('afdb_month') . '` SET `deadline` = ? WHERE `month_id` = ?';
        Utility::query($sql, 'si', [$new_deadline, $oldmonth]);
        redirect_header('main.php', 2, '已更新報名截止日期為 ' . htmlspecialchars($new_deadline, ENT_QUOTES, 'UTF-8'));
    }

    // 寫入並計算
    if ('calc' === Request::getString('calc', '', 'POST')) {
        Utility::xoops_security_check();

        $oldmonth = Request::getInt('oldmonth', 0, 'POST');
        if ($oldmonth > 0) {
            $grade_rows = get_month_grade($oldmonth);
            $stud_count = get_month_sign_team($oldmonth);
            do_calc($grade_rows, $stud_count, true);
        }
        redirect_header('main.php', 2, '已完成費用計算並寫入公佈。');
    }

    // 刪除舊期別資料
    if ('clear_old_data' === Request::getString('clear_old_data', '', 'POST')) {
        Utility::xoops_security_check();

        $oldmonth = Request::getInt('oldmonth', 0, 'POST');
        if ($oldmonth > 0) {
            clear_data($oldmonth);
        }
        redirect_header('main.php', 2, '已刪除先前舊期別資料。');
    }
}

// 取得最近的期別
$month_data = get_month_list();
$month_id   = (int) ($month_data['month_id'] ?? 0);

// 如果沒有 stud_id 修正，程式更新過程中未補，再次檢查
if ($month_id > 0) {
    stud_id_fix($month_id);
}

// 取得年級班別設定
$data = get_month_grade($month_id);

// 取得人數並計算
$stud_count = get_month_sign_team($month_id);
$data       = do_calc($data, $stud_count);

/*-----------秀出結果區--------------*/
Utility::get_jquery();
Utility::token_form();
$xoopsTpl->assign('csrf_token', $GLOBALS['xoopsSecurity']->createToken());
$xoopsTpl->assign('month_data', $month_data);
$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('AS_SET', $AS_SET);

require_once __DIR__ . '/footer.php';
