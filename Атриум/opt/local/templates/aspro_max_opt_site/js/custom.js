/*
You can use this file with your scripts.
It will not be overwritten when you upgrade solution.
*/


$(document).ready(function(){
	document.addEventListener('click', function(e) {
		var el = e.target && e.target.nodeType === 1 ? e.target : (e.target && e.target.parentElement);
		if (!el || !el.closest) {
			return;
		}
		var btn = el.closest('.ajax_load_btn');
		if (!btn || !btn.closest('.js-load-block')) {
			return;
		}

		var $btn = $(btn);
		var $block = $btn.closest('.js-load-block');
		var $nav = $btn.closest('.bottom_nav');
		var nextUrl = $nav.find('a.flex-next').attr('href') || $nav.find('.flex-next').attr('href');
		var $appendTo = $block.find('.js_append').first();
		if (!nextUrl || !$appendTo.length) {
			return;
		}

		e.preventDefault();
		e.stopImmediatePropagation();

		var $text = $btn.find('.more_text_ajax');
		if ($text.hasClass('loading')) {
			return;
		}

		$text.addClass('loading');
		var data = {
			ajax_get: 'Y',
			AJAX_REQUEST: 'Y',
			BLOCK: $block.data('block') || 'assoc'
		};
		// 03.12 п.3: выбрана вкладка раздела (бренды) — передаём её, как штатный обработчик Аспро, иначе догружались товары всех разделов
		var sectionIds = decodeURIComponent($block.attr('data-sections-ids') || '');
		if (sectionIds) {
			data.ajax = 'y';
			data.ajax_section_id = sectionIds;
		}
		$.ajax({
			url: nextUrl,
			data: data,
			success: function(html) {
				var $wrap = $('<div>').append($.parseHTML(html, document, false));
				$wrap.find('.item_block').each(function() {
					$appendTo.append(this);
				});
				$appendTo.find('.wrap_nav, .bottom_nav_wrapper').remove();

				var $newNav = $wrap.find('.bottom_nav').first();
				if ($newNav.length && $newNav.find('.ajax_load_btn').length) {
					$nav.html($newNav.html());
				} else {
					$nav.remove();
				}

				$text.removeClass('loading');
				if (typeof sliceItemBlock === 'function') {
					sliceItemBlock();
				}
			},
			error: function() {
				$text.removeClass('loading');
			}
		});
	}, true);

	$(document).on('click', '.js-buy-product', function(e){
		if(!$(this).hasClass('js-buy-product')) return;
		e.preventDefault();
		
		var   $product = $(this).parents('[product_id]')
			, product_id = $product.attr('product_id')
			, quantity = parseInt($product.find('.quantity-block__num').val()) || 1
		;
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'buy-product',
				product_id: product_id,
				quantity: quantity,
			},
			success: function(reply){
				if(reply.status == 'error'){
					alert(reply.msg);
					console.log(reply);
				}
				else{
					BX.onCustomEvent('OnBasketChange');
				}
			}
		});
	});
	
	
	
	
	
	
	
	
	
	

	//Попап менеджер FancyBox
Fancybox.bind("[data-fancybox]", {
  Html: {
    videoAutoplay: true,
  },

});

// 25.12 п.8: превью в ленте галереи бралось из ещё не загруженного фото (прозрачная заглушка) — перед открытием даём ссылке настоящий адрес
window.addEventListener(
	'click',
	function (e) {
		if (!e.target.closest || !e.target.closest('[data-fancybox]')) return;
		document.querySelectorAll('[data-fancybox]:not([data-thumb])').forEach(function (a) {
			var img = a.querySelector('img[data-src][src^="data:"]');
			if (img) a.setAttribute('data-thumb', img.getAttribute('data-src'));
		});
	},
	true
);

