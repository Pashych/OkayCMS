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

        {* Кількість страв на сторінці — з налаштувань «Товарів на сторінці сайту» *}
        {$rs_per_page = max(1, intval($settings->products_num))}
        <div class="rs_menu__grid fn_rs_menu_grid" data-per-page="{$rs_per_page}">
            {foreach $menu_products as $product}
                <div class="rs_menu__item fn_rs_menu_item{if $product@index >= $rs_per_page} hidden{/if}" data-search="{($product->name|cat:' '|cat:strip_tags($product->annotation))|lower|escape}">
                    {include "product_list.tpl"}
                </div>
            {/foreach}
        </div>

        <div class="rs_menu__more{if $menu_products|count <= $rs_per_page} hidden{/if} fn_rs_menu_more_wrap">
            <button type="button" class="rs_button rs_button--outline fn_rs_menu_more" data-language="rs_show_more">{$lang->rs_show_more}</button>
        </div>

        <ul class="pagination rs_pagination fn_rs_menu_pagination{if $menu_products|count <= $rs_per_page} hidden{/if}"></ul>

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
        var grid = document.querySelector('.fn_rs_menu_grid');
        if (!grid) {
            return;
        }
        var input = document.querySelector('.fn_rs_menu_search_input'),
            items = Array.prototype.slice.call(grid.querySelectorAll('.fn_rs_menu_item')),
            empty = document.querySelector('.fn_rs_menu_empty'),
            pager = document.querySelector('.fn_rs_menu_pagination'),
            moreWrap = document.querySelector('.fn_rs_menu_more_wrap'),
            moreBtn = document.querySelector('.fn_rs_menu_more'),
            perPage = parseInt(grid.getAttribute('data-per-page'), 10) || 9,
            section = grid.closest('.rs_menu'),
            matched = items,
            startPage = 1,   // перша показана сторінка
            currentPage = 1; // остання показана сторінка («Показати ще» збільшує її)

        function pageItem(label, page, isActive) {
            var li = document.createElement('li'),
                el = document.createElement(isActive || page === null ? 'span' : 'a');
            li.className = 'pagination__item' + (isActive ? ' active' : '');
            el.className = 'pagination__link';
            el.textContent = label;
            if (!isActive && page !== null) {
                el.href = '#';
                el.setAttribute('data-page', page);
            }
            li.appendChild(el);
            return li;
        }

        function renderPager(totalPages) {
            pager.innerHTML = '';
            pager.classList.toggle('hidden', totalPages <= 1);
            if (totalPages <= 1) {
                return;
            }
            if (startPage > 1) {
                pager.appendChild(pageItem('\u00ab', startPage - 1, false));
            }
            var from = Math.max(1, currentPage - 2),
                to = Math.min(totalPages, currentPage + 2);
            if (from > 1) {
                pager.appendChild(pageItem('1', 1, false));
                if (from > 2) {
                    pager.appendChild(pageItem('...', null, false));
                }
            }
            for (var p = from; p <= to; p++) {
                pager.appendChild(pageItem(String(p), p, p >= startPage && p <= currentPage));
            }
            if (to < totalPages) {
                if (to < totalPages - 1) {
                    pager.appendChild(pageItem('...', null, false));
                }
                pager.appendChild(pageItem(String(totalPages), totalPages, false));
            }
            if (currentPage < totalPages) {
                pager.appendChild(pageItem('\u00bb', currentPage + 1, false));
            }
        }

        function render() {
            var totalPages = Math.max(1, Math.ceil(matched.length / perPage));
            currentPage = Math.min(Math.max(1, currentPage), totalPages);
            startPage = Math.min(startPage, currentPage);
            var start = (startPage - 1) * perPage,
                end = currentPage * perPage;
            items.forEach(function (item) {
                item.classList.add('hidden');
            });
            matched.slice(start, end).forEach(function (item) {
                item.classList.remove('hidden');
            });
            empty.classList.toggle('hidden', matched.length > 0);
            renderPager(totalPages);
            moreWrap.classList.toggle('hidden', currentPage >= totalPages);
            if (typeof LazyLoad === 'function') {
                new LazyLoad({ elements_selector: '.fn_rs_menu_item:not(.hidden) .lazy:not(.loaded)' });
            }
        }

        pager.addEventListener('click', function (e) {
            var link = e.target.closest('[data-page]');
            if (!link) {
                return;
            }
            e.preventDefault();
            currentPage = startPage = parseInt(link.getAttribute('data-page'), 10);
            render();
            section.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });

        moreBtn.addEventListener('click', function () {
            currentPage++;
            render();
        });

        if (input) {
            input.addEventListener('input', function () {
                var query = input.value.trim().toLowerCase();
                matched = items.filter(function (item) {
                    return !query || item.getAttribute('data-search').indexOf(query) !== -1;
                });
                currentPage = startPage = 1;
                render();
            });
        }

        render();
    });
</script>
