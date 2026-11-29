{* Блок модуля OkayCMS/ChoiseQR на сторінці замовлення (всередині основної форми замовлення) *}
{if $choiseqr_payment}
    <div class="mt-1 fn_choiseqr_order_block">
        {if $choiseqr_flash}
            <div class="alert alert--icon {if $choiseqr_flash.type == 'success'}alert--success{else}alert--error{/if}">
                <div class="alert__content"><div class="alert__title">{$choiseqr_flash.text|escape}</div></div>
            </div>
        {/if}

        <div class="text_600 text_dark">ChoiseQR №{$choiseqr_payment->choiseqr_number|escape}</div>
        <div>
            {$btr->okaycms__choiseqr__payment_mode|escape}:
            {if $choiseqr_payment->payment_mode == 'pay'}{$btr->okaycms__choiseqr__mode_pay|escape}{else}{$btr->okaycms__choiseqr__mode_hold|escape}{/if}
        </div>
        <div>
            {$btr->okaycms__choiseqr__liqpay_status|escape}:
            {if $order->paid}
                <span class="tag tag-success">{$btr->okaycms__choiseqr__paid|escape}</span>
            {elseif $choiseqr_payment->liqpay_status == 'hold_wait'}
                <span class="tag tag-info">{$btr->okaycms__choiseqr__held|escape}</span>
            {elseif $choiseqr_payment->liqpay_status && $choiseqr_payment->liqpay_status != 'success'}
                <span class="tag tag-warning">{$btr->okaycms__choiseqr__not_paid|escape} ({$choiseqr_payment->liqpay_status|escape})</span>
            {else}
                <span class="tag tag-warning">{$btr->okaycms__choiseqr__not_paid|escape}</span>
            {/if}
        </div>
        {if $choiseqr_payment->liqpay_error}
            <div class="text_warning">{$btr->okaycms__choiseqr__error_liqpay|escape} {$choiseqr_payment->liqpay_error|escape}</div>
        {/if}

        {if $choiseqr_payment->liqpay_status == 'hold_wait' && !$order->paid}
            <div class="mt-h">
                <button type="button" class="btn btn_small btn_blue fn_choiseqr_hold_action"
                        data-action="complete_hold"
                        data-confirm="{$btr->okaycms__choiseqr__complete_confirm|escape} {$order->total_price|escape} {$currency->sign|escape}?">
                    {$btr->okaycms__choiseqr__complete_hold|escape}
                </button>
                <button type="button" class="btn btn_small btn-danger fn_choiseqr_hold_action"
                        data-action="cancel_hold"
                        data-confirm="{$btr->okaycms__choiseqr__cancel_confirm|escape} {$order->total_price|escape} {$currency->sign|escape}? {$btr->okaycms__choiseqr__cancel_confirm_note|escape}">
                    {$btr->okaycms__choiseqr__cancel_hold|escape}
                </button>
            </div>
            <script>
                $(document).on('click', '.fn_choiseqr_hold_action', function () {
                    var btn = $(this);
                    if (!confirm(btn.data('confirm'))) {
                        return false;
                    }
                    $('.fn_choiseqr_hold_action').prop('disabled', true);
                    // Окрема форма, бо блок знаходиться всередині форми замовлення
                    var form = $('<form method="post"></form>').attr('action', '{url controller='OkayCMS.ChoiseQR.ChoiseQRPaymentsAdmin'}');
                    form.append($('<input type="hidden" name="session_id">').val('{$smarty.session.id}'));
                    form.append($('<input type="hidden" name="action">').val(btn.data('action')));
                    form.append('<input type="hidden" name="confirm" value="1">');
                    form.append($('<input type="hidden" name="id">').val('{$choiseqr_payment->id}'));
                    form.appendTo('body').submit();
                });
            </script>
        {/if}
    </div>
{/if}
