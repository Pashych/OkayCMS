{$meta_title = $btr->okaycms__choiseqr__menu_deleted scope=global}

<div class="row">
    <div class="col-lg-12 col-md-12">
        <div class="wrap_heading">
            <div class="box_heading heading_page">{$btr->okaycms__choiseqr__title|escape}: {$btr->okaycms__choiseqr__menu_deleted|escape}</div>
            <div class="box_btn_heading">
                <a class="btn btn_small btn-info" href="{url controller='OkayCMS.ChoiseQR.ChoiseQRPaymentsAdmin'}">
                    {include file='svg_icon.tpl' svgId='plus'}
                    <span>{$btr->okaycms__choiseqr__new|escape}</span>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="boxed fn_toggle_wrap">
    <div class="row">
        <div class="col-lg-6 col-md-6 col-sm-12">
            <div class="heading_box">{$btr->okaycms__choiseqr__deleted_list|escape} ({$payments_count})</div>
            <div class="text_grey">{$btr->okaycms__choiseqr__deleted_hint|escape}</div>
        </div>
        <div class="col-lg-6 col-md-6 col-sm-12">
            <form method="get">
                <input type="hidden" name="controller" value="OkayCMS.ChoiseQR.ChoiseQRDeletedAdmin">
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
                        <th>{$btr->okaycms__choiseqr__created|escape}</th>
                        <th>{$btr->okaycms__choiseqr__deleted_date|escape}</th>
                        <th>{$btr->okaycms__choiseqr__deleted_by|escape}</th>
                        <th>{$btr->okaycms__choiseqr__status|escape}</th>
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
                                    #{$payment->order_id}
                                {/if}
                            </td>
                            <td>{$payment->created|date} {$payment->created|time}</td>
                            <td>{if $payment->deleted_date}{$payment->deleted_date|date} {$payment->deleted_date|time}{/if}</td>
                            <td>{$payment->deleted_by|escape}</td>
                            <td>
                                {if $payment->order && $payment->order->paid}
                                    <span class="tag tag-success">{$btr->okaycms__choiseqr__paid|escape}</span>
                                {elseif $payment->liqpay_status == 'hold_wait'}
                                    <a href="{url controller=OrderAdmin id=$payment->order_id}" class="tag tag-info">{$btr->okaycms__choiseqr__held|escape}</a>
                                {/if}
                            </td>
                        </tr>
                    {/foreach}
                </tbody>
            </table>
        </div>
        <div class="txt_center">{include file='pagination.tpl'}</div>
    {else}
        <div class="heading_box mt-1"><div class="text_grey">{$btr->okaycms__choiseqr__deleted_empty|escape}</div></div>
    {/if}
</div>
