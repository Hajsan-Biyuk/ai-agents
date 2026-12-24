<section class="consultation consultation--page">
	<div class="container">
		<div class="consultation__main">
			<div class="consultation__content">
				<div class="consultation__subtitle">остались вопросы? </div>
				<h2 class="consultation__title">наш менеджер свяжется с вами</h2>
			</div>
			<div class="consultation__form">
				<form class="js-form">
					<input name="action" type="hidden" value="send-form"/>
					<input name="form-name" type="hidden" value="lead"/>
					<input name="form-title" type="hidden" value="остались вопросы?"/>
					<div class="consultation__form-inner">
						<div class="item-form">
							<input name="usr-name" type="text" placeholder="Имя" required>
						</div>
						<div class="item-form">
							<input name="usr-tel" type="tel" placeholder="Телефон" class="input-phone" inputmode="numeric" required>
						</div>
						<div class="item-form">
							<select name="usr-city" aria-label="Город" required>
								<option value="" disabled selected>Выберите город</option>
								<option>Краснодар</option>
								<option>Симферополь</option>
								<option>Мариуполь</option>
							</select>
						</div>
						<input type="submit" value="отправить" class="btn-main">
					</div>
					<div class="checkbox">
						<label>
							<input name="soglasie-mob" type="checkbox" value="Я даю согласие на обработку моих персональных данных" required />
							<span><?=SOGLASIE?></span>
						</label>
					</div>
				</form>
			</div>
		</div>
	</div>
</section>