/*complect*/
    $('.complect-card__tabs a').click(function(event) {
    event.preventDefault();
    $(this).parent().parent().find("li").removeClass('active');
    $(this).parent().addClass('active');
    $(".complect-card__pane").fadeOut(0);
    var selectTab = $(this).attr("href");
    $(selectTab).fadeIn(200);
  });

  $('.complect-card__checkbox').click(function() {
    $(this).toggleClass('checked');
  });


//move card tabs

$(".product-view--side-left .ordered-block.tabs-block").insertAfter(".section-content-wrapper");

  //main page

$('.list-features').each(function () {

        const $list = $(this);
        const $items = $list.children('.list-features__item');
        const limit = 9;

        if ($items.length > limit) {
            const hiddenCount = $items.length - limit;

            $items.slice(limit).hide();

            const $btn = $('<div class="btn-show-features">Все характеристики</div>');

            $btn.insertAfter($list);

            $btn.on('click', function (e) {
                e.preventDefault();
				
				$('.tab-content .tab-pane').not('#props').removeClass('active').removeClass('show');
				$('[href="#props"]').click();
				$('[href="#props"]').parent().click();
				
				var targetOffset = $('#props').offset().top;
				$('html, body').animate({scrollTop: targetOffset - 200}, 600);
				
                // if ($btn.hasClass('is-open')) {
                    // $items.slice(limit).slideUp(200);
                // } else {
                    // $items.slice(limit).slideDown(200);
                     // $btn.hide();
                // }
            });
        }
    });


    var $first = $('.unit-banner__image--first, .unit-banner__item--first');
    var $second = $('.unit-banner__image--second, .unit-banner__item--second');
    
    var switchInterval = 4000; 

    $first.addClass('is-active');

    setInterval(function() {
        if ($first.hasClass('is-active')) {
            $first.removeClass('is-active');
            $second.addClass('is-active');
        } else {
            $second.removeClass('is-active');
            $first.addClass('is-active');
        }
    }, switchInterval);


  		var austDay = new Date($(".countdown").attr("date-time"));
	$(".countdown").countdown({until: austDay, format: 'dHMS'});

  
document.querySelectorAll('.swiper--billbord').forEach(function(element) {
  var swiper = new Swiper(element, {
  
    loop: true,
    autoHeight: true,
    
navigation: {
      nextEl: element.querySelector('.swiper-button-next'),
      prevEl: element.querySelector('.swiper-button-prev')
    },

    speed: 1000,         
    autoplay: {
      delay: 5000, // ТЗ п.4: автопрокрутка каждые 5 секунд
    },
  });
  element.querySelectorAll('.billbord-img--mobile').forEach(function(img) {
    var src = img.getAttribute('data-src') || img.getAttribute('src') || '';
    if (!src || src.indexOf('data:image') === 0) {
      img.remove();
      return;
    }
    var probe = new Image();
    probe.onload = function() {
      if (!probe.naturalWidth) {
        img.remove();
        swiper.updateAutoHeight(0);
        return;
      }
      img.setAttribute('src', src);
      img.classList.add('is-loaded');
      swiper.updateAutoHeight(0);
    };
    probe.onerror = function() {
      img.remove();
      swiper.updateAutoHeight(0);
    };
    probe.src = src;
  });
  swiper.updateAutoHeight(0);
});

  document.querySelectorAll('.swiper--catalog').forEach(function(element) {
  const wrapper = element.closest('.swiper-catalog-wrapper');
  const optNew = !!element.closest('.opt-section--new'); // «Новинки» в разделе (п.40, 08.12): по макету 8 в ряд
  const optBrands = !!element.closest('.section-brands'); // «Бренды» на главной (16.12): на телефоне 2 в ряд

  var swiper = new Swiper(element, {
    slidesPerView: 6,
    spaceBetween: 10,
    navigation: {
      nextEl: wrapper.querySelector('.swiper-button-next'),
      prevEl: wrapper.querySelector('.swiper-button-prev')
    },
    breakpoints: {
      0: {
        slidesPerView: optNew || optBrands ? 2 : 1,
      },
	  768: {
        slidesPerView: optNew ? 4 : 3,
      },
      993: {
        slidesPerView: optNew ? 6 : 5,
      },
	  1400: {
        slidesPerView: optNew ? 8 : 6,
        spaceBetween: optNew ? 14 : 22, // макет: карточки 257, зазор 22
      }
    }
  });
  // стрелки только если товаров больше, чем видно в ряд (08.12: «Новинки» раздела, 8 в ряд на ПК)
  const toggleNav = function() {
    const hide = swiper.slides.length <= swiper.params.slidesPerView;
    wrapper.querySelectorAll('.btn-swipe').forEach(function(b) { b.classList.toggle('opt-nav-hidden', hide); });
  };
  toggleNav();
  swiper.on('breakpoint', toggleNav);
  swiper.on('resize', toggleNav);
});

