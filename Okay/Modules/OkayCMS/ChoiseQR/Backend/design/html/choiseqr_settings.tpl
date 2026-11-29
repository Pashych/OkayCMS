{$meta_title = $btr->okaycms__choiseqr__menu_settings scope=global}

<div class="main_header">
    <div class="main_header__item">
        <div class="main_header__inner">
            <div class="box_heading heading_page">{$btr->okaycms__choiseqr__title|escape}: {$btr->okaycms__choiseqr__menu_settings|escape}</div>
            <div class="box_btn_heading">
                <a class="btn btn_small btn-info" href="{url controller='OkayCMS.ChoiseQR.ChoiseQRPaymentsAdmin'}">
                    {include file='svg_icon.tpl' svgId='return' width=16 height=16}
                    <span>{$btr->okaycms__choiseqr__back_to_list|escape}</span>
                </a>
            </div>
        </div>
    </div>
</div>

{if $message_success == 'saved'}
    <div class="row">
        <div class="col-lg-12 col-md-12 col-sm-12">
            <div class="alert alert--center alert--icon alert--success">
                <div class="alert__content"><div class="alert__title">{$btr->okaycms__choiseqr__settings_saved|escape}</div></div>
            </div>
        </div>
    </div>
{/if}

<form method="post" class="boxed">
    <input type="hidden" name="session_id" value="{$smarty.session.id}">
    <div class="heading_box">{$btr->okaycms__choiseqr__payment_mode|escape}</div>

    <div class="form-group">
        <label>
            <input type="radio" name="payment_mode" value="hold" {if $payment_mode == 'hold'}checked{/if}>
            <b>{$btr->okaycms__choiseqr__mode_hold|escape}</b>
        </label>
        <div class="text_grey">{$btr->okaycms__choiseqr__mode_hold_hint|escape}</div>
    </div>
    <div class="form-group">
        <label>
            <input type="radio" name="payment_mode" value="pay" {if $payment_mode == 'pay'}checked{/if}>
            <b>{$btr->okaycms__choiseqr__mode_pay|escape}</b>
        </label>
        <div class="text_grey">{$btr->okaycms__choiseqr__mode_pay_hint|escape}</div>
    </div>
    <div class="text_grey mb-1">{$btr->okaycms__choiseqr__mode_note|escape}</div>

    <button type="submit" class="btn btn_small btn_blue">
        {include file='svg_icon.tpl' svgId='checked'}
        <span>{$btr->general_apply|escape}</span>
    </button>
</form>
