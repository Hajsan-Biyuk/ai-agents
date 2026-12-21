/**
 * Sheer 16.12.2026, Telegram заявки: запоминает, откуда посетитель пришёл на сайт.
 * tz_src   — первый заход (90 дней), tz_src_s — текущий визит (до закрытия браузера).
 * Заявки в группу шлёт сервер (/bitrix/php_interface/include/kw_tg.php).
 */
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

$(function() {
	
	if(localStorage.getItem("krasnikovwine_show_cookies") === null || localStorage.getItem("krasnikovwine_show_cookies") === 'null'){
		$('.cookies-modal').show();
		$('.cookies-modal .cookie-policy-button, .cookies-modal .yes-cookie').click(function(){
			$('.cookies-modal').hide();
			localStorage.setItem('krasnikovwine_show_cookies', true);
		});
		$('.cookies-modal .no-cookie').click(function(){
			window.location.href = 'https://ya.ru/';
		});
	}
	
	$('.js-card-slider').slick({
		arrows: true,
		dots: false,
		infinite: true,
		slidesToShow: 1,
		slidesToScroll: 1,
		touchThreshold: 1000,
		prevArrow: '<div class="slick-prev slick-arrow"><i class="fas fa-chevron-left"></i><div/>',
		nextArrow: '<div class="slick-next slick-arrow"><i class="fas fa-chevron-right"></i><div/>',
	});
	
	
	
	
	
	
	$('#bx-soa-order-form [name="ORDER_PROP_2"]').parents('.bx-soa-customer-field').eq(0).hide();
	
	$('.js-view a').click(function(e){
		e.preventDefault();
		$('.row_catalog').removeClass('list-view').removeClass('card-view').addClass($(this).attr('rel'));
		$.cookie('catalog-view', $(this).attr('rel'), { expires: 30, path: '/' });
		location.reload();
	});

	$('.js-sort a').click(function(e){
		e.preventDefault();
		$.cookie('catalog-sort', $(this).attr('sort'), { expires: 30, path: '/' });
		if($.cookie('catalog-order') == null || $.cookie('catalog-order') == 'DESC'){
			$.cookie('catalog-order', 'ASC', { expires: 30, path: '/' });
		}
		else{
			$.cookie('catalog-order', 'DESC', { expires: 30, path: '/' });
		}
		location.reload();
	});
	
	
	$('.head_store_list li a').click(function(e){
		e.preventDefault();
		$('.js-contacts-item').html('<strong><a href="tel:79787612378">'+ $(this).attr('phone') +'</strong><p>'+ $(this).attr('work') +'</p>');
		$('.location-block .location-value').html($(this).text() + '<i class="fas fa-chevron-down"></i>');
	});
	
	$('.item-product .btn-main.btn-add-cart').click(function(){
		var   $card = $(this).parents('.item-product')
			, $parent = $card.parent()
			, offset = $card.offset()
			, $card_clone = $('<div>').addClass('item-product')
			, $prod__item = $card.clone(true)
			, $cart_small = $('.fixed-links__basket')
			, offset_cart_small = $cart_small.offset()
			, scrollTop = $('html').scrollTop()
		;
		
		if(scrollTop > offset.top) scrollTop = scrollTop - $card.height();
		
		$card_clone.css({
			'width': $card.width(),
			'height': $card.height(),
			'min-height': 'auto',
			'position': 'absolute',
			'zIndex': 9999999,
			'left': offset.left,
			'top': offset.top,
			'marginRight': 0,
			'opacity': 1,
			'transform': 'scale(1)',
			'padding-bottom': '0',
			'border': '0',
			'background':'#fff',
		}).animate({
			'left': offset_cart_small.left,
			'top': scrollTop,
			'opacity': 0,
		}, 600, "linear", function(){
			$card_clone.remove();
		});

		$('body').prepend($card_clone.html($prod__item));
		
		$card.find('.btn-main').html('Добавлен в корзину').addClass('is-card');
		
	});
	$('.bx-catalog-element .btn-main.btn-add-cart').click(function(){
		$(this).html('Добавлен в корзину').addClass('is-card');
	});
	
	if($.cookie('age-check') == null){
		$(".age-check").fadeIn(200);
	}
	else{
		$(".age-check").fadeOut(0);
	}
	$(".age-check .btn-main").click(function(e) {
		e.preventDefault();
		$(".age-check").fadeOut(200);
		$.cookie('age-check', 'ok', { expires: 1, path: '/' });
	});
	
	
});

