<div class="block">
    <div class="block__header block__header--boxed block__header--border">
        <h1 class="block__heading">
            <span>{$lang->okaycms__choiseqr__pay_title} ChoiseQR №{$choiseqr_payment->choiseqr_number|escape}</span>
        </h1>
    </div>
    <div class="block__body block--boxed block--border">
        <p>
            {if $choiseqr_state == 'paid'}
                {$lang->okaycms__choiseqr__pay_paid}
            {elseif $choiseqr_state == 'held'}
                {$lang->okaycms__choiseqr__pay_held}
            {elseif $choiseqr_state == 'deleted'}
                {$lang->okaycms__choiseqr__pay_deleted}
            {elseif $choiseqr_state == 'processing'}
                {$lang->okaycms__choiseqr__pay_processing}
            {else}
                {$lang->okaycms__choiseqr__pay_error}
            {/if}
        </p>
        {if $choiseqr_state == 'processing'}
            <p><a href="{url_generator route='OkayCMS_ChoiseQR_pay' token=$choiseqr_payment->token absolute=1}?return=1">{$lang->okaycms__choiseqr__pay_refresh}</a></p>
        {/if}
    </div>
</div>
