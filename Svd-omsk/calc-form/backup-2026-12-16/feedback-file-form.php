<form class="feedback <?= $this->e($status) ?>"
	hx-post="/bitrix/services/main/ajax.php?action=placestart:core.api.FeedbackApi.feedbackFile" hx-swap="outerHTML"
	hx-encoding="multipart/form-data">
	<?php if ($status == "success"): ?>
		<p>Заявка успешно отправлена</p>
		<script>ym(28775961, 'reachGoal', 'otpravit')</script>
	<?php elseif ($status == "not_valid"): ?>
		<p>Неправильно заполнены данные</p>
	<?php endif ?>
	<div class="fio">
		<input class="name" name="name" type="text" placeholder="Ваше имя" value="<?= $this->e($name) ?>">
		<input class="number-phone" name="phone" type="tel" placeholder="Ваш телефон" value="<?= $this->e($phone) ?>" />
	</div>
	<div class="other">
		<div class="file-input-wrapper">
			<input type="file" id="fileInput" name="file">
			<div class="file">
				<img src="/img/clip.svg">
				<p class="file-name">
					Прикрепить файл
				</p>
			</div>
		</div>
		<button id="cf-button" class="button-grad-blue submit-button" type="submit">Оставить заявку</button>
		<p class="req-desc">
			<input type="checkbox" name="agree" required>
			<span>
				Я согласен(на) <a href="/soglasie-na-obrabotku-personalnykh-dannykh/">на обработку моих персональных данных</a>
			</span>
		</p>
	</div>
</form>