$(function() {
	
	var $range = $(".range-catalog_price .range-catalog__input"),
	$from = $(".range-catalog_price .control-input__from"),
	$to = $(".range-catalog_price .control-input__to"),
	min = parseInt($from.attr('min')),
	max = parseInt($to.attr('max'));
	$range.ionRangeSlider({
		type: "double",
		min: min,
		max: max,
		from: Math.max(parseInt($from.val()), min),
		to: Math.min(parseInt($to.val()), max),
		prettify_enabled: true,
		onChange: function(data) {
			updateValues()
		}
	});

	$range = $range.data("ionRangeSlider");
	var updateValues = function() {
		var res = $range.result;
		$from.val(res.from, true);
		$to.val(res.to,true);
		$('#' + $from.attr('control_id')).val(res.from).change();
		$('#' + $to.attr('control_id')).val(res.to).change();
		smartFilter.keyup($('#' + $from.attr('control_id')).get(0));
		smartFilter.keyup($('#' + $to.attr('control_id')).get(0));
	};
	
	$('.js-list-range li div').click(function(e){
		e.preventDefault();
		$range.update({
			from: $(this).attr('min'),
			to: $(this).attr('max'),
		});
		updateValues();
	});
	
	$from.on("focus", function() {
		this.value = this.value;
		this.focus();
		this.selectionStart = this.value.length
	}).on("input", function() {
		$range.update({
			from: this.value
		})
	}).on("blur", updateValues);

	$to.on("focus", function() {
		this.value = this.value;
		this.focus();
		this.selectionStart = this.value.length
	}).on("input", function() {
		$range.update({
			to: this.value
		})
	}).on("blur", updateValues);
	
});

$(function() {

	var $range = $(".range-catalog_strength .range-catalog__input"),
	$from = $(".range-catalog_strength .control-input__from"),
	$to = $(".range-catalog_strength .control-input__to"),
	min = parseInt($from.attr('min')),
	max = parseInt($to.attr('max'));
	$range.ionRangeSlider({
		type: "double",
		min: min,
		max: max,
		from: Math.max(parseInt($from.val()), min),
		to: Math.min(parseInt($to.val()), max),
		prettify_enabled: true,
		onChange: function(data) {
			updateValues()
		}
	});


	$range = $range.data("ionRangeSlider");
	var updateValues = function() {
		var res = $range.result;
		$from.val(res.from, true);
		$to.val(res.to,true);
		$('#' + $from.attr('control_id')).val(res.from).change();
		$('#' + $to.attr('control_id')).val(res.to).change();
		smartFilter.keyup($('#' + $from.attr('control_id')).get(0));
		smartFilter.keyup($('#' + $to.attr('control_id')).get(0));
	};
	$from.on("focus", function() {
		this.value = this.value;
		this.focus();
		this.selectionStart = this.value.length
	}).on("input", function() {
		$range.update({
			from: this.value
		})
	}).on("blur", updateValues);
	$to.on("focus", function() {
		this.value = this.value;
		this.focus();
		this.selectionStart = this.value.length
	}).on("input", function() {
		$range.update({
			to: this.value
		})
	}).on("blur", updateValues)

});

$(function() {
	var KW_RECAPTCHA_KEY = '6LcBQxsuAAAAAP8yimp0iwDIosJsBHDBzvN1NW9q';
	// reCAPTCHA (~400 КБ) грузим при первом касании формы, а не на каждой странице
	var kwRsAdded = false;
	function kwRsLoad(){
		if(kwRsAdded) return;
		kwRsAdded = true;
		var kwRs = document.createElement('script');
		kwRs.async = true;
		kwRs.src = 'https://www.google.com/recaptcha/api.js?render=' + KW_RECAPTCHA_KEY;
		document.head.appendChild(kwRs);
	}
	$(document).on('focusin', '.js-form', kwRsLoad);
	function kwRecaptcha(cb){
		var done = false;
		function fin(t){ if(!done){ done = true; cb(t || ''); } }
		setTimeout(fin, 4000);
		kwRsLoad();
		(function wait(){
			if(done) return;
			if(window.grecaptcha && grecaptcha.ready){
				grecaptcha.ready(function(){
					grecaptcha.execute(KW_RECAPTCHA_KEY, {action: 'form'}).then(fin, function(){ fin(''); });
				});
			}
			else setTimeout(wait, 100);
		})();
	}

	$('.js-form').submit(function(e){
		e.preventDefault();
		var $form = $(this);
		kwRecaptcha(function(token){
		$form.find('[name="g-recaptcha-response"]').remove();
		$form.append($('<input type="hidden" name="g-recaptcha-response">').val(token));
		$.ajax({
			url: '/bitrix/tools/ajax.php',
			method: 'POST', // Sheer 21.12.2026: имя и телефон не в адресе запроса (журналы сервера); ajax.php читает $_REQUEST
			data: {
				action: $form.find('[name="action"]').val(),
				param: $form.serializeArray(),
			},
			success: function(reply){
				console.log(reply);
				$form.find('.glass-form').remove();
				// Sheer 21.12.2026: заявка ушла — страница «Спасибо» (у отзывов свой текст)
				if(reply.status == 'success' && $form.find('[name="action"]').val() == 'send-form'){
					window.location.href = '/spasibo/' + ($form.find('[name="form-name"]').val() == 'reviews' ? '?form=reviews' : '');
					return;
				}
				if(reply.status == 'success'){
					$form.append('<div class="glass-form success"><span class="glass-form__massage">'+ reply.msg +'</span></div>');
				}
				else{
					$form.append('<div class="glass-form error"><span class="glass-form__massage">'+ reply.msg +'</span></div>');
				}
				setTimeout(function(){
					$form.find('.glass-form').remove();
					$form.find('input[type=text], input[type=tel], input[type=email], textarea').each(function(i, el){
						$(el).val('');
					});
				}, 3000);
			}
		});
		});
		
	});
});
