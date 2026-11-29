<!-- Product preview (dish card) -->
<div class="rs_dish fn_product">
    <div class="rs_dish__inner fn_transfer">
        <a class="rs_dish__image" aria-label="{$product->name|escape}" href="{if $controller=='Comparison'}{$product->image->filename|resize:800:600:w}{else}{url_generator route='product' url=$product->url}{/if}" {if $controller=='Comparison'}data-fancybox="group" data-caption="{$product->name|escape}"{/if}>
            {if $product->image->filename}
                <picture>
                    {if $settings->support_webp}
                        <source type="image/webp" data-srcset="{$product->image->filename|resize:600:400:false:null:center:center|webp}">
                    {/if}
                    <source data-srcset="{$product->image->filename|resize:600:400:false:null:center:center}">
                    <img class="fn_img preview_img lazy" data-src="{$product->image->filename|resize:600:400:false:null:center:center}" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="{$product->name|escape}" title="{$product->name|escape}"/>
                </picture>
            {else}
                <span class="fn_img rs_dish__no_image d-flex align-items-center justify-content-center" title="{$product->name|escape}">
                    {include file="svg.tpl" svgId="rs_dish_icon"}
                </span>
            {/if}

            {if $product->featured || ($product->variant->price>0 && $product->variant->compare_price>0 && $product->variant->compare_price>$product->variant->price)}
                <span class="rs_dish__stickers">
                    {if $product->featured}
                        <span class="rs_sticker rs_sticker--hit" data-language="product_sticker_hit">{$lang->product_sticker_hit}</span>
                    {/if}
                    <span class="fn_discount_label rs_sticker rs_sticker--discount{if !($product->variant->price>0 && $product->variant->compare_price>0 && $product->variant->compare_price>$product->variant->price)} hidden-xs-up{/if}">
                        {if $product->variant->price>0 && $product->variant->compare_price>0 && $product->variant->compare_price>$product->variant->price}
                            {round((($product->variant->price-$product->variant->compare_price)/$product->variant->compare_price)*100, 2)}&nbsp;%
                        {/if}
                    </span>
                </span>
            {/if}
        </a>

        <div class="rs_dish__body">
            <a class="rs_dish__name" data-product="{$product->id}" href="{url_generator route="product" url=$product->url}">{$product->name|escape}</a>

            {if $product->annotation}
                <div class="rs_dish__description">{$product->annotation|strip_tags|trim}</div>
            {/if}

            <form class="fn_variants rs_dish__form" action="{url_generator route="cart"}">
                {* Вага / розмір порції *}
                {if $product->variants|count == 1}
                    {if $product->variant->name}
                        <div class="rs_dish__weight">{$product->variant->name|escape}</div>
                    {elseif $product->variant->weight > 0}
                        <div class="rs_dish__weight">
                            {if $product->variant->weight < 1}
                                {round($product->variant->weight * 1000)}&nbsp;{$lang->rs_weight_g}
                            {else}
                                {$product->variant->weight * 1}&nbsp;{$lang->rs_weight_kg}
                            {/if}
                        </div>
                    {/if}
                {/if}

                {* Варіанти (якщо їх декілька) *}
                <div class="rs_dish__variants {if $product->variants|count == 1}hidden{/if}">
                    <select name="variant" class="fn_variant variant_select {if $product->variants|count == 1}hidden{else}fn_select2{/if}">
                        {foreach $product->variants as $v}
                            <option value="{$v->id}" data-price="{$v->price|convert}" data-stock="{$v->stock}"{if $v->compare_price > 0} data-cprice="{$v->compare_price|convert}"{if $v->compare_price>$v->price && $v->price>0} data-discount="{round((($v->price-$v->compare_price)/$v->compare_price)*100, 2)}&nbsp;%"{/if}{/if}{if $v->sku} data-sku="{$v->sku|escape}"{/if}>{if $v->name}{$v->name|escape}{else}{$product->name|escape}{/if}</option>
                        {/foreach}
                    </select>
                    <div class="dropDownSelect2"></div>
                </div>

                <div class="rs_dish__bottom d-flex align-items-center justify-content-between">
                    <div class="rs_dish__prices">
                        <div class="rs_dish__old_price{if !$product->variant->compare_price} hidden-xs-up{/if}">
                            <span class="fn_old_price">{$product->variant->compare_price|convert}</span> <span class="currency">{$currency->sign|escape}</span>
                        </div>
                        <div class="rs_dish__price">
                            <span class="fn_price">{$product->variant->price|convert}</span> <span class="currency">{$currency->sign|escape}</span>
                        </div>
                    </div>

                    <div class="rs_dish__actions">
                        {if !$settings->is_preorder}
                            {* Немає в наявності *}
                            <span class="fn_not_preorder rs_dish__out_stock{if $product->variant->stock > 0} hidden-xs-up{/if}" data-language="out_of_stock">{$lang->out_of_stock}</span>
                        {else}
                            {* Передзамовлення *}
                            <button class="rs_dish__add rs_dish__add--preorder fn_is_preorder{if $product->variant->stock > 0} hidden-xs-up{/if}" type="submit" title="{$lang->pre_order|escape}" aria-label="{$lang->pre_order|escape}">
                                {include file="svg.tpl" svgId="rs_plus_icon"}
                            </button>
                        {/if}
                        {* Додати в кошик *}
                        <button class="rs_dish__add fn_is_stock{if $product->variant->stock < 1} hidden-xs-up{/if}" type="submit" title="{$lang->add_to_cart|escape}" aria-label="{$lang->add_to_cart|escape}">
                            {include file="svg.tpl" svgId="rs_plus_icon"}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