document.querySelectorAll('.swiper--vertical').forEach(function(element) {
  var swiper = new Swiper(element, {
    direction: 'vertical',  
    slidesPerView: "auto",   
	spaceBetween: 24, 
    slidesPerGroup: 1,     
    loop: true,        
    
    allowTouchMove: false, 

    speed: 10000,         
    autoplay: {
      delay: 0,  
      disableOnInteraction: false,
    },
    
breakpoints: {
      0: {
        spaceBetween: 10, 
      },
      1200: {
      spaceBetween: 24, 
      }
    }
  });
});


	
	if(localStorage.getItem("atriumceramic_opt_show_cookies") === null || localStorage.getItem("atriumceramic_opt_show_cookies") === 'null'){
		$('.cookies-modal').show();
		$('.cookies-modal .cookie-policy-button, .cookies-modal .yes-cookie').click(function(){
			$('.cookies-modal').hide();
			localStorage.setItem('atriumceramic_opt_show_cookies', true);
		});
		$('.cookies-modal .no-cookie').click(function(){
			window.location.href = 'https://ya.ru/';
		});
	}
	
    $('*[data-param-form_id="CALLBACK"]').on('click',function(){
    setTimeout(function(){$('form[name="CALLBACK"] input[type="tel"]').focus();},250);
    });
    $('*[data-param-form_id="13"]').on('click',function(){
        setTimeout(function(){$('form[name="SIMPLE_FORM_13"] input[type="tel"]').focus();},250);
        });    
});


$(document).ready(function(){
    $('#ID_DELIVERY_ID_1').parent().parent().find('.bx-soa-pp-list-description').text('индивидуально');

if($('#ID_DELIVERY_ID_1').is(':checked')){
    setTimeout(function(){
      $('.bx-soa-cart-d .bx-soa-price-free:contains("бесплатно")').html('Индивидуально');
      $('#ID_DELIVERY_ID_1').parent().parent().find('.bx-soa-pp-list-description').text('Индивидуально');
    },100)
console.log('script.js in component order and custom.js');
}
});
$(document).ready(function(){
$('footer .compact_arrow').on('click',function(e){
    e.preventDefault();
    console.log('preventDefault');
});
});


$(document).ready(function() {
    $('.product-share-new-url-icon,#PRODUCT_SHARE_URL_5vHZx').click(function() {
      var text = $('#PRODUCT_SHARE_URL_5vHZx').val();
      var input = $('<textarea style>').val(text).appendTo('body').select();
      document.execCommand('copy');
      input.remove();
      $('#PRODUCT_SHARE_URL_5vHZx').val('Скопированно!');
      setTimeout(() => {
          $('#PRODUCT_SHARE_URL_5vHZx').val(text);
      }, 1050);
    });
  
  
    $('.open_share_product').on('click',function(){
      $('#share_product_modal').fadeIn();
    });
    $('#share_product_modal .close,#share_product_modal .overlay_chareproduct').on('click',function(e){
        e.preventDefault();
        $('#share_product_modal').fadeOut();
    });

    
      $(' input[data-sid="CLIENT_NAME"], input[data-sid="NAME"], input[data-sid="FIO"]', ).on('input',function(){
        this.value = this.value.replace(/[^а-яё\s]/gi, '');
      });
  

  });
  /*
$(document).ready(function() {
  
  //$('#header-fixed-margin').addClass('fixed_header_custom');
});
$(window).scroll(function(){
  if($(window).width()>768){
  if($(window).scrollTop()>1000){
    $('#header>.header-v11').addClass('fixed_header_custom');
    setTimeout(() => {
      $('#header>.header-v11').addClass('animate_top');
    }, 150);
  }
  if($(window).scrollTop()<800){
    $('#header>.header-v11').removeClass('fixed_header_custom','animate_top');
  }
  }
});*/



