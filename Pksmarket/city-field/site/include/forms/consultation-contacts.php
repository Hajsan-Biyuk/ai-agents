<section class="consultation consultation--secondary">
	<div class="container">
		<div class="consultation__main">
			<div class="consultation__content">
				<h2 class="consultation__title">Начните работать с нами</h2>
			</div>
			<div class="consultation__form">
				<form class="js-form">
					<input name="action" type="hidden" value="send-form"/>
					<input name="form-name" type="hidden" value="lead"/>
					<input name="form-title" type="hidden" value="Начните работать с нами"/>
					<div class="row">
						<div class="col-md-6">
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
						</div>
						<div class="col-md-6">
							<div class="item-form">
								<input name="usr-company" type="text" placeholder="Компания">
							</div>
							<div class="item-form">
								<input name="usr-mail" type="email" placeholder="Почта" inputmode="email" required>
							</div>
							<input type="submit" value="отправить" class="btn-main">
						</div>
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