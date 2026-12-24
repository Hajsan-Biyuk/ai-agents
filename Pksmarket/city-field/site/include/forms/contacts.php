<section class="consultation consultation_page">
	<div class="container">
		<form class="js-form">
			<input name="action" type="hidden" value="send-form"/>
			<input name="form-name" type="hidden" value="lead"/>
			<input name="form-title" type="hidden" value="Форма обратной связи"/>
			<div class="row">
				<div class="col-lg-6">
					<h2 class="title-section">форма связи</h2>
					<div class="consultation__descr">Заполните форму и наш менеджер свяжется с вами</div>
					<div class="checkbox hidden-mob">
						<label>
							<input name="soglasie" type="checkbox" value="Я даю согласие на обработку моих персональных данных" required />
							<span><?=SOGLASIE?></span>
						</label>
					</div>
					<div class="consultation__bg">
						<img src="<?=TMPL_URL?>/img/bg_consultation.svg" alt="">
					</div>
				</div>
				<div class="col-lg-6">
					<div class="row row_form">
						<div class="col-md-6">
							<div class="item-form">
								<input name="usr-name" type="text" placeholder="Имя" required>
							</div>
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
							<div class="item-form">
								<textarea name="usr-msg" placeholder="Сообщение" required></textarea>
							</div>
							<input type="submit" class="btn-main btn-main_secondary" value="Отправить">
							<div class="checkbox show-mob">
								<label>
									<input name="soglasie-mob" type="checkbox" value="Я даю согласие на обработку моих персональных данных"/>
									<span><?=SOGLASIE?></span>
								</label>
							</div>
						</div>
					</div>
				</div>
			</div>
		</form>
	</div>
</section>