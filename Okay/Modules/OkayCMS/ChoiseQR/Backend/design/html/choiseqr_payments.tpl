{$meta_title = $btr->okaycms__choiseqr__title scope=global}

<link rel="stylesheet" href="{$rootUrl}/Okay/Modules/OkayCMS/ChoiseQR/Backend/design/css/choiseqr.css">

{* Назва сторінки *}
<div class="main_header">
    <div class="main_header__item">
        <div class="main_header__inner">
            <div class="box_heading heading_page">
                {$btr->okaycms__choiseqr__title|escape}
            </div>
            <div class="box_btn_heading">
                <a class="btn btn_small btn-info" href="{url controller='OkayCMS.ChoiseQR.ChoiseQRSettingsAdmin' tab=null page=null keyword=null id=null}">
                    {include file='svg_icon.tpl' svgId='left_settings' width=16 height=16}
                    <span>{$btr->okaycms__choiseqr__menu_settings|escape}</span>
                </a>
            </div>
        </div>
    </div>
</div>

{if $message_success}
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12">
            <div class="alert alert--center alert--icon alert--success">
                <div class="alert__content">
                    <div class="alert__title">
                        {if $message_success == 'added'}{$btr->okaycms__choiseqr__added|escape}
                        {elseif $message_success == 'deleted'}{$btr->okaycms__choiseqr__deleted|escape}{/if}
                    </div>
                </div>
            </div>
        </div>
    </div>
{/if}

{if $message_error}
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12">
            <div class="alert alert--center alert--icon alert--error">
                <div class="alert__content">
                    <div class="alert__title">
                        {if $message_error == 'empty_number'}{$btr->okaycms__choiseqr__error_number|escape}
                        {elseif $message_error == 'empty_amount'}{$btr->okaycms__choiseqr__error_amount|escape}
                        {elseif $message_error == 'empty_payment_method'}{$btr->okaycms__choiseqr__error_payment_method|escape}
                        {elseif $message_error == 'number_exists'}{$btr->okaycms__choiseqr__error_number_exists|escape}
                        {elseif $message_error == 'link_failed'}{$btr->okaycms__choiseqr__error_link_failed|escape}
                        {elseif $message_error == 'held_cannot_delete'}{$btr->okaycms__choiseqr__error_held_cannot_delete|escape}
                        {elseif $message_error == 'paid_cannot_delete'}{$btr->okaycms__choiseqr__error_paid_cannot_delete|escape}
                        {elseif $message_error == 'no_deleted_status'}{$btr->okaycms__choiseqr__error_no_deleted_status|escape}
                        {elseif $message_error == 'already_deleted'}{$btr->okaycms__choiseqr__error_already_deleted|escape}
                        {elseif $message_error == 'not_confirmed'}{$btr->okaycms__choiseqr__error_not_confirmed|escape}
                        {elseif $message_error == 'not_found'}{$btr->okaycms__choiseqr__error_not_found|escape}
                        {/if}
                    </div>
                </div>
            </div>
        </div>
    </div>
{/if}

{if !$payment_methods}
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12">
            <div class="alert alert--icon alert--warning">
                <div class="alert__content">
                    <div class="alert__title">{$btr->okaycms__choiseqr__no_liqpay|escape}</div>
                </div>
            </div>
        </div>
    </div>
{/if}

{* Щойно створене посилання *}
{if $current_payment && $current_payment->payment_url}
    <div class="boxed">
        <div class="heading_box">
            {$btr->okaycms__choiseqr__link_for|escape} ChoiseQR №{$current_payment->choiseqr_number|escape}
            ({$current_payment->amount|escape} {$main_currency->sign|escape})
        </div>
        <div class="input-group">
            <input id="fn_choiseqr_link" class="form-control" type="text" readonly value="{$current_payment->payment_url|escape}"/>
            <span class="input-group-btn">
                <button type="button" class="btn btn_small btn_blue fn_choiseqr_copy" data-target="#fn_choiseqr_link">{$btr->okaycms__choiseqr__copy|escape}</button>
                <a class="btn btn_small btn-info" target="_blank" href="{$current_payment->payment_url|escape}">{$btr->okaycms__choiseqr__open|escape}</a>
            </span>
        </div>
    </div>
{/if}

