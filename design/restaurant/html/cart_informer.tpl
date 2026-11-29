<!-- Cart informer (given by Ajax) -->
{if $cart->isEmpty === false}
    <a href="{url_generator route='cart'}" class="rs_cart d-flex align-items-center justify-content-center" aria-label="{$lang->index_cart|escape}">
        {include file="svg.tpl" svgId="rs_cart_icon"}
        <span class="rs_cart__counter">{$cart->total_products}</span>
    </a>
{else}
    <div class="rs_cart d-flex align-items-center justify-content-center">
        {include file="svg.tpl" svgId="rs_cart_icon"}
    </div>
{/if}
