{$meta_title = $btr->okaycms__choiseqr__menu_active scope=global}

<div class="row">
    <div class="col-lg-12 col-md-12">
        <div class="wrap_heading">
            <div class="box_heading heading_page">{$btr->okaycms__choiseqr__title|escape}: {$btr->okaycms__choiseqr__menu_active|escape}</div>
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

{* Список створених посилань *}
<div class="boxed fn_toggle_wrap">
    <div class="row">
        <div class="col-lg-6 col-md-6 col-sm-12">
            <div class="heading_box">{$btr->okaycms__choiseqr__list|escape} ({$payments_count})</div>
        </div>
        <div class="col-lg-6 col-md-6 col-sm-12">
            <form method="get">
                <input type="hidden" name="controller" value="OkayCMS.ChoiseQR.ChoiseQRPaymentsAdmin">
                <div class="input-group">
                    <input name="keyword" class="form-control" placeholder="{$btr->okaycms__choiseqr__number|escape}" type="text" value="{$keyword|escape}">
                    <span class="input-group-btn">
                        <button type="submit" class="btn btn_blue">{$btr->okaycms__choiseqr__find|escape}</button>
                    </span>
                </div>
            </form>
        </div>
    </div>

    {if $payments}
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>ChoiseQR №</th>
                        <th>{$btr->okaycms__choiseqr__amount|escape}</th>
                        <th>{$btr->okaycms__choiseqr__order|escape}</th>
                        <th>{$btr->okaycms__choiseqr__status|escape}</th>
                        <th>{$btr->okaycms__choiseqr__created|escape}</th>
                        <th>{$btr->okaycms__choiseqr__link|escape}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    {foreach $payments as $payment}
                        <tr>
                            <td>{$payment->choiseqr_number|escape}</td>
                            <td>{$payment->amount|escape} {$main_currency->sign|escape}</td>
                            <td>
                                {if $payment->order}
                                    <a href="{url controller=OrderAdmin id=$payment->order_id}">#{$payment->order_id}</a>
                                {else}
                                    #{$payment->order_id} ({$btr->okaycms__choiseqr__order_deleted|escape})
                                {/if}
                            </td>
                            <td>
                                {if $payment->order && $payment->order->paid}
                                    <span class="tag tag-success">{$btr->okaycms__choiseqr__paid|escape}</span>
                                {elseif $payment->liqpay_status == 'hold_wait'}
                                    <a href="{url controller=OrderAdmin id=$payment->order_id}" class="tag tag-info" title="{$btr->okaycms__choiseqr__held_hint|escape}">{$btr->okaycms__choiseqr__held|escape}</a>
                                {else}
                                    <span class="tag tag-warning">{$btr->okaycms__choiseqr__not_paid|escape}{if $payment->liqpay_status && $payment->liqpay_status != 'success'} ({$payment->liqpay_status|escape}){/if}</span>
                                {/if}
                                <div class="text_grey">{if $payment->payment_mode == 'pay'}{$btr->okaycms__choiseqr__mode_pay|escape}{else}{$btr->okaycms__choiseqr__mode_hold|escape}{/if}</div>
                            </td>
                            <td>{$payment->created|date} {$payment->created|time}</td>
                            <td>
                                {if $payment->payment_url}
                                    <input id="fn_choiseqr_link_{$payment->id}" type="hidden" value="{$payment->payment_url|escape}">
                                    <button type="button" class="btn btn_mini btn_blue fn_choiseqr_copy" data-target="#fn_choiseqr_link_{$payment->id}">{$btr->okaycms__choiseqr__copy|escape}</button>
                                    <a class="btn btn_mini btn-info" target="_blank" href="{$payment->payment_url|escape}">{$btr->okaycms__choiseqr__open|escape}</a>
                                {else}
                                    &mdash;
                                {/if}
                            </td>
                            <td>
                                {if $payment->liqpay_status == 'hold_wait' && !($payment->order && $payment->order->paid)}
                                    <span class="text_grey" title="{$btr->okaycms__choiseqr__error_held_cannot_delete|escape}">{$btr->okaycms__choiseqr__held|escape}</span>
                                {elseif $payment->order && $payment->order->paid}
                                    <span class="text_grey" title="{$btr->okaycms__choiseqr__error_paid_cannot_delete|escape}">{$btr->okaycms__choiseqr__delete_forbidden|escape}</span>
                                {else}
                                    <form method="post" class="fn_choiseqr_delete_form"
                                          data-confirm="{$btr->okaycms__choiseqr__delete_confirm|escape} ChoiseQR №{$payment->choiseqr_number|escape}, {$payment->amount|escape} {$main_currency->sign|escape}. {$btr->okaycms__choiseqr__delete_confirm_note|escape}">
                                        <input type="hidden" name="session_id" value="{$smarty.session.id}">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="confirm" value="0">
                                        <input type="hidden" name="id" value="{$payment->id}">
                                        <button type="submit" class="btn_close" title="{$btr->general_delete|escape}">{include file='svg_icon.tpl' svgId='trash'}</button>
                                    </form>
                                {/if}
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        <div class="txt_center">{include file='pagination.tpl'}</div>
    {else}
        <div class="heading_box mt-1"><div class="text_grey">{$btr->okaycms__choiseqr__empty|escape}</div></div>
    {/if}
</div>

<script>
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
