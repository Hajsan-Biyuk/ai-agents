window.PRODUCT_OFFERS_CURRENT;
window.setCurrentOffers = function(index){
	var el = window.JS_OFFERS[index];
	$(document).ready(function(){
		console.log(el);
		
		// $.each(window.JS_TREE_PROPS, function(i, item){
			// if(item.ID == 139){
				// $('.js-title-color').html(item.VALUES[el.TREE.PROP_139].NAME);
			// }
		// });
		
		// $stoks_text = 'Товар доступен в магазинах: ';
		// $stoks_title = [];
		// $.each(el.ITEM_STORE, function(i, item){
			// if(in_array(item.STORE_TITLE, $stoks_title) === -1){
				// $stoks_title.push(item.STORE_TITLE);
			// }
		// });
		if(el.ITEM_PRICES[0].PRICE > 0){
			// $('.js-stoks').html($stoks_text + $stoks_title.join(', '));
			$('.js-price-card').html(el.ITEM_PRICES[0].PRINT_PRICE);
			$('.js-line-calculator .js-calc-total').attr('price', el.ITEM_PRICES[0].RATIO_PRICE);
			// if(el.ITEM_PRICES[0].PRICE_TYPE_ID == 6){
				// $('.js-price-old').html(el.ITEM_PRICES_ALL[0].PRINT_PRICE);
			// }
		}
		else{
			// $('.js-price-old').html(el.ITEM_PRICES[0].PRINT_BASE_PRICE);
		}
		window.calcCard();
	});
	window.PRODUCT_OFFERS_CURRENT = el.ID;
}

