<section class="consultation consultation--sales">
	<div class="container">
		<div class="consultation__main">
			<div class="consultation__content">
				<h2 class="consultation__name">Не пропустите новые акции</h2>
				<div class="consultation__text">Подпишитесь на рассылку и получите скидку 5% на первый заказ</div>
			</div>
			<div class="consultation__form">
				<form class="js-form">
					<input name="action" type="hidden" value="send-form"/>
					<input name="form-name" type="hidden" value="lead"/>
					<input name="form-title" type="hidden" value="Подпишитесь на рассылку и получите скидку 5% на первый заказ"/>
					<div class="row">
						<div class="col-md-6">
							<div class="item-form">
								<input name="usr-mail" type="email" placeholder="Почта" inputmode="email" required>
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
							<input type="submit" value="подписаться" class="btn-main">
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