<style>
.es-after-school .es-status-bar {
    min-height: 1.5rem;
}
.es-after-school button:focus-visible,
.es-after-school a:focus-visible,
.es-after-school input:focus-visible,
.es-after-school select:focus-visible {
    outline: 3px solid #0d6efd;
    outline-offset: 2px;
}
</style>

<div class="es-after-school container-fluid px-0">
    <{$toolbar|default:''}>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 my-3">
        <h2 class="h3 mb-0">現在期別：<{$data.month_data.monthdoc|default:'尚未建立期別'|escape:'html'}></h2>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <{if $data.month_data.cando|default:0 > 0 && $data.month_data.month_id|default:0 > 0}>
                <span class="badge text-bg-success fs-6">尚在填報期間！報名截止：<{$data.month_data.deadline|default:''|escape:'html'}></span>
            <{elseif $data.month_data.month_id|default:0 > 0}>
                <span class="badge text-bg-secondary fs-6">填報時間結束！報名截止：<{$data.month_data.deadline|default:''|escape:'html'}></span>
            <{/if}>

            <{if $data.can_access|default:false && $data.month_data.month_id|default:0 > 0}>
                <a class="btn btn-primary btn-sm" href="export.php?mid=<{$data.month_data.month_id|string_format:'%d'}>">
                    <i class="fa fa-file-excel-o" aria-hidden="true"></i> 下載點名冊
                </a>
            <{/if}>
        </div>
    </div>

    <{if !($data.can_access|default:false)}>
        <div class="alert alert-warning" role="alert">
            您目前沒有任教班級或管理權限，無法填報與檢視課後照顧名單。
        </div>
    <{else}>

        <{if $data.admin|default:false}>
            <form method="get" action="index.php" class="card card-body bg-light mb-3" name="main" aria-label="管理者切換班級">
                <div class="row g-2 align-items-center">
                    <div class="col-auto">
                        <label for="admin_class_id" class="col-form-label fw-semibold">選擇班級：</label>
                    </div>
                    <div class="col-auto">
                        <select id="admin_class_id" name="admin_class_id" class="form-select">
                            <{foreach key=cid item=cname from=$data.class_list_c}>
                                <option value="<{$cid|escape:'html'}>" <{if $cid == $data.sel_class}>selected<{/if}>><{$cname|escape:'html'}></option>
                            <{/foreach}>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-outline-primary">切換班級</button>
                    </div>
                    <div class="col-auto">
                        <span class="badge text-bg-danger">管理者權限</span>
                    </div>
                </div>
            </form>
        <{else}>
            <h3 class="h4 mb-3">
                任教班級：<{$data.class_list_c[$data.sel_class]|default:$data.sel_class|escape:'html'}>
            </h3>
        <{/if}>

        <{if $data.month_data.cando|default:0 > 0 && $data.month_data.month_id|default:0 > 0}>
            <form method="post" class="card border-primary mb-4" action="index.php" name="form2" aria-label="新增課後照顧報名學生">
                <div class="card-header bg-primary text-white fw-semibold">
                    新增報名學生
                </div>
                <div class="card-body">
                    <div class="row g-3 align-items-end">
                        <div class="col-12 col-sm-6 col-md-3">
                            <label class="form-label fw-semibold" for="sel_stud">學生</label>
                            <select id="sel_stud" name="sel_stud" class="form-select" required>
                                <{foreach key=key item=list from=$data.class_stud}>
                                    <option value="<{$list.class_sit_num|escape:'html'}>,<{$list.name|escape:'html'}>,<{$list.stud_id|escape:'html'}>"><{$list.class_sit_num|escape:'html'}>.<{$list.name|escape:'html'}></option>
                                <{/foreach}>
                            </select>
                        </div>

                        <div class="col-6 col-sm-3 col-md-2">
                            <label class="form-label fw-semibold" for="grade_year">年段班</label>
                            <select id="grade_year" name="grade_year" class="form-select" aria-describedby="grade_year_help">
                                <{foreach key=gk item=gv from=$AS_SET.grade_set}>
                                    <option value="<{$gv|escape:'html'}>" <{if $gv == $data.grade_year}>selected<{/if}>><{$gv|escape:'html'}></option>
                                <{/foreach}>
                            </select>
                            <div id="grade_year_help" class="form-text visually-hidden">人數太少時才進行年段合併</div>
                        </div>

                        <div class="col-6 col-sm-3 col-md-2">
                            <label class="form-label fw-semibold" for="time_mode">時段</label>
                            <select id="time_mode" name="time_mode" class="form-select">
                                <{foreach key=tk item=tv from=$AS_SET.time}>
                                    <option value="<{$tk|string_format:'%d'}>" <{if $tk == $data.def_time_mode}>selected<{/if}>><{$tv|escape:'html'}></option>
                                <{/foreach}>
                            </select>
                        </div>

                        <div class="col-6 col-sm-3 col-md-1">
                            <label class="form-label fw-semibold" for="class_id_set">班別</label>
                            <select id="class_id_set" name="class_id_set" class="form-select" aria-label="指定班別（開多班時選擇）">
                                <{foreach key=ck item=cv from=$AS_SET.class_set}>
                                    <option value="<{$ck|string_format:'%d'}>"><{$cv|escape:'html'}></option>
                                <{/foreach}>
                            </select>
                        </div>

                        <div class="col-6 col-sm-5 col-md-2">
                            <label class="form-label fw-semibold" for="spec">減免身份</label>
                            <select id="spec" name="spec" class="form-select">
                                <{foreach key=sk item=sv from=$AS_SET.decrease_set}>
                                    <option value="<{$sk|string_format:'%d'}>"><{$sv|escape:'html'}></option>
                                <{/foreach}>
                            </select>
                        </div>

                        <div class="col-12 col-sm-4 col-md-2">
                            <label class="form-label fw-semibold" for="ps">備註</label>
                            <input id="ps" name="ps" type="text" value="" maxlength="80" class="form-control" placeholder="備註說明文字">
                        </div>

                        <div class="col-12 d-flex justify-content-end">
                            <{$token_form|default:''}>
                            <input name="admin_class_id" type="hidden" value="<{$data.sel_class|escape:'html'}>">
                            <input name="class_id" type="hidden" value="<{$data.sel_class|escape:'html'}>">
                            <input name="OCLASS_ID" type="hidden" value="<{$data.sel_class|escape:'html'}>">
                            <button type="submit" class="btn btn-success" name="ADD" value="ADD">
                                <i class="fa fa-plus" aria-hidden="true"></i> 新增報名
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        <{/if}>

        <div id="as_ajax_alert" class="alert d-none" role="status" aria-live="polite"></div>

        <{assign var="row_i" value=1}>
        <div class="table-responsive">
            <table class="table table-bordered table-hover align-middle">
                <caption class="visually-hidden">課後照顧已報名學生名單</caption>
                <thead class="table-light">
                    <tr>
                        <th scope="col" class="text-nowrap">序號 / 年段</th>
                        <th scope="col" class="text-nowrap">原班</th>
                        <th scope="col" class="text-nowrap">姓名</th>
                        <th scope="col" class="text-nowrap">班別</th>
                        <th scope="col" class="text-nowrap">時段</th>
                        <th scope="col">減免</th>
                        <th scope="col" class="text-end text-nowrap" title="需等報名完成並由管理員計算公佈">費用</th>
                        <th scope="col">備註</th>
                        <{if $data.month_data.cando|default:0 > 0}>
                            <th scope="col" class="text-nowrap">操作</th>
                        <{/if}>
                    </tr>
                </thead>
                <tbody id="as_sign_tbody">
                    <{if empty($data.sign_studs)}>
                        <tr>
                            <td colspan="<{if $data.month_data.cando|default:0 > 0}>9<{else}>8<{/if}>" class="text-center text-muted py-4">
                                目前尚無報名學生資料。
                            </td>
                        </tr>
                    <{else}>
                        <{foreach key=key item=list from=$data.sign_studs}>
                            <tr id="row_<{$list.id|string_format:'%d'}>" class="<{if $list.joinfg|default:false}>table-warning<{/if}>" <{if $list.joinfg|default:false}>title="年段與原班不同（併班提醒）"<{/if}>>
                                <td class="text-nowrap">
                                    <span class="badge text-bg-success me-1"><{$row_i}></span><{$list.grade_year|escape:'html'}>
                                    <{if $list.joinfg|default:false}>
                                        <span class="badge text-bg-warning">併班</span>
                                    <{/if}>
                                </td>
                                <td class="text-nowrap"><{$data.class_list_c_s[$list.class_id_base]|default:$list.class_id_base|escape:'html'}></td>
                                <td class="text-nowrap fw-semibold"><{$list.stud_name|escape:'html'}></td>
                                <td class="text-nowrap"><{$AS_SET.class_set[$list.class_id]|default:''|escape:'html'}></td>
                                <td class="text-nowrap"><{$AS_SET.time[$list.time_mode]|default:''|escape:'html'}></td>
                                <td><{$AS_SET.decrease_set[$list.spec]|default:''|escape:'html'}></td>
                                <td class="text-end text-nowrap"><{$list.pay_sum|default:0|string_format:'%d'}></td>
                                <td><{$list.ps|default:''|escape:'html'}></td>
                                <{if $data.month_data.cando|default:0 > 0}>
                                    <td class="text-nowrap">
                                        <button type="button" class="btn btn-sm btn-outline-primary edit me-1" data-id="<{$list.id|string_format:'%d'}>" data-row="<{$row_i}>" aria-label="修改 <{$list.stud_name|escape:'html'}>">
                                            <i class="fa fa-pencil" aria-hidden="true"></i> 修改
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger del" data-id="<{$list.id|string_format:'%d'}>" data-name="<{$list.stud_name|escape:'html'}>" aria-label="刪除 <{$list.stud_name|escape:'html'}>">
                                            <i class="fa fa-trash" aria-hidden="true"></i> 刪除
                                        </button>
                                    </td>
                                <{/if}>
                            </tr>
                            <{assign var="row_i" value=$row_i+1}>
                        <{/foreach}>
                    <{/if}>
                </tbody>
            </table>
        </div>
    <{/if}>
