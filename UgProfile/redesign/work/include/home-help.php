<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();?>
<section class="home-help">
	<div class="container">
		<div class="home-help__main">
			<div class="home-help__text">
				<div class="home-help__title">Нужна помощь с выбором или расчётом?</div>
				<div class="home-help__descr">Оставьте заявку — поможем подобрать подходящий материал, рассчитаем стоимость и ответим на вопросы по наличию и доставке</div>
			</div>
			<div class="home-help__card">
				<div class="form-page">
					<div class="title-form">Заполните форму</div>
					<form class="js-form">
						<input name="action" type="hidden" value="send-form">
						<input name="form-name" type="hidden" value="lead">
						<input name="form-title" type="hidden" value="Помощь с выбором или расчётом">
						<div class="home-help__fields">
							<div class="item-form">
								<input name="your-name" type="text" placeholder="Ваше имя" required>
							</div>
							<div class="item-form">
								<input name="your-phone" type="tel" placeholder="Телефон" class="input-phone" inputmode="numeric" required>
							</div>
							<div class="item-form">
								<input name="your-msg" type="text" placeholder="Что вас интересует?" required>
							</div>
							<div class="file-upload">
								<label><input type="file" name="file"> Прикрепить файл <i class="fal fa-paperclip"></i></label>
								<div class="name-upload"></div>
							</div>
						</div>
						<div class="checkbox">
							<label>
								<input type="checkbox" required>
								<span>Я даю <a href="/soglasie/">согласие</a> на обработку моих персональных данных ООО «Юг-Профиль» (ИНН: 6165100022) в целях обработки заявки и обратной связи. <a href="/privacy-policy/">Политика конфиденциальности</a>.</span>
							</label>
						</div>
						<div class="home-help__error" hidden>Чтобы отправить заявку, поставьте галочку согласия.</div>
						<input type="submit" value="Получить консультацию" class="btn-main">
					</form>
					<script>
					(function () {
						var form = document.querySelector('.home-help .js-form');
						if (!form) return;
						var box = form.querySelector('.checkbox');
						var note = form.querySelector('.home-help__error');
						var cb = form.querySelector('input[type="checkbox"]');
						var btn = form.querySelector('[type="submit"]');
						var btnText = btn ? btn.value : '';
						function showError(text) {
							if (!note) return;
							note.textContent = text;
							note.hidden = false;
						}
						form.addEventListener('invalid', function (e) {
							if (e.target && e.target.type === 'checkbox') {
								showError('Чтобы отправить заявку, поставьте галочку согласия.');
								if (box) box.classList.add('is-invalid');
							}
						}, true);
						if (cb) cb.addEventListener('change', function () {
							if (!cb.checked) return;
							if (note) note.hidden = true;
							if (box) box.classList.remove('is-invalid');
						});
						form.addEventListener('submit', function () {
							if (btn) btn.value = 'Отправляем...';
							if (window.jQuery) {
								jQuery(document).one('ajaxComplete', function (e, xhr, settings) {
									if (!settings || (settings.url || '').indexOf('ajax.php') === -1) return;
									if (xhr.status >= 200 && xhr.status < 300) return;
									if (btn) btn.value = btnText;
									showError('Не удалось отправить заявку. Попробуйте ещё раз.');
								});
							}
						});
					})();
					</script>
				</div>
			</div>
		</div>
	</div>
</section>