// Этот код можно добавить в конец вашего файла
document.addEventListener('DOMContentLoaded', function() {
  console.log('DOM загружен, инициализируем обработчик каталога...');
  
  // Используем делегирование событий на document
  document.addEventListener('click', function(e) {
    const target = e.target;
    
    // Проверяем, была ли нажата наша кнопка
    if (target.closest('.iq-new-btn-catalog') && window.innerWidth <= 768) {
      console.log('Кнопка "Весь каталог" нажата');
      e.preventDefault();
      e.stopPropagation();
      
      const gridContainer = document.querySelector('.CATALOG_SECTIONS .iq-popular-grid');
      const showMoreBtn = target.closest('.iq-new-btn-catalog');
      
      if (!gridContainer) {
        console.error('Контейнер каталога не найден');
        return;
      }
      
      // Показываем все элементы
      const items = gridContainer.querySelectorAll('.iq-popular-item');
      console.log('Найдено элементов:', items.length);
      
      items.forEach((item, index) => {
        if (index >= 2) {
          item.style.display = 'block';
          item.style.visibility = 'visible';
          item.style.opacity = '1';
        }
      });
      
      // Меняем кнопку
      showMoreBtn.textContent = 'Все товары показаны';
      showMoreBtn.style.opacity = '0.6';
      showMoreBtn.style.cursor = 'default';
      showMoreBtn.classList.add('hidden_shows');
      
      // Можно скрыть кнопку через 2 секунды
      setTimeout(() => {
        showMoreBtn.style.display = 'none';
      }, 2000);
    }
  });
  
  // Инициализация при загрузке
  setTimeout(initCatalog, 1000);
  
  function initCatalog() {
    if (window.innerWidth <= 768) {
      const gridContainer = document.querySelector('.CATALOG_SECTIONS .iq-popular-grid');
      if (gridContainer) {
        const items = gridContainer.querySelectorAll('.iq-popular-item');
        if (items.length > 2) {
          // Скрываем элементы начиная с 3-го
          items.forEach((item, index) => {
            if (index >= 2) {
              item.style.display = 'none';
            }
          });
        }
      }
    }
  }

	$(document).on('click', '.fixed-buttons__toggle', function () {
		var $wrap = $(this).closest('.fixed-buttons');
		var $extra = $wrap.find('.fixed-buttons__extra');
		var open = !$wrap.hasClass('is-open');
		$wrap.toggleClass('is-open', open);
		$(this).attr('aria-expanded', open ? 'true' : 'false');
		$extra.attr('aria-hidden', open ? 'false' : 'true');
	});
});

