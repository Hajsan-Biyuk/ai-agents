/* Источник заявки (правило tg-zayavki-istochnik.md, 1:1 с telegram-zayavki/assets/source.js):
 * tz_src — первый заход (90 дней), tz_src_s — текущий визит. */
(function () {
	function read(name) {
		var m = document.cookie.match('(?:^|; )' + name + '=([^;]*)');
		return m ? m[1] : '';
	}
	function write(name, value, age) {
		document.cookie = name + '=' + encodeURIComponent(JSON.stringify(value)) +
			'; path=/; SameSite=Lax' + (age ? '; max-age=' + age : '');
	}
	var host = location.hostname.replace(/^www\./, '');
	var ref = '';
	try {
		if (document.referrer && new URL(document.referrer).hostname.replace(/^www\./, '') !== host) {
			ref = document.referrer;
		}
	} catch (e) {}
	var marked = /[?&](utm_[a-z]+|yclid|gclid|fbclid|vkclid)=/.test(location.search);
	var touch = { r: ref.slice(0, 300), l: location.href.slice(0, 500) };
	if (ref || marked || !read('tz_src_s')) {
		write('tz_src_s', touch, 0);
	}
	if (!read('tz_src')) {
		write('tz_src', touch, 90 * 86400);
	}
})();

$(document).ready(function(){
	
	
	setInterval(function(){
		var count = $('#modef_num').text();
		if(count > 0) $('.sidebar-catalog__total').html('Найдено '+ count +' товаров');
		else $('.sidebar-catalog__total').html('');
	}, 300);
	
	/*
	if($(window).width() < 993){
		$('.sertificats-slider').slick({
			arrows: true,
			dots: false,
			infinite: true,
			touchThreshold: 1000,
			slidesToShow: 2,
			slidesToScroll: 1,
			prevArrow: '<div class="slick-prev slick-arrow"><i class="far fa-chevron-left"></i><div/>',
			nextArrow: '<div class="slick-next slick-arrow"><i class="far fa-chevron-right"></i><div/>',
			responsive: [
				{
					breakpoint: 768,
					settings: {
						slidesToShow: 1,
						variableWidth: true
					}
				}
			]
		});
	}
	*/
	
	var timerChangeCitySelect = false;
	$(document).on('input', '.js-b-cityselect', function(e){
		e.preventDefault();
		var   that = this
			, $parent = $(that).parents('.js-list-cities')
		;
		if(timerChangeCitySelect > 0) clearTimeout(timerChangeCitySelect);
		timerChangeCitySelect = setTimeout(function(){
			$.ajax({
				url: '/local/tools/ajax.php',
				method: 'GET',
				data: {
					action: 'search-city',
					city: that.value,
				},
				success: function(reply){
					var $ul = $('<ul>');
					$.each(reply, function(i, el){
						$ul.append('<li city="'+ el.data.city +'">'+ el.value +'</li>');
					});
					$parent.find('.js-b-cityselect-drop').html($ul);
				}
			});
		}, 1000);
	});
	$(document).on('click', '.js-b-cityselect-drop li', function(e){
		e.preventDefault();
		var   $that = $(this)
			, $parent = $that.parents('.js-b-cityselect-drop')
			, $list_cities = $that.parents('.js-list-cities')
		;
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'set-search-city',
				city: $that.attr('city'),
			},
			success: function(reply){
				$list_cities.find('.js-b-cityselect').val('');
				$parent.empty();
				location.reload();
			}
		});
	});
	$('.js-list-cities a').click(function(e){
		var href = $(this).attr('href') || '';
		if (href && href !== '#' && href.indexOf('http') === 0) {
			return;
		}
		e.preventDefault();
	});
	ymaps.ready(function(){
		var host = (window.location.hostname || '').toLowerCase();
		if (host.indexOf('simferopol.') === 0 || host.indexOf('mariupol.') === 0) {
			return;
		}

		var geolocation = ymaps.geolocation;
		console.log(geolocation);
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'set-geolocation',
				city: geolocation.city,
				lat: geolocation.latitude,
				lon: geolocation.longitude,
			},
			success: function(reply){
				console.log(reply);
				// Авто-редирект отключён: геолокация часто ошибается
				// (Краснодар -> Мариуполь/Симферополь). Город — через URL или переключатель.
			}
		});
	});
	
	if($.cookie('show_dropdown_city') == undefined){
		setTimeout(() => {
			if($(".modal-city:visible").length === 0){
				$.cookie('show_dropdown_city', 'shows', { expires: 1, path: '/' });
				if ($(window).width() < 992) {
					$(".header__bottom .header__location, .header__top .header__location").addClass("is-region-open");
					$(".header__bottom .dropdown-city, .header__top .dropdown-city").fadeIn(200);
				} else {
					$(".header__top .header__location").addClass("is-region-open");
					$(".header__top .dropdown-city").fadeIn(200);
				}
			}
		}, 5000);
	}

	$(".location-main__value").click(function (e) {
		e.preventDefault();
		var $location = $(this).parents(".header__location");
		if ($location.find(".dropdown-city").is(":hidden")) {
			$location.addClass("is-region-open");
			$location.find(".dropdown-city").fadeIn(200);
		} else {
			$location.removeClass("is-region-open");
			$location.find(".dropdown-city").fadeOut(200);
		}
	});

	$(".close-dropdown, .dropdown-city .close-city").click(function () {
		$(".dropdown-city").fadeOut(200);
		$(".modal-city").fadeOut(200);
		$(".header__location").removeClass("is-region-open");
	});

	$(".dropdown-city .btn-main--page").click(function (e) {
		e.preventDefault();
		var $location = $(this).parents(".header__location");
		$location.find(".dropdown-city").fadeOut(200);
		$location.removeClass("is-region-open");
		$location.find(".modal-city").fadeIn(200);
	});

	$(document).mouseup(function (e) {
		var container = $(".modal-city__content");
		if (!container.is(e.target) && container.has(e.target).length === 0) {
			$(this).parents(".header__location").find(".modal-city").fadeOut(200);
		}
	});
	
	
	
	
	
	
	
	if(localStorage.getItem("pks_show_cookies") === null || localStorage.getItem("pks_show_cookies") === 'null'){
		$('.cookies-modal').show();
		$('.cookies-modal .cookie-policy-button, .cookies-modal .yes-cookie').click(function(){
			$('.cookies-modal').hide();
			localStorage.setItem('pks_show_cookies', true);
		});
		$('.cookies-modal .no-cookie').click(function(){
			window.location.href = 'https://ya.ru/';
		});
	}
	
	if(location.hash == '#certificates'){
		setTimeout(function(){$('.tabs-about').find('a').filter('[rel="certificates"]').click()}, 600);
	}
	
	
	
	
	
	$(document).on('click', '.js-followers-btn', function(e){
		if(!$(this).hasClass('js-followers-btn')) return;
		e.preventDefault();
		var   $that = $(this)
			, action = '';
		if($that.hasClass('active')){
			action = 'followers-delete';
		}
		else{
			action = 'followers-add';
		}
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: action,
				product_id: $that.attr('product_id')
			},
			success: function(reply){
				if(action == 'followers-delete') $that.removeClass('active');
				else if(action == 'followers-add') $that.addClass('active');
				BX.onCustomEvent('OnBasketChange');
			}
		});
	});
	$('.js-unsubscribe-all').click(function(e){
		e.preventDefault();
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'followers-reset',
			},
			success: function(reply){
				window.location.reload();
			}
		});
	});
	
	
	
	
	
	
	
	
	
	$(document).on('click', '.js-buy-product', function(e){
		if(!$(this).hasClass('js-buy-product')) return;
		e.preventDefault();
		
		var   $card = $(this).parents('[product_id]')
			, offset = $card.offset()
			, $card_clone = $('<div>').addClass('item-catalog')
			, $prod__item = $card.clone(true)
			, $cart_small = $('.header__personal')
			, offset_cart_small = $cart_small.offset()
			, scrollTop = $('html').scrollTop()
		;
		if(scrollTop > offset.top) scrollTop = scrollTop - $card.height();

		var   $product = $(this).parents('[product_id]')
			, product_id = $product.attr('product_id')
			, quantity = parseInt($product.find('.quantity-num').val()) || 1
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
				
				$('#modal-buy-ok').find('.js-goods-name').html(reply.msg);
				$.fancybox.open({
					src: '#modal-buy-ok',
					type: 'inline'
				});
				
				if(reply.status == 'error'){
					//alert(reply.msg);
					console.log(reply);
				}
				else{
					$product.find('.js-buy-product').html('В корзине '+ reply.quantity +'шт');
					BX.onCustomEvent('OnBasketChange');
				}
			}
		});
	});

	$(document).on('click', '.js-buy-product-cart', function(e){
		if(!$(this).hasClass('js-buy-product-cart')) return;
		e.preventDefault();
		
		var   $card = $(this).parents('[product_id]')
			, offset = $card.offset()
			, $card_clone = $('<div>').addClass('item-catalog')
			, $prod__item = $card.clone(true)
			, $cart_small = $('.header__personal')
			, offset_cart_small = $cart_small.offset()
			, scrollTop = $('html').scrollTop()
		;
		if(scrollTop > offset.top) scrollTop = scrollTop - $card.height();
		
		var   $product = $(this).parents('[product_id]')
			, product_id = $product.attr('product_id')
			, quantity = parseInt($product.find('.quantity-num').val()) || 1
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
					location.href = '/personal/cart/';
				}
			}
		});
	});

	$('.js-set-sort').change(function(e){
		e.preventDefault();
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'set-sort',
				sort: $(this).find(':selected').attr('value'),
				order: $(this).find(':selected').attr('order'),
			},
			success: function(reply){
				location.reload();
			}
		});
	});

	$('.js-set-view').click(function(e){
		e.preventDefault();
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'set-view',
				view: $(this).attr('rel'),
			},
			success: function(reply){
				location.reload();
			}
		});
	});


	var PKS_RECAPTCHA_SITE_KEY = '6LcTkPstAAAAAJqyBpJS-ijT0aQRuE9fucfrEciT';

	function pksRecaptchaReady() {
		return new Promise(function(resolve, reject) {
			var finished = false;
			function ok() {
				if (finished) return;
				finished = true;
				if (window.grecaptcha && typeof window.grecaptcha.ready === 'function') {
					window.grecaptcha.ready(function() { resolve(window.grecaptcha); });
				} else {
					reject();
				}
			}
			if (window.grecaptcha && typeof window.grecaptcha.execute === 'function') {
				ok();
				return;
			}
			var script = document.querySelector('script[src*="google.com/recaptcha/api.js"]');
			if (!script) {
				script = document.createElement('script');
				script.src = 'https://www.google.com/recaptcha/api.js?render=' + encodeURIComponent(PKS_RECAPTCHA_SITE_KEY);
				script.async = true;
				document.head.appendChild(script);
			}
			var waited = 0;
			var timer = setInterval(function() {
				waited += 100;
				if (window.grecaptcha && typeof window.grecaptcha.execute === 'function') {
					clearInterval(timer);
					ok();
				} else if (waited >= 8000) {
					clearInterval(timer);
					reject();
				}
			}, 100);
		});
	}

	function pksRecaptchaToken() {
		return pksRecaptchaReady().then(function(grecaptcha) {
			return grecaptcha.execute(PKS_RECAPTCHA_SITE_KEY, {action: 'lead'});
		});
	}

	// Город обязателен: подсветить список, если форму пытаются отправить без выбора
	function pksCityError(select, on) {
		$(select).attr('aria-invalid', on ? 'true' : null).closest('.item-form').toggleClass('is-error', on);
	}
	document.addEventListener('invalid', function(e) {
		if (e.target.name === 'usr-city') pksCityError(e.target, true);
	}, true);
	$(document).on('change', '[name="usr-city"]', function() {
		pksCityError(this, !this.value);
	});

	$('.js-form').submit(function(e){
		e.preventDefault();
		var $form = $(this);
		// браузер без встроенной проверки required
		var city = $form.find('[name="usr-city"]')[0];
		if (city && !city.value) {
			pksCityError(city, true);
			city.focus();
			return;
		}
		// повторный клик / Enter, пока заявка уходит, давал две сделки
		if ($form.data('sending')) return;
		$form.data('sending', true);
		var data = new FormData($form[0]);

		$form.find('[type="submit"]').prop('disabled', true);
		pksRecaptchaToken().then(function(token){
			data.set('g-recaptcha-response', token);
		$.ajax({
			method: 'POST',
			type: "POST",
			url: "/local/tools/ajax.php",
			data: data,
			processData: false,
			contentType: false,
			cache: false,
			success: function(reply){
				if(reply.status == 'success'){
					// письмо, Telegram и Б24 уже отправлены сервером в этом же запросе
					location.href = "/thanks/";
				}
				else{
					$form.data('sending', false);
					$form.find('[type="submit"]').prop('disabled', false);
					alert(reply.msg);
					console.log(reply);
				}
			},
			error: function(e){
				$form.data('sending', false);
				$form.find('[type="submit"]').prop('disabled', false);
				console.log(e);
			}
		});
		}).catch(function(){
			$form.data('sending', false);
			$form.find('[type="submit"]').prop('disabled', false);
			alert('Не удалось подтвердить отправку. Обновите страницу и попробуйте ещё раз.');
		});
	});
	
	
	
	$(document).on('click', '.js-remove-basket', function(e){

		if(!$(this).hasClass('js-remove-basket')) return;
		e.preventDefault();
		var $that = $(this);
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'remove-basket',
				cart_id: $that.parents('[cart_id]').attr('cart_id'),
			},
			success: function(reply){
				$that.parents('[cart_id]').remove();
				BX.onCustomEvent('OnBasketChange');
				setTimeout(() => {
					if ($('.basket-sidebar .item-basket').length < 1) {
					$(".catalog-wrapper").removeClass("active");
				}
				}, 1000);
			}
		});

	});
	
	$(document).on('click', '.js-quantity-up', function(e){
		e.preventDefault();
		var cart_id = $(this).parents('[cart_id]').attr('cart_id');
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'up-item-cart',
				cart_id: cart_id,
			},
			success: function(reply){
				BX.onCustomEvent('OnBasketChange');
			}
		});
	});
	$(document).on('click', '.js-quantity-down', function(e){
		e.preventDefault();
		var cart_id = $(this).parents('[cart_id]').attr('cart_id');
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'down-item-cart',
				cart_id: cart_id,
			},
			success: function(reply){
				BX.onCustomEvent('OnBasketChange');
			}
		});
	});
	
	var timerChangeItemCart = false;
	$(document).on('input', '.js-quantity-input', function(e){
		e.preventDefault();
		this.value = this.value.replace(/[^0-9]/g, '');
		var   cart_id = $(this).parents('[cart_id]').attr('cart_id')
			, quantity = parseInt(this.value)
		;
		if(timerChangeItemCart > 0) clearTimeout(timerChangeItemCart);
		timerChangeItemCart = setTimeout(function(){
			$.ajax({
				url: '/local/tools/ajax.php',
				method: 'GET',
				data: {
					action: 'input-item-cart',
					cart_id: cart_id,
					quantity: quantity
				},
				success: function(reply){
					BX.onCustomEvent('OnBasketChange');
				}
			});
		}, 1000);
	});
	
	
	$('a[href="tel:"], a.phone-mobile').each(function(i, el){
		var $el = $(el);
		var digits = String($el.text() || '').replace(/\D/g, '');
		if (!digits) {
			digits = String($('.phone-main a').first().text() || '').replace(/\D/g, '');
		}
		if (digits) {
			$el.attr('href', 'tel:+' + digits);
		}
	});
	
	
	$(".fancybox-buy-click").click(function(e){
		e.preventDefault();
		var formTitle = $(this).attr('data-form-title') || 'Быстрый заказ';
		$('#modal-buy-click').find('[name="form-title"]').val(formTitle);
		$('#modal-buy-click').find('[name="usr-goods"]').val($(this).attr('product'));
		$.fancybox.open({
			src: '#modal-buy-click',
			type: 'inline'
		});
	});
	
	
	
	
	
	if($('#map').length){
		ymaps.ready(init);
	}
	
	function init() {
		var myMap = new ymaps.Map('map', {
			center: [45.699795, 36.832328],
			zoom: 6.5
		}, {
			searchControlProvider: 'yandex#search'
		});

		myPlacemark = new ymaps.Placemark($('#map').attr('coord').split(','), {
		}, {
			iconLayout: 'default#image',
			iconImageHref: template.url_theme + '/img/pin.svg',
			hideIconOnBalloonOpen: false,
			iconImageSize: [126, 84],
			iconImageOffset: [-63, -84],
			balloonOffset: [0, -84]
		});

		myPlacemark2 = new ymaps.Placemark($('#map').attr('coord_2').split(','), {
		}, {
			iconLayout: 'default#image',
			iconImageHref: template.url_theme + '/img/pin.svg',
			hideIconOnBalloonOpen: false,
			iconImageSize: [126, 84],
			iconImageOffset: [-63, -84],
			balloonOffset: [0, -84]
		});
		
		myPlacemark3 = new ymaps.Placemark($('#map').attr('coord_3').split(','), {
		}, {
			iconLayout: 'default#image',
			iconImageHref: template.url_theme + '/img/pin.svg',
			hideIconOnBalloonOpen: false,
			iconImageSize: [126, 84],
			iconImageOffset: [-63, -84],
			balloonOffset: [0, -84]
		});
		
		myMap.controls.remove('searchControl');
		// myMap.behaviors.disable('scrollZoom');
		myMap.behaviors.enable('scrollZoom');
		
		myMap.geoObjects.add(myPlacemark);
		myMap.geoObjects.add(myPlacemark2);
		myMap.geoObjects.add(myPlacemark3);
	}
});

	$(document).on('click', '.phone-mobile__toggle', function(e){
		e.preventDefault();
		e.stopPropagation();
		var $box = $(this).closest('.phone-mobile');
		$('.phone-mobile').not($box).removeClass('is-open');
		$box.toggleClass('is-open');
	});
	$(document).on('click', function(e){
		if (!$(e.target).closest('.phone-mobile').length) {
			$('.phone-mobile').removeClass('is-open');
		}
	});

	$(document).on('click', '.pks-qty__btn', function(e){
		e.preventDefault();
		var $input = $(this).closest('.pks-qty').find('.quantity-num');
		var value = parseInt($input.val(), 10);
		if (!value || value < 1) value = 1;
		value += parseInt($(this).attr('data-dir'), 10) || 0;
		if (value < 1) value = 1;
		$input.val(value);
	});
	$(document).on('change blur', '.quantity-num', function(){
		var value = parseInt($(this).val(), 10);
		if (!value || value < 1) $(this).val(1);
	});
	$(document).on('blur', '[data-entity="basket-item-quantity-field"]', function(){
		var value = parseInt($(this).val(), 10);
		if (!value || value < 1) {
			$(this).val(1).trigger('change');
		}
	});

	$(function () {
	if (location.pathname.indexOf('/legal-entities') === 0) {
		var pksLegalMap = {
			'кровельные материалы': '/catalog/krovelnyy-materialy/',
			'утеплители и звукоизоляция': '/catalog/teplo-zvukoizolyatsiya/',
			'стеновые материалы': '/catalog/gipsokartonnye-materialy/',
			'отделочные материалы': '/catalog/sukhie-smesi/',
			'крепеж и инструменты': '/catalog/gipsokartonnye-materialy/profil/',
			'гидроизоляция': '/catalog/krovelnyy-materialy/izolyatsionnye-plenki/'
		};
		$('.item-category').each(function(){
			var title = $(this).find('.item-category__title').text().replace(/\s+/g, ' ').trim().toLowerCase();
			if (pksLegalMap[title]) {
				$(this).attr('href', pksLegalMap[title]);
			}
		});
		$('.numbers--conditions .numbers__item').each(function(){
			var text = $(this).text().replace(/\u00a0/g, ' ').replace(/\s+/g, ' ');
			if (/50\s*000/.test(text) || /100\s*000/.test(text)) {
				$(this).remove();
			}
		});
		$('#pks-hide-thresholds').remove();
	}
	});
