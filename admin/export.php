<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-05-01
// $Id:$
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

/*-----------function區--------------*/
$class_list_c = es_class_name_list_c('long');

/*-----------執行動作判斷區----------*/
$month_id = Request::getInt('mid', 0, 'GET');
if ($month_id <= 0) {
    redirect_header('main.php', 3, '無效的期別編號。');
}

// 取得各班別資料與全部報名學生資料
$grade_data = get_month_grade($month_id);
$sign_studs = get_as_signs($month_id, '', $grade_data, 1);

$objPHPExcel = new PHPExcel();
$objPHPExcel->setActiveSheetIndex(0);
$objActSheet = $objPHPExcel->getActiveSheet();
$objActSheet->setTitle('課後照顧');

$objActSheet->getDefaultRowDimension()->setRowHeight(15);

$row = 1;
// 標題行
$objActSheet
    ->setCellValue('A' . $row, 'NO.')
    ->setCellValue('B' . $row, '年級')
    ->setCellValue('C' . $row, '原班')
    ->setCellValue('D' . $row, '學生姓名')
    ->setCellValue('E' . $row, '班別')
    ->setCellValue('F' . $row, '時段')
    ->setCellValue('G' . $row, '減免')
    ->setCellValue('H' . $row, '費用')
    ->setCellValue('I' . $row, '備註');

// 資料區
foreach ($sign_studs as $stud) {
    $row++;
    $objActSheet->setCellValue('A' . $row, $row - 1);
    $objActSheet->setCellValue('B' . $row, $stud['grade_year']);
    $objActSheet->setCellValueExplicit('C' . $row, es_excel_safe_str($class_list_c[$stud['class_id_base']] ?? $stud['class_id_base']), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('D' . $row, es_excel_safe_str($stud['stud_name']), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('E' . $row, es_excel_safe_str($AS_SET['class_set'][$stud['class_id']] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('F' . $row, es_excel_safe_str($AS_SET['time'][$stud['time_mode']] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValueExplicit('G' . $row, es_excel_safe_str($AS_SET['decrease_set'][$stud['spec']] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
    $objActSheet->setCellValue('H' . $row, (int) ($stud['pay_sum'] ?? 0));
    $objActSheet->setCellValueExplicit('I' . $row, es_excel_safe_str($stud['ps'] ?? ''), PHPExcel_Cell_DataType::TYPE_STRING);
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