/* ===== ОПТ: размеры в фильтре, переключатель цен РРЦ/В2В ===== */
$(document).ready(function(){
	$('.bx_filter_parameters_box').filter('[data-property_id="2302"]').find('[type="checkbox"]').each(function(i, el){
		
		var title = $('.bx_filter_parameters_box').filter('[data-property_id="2302"]').find('[data-role="label_'+ $(el).attr('id') +'"]').find('.bx_filter_param_text').attr('title');
		$('.js-add-filter-sizes-list').append('\
			<div class="flex_item" rel="'+ $(el).attr('id') +'">\
				<div class="section-compact-list__item item  flexbox flexbox--row" style="background-image: url(/images/fimg/'+ $(el).attr('id') +'.svg);"></div>\
				<div class="white_line">\
					<span class="name">'+ title +'</span>\
				</div>\
			</div>\
		');
	});
	
	$('.add-filter-sizes .flex_item').click(function(e){
		e.preventDefault();
		if($(this).hasClass('is-active')){
			$('#' + $(this).attr('rel')).click();
			$(this).removeClass('is-active');
		}
		else{
			$('#' + $(this).attr('rel')).click();
			$(this).addClass('is-active');
		}
	});
	$('.add-filter-sizes .flex_item').each(function(i, el){
		if($('#' + $(el).attr('rel')).prop('checked')){
			$(el).addClass('is-active');
		}
		else{
			$(el).removeClass('is-active');
		}
	});
	
	
	$('.js-switch-price').click(function(e){
		var checked = $(this).attr('rel') == 'user' ? 'Y' : 'N';
		$.ajax({
			url: '/ajax/ajax.php',
			method: 'GET',
			data: {
				action: 'set-switch-price',
				switch: checked,
			},
			success: function(reply){
				window.location.reload();
			}
		});
	});
	
	$(window).keyup(function(e){
		var target = $('.checkbox-green input:focus');
		if (e.keyCode == 9 && $(target).length){
			$(target).parent().addClass('focused');
		}
	});
	 
	$('.checkbox-green input').focusout(function(){
		$(this).parent().removeClass('focused');
	});
});

// Меню каталога: «Показать ещё N категорий» ↔ «Скрыть» (кнопка из components/bitrix/menu/top)
$(document).on('click', '.toggle_menu .opt-more-items', function (e) {
	e.preventDefault();
	e.stopPropagation();
	var $btn = $(this);
	var open = !$btn.hasClass('is-open');
	$btn.closest('.toggle_menu').find('.collapsed').toggleClass('clicked_exp', open);
	$btn.toggleClass('is-open', open).text(open ? 'Скрыть' : $btn.data('more'));
});

// «Все категории» на главной: открыть меню каталога из шапки и держать до крестика / Esc / клика по затемнению
$(document).on('click', '.opt-cat--all', function(e){
	var $td = $('.menu-row .mega-menu td.catalog').first();
	if(!$td.length || !$td.is(':visible')) return; // телефон: обычная ссылка на /catalog/
	e.preventDefault();
	window.scrollTo(0, 0);
	optMenuPin($td);
});
function optMenuPin($td){
	$td.trigger('mouseenter'); // штатное открытие темы (анимация, затемнение) — до закрепления, иначе тема не запускает подменю
	$('body').addClass('opt-menu-pinned');
	if(typeof InitMenuNavigationAim === 'function') InitMenuNavigationAim(); // наведение на раздел слева → подразделы справа
	var $content = $td.find('.menu-navigation__content');
	if(!$content.find('.parent-items:visible').length){ // как у «Каталога»: сразу открыт первый раздел
		var $first = $td.find('.menu-navigation__sections-item').first();
		$first.siblings().find('> a').addClass('dark_link').removeClass('colored_theme_text');
		$first.find('> a').addClass('colored_theme_text').removeClass('dark_link');
		$content.find('.parent-items').hide().eq(0).show();
	}
}
function optMenuUnpin(){
	if(!$('body').hasClass('opt-menu-pinned')) return;
	$('body').removeClass('opt-menu-pinned menu-hovered');
	$('.menu-row .mega-menu td.catalog > .wrap > .dropdown-menu').hide();
	$('.shadow-block').hide();
}
$(document).on('click', '.close-item-absolute a, .shadow-block', optMenuUnpin);
$(document).on('keydown', function(e){ if(e.key === 'Escape') optMenuUnpin(); });

