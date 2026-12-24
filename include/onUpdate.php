<?php
use XoopsModules\Es_after_school\Update;

if (!class_exists(Update::class)) {
    require_once dirname(__DIR__) . '/class/Update.php';
}

function xoops_module_update_es_after_school(&$module, $old_version)
{
    if (!Update::chk_stud_id()) {
        Update::go_stud_id();
        Update::go_stud_id_full();
    }

    return true;
}
