$(document).ready(function(){
	
	var calc_param = {
		step1: '',
		step2: '',
	}
	
	$('[name="step1"]').change(function(e){
		calc_param.step1 = this.value;
		$('.step-calculator-walls').hide();
		$('.step-calculator-roof').hide();
		$('.step-calculator-type-roof').hide();
		if(calc_param.step1 == 'roof'){
			$('.step-calculator-roof').show();
			$('.step-calculator-type-roof').filter('[rel="'+ calc_param.step2 +'"]').show();
		}
		else if(calc_param.step1 == 'walls'){
			$('.step-calculator-walls').show();
		}
		else if(calc_param.step1 == 'roof-walls'){
			$('.step-calculator-walls').show();
			$('.step-calculator-roof').show();
			$('.step-calculator-type-roof').filter('[rel="'+ calc_param.step2 +'"]').show();
		}
		calc();
	}).filter(':first').click();
	
	$('[name="step2"]').change(function(e){
		calc_param.step2 = this.value;
		$('.step-calculator-type-roof').hide().filter('[rel="'+ calc_param.step2 +'"]').show();
		calc();
	}).filter(':first').click();

	$('[name="step3"]').change(function(e){
		calc_param.step3 = this.value;
		calc();
	}).filter(':first').click();
	
	
	function calc(){
		console.log(calc_param);
		$('.js-step-calculator__result').empty();
		
		var PRICE = $('[name="step3"]').find('option:selected').attr('price');
		var KOF1 = $('[name="step3"]').find('option:selected').attr('kof1');
		var KOF2 = $('[name="step3"]').find('option:selected').attr('kof2');
		
		if(calc_param.step1 == 'walls' || calc_param.step1 == 'roof-walls'){
			var $section = $('[rel="walls"]');
			var W = $section.find('[name="W"]').val() || 0;
			var H = $section.find('[name="H"]').val() || 0;
			var L = $section.find('[name="L"]').val() || 0;
			var S_WALLS = 2 * (parseFloat(W) + parseFloat(H)) * parseFloat(L) * parseFloat(KOF1);
			
			$('.js-step-calculator__result').append('<p>Полезная площадь профлиста стен: '+ S_WALLS.toFixed(2) +' м2</p>');
		}
		
		if(calc_param.step1 == 'roof' || calc_param.step1 == 'roof-walls'){
			if(calc_param.step2 == 'single'){
				var $section = $('[rel="single"]');
				var W = $section.find('[name="W"]').val() || 0;
				var H = $section.find('[name="H"]').val() || 0;
				var S_ROOF = parseFloat(W) * parseFloat(H) * parseFloat(KOF1);
				
				$('.js-step-calculator__result').append('<p>Полезная площадь профлиста: '+ S_ROOF.toFixed(2) +' м2</p>');
			}
			else if(calc_param.step2 == 'gable'){
				var $section = $('[rel="gable"]');
				var W = $section.find('[name="W"]').val() || 0;
				var H1 = $section.find('[name="H1"]').val() || 0;
				var H2 = $section.find('[name="H2"]').val() || 0;
				var S_ROOF = (parseFloat(W) * parseFloat(H1) + parseFloat(W) * parseFloat(H2)) * parseFloat(KOF1);
				
				$('.js-step-calculator__result').append('<p>Полезная площадь профлиста: '+ S_ROOF.toFixed(2) +' м2</p>');
			}
			else if(calc_param.step2 == 'valmovaya'){
				var $section = $('[rel="valmovaya"]');
				var W1 = $section.find('[name="W1"]').val() || 0;
				var H1 = $section.find('[name="H1"]').val() || 0;
				var W2 = $section.find('[name="W2"]').val() || 0;
				var H2 = $section.find('[name="H2"]').val() || 0;
				var W3 = $section.find('[name="W3"]').val() || 0;
				
				var S_ROOF = 
							((parseFloat(W1) + parseFloat(W3))/2) * parseFloat(H1) + 
							((parseFloat(W1) + parseFloat(W3))/2) * parseFloat(H1) + 
							((parseFloat(W2) + 0)/2) * parseFloat(H2) + 
							((parseFloat(W2) + 0)/2) * parseFloat(H2);
				
				S_ROOF = S_ROOF * parseFloat(KOF2) * 1.03;
				
				$('.js-step-calculator__result').append('<p>Полезная площадь профлиста: '+ S_ROOF.toFixed(2) +' м2</p>');
			}
		}
		
		$('.js-step-calculator__result').append('<p>'+ $('[name="step3"]').find('option:selected').text() +': '+ $('[name="step3"]').find('option:selected').attr('price') +' руб./м2</p>');
		
		var S_ALL = 0;
		
		if(S_WALLS > 0){
			$('.js-step-calculator__result').append('<p>Стоимость стен: '+ (S_WALLS * PRICE).toFixed(2) +' м2</p>');
			S_ALL += S_WALLS;
		}
		if(S_ROOF > 0){
			$('.js-step-calculator__result').append('<p>Стоимость крыши: '+ (S_ROOF * PRICE).toFixed(2) +' м2</p>');
			S_ALL += S_ROOF;
		}
		
		if(S_ALL > 0){
			$('.js-step-calculator__result').append('<p>Всего: '+ (S_ALL * PRICE).toFixed(2) +' м2</p>');
		}
	}
	
	
	$('.input-calculator input').blur(function() {
		$(".scheme-calculator *").removeClass("active"); 
		$(".input-calculator").removeClass("active"); 
	})
	.focus(function() {
		var dataCalc = $(this).parent().data('calculator');
		$(this).parent().addClass("active");
		$("." + dataCalc).addClass("active"); 
	});
	
	$('.input-calculator input').filter('[type="text"]').on('input', function(){
		this.value = this.value.replace(/[^0-9.]/g, '');
		calc();
	});
	
	$('.js-calc-forms').submit(function(e){
		e.preventDefault();
		var $form = $(this);
		var data = new FormData($form[0]);
		data.append("action", 'calc-forms');
		data.append("form-title", 'Расчёт с калькулятора');
		data.append("capcha", 'bc2d20c0-60a3-4740-adea-77568d0fccec');
		// Калькулятор /calculator_test/: без этого менеджер получал только телефон.
		var $calc = $form.closest('#rcalc');
		if($calc.length){
			var lines = ['Материал: ' + $.trim($calc.find('#rc_material option:selected').text())];
			$calc.find('#rc_rows .rcalc__row').each(function(){
				lines.push($.trim($(this).find('span').text()) + ': ' + $.trim($(this).find('strong').text()));
			});
			lines.push('Стоимость: ' + $.trim($calc.find('#rc_total').text()));
			data.append("calc", lines.join("\n"));
		}
		window.sendLeadForm($form, data);
	});
});