// Мессенджеры на телефоне: панель .fixed-buttons лежит в шапке ПК (скрыта <992px) — копия соцкнопок закреплена в body
$(function(){
	var src = document.querySelector('.fixed-buttons__social');
	if (!src || document.querySelector('.opt-mob-msg')) return;
	var box = document.createElement('div');
	box.className = 'opt-mob-msg';
	box.innerHTML = src.innerHTML;
	box.querySelectorAll('img[data-src]').forEach(function(img){ img.src = img.getAttribute('data-src'); img.classList.remove('lazy'); });
	box.querySelectorAll('a').forEach(function(a){ a.className = 'opt-mob-msg__btn'; });
	document.body.appendChild(box);
});

// Табы разделов на странице бренда: штатный скрипт грузит товары без индикатора — пока ждём ответ, лента полупрозрачная, табы не кликаются (быстрые клики путали ответы)
$(document).on('click', 'div.section-detail-list__info', function(){
	$('.content_linked_goods, .sections_wrap_detail').addClass('opt-tab-loading');
});
$(document).ajaxComplete(function(e, xhr, settings){
	if (settings.url && settings.url.indexOf('ajax_get_sections=Y') !== -1) $('.opt-tab-loading').removeClass('opt-tab-loading');
});

// jQuery 2.1: скрипты внутри подгружаемого HTML (табы бренда и др.) качаются синхронно с меткой «_=» — мимо кеша браузера, страница замирала на каждом клике
$.ajaxPrefilter('script', function(options){ options.cache = true; });

// Блок NEW в разделе: стрелки листают ленту карточек, скрываются у краёв
$(function(){
	$('.opt-new--cards').each(function(){
		var list = this.querySelector('.opt-new__cards'), prev = this.querySelector('.opt-new__nav--prev'), next = this.querySelector('.opt-new__nav--next');
		if (!list || !prev || !next) return;
		var step = function(){ var c = list.querySelector('.opt-new__card'); return c ? (c.offsetWidth + 16) * 2 : 300; };
		var sync = function(){ prev.hidden = list.scrollLeft <= 2; next.hidden = list.scrollLeft + list.clientWidth >= list.scrollWidth - 2; };
		prev.addEventListener('click', function(){ list.scrollBy({left: -step(), behavior: 'smooth'}); });
		next.addEventListener('click', function(){ list.scrollBy({left: step(), behavior: 'smooth'}); });
		list.addEventListener('scroll', sync, {passive: true});
		window.addEventListener('resize', sync);
		sync();
	});
});

// Каталог в шапке открывается только кликом (07.12): клик открывает и закрепляет мега-меню, повторный клик / крестик / Esc / затемнение — закрывают.
// Наведение мыши на «Каталог» до обработчика темы (mouseenter, делегирован с document) не доходит; внутри открытого меню наведение на разделы работает как раньше.
$(document).on('click', '.menu-row .mega-menu td.catalog.wide_menu > .wrap > a.dropdown-toggle', function (e) {
	e.preventDefault();
	if ($('body').hasClass('opt-menu-pinned')) {
		optMenuUnpin();
	} else {
		optMenuPin($(this).closest('td'));
	}
});
$(function () {
	$('.menu-row .mega-menu td.catalog.wide_menu').on('mouseover mouseout', function (e) {
		if (!e.isTrigger && !$(e.target).closest('.dropdown-menu').length) {
			e.stopPropagation();
		}
	});
});

// Ссылка с #props/#desc на карточку: Аспро (main.js) считает позицию вкладок до того, как карточка дорисуется
// (высота падает ~на 1000px) — прокрутка уезжала в футер. Перехватываем его анимацию и пересчитываем цель на каждом шаге.
$(window).on('hashchange', function () {
	var hash = location.hash;
	var $tabs = $('.ordered-block .tabs');
	var hasTab = $tabs.find('.nav a').filter(function () { return this.getAttribute('href') === hash; }).length;
	if (!hash || !hasTab) {
		return;
	}
	var target = function () { return $tabs.offset().top - 90; };
	$('html, body').stop().animate({scrollTop: target()}, {duration: 400, step: function (now, fx) { fx.end = target(); }});
});

