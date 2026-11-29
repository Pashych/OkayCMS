<!-- The main page template -->

{*
    Банери на головній керуються модулем «Банери».
    Група з галочкою «Шорткод» (as_individual_shortcode) доступна у шаблоні як $banner_shortcode_{назва_групи}:
      - main_event  — банер «Святкуйте особливі події»
      - week_offer  — банер «Пропозиція тижня»
*}

{* Банер — святкування в ресторані *}
{if !empty($banner_shortcode_main_event)}
    <section class="container rs_section rs_section--banner">
        {$banner_shortcode_main_event}
    </section>
{/if}

{* Комплексні обіди — буде реалізовано пізніше *}

{* Банер — пропозиція тижня *}
{if !empty($banner_shortcode_week_offer)}
    <section class="container rs_section rs_section--banner">
        {$banner_shortcode_week_offer}
    </section>
{/if}

{* Основне меню *}
{get_new_products var=menu_products sort='position' limit=200}
{if $menu_products}
    <section class="container rs_section rs_menu">
        <div class="rs_menu__header d-flex align-items-center justify-content-between">
            <div class="rs_menu__heading d-flex align-items-baseline">
                <h2 class="rs_title" data-language="rs_main_menu">{$lang->rs_main_menu}</h2>
                <span class="rs_menu__count">
                    {$menu_products|count}
                    {$menu_products|count|plural:$lang->rs_position_1:$lang->rs_position_5:$lang->rs_position_2}
                </span>
            </div>
            <form class="rs_search fn_rs_menu_search" action="{url_generator route='products'}">
                <span class="rs_search__icon">{include file="svg.tpl" svgId="rs_search_icon"}</span>
                <input class="rs_search__input fn_rs_menu_search_input" type="text" name="keyword" value="" autocomplete="off" aria-label="search" data-language="rs_search_placeholder" placeholder="{$lang->rs_search_placeholder}"/>
            </form>
        </div>

        <div class="rs_menu__grid fn_rs_menu_grid">
            {foreach $menu_products as $product}
                <div class="rs_menu__item fn_rs_menu_item" data-search="{($product->name|cat:' '|cat:strip_tags($product->annotation))|lower|escape}">
                    {include "product_list.tpl"}
                </div>
            {/foreach}
        </div>

        <div class="rs_menu__empty fn_rs_menu_empty hidden" data-language="rs_search_empty">{$lang->rs_search_empty}</div>
    </section>
{/if}

{* SEO-текст головної сторінки *}
{if $description}
    <section class="container rs_section">
        <div class="rs_about">
            <h1 class="rs_title">{$h1|escape}</h1>
            <div class="fn_readmore">
                <div class="block__description">{$description}</div>
            </div>
        </div>
    </section>
{/if}

<script>
    document.addEventListener('DOMContentLoaded', function () {
        var input = document.querySelector('.fn_rs_menu_search_input');
        if (!input) {
            return;
        }
        var items = document.querySelectorAll('.fn_rs_menu_item'),
            empty = document.querySelector('.fn_rs_menu_empty');

        input.addEventListener('input', function () {
            var query = input.value.trim().toLowerCase(),
                visible = 0;
            items.forEach(function (item) {
                var match = !query || item.getAttribute('data-search').indexOf(query) !== -1;
                item.classList.toggle('hidden', !match);
                if (match) {
                    visible++;
                }
            });
            empty.classList.toggle('hidden', visible > 0);
        });
    });
</script>