{* Форма створення *}
<form method="post" class="boxed">
    <input type="hidden" name="session_id" value="{$smarty.session.id}">
    <div class="heading_box">{$btr->okaycms__choiseqr__new|escape}</div>
    <div class="row">
        <div class="col-lg-4 col-md-4 col-sm-12">
            <div class="heading_label">{$btr->okaycms__choiseqr__number|escape}</div>
            <div class="form-group">
                <input class="form-control" name="choiseqr_number" type="text" maxlength="64" required value="{$form->choiseqr_number|escape}"/>
            </div>
        </div>
        <div class="col-lg-3 col-md-3 col-sm-12">
            <div class="heading_label">{$btr->okaycms__choiseqr__amount|escape}, {$main_currency->sign|escape}</div>
            <div class="form-group">
                <input class="form-control" name="amount" type="number" step="0.01" min="0.01" required value="{$form->amount|escape}"/>
            </div>
        </div>
        <div class="col-lg-3 col-md-3 col-sm-12">
            <div class="heading_label">{$btr->okaycms__choiseqr__payment_method|escape}</div>
            <div class="form-group">
                <select name="payment_method_id" class="selectpicker form-control">
                    {foreach $payment_methods as $pm}
                        <option value="{$pm->id}" {if $form->payment_method_id == $pm->id}selected{/if}>{$pm->name|escape}</option>
                    {/foreach}
                </select>
            </div>
        </div>
        <div class="col-lg-2 col-md-2 col-sm-12">
            <div class="heading_label">&nbsp;</div>
            <button type="submit" class="btn btn_small btn_blue" {if !$payment_methods}disabled{/if}>
                {include file='svg_icon.tpl' svgId='checked'}
                <span>{$btr->okaycms__choiseqr__create|escape}</span>
            </button>
        </div>
    </div>
</form>