// Заход по ссылке с #props (так ведёт большинство внешних ссылок): страница открывается сверху, вкладка «Характеристики» открыта.
// custom.js грузится в <head> — убираем хеш до того, как браузер прыгнет к блоку, вкладку включаем после загрузки.
if (location.hash === '#props' && window.history && history.replaceState) {
	history.replaceState(history.state, '', location.pathname + location.search);
	$(function () {
		$('.ordered-block .tabs .nav a').filter(function () { return this.getAttribute('href') === '#props'; }).trigger('click');
	});
}

// Опт, п.43 (08.12.2026): у товара в корзине счётчик не прячем — он показывает и меняет количество в корзине
(function ($) {
  if (!$) return;
  var url = "/include/opt_basket_qty.php", timers = {};
  var counters = function (id) { return $('.counter_block[data-item="' + id + '"]').not(".basket"); };
  // Плитка (28.12.2026): заказ целыми плитками. data-tile — площадь плитки, м² (init_opt_tile.php), на странице корзины — шаг товара.
  var pieces = function (m2, tile) { return Math.max(1, Math.ceil(+(m2 / tile).toFixed(6))); };
  var tileOf = function (input) {
    var row = input.closest('[data-entity="basket-item"]');
    if (row) {
      var item = BX.Sale.BasketComponent.items[row.getAttribute("data-id")];
      return item && item.MEASURE_CONVERT ? parseFloat(item.MEASURE_RATIO) : 0;
    }
    return parseFloat($(input).data("tile") || $(input).closest(".counter_wrapp").find(".opt-pcs").data("tile")) || 0; // боковая корзина | карточка
  };
  var showPieces = function ($inputs) {
    $inputs.each(function () {
      var tile = tileOf(this);
      if (tile) $(this).closest(".counter_wrapp").find(".opt-pcs").text(pieces(parseFloat(this.value) || 0, tile));
    });
  };
  // введённые метры — вверх до целой плитки; ловим раньше темы и корзины, они округляют до ближайшей
  document.addEventListener("change", function (e) {
    if (!e.target.matches || !e.target.matches('.counter_block input[type=text], [data-entity="basket-item-quantity-field"]')) return;
    var tile = tileOf(e.target), m2 = parseFloat(e.target.value.replace(",", "."));
    if (tile && m2 > 0) e.target.value = +(pieces(m2, tile) * tile).toFixed(4);
  }, true);
  var inBasket = function (id) { return !!(window.arBasketAspro && arBasketAspro.BASKET && arBasketAspro.BASKET[id]); };
  var load = function (ids) {
    if (!ids.length) return;
    $.getJSON(url, { ids: ids.join(",") }, function (q) {
      $.each(q, function (id, v) {
        counters(id).show().closest(".counter_block_inner").show().end().find("input[type=text]").val(v);
        showPieces(counters(id).find("input[type=text]"));
      });
    });
  };
  $(function () {
    if (typeof window.markProductAddBasket === "function") {
      var orig = window.markProductAddBasket;
      window.markProductAddBasket = function (id) {
        orig.apply(this, arguments);
        if (counters(id).length) load([id]);
      };
    }
    load(Object.keys((window.arBasketAspro && arBasketAspro.BASKET) || {}).filter(function (id) { return counters(id).length; }));
  });
  $(document).on("change", ".counter_block:not(.basket) input[type=text]", function () {
    var input = $(this), id = input.closest(".counter_block").data("item");
    showPieces(input);
    if (!id || !inBasket(id)) return;
    clearTimeout(timers[id]);
    timers[id] = setTimeout(function () {
      $.post(url, { id: id, quantity: input.val(), sessid: BX.bitrix_sessid() }, function (r) {
        if (r && r.quantity) showPieces(counters(id).find("input[type=text]").val(r.quantity));
        if (typeof window.getActualBasket === "function") window.getActualBasket(80);
      }, "json");
    }, 500);
  });
})(window.jQuery);