</div>

<{if $data.can_access|default:false && $data.month_data.cando|default:0 > 0}>
<script>
(function($) {
    var csrfToken = "<{$csrf_token|default:''|escape:'javascript'}>";

    function showStatus(msg, isError) {
        var $alert = $('#as_ajax_alert');
        $alert
            .removeClass('d-none alert-success alert-danger')
            .addClass(isError ? 'alert-danger' : 'alert-success')
            .text(msg);
    }

    // 刪除報名學生
    $(document).on('click', '.del', function() {
        var $btn = $(this);
        var id = $btn.data('id');
        var name = $btn.data('name') || '該學生';
        var $tr = $btn.closest('tr');

        if (!confirm('是否確定要刪除「' + name + '」的報名資料？')) {
            return;
        }

        $btn.prop('disabled', true);
        $.ajax({
            url: 'ajax_as_del.php',
            type: 'POST',
            dataType: 'json',
            data: {
                id: id,
                XOOPS_TOKEN_REQUEST: csrfToken
            }
        }).done(function(res) {
            if (res && res.status === 'ok') {
                $tr.remove();
                showStatus(res.message || '已刪除報名資料。', false);
            } else {
                $btn.prop('disabled', false);
                showStatus((res && res.message) ? res.message : '刪除失敗，請稍後再試。', true);
            }
        }).fail(function(xhr) {
            $btn.prop('disabled', false);
            var msg = '刪除失敗（HTTP ' + xhr.status + '）。';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            showStatus(msg, true);
        });
    });

    // 載入行內編輯表單
    $(document).on('click', '.edit', function() {
        var $btn = $(this);
        var id = $btn.data('id');
        var rowI = $btn.data('row');
        var $tr = $btn.closest('tr');

        $tr.data('origHtml', $tr.html());
        $btn.prop('disabled', true);

        $.ajax({
            url: 'ajax_as_edit.php',
            type: 'POST',
            dataType: 'json',
            data: {
                id: id,
                row_i: rowI,
                XOOPS_TOKEN_REQUEST: csrfToken
            }
        }).done(function(res) {
            if (res && res.status === 'ok' && res.html) {
                $tr.html(res.html);
                $tr.find('select, input').first().trigger('focus');
            } else {
                $btn.prop('disabled', false);
                showStatus((res && res.message) ? res.message : '無法載入編輯表單。', true);
            }
        }).fail(function(xhr) {
            $btn.prop('disabled', false);
            var msg = '無法載入編輯表單（HTTP ' + xhr.status + '）。';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            showStatus(msg, true);
        });
    });

    // 取消編輯，還原原列內容
    $(document).on('click', '.cancel-edit', function() {
        var $tr = $(this).closest('tr');
        var origHtml = $tr.data('origHtml');
        if (origHtml) {
            $tr.html(origHtml);
            $tr.find('.edit').prop('disabled', false).trigger('focus');
        }
    });

    // 儲存行內編輯表單
    $(document).on('submit', '.es-inline-edit-form', function(e) {
        e.preventDefault();
        var $form = $(this);
        var $tr = $form.closest('tr');
        var $saveBtn = $form.find('.save');
        var postData = $form.serialize() + '&XOOPS_TOKEN_REQUEST=' + encodeURIComponent(csrfToken);

        $saveBtn.prop('disabled', true);
        $.ajax({
            url: 'ajax_as_save.php',
            type: 'POST',
            dataType: 'json',
            data: postData
        }).done(function(res) {
            if (res && res.status === 'ok' && res.html) {
                $tr.toggleClass('table-warning', !!res.joinfg);
                $tr.html(res.html);
                $tr.find('.edit').trigger('focus');
                showStatus(res.message || '已儲存修改資料。', false);
            } else {
                $saveBtn.prop('disabled', false);
                showStatus((res && res.message) ? res.message : '儲存失敗，請稍後再試。', true);
            }
        }).fail(function(xhr) {
            $saveBtn.prop('disabled', false);
            var msg = '儲存失敗（HTTP ' + xhr.status + '）。';
            if (xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            showStatus(msg, true);
        });
    });
})(jQuery);
</script>
<{/if}>
