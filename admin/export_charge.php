<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2019-10-25
// $Id:$
// 配合郵局扣款的格式
// ------------------------------------------------------------------------- //
/*-----------引入檔案區--------------*/
use Xmf\Request;

require_once dirname(dirname(dirname(__DIR__))) . '/include/cp_header.php';
require_once dirname(__DIR__) . '/function.php';

if (empty($xoopsUser) || !is_object($xoopsModule) || !$xoopsUser->isAdmin($xoopsModule->getVar('mid'))) {
    redirect_header(XOOPS_URL, 3, _NOPERM);
}

require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel.php';
require_once XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel/IOFactory.php';

/*-----------執行動作判斷區----------*/
$month_id = Request::getInt('mid', 0, 'GET');
if ($month_id <= 0) {
    redirect_header('main.php', 3, '無效的期別編號。');
}

// 取得各班別資料與串接扣款帳戶之學生資料
$grade_data = get_month_grade($month_id);
$sign_studs = get_as_signs_join_charge($month_id, '', $grade_data, 1);

$objPHPExcel = new PHPExcel();
$objPHPExcel->setActiveSheetIndex(0);
$objActSheet = $objPHPExcel->getActiveSheet();
$objActSheet->setTitle('課後照顧');

$objActSheet->getDefaultRowDimension()->setRowHeight(15);

$row = 1;
// 標題行
$objActSheet
    ->setCellValue('A' . $row, '年級')
    ->setCellValue('B' . $row, '班級代號')
    ->setCellValue('C' . $row, '座號')
    ->setCellValue('D' . $row, '學生姓名')
    ->setCellValue('E' . $row, '繳費總額')
    ->setCellValue('F' . $row, '轉帳戶名')
    ->setCellValue('G' . $row, '轉帳戶身份證編號')
    ->setCellValue('H' . $row, '存款別(P/G)')
    ->setCellValue('I' . $row, '立帳局號')
    ->setCellValue('J' . $row, '存簿帳號')
    ->setCellValue('K' . $row, '劃撥帳號')
    ->setCellValue('L' . $row, '現金繳費(0/1)')
    ->setCellValue('M' . $row, '班年段')
    ->setCellValue('N' . $row, '班別')
    ->setCellValue('O' . $row, '時段')
    ->setCellValue('P' . $row, '減免')
    ->setCellValue('Q' . $row, '費用')
    ->setCellValue('R' . $row, '備註');

// 資料區
foreach ($sign_studs as $stud) {
    $row++;

    $class_base = (string) ($stud['class_id_base'] ?? '');
    $n_grade_id = (int) substr($class_base, 0, -2);
    $n_class_id = (int) $class_base - $n_grade_id * 100;

    $objActSheet->setCellValue('A' . $row, $n_grade_id);
    $objActSheet->setCellValue('B' . $row, $n_class_id);
    $objActSheet->setCellValue('C' . $row, (int) ($stud['class_sit_num'] ?? 0));
    $objActSheet->setCellValueExplicit('D' . $row, es_excel_safe_str($stud['oname'] ?? $stud['stud_name'] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValue('E' . $row, (int) ($stud['pay_sum'] ?? 0));
    $objActSheet->setCellValueExplicit('F' . $row, es_excel_safe_str($stud['acc_name'] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('G' . $row, es_excel_safe_str($stud['acc_person_id'] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('H' . $row, es_excel_safe_str($stud['acc_mode'] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('I' . $row, es_excel_safe_str($stud['acc_b_id'] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('J' . $row, es_excel_safe_str($stud['acc_id'] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('K' . $row, es_excel_safe_str($stud['acc_g_id'] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValue('L' . $row, '');
    $objActSheet->setCellValue('M' . $row, $stud['grade_year']);
    $objActSheet->setCellValueExplicit('N' . $row, es_excel_safe_str($AS_SET['class_set'][$stud['class_id']] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('O' . $row, es_excel_safe_str($AS_SET['time'][$stud['time_mode']] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('P' . $row, es_excel_safe_str($AS_SET['decrease_set'][$stud['spec']] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValue('Q' . $row, (int) ($stud['pay_sum'] ?? 0));
    $objActSheet->setCellValueExplicit('R' . $row, es_excel_safe_str($stud['ps'] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
}

while (ob_get_level() > 0) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment;filename=after_acc' . date('mdHi') . '.xlsx');
header('Cache-Control: max-age=0');

$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
$objWriter->save('php://output');
exit;
