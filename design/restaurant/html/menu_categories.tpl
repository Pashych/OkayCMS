{* Іконки категорій меню (верхній рівень каталогу) *}
<nav class="rs_categories">
    <div class="rs_categories__list d-flex">
        {* Усі страви *}
        <a class="rs_categories__item{if $controller == 'MainController' || ($controller == 'ProductsController' && empty($category) && empty($brand))} rs_categories__item--active{/if}" href="{url_generator route='products'}">
            <span class="rs_categories__icon">{include file="svg.tpl" svgId="rs_all_dishes"}</span>
            <span class="rs_categories__name" data-language="rs_all_dishes">{$lang->rs_all_dishes}</span>
        </a>
        {foreach $categories as $c}
            {if $c->visible && ($c->has_products || $settings->show_empty_categories)}
                <a class="rs_categories__item{if !empty($category) && ($category->id == $c->id || (is_array($category->path) && isset($category->path[0]) && $category->path[0]->id == $c->id))} rs_categories__item--active{/if}" href="{url_generator route='category' url=$c->url}" data-category="{$c->id}">
                    <span class="rs_categories__icon">
                        {if $c->image}
                            {if strtolower(pathinfo($c->image, $smarty.const.PATHINFO_EXTENSION)) == 'svg'}
                                {$c->image|read_svg:$config->original_categories_dir}
                            {else}
                                <picture>
                                    {if $settings->support_webp}
                                        <source type="image/webp" srcset="{$c->image|resize:64:64:false:$config->resized_categories_dir|webp}">
                                    {/if}
                                    <img src="{$c->image|resize:64:64:false:$config->resized_categories_dir}" alt="{$c->name|escape}" width="32" height="32"/>
                                </picture>
                            {/if}
                        {else}
                            {include file="svg.tpl" svgId="rs_dish_icon"}
                        {/if}
                    </span>
                    <span class="rs_categories__name">{$c->name|escape}</span>
                </a>
            {/if}
        {/foreach}
    </div>
</nav>