{* Вкладки "Активні" / "Видалені" та список *}
<div class="boxed fn_toggle_wrap choiseqr_tabs">
    <div class="heading_tabs">
        <div class="tab_navigation">
            <a href="{url tab=null page=null keyword=null id=null}" class="heading_box tab_navigation_link fn_choiseqr_tab {if $tab != 'deleted'}selected{/if}">
                {$btr->okaycms__choiseqr__menu_active|escape}<span class="choiseqr_tab_count">{$active_count}</span>
            </a>
            <a href="{url tab='deleted' page=null keyword=null id=null}" class="heading_box tab_navigation_link fn_choiseqr_tab {if $tab == 'deleted'}selected{/if}">
                {$btr->okaycms__choiseqr__menu_deleted|escape}<span class="choiseqr_tab_count">{$deleted_count}</span>
            </a>
        </div>
    </div>

    <div class="row choiseqr_search">
        <div class="col-md-8 col-lg-9 col-sm-12">
            {if $tab == 'deleted'}
                <div class="text_grey">{$btr->okaycms__choiseqr__deleted_hint|escape}</div>
            {/if}
        </div>
        <div class="col-md-4 col-lg-3 col-sm-12">
            <form class="search" method="get">
                <input type="hidden" name="controller" value="OkayCMS.ChoiseQR.ChoiseQRPaymentsAdmin">
                {if $tab == 'deleted'}<input type="hidden" name="tab" value="deleted">{/if}
                <div class="input-group input-group--search">
                    <input name="keyword" class="form-control" placeholder="{$btr->okaycms__choiseqr__number|escape}" type="text" value="{$keyword|escape}">
                    <button type="submit" class="btn"><i class="fa fa-search"></i></button>
                </div>
            </form>
        </div>
    </div>

    {if $payments}
        <div class="row">
            <div class="col-lg-12 col-md-12 col-sm-12">
                <div class="orders_list okay_list choiseqr_list">
                    {* Шапка таблиці *}
                    <div class="okay_list_head" style="border-left: 5px solid transparent">
                        <div class="okay_list_heading okay_list_choiseqr_number">ChoiseQR №</div>
                        <div class="okay_list_heading okay_list_choiseqr_order">{$btr->okaycms__choiseqr__order|escape}</div>
                        <div class="okay_list_heading okay_list_choiseqr_status">{$btr->okaycms__choiseqr__status|escape}</div>
                        <div class="okay_list_heading okay_list_orders_price">{$btr->okaycms__choiseqr__amount|escape}</div>
                        <div class="okay_list_heading okay_list_choiseqr_link">{if $tab == 'deleted'}{$btr->okaycms__choiseqr__deleted_by|escape}{else}{$btr->okaycms__choiseqr__link|escape}{/if}</div>
                        <div class="okay_list_heading okay_list_close"></div>
                    </div>

                    <div class="okay_list_body">
                        {foreach $payments as $payment}
                            {$isPaid = $payment->order && $payment->order->paid}
                            {$isHeld = !$isPaid && $payment->liqpay_status == 'hold_wait'}
                            {if $isPaid}{$statusColor = '2c8c17'}
                            {elseif $isHeld}{$statusColor = '209db0'}
                            {elseif $payment->status == 'deleted'}{$statusColor = 'eb1212'}
                            {else}{$statusColor = 'b57624'}{/if}

                            <div class="fn_row okay_list_body_item" style="border-left: 5px solid #{$statusColor};">
                                <div class="okay_list_row">
                                    <div class="okay_list_boding okay_list_choiseqr_number">
                                        <span class="text_600 mb-h">№{$payment->choiseqr_number|escape}</span>
                                        <span class="tag tag-update">{$btr->okaycms__choiseqr__created|escape} {$payment->created|date} {$payment->created|time}</span>
                                        {if $payment->status == 'deleted' && $payment->deleted_date}
                                            <span class="tag tag-danger">{$btr->okaycms__choiseqr__deleted_date|escape} {$payment->deleted_date|date} {$payment->deleted_date|time}</span>
                                        {/if}
                                    </div>

                                    <div class="okay_list_boding okay_list_choiseqr_order">
                                        {if $payment->order}
                                            <a class="text_600 mb-q" href="{url controller=OrderAdmin id=$payment->order_id return=$smarty.server.REQUEST_URI}">{$btr->okaycms__choiseqr__order|escape} #{$payment->order_id}</a>
                                        {else}
                                            <span class="text_600 mb-q">#{$payment->order_id} ({$btr->okaycms__choiseqr__order_deleted|escape})</span>
                                        {/if}
                                        <div class="font_12 text_500 text_grey mb-q">
                                            {$btr->okaycms__choiseqr__payment_mode|escape}:
                                            {if $payment->payment_mode == 'pay'}{$btr->okaycms__choiseqr__mode_pay|escape}{else}{$btr->okaycms__choiseqr__mode_hold|escape}{/if}
                                        </div>
                                        {if $payment->liqpay_error}
                                            <div class="tag tag-chanel_search mb-q">{include file='svg_icon.tpl' svgId='warn_icon'} {$payment->liqpay_error|escape}</div>
                                        {/if}
                                        <div class="choiseqr_mobile_info hidden-lg-up" style="display:none">
                                            <div class="choiseqr_status font_12" style="color: #{$statusColor};">
                                                {if $isPaid}{$btr->okaycms__choiseqr__paid|escape}{elseif $isHeld}{$btr->okaycms__choiseqr__held|escape}{else}{$btr->okaycms__choiseqr__not_paid|escape}{/if}
                                            </div>
                                        </div>
                                    </div>

                                    <div class="okay_list_boding okay_list_choiseqr_status">
                                        <div class="choiseqr_status" style="color: #{$statusColor};">
                                            {if $isPaid}
                                                {$btr->okaycms__choiseqr__paid|escape}
                                            {elseif $isHeld}
                                                <a href="{url controller=OrderAdmin id=$payment->order_id return=$smarty.server.REQUEST_URI}" style="color: #{$statusColor};" title="{$btr->okaycms__choiseqr__held_hint|escape}">{$btr->okaycms__choiseqr__held|escape}</a>
                                            {else}
                                                {$btr->okaycms__choiseqr__not_paid|escape}
                                                {if $payment->liqpay_status && $payment->liqpay_status != 'success'}<div class="font_12 text_grey">{$payment->liqpay_status|escape}</div>{/if}
                                            {/if}
                                        </div>
                                    </div>

                                    <div class="okay_list_boding okay_list_orders_price">
                                        <div class="input-group">
                                            <span class="form-control">{$payment->amount|escape}</span>
                                            <span class="input-group-addon">{$main_currency->code|escape}</span>
                                        </div>
                                    </div>

                                    <div class="okay_list_boding okay_list_choiseqr_link">
                                        {if $tab == 'deleted'}
                                            <span class="text_grey">{$payment->deleted_by|escape}</span>
                                        {elseif $payment->payment_url}
                                            <input id="fn_choiseqr_link_{$payment->id}" type="hidden" value="{$payment->payment_url|escape}">
                                            <button type="button" class="btn btn_mini btn_blue fn_choiseqr_copy" data-target="#fn_choiseqr_link_{$payment->id}">{$btr->okaycms__choiseqr__copy|escape}</button>
                                            <a class="btn btn_mini btn-info" target="_blank" href="{$payment->payment_url|escape}">{$btr->okaycms__choiseqr__open|escape}</a>
                                        {/if}
                                    </div>

                                    <div class="okay_list_boding okay_list_close">
                                        {if $tab != 'deleted' && !$isPaid && !$isHeld}
                                            <form method="post" class="fn_choiseqr_delete_form"
                                                  data-confirm="{$btr->okaycms__choiseqr__delete_confirm|escape} ChoiseQR №{$payment->choiseqr_number|escape}, {$payment->amount|escape} {$main_currency->sign|escape}. {$btr->okaycms__choiseqr__delete_confirm_note|escape}">
                                                <input type="hidden" name="session_id" value="{$smarty.session.id}">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="confirm" value="0">
                                                <input type="hidden" name="id" value="{$payment->id}">
                                                <button type="submit" class="btn_close hint-bottom-right-t-info-s-small-mobile hint-anim" data-hint="{$btr->general_delete|escape}">
                                                    {include file='svg_icon.tpl' svgId='trash'}
                                                </button>
                                            </form>
                                        {elseif $tab != 'deleted'}
                                            <span class="hint-bottom-right-t-info-s-small-mobile hint-anim text_grey" data-hint="{if $isHeld}{$btr->okaycms__choiseqr__error_held_cannot_delete|escape}{else}{$btr->okaycms__choiseqr__error_paid_cannot_delete|escape}{/if}">
                                                {include file='svg_icon.tpl' svgId='info_icon'}
                                            </span>
                                        {/if}
                                    </div>
                                </div>
                            </div>
                        {/foreach}
                    </div>
                </div>
            </div>
            <div class="col-lg-12 col-md-12 col-sm-12 txt_center">
                {include file='pagination.tpl'}
            </div>
        </div>
    {else}
        <div class="heading_box mt-1">
            <div class="text_grey">{if $tab == 'deleted'}{$btr->okaycms__choiseqr__deleted_empty|escape}{else}{$btr->okaycms__choiseqr__empty|escape}{/if}</div>
        </div>
    {/if}
</div>

<script>
    // Вкладки ведуть на окремі сторінки: не даємо загальному обробнику вкладок перехопити клік
    $('.fn_choiseqr_tab').on('click', function (e) {
        e.stopImmediatePropagation();
    });

    // Підтвердження перед видаленням: без нього сервер відхилить запит
    $(document).on('submit', '.fn_choiseqr_delete_form', function () {
        if (!confirm($(this).data('confirm'))) {
            return false;
        }
        $(this).find('input[name="confirm"]').val(1);
    });

    $(document).on('click', '.fn_choiseqr_copy', function () {
        var value = $($(this).data('target')).val(), btn = $(this), text = btn.text();
        var done = function () { btn.text('{$btr->okaycms__choiseqr__copied|escape:'javascript'}'); setTimeout(function () { btn.text(text); }, 1500); };
        if (navigator.clipboard) {
            navigator.clipboard.writeText(value).then(done);
        } else {
            var tmp = $('<textarea>').val(value).appendTo('body').select();
            document.execCommand('copy'); tmp.remove(); done();
        }
    });
</script>
