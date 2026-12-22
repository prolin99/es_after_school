<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-05-01
// $Id:$
// ------------------------------------------------------------------------- //
/*-----------引入檔案區--------------*/
use Xmf\Request;

require_once __DIR__ . '/header.php';

// 必須登入且為管理者或任教班級導師才可匯出點名冊
if (empty($xoopsUser)) {
    redirect_header(XOOPS_URL . '/user.php', 3, _NOPERM);
}

$my_class_id = get_my_class_id();
if (!$isAdmin && '' === $my_class_id) {
    redirect_header('index.php', 3, _NOPERM);
}

require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel.php';
require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel/IOFactory.php';

/*-----------function區--------------*/
$class_list_c = es_class_name_list_c('long');

function newpage($page, $title)
{
    global $objPHPExcel;

    if ($page > 0) {
        $objPHPExcel->createSheet();
    }
    $objPHPExcel->setActiveSheetIndex($page);
    $objActSheet = $objPHPExcel->getActiveSheet();
    $safe_title  = mb_substr(preg_replace('/[\\\\\/\?\*\[\]:]/', '_', (string) $title), 0, 31, 'UTF-8');
    $objActSheet->setTitle('' !== $safe_title ? $safe_title : ('Sheet' . ($page + 1)));

    $objActSheet->getDefaultRowDimension()->setRowHeight(15);

    $row = 1;
    $objActSheet->getRowDimension(1)->setRowHeight(30);
    $objActSheet->getColumnDimension('G')->setWidth(50);

    // 標題行
    $objActSheet
        ->setCellValue('A' . $row, 'NO.')
        ->setCellValue('B' . $row, '年級')
        ->setCellValue('C' . $row, '時段')
        ->setCellValue('D' . $row, '班別')
        ->setCellValue('E' . $row, '原班')
        ->setCellValue('F' . $row, '學生姓名');

    $col = 'F';
    for ($i = 1; $i <= 20; $i++) {
        $col++;
        $col_str = $col . '1';
        $objActSheet->setCellValue($col_str, $i . "\n   /");
        $objActSheet->getColumnDimension($col)->setWidth(5);
    }
}

/*-----------執行動作判斷區----------*/
$month_id = Request::getInt('mid', 0, 'GET');
if ($month_id <= 0) {
    redirect_header('index.php', 3, '無效的期別編號。');
}

// 取得各班別資料與報名學生資料（非管理者僅匯出自己任教班級）
$grade_data = get_month_grade($month_id);
$sign_studs = get_as_signs($month_id, $my_class_id, $grade_data, $isAdmin);

if (empty($sign_studs)) {
    redirect_header('index.php', 3, '目前尚無可匯出的報名名單。');
}

$objPHPExcel = new PHPExcel();
$page        = -1;
$old_grade   = '';
$row         = 1;

foreach ($sign_studs as $stud) {
    // 依年級班別分頁
    $class_label = $AS_SET['class_set'][$stud['class_id']] ?? '';
    $grade_grade = $stud['grade_year'] . $class_label;

    if ($old_grade !== $grade_grade) {
        newpage($page + 1, $grade_grade);
        $old_grade = $grade_grade;
        $page++;
        $row = 1;
    }
    $row++;

    $sheet = $objPHPExcel->setActiveSheetIndex($page);
    $sheet->setCellValue('A' . $row, $row - 1);
    $sheet->setCellValue('B' . $row, $stud['grade_year']);
    $sheet->setCellValueExplicit('C' . $row, es_excel_safe_str($AS_SET['time'][$stud['time_mode']] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('D' . $row, es_excel_safe_str($class_label), PHPExcel_Cell_DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('E' . $row, es_excel_safe_str($class_list_c[$stud['class_id_base']] ?? $stud['class_id_base']), PHPExcel_Cell_DataType::TYPE_STRING);
    $sheet->setCellValueExplicit('F' . $row, es_excel_safe_str($stud['stud_name']), PHPExcel_Cell_DataType::TYPE_STRING);
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename=after' . date('mdHi') . '.xlsx');
header('Cache-Control: max-age=0');

$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
$objWriter->save('php://output');
exit;