$(document).ready(function(){
	
	$(".item-select__value").click(function() {
		$(".item-select__dropdown").slideUp(200);
		$(".item-select__value").removeClass("active");
		if ($(this).siblings(".item-select__dropdown").is(":hidden")) {
			$(this).siblings(".item-select__dropdown").slideDown(200);
			$(this).addClass("active");
		} else {
			$(this).siblings(".item-select__dropdown").slideUp(200);
			$(this).removeClass("active");
		}
	});

	$(document).mouseup(function (e) {
		var container = $(".item-select");
		if (container.has(e.target).length === 0){
			$(".item-select__dropdown").slideUp(200);
			$(".item-select__value").removeClass("active");
		}
	});
	
	
	if($.cookie('show_dropdown_city') == undefined){
		setTimeout(() => {
			$.cookie('show_dropdown_city', 'shows', { expires: 1, path: '/' });
			$(".location-drodown").fadeIn(200);
		}, 5000);
	}
	
	
	// Делегирование: список городов приходит динамической областью композита уже после загрузки страницы.
	$(document).on('click', '.js-list-cities a', function(e){
		e.preventDefault();
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'set-city',
				city: $(this).attr('rel'),
			},
			success: function(reply){
				location.reload();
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

	$('.js-add-line-calculator').click(function(e){
		e.preventDefault();
		var $temp = $('.js-line-calculator').eq(0).clone(true);
		$temp.append('<a href="#" class="js-line-calculator-remove">x</a>');
		$(this).parent().before($temp);
		window.calcCard();
	});
	$('.js-calc-dlinna').change(function(e){
		e.preventDefault();
		this.value = this.value.replace(/[^0-9.]/g, '');
		window.calcCard();
	});
	$('.js-calc-count').change(function(e){
		e.preventDefault();
		this.value = this.value.replace(/[^0-9]/g, '');
		window.calcCard();
	});
	
	$(document).on('click', '.js-line-calculator-remove', function(e){
		e.preventDefault();
		$(this).parents('.js-line-calculator').remove();
		window.calcCard();
	});
	
	window.calcCard = function(){
		var total_price = 0;
		var total_ploshad = 0;
		$('.js-line-calculator').each(function(i, el){
			var   $js_calc_total = $(el).find('.js-calc-total')
				, shirina = parseFloat($js_calc_total.attr('shirina'))
				, price = parseFloat($js_calc_total.attr('price'))
			;
			var line_ploshad = $(el).find('.js-calc-dlinna').val() * shirina * $(el).find('.js-calc-count').val();
			var line_price = line_ploshad * price;
			
			total_price += line_price;
			total_ploshad += line_ploshad;
			
			$(el).find('.js-line-ploshad').html(line_ploshad.toFixed(2));
			$(el).find('.js-line-total').html(line_price.toFixed(2));
		});
		$('.js-total-price').html(total_price.toFixed(2));
		$('.js-total-ploshad').html(total_ploshad.toFixed(2));
	}
	
	
	
	
	
	
	
	
	
	
	
	
	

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
	

	$(document).on('submit', '.js-create-order-fizik', function(e){
		e.preventDefault();
		var $form = $(this);
		var data = new FormData($form[0]);
		
		data.append("action", 'create-order');
		data.append("user_type", 1);
		
		$.ajax({
			method: 'POST',
			type: "POST",
			url: "/local/tools/ajax.php",
			data: data,
			processData: false,
			contentType: false,
			cache: false,
			success: function(reply){
				console.log(reply);
				if(reply.status == "error"){
					alert(reply.msg);
				}
				else{
					location.href = "/thanks/";
				}
			},
			error: function(e){
				console.log(e);
			}
		});
	});
	$(document).on('submit', '.js-create-order-urik', function(e){
		e.preventDefault();
		var $form = $(this);
		var data = new FormData($form[0]);
		
		data.append("action", 'create-order');
		data.append("user_type", 2);
		
		$.ajax({
			method: 'POST',
			type: "POST",
			url: "/local/tools/ajax.php",
			data: data,
			processData: false,
			contentType: false,
			cache: false,
			success: function(reply){
				console.log(reply);
				if(reply.status == "error"){
					alert(reply.msg);
				}
				else{
					location.href = "/thanks/";
				}
			},
			error: function(e){
				console.log(e);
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
	
	$(document).on('change', '.js-cart-delay', function(e){
		e.preventDefault();
		var   cart_id = $(this).parents('[cart_id]').attr('cart_id')
			, delay = $(this).prop('checked') ? 'N' : 'Y'
		;
		$.ajax({
			url: '/local/tools/ajax.php',
			method: 'GET',
			data: {
				action: 'delay-basket',
				cart_id: cart_id,
				delay: delay,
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
	
	$('.js-b-click').click(function(){
		$('#modal-b-click').find('[name="your-product"]').val($(this).parents('.item-catalog').find('.item-catalog__title').text());
	});
	
	// Отправка заявки: на /thanks/ только если сервер принял, иначе клиент видит ошибку. Общая с калькулятором (calc.js).
	// Google reCAPTCHA v3; recaptcha.net — тот же сервис Google, открывается и там, где google.com режут.
	var RC_KEY = '6LeRMDouAAAAANQ_pbQmJRrwt3AKX5BObFrtPcCf';
	var rcScript = document.createElement('script');
	rcScript.src = 'https://www.recaptcha.net/recaptcha/api.js?render=' + RC_KEY;
	rcScript.async = true;
	document.head.appendChild(rcScript);

	window.sendLeadForm = function($form, data){
		var $btn = $form.find('[type="submit"]');
		if($btn.prop('disabled')) return;
		$btn.prop('disabled', true);
		var fail = function(msg){
			alert(msg || 'Не удалось отправить заявку. Проверьте интернет и попробуйте ещё раз или позвоните нам.');
			$btn.prop('disabled', false);
		};
		// Без токена сервер заявку не примет и покажет причину — не тихо теряем, а просим обновить страницу.
		if(window.grecaptcha && grecaptcha.ready){
			grecaptcha.ready(function(){
				grecaptcha.execute(RC_KEY, {action: 'lead'}).then(function(token){
					data.set('g-recaptcha-response', token);
					send();
				}, send);
			});
		}
		else send();
		function send(){
		$.ajax({
			method: 'POST',
			url: "/local/tools/ajax.php",
			data: data,
			dataType: 'json',
			processData: false,
			contentType: false,
			cache: false,
			success: function(reply){
				if(reply && reply.status === 'success') location.href = "/thanks/";
				else fail(reply && reply.msg);
			},
			error: function(xhr){
				// 200 с битым JSON (PHP-предупреждение перед ответом) — заявка уже ушла, повтор дал бы дубль.
				if(xhr.status === 200) location.href = "/thanks/";
				else fail();
			}
		});
		}
	};

	$('.js-form').submit(function(e){
		e.preventDefault();
		var $form = $(this);
		var data = new FormData($form[0]);

		data.append("action", $form.find('[name="action"]').val());
		window.sendLeadForm($form, data);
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
			}
		});
	});
	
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
				$('.js-followers-small').text(reply);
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
		var   $that = $(this)
			, $product = $(this).parents('[product_id]')
			, product_id = $product.attr('product_id')
			, quantity = parseInt($product.find('.js-quantity-input').val()) || 1
		;
		
		if($('.offersblock_tree').length){
			product_id = PRODUCT_OFFERS_CURRENT;
		}
		
		
		if($('.js-line-calculator').length > 0){
			var razmer = [];
			$('.js-line-calculator').each(function(i, el){
				razmer.push({
					dlinna: $(el).find('.js-calc-dlinna').val(),
					quantity: $(el).find('.js-calc-count').val()
				});
			});
			
			$.ajax({
				url: '/local/tools/ajax.php',
				method: 'GET',
				data: {
					action: 'buy-product',
					product_id: product_id,
					razmer: razmer,
				},
				success: function(reply){
					console.log(reply);
					BX.onCustomEvent('OnBasketChange');
					
					$that.text('Добавлено в заказ');
				}
			});
		}
		else{
			$.ajax({
				url: '/local/tools/ajax.php',
				method: 'GET',
				data: {
					action: 'buy-product',
					product_id: product_id,
					quantity: quantity,
				},
				success: function(reply){
					console.log(reply);
					BX.onCustomEvent('OnBasketChange');
					
					$that.text('Добавлено в заказ');
				}
			});
		}
	});
	
	$('.js-form').each(function(i, el){
		$(el).append('<input type="hidden" name="capcha" value="bc2d20c0-60a3-4740-adea-77568d0fccec">')
	});
	
	ymaps.ready(function(){
		var geolocation = ymaps.geolocation;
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
				if(reply == 'Y') location.reload();
			}
		});
	});
	
	if($('#map').length){
		ymaps.ready(init);
	}
	
	function init(){
		var myMap = new ymaps.Map('map', {
			center: [47.240269, 39.701116],
			zoom: 15
		}, {
			searchControlProvider: 'yandex#search'
		});

		var locations = [
			{ coords: [47.240269, 39.701116], className: 'location_1'},
			{ coords: [47.119530, 39.763818], className: 'location_2'},
			{ coords: [47.042446, 39.835899], className: 'location_3'}
			];

		var placemarks = [];

		locations.forEach(function (location, index) {
			var placemark = new ymaps.Placemark(location.coords, {
			}, {
				iconLayout: 'default#image',
				iconImageHref: template.url_theme + '/img/pin.svg',
				iconImageSize: [50, 61],
				iconImageOffset: [-25, -61],
				balloonOffset: [0, -61],
				hideIconOnBalloonOpen: false,
			});

			myMap.geoObjects.add(placemark);
			placemarks.push(placemark);

			$("." + location.className).click(function () {
				myMap.setCenter(location.coords);
			});
		});


		myMap.controls.remove('searchControl');
		myMap.behaviors.disable('scrollZoom');
	}
});