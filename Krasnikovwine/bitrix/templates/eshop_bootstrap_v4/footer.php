<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();?>		<footer class="footer footer_newyear">
 			<div class="container">
				<div class="row">
					<div class="col-lg-4 col-md-6">
						<div class="footer__title">Компания <i class="far fa-plus"></i></div>
						<div class="footer__content">
							<div class="footer__list">
							<?$APPLICATION->IncludeComponent(
								"bitrix:main.include",
								"",
								array(
									"AREA_FILE_SHOW" => "file",
									"PATH" => SITE_DIR."include/main/footer_menu.php"
								),
								false
							);?>
							</div>
						</div>
					</div>
					<div class="col-lg-4 col-md-6">
						<div class="footer__title">Клиентам <i class="far fa-plus"></i></div>
						<div class="footer__content">
							<div class="footer__list">
							<?$APPLICATION->IncludeComponent(
								"bitrix:main.include",
								"",
								array(
									"AREA_FILE_SHOW" => "file",
									"PATH" => SITE_DIR."include/main/footer_menu_2.php"
								),
								false
							);?>
							</div>

						</div>
					</div>
					<div class="col-lg-4 col-md-12">
						<div class="footer__title">Популярные категории <i class="far fa-plus"></i></div>
						<div class="footer__content">
						<?$APPLICATION->IncludeComponent(
							"bitrix:main.include",
							"",
							array(
								"AREA_FILE_SHOW" => "file",
								"PATH" => SITE_DIR."include/main/footer_menu_catalog.php"
							),
							false,
							array('HIDE_ICONS' => 'Y')
						);?>
						</div>
					</div>
					<div class="col-lg-12 col-md-12">
						<div class="footer__title">Контакты <i class="far fa-plus"></i></div>
						<div class="footer__content">
						
						<div class="row">
						
						<?php
						$rsStore = \Bitrix\Catalog\StoreTable::getList(array(
							'filter' => array('ACTIVE'>='Y', '!ID' => [5, 6, 7, 9]),
						));
						
						while($arStore = $rsStore->fetch()){
						?>
							<div class="footer__contact col-6 col-md-2">
								<p><strong>г. Симферополь, <br><?=$arStore['ADDRESS']?> <br><?=$arStore['TITLE']?></strong></p>
								<br>
								<p><a href="tel:<?=preg_replace('/[^0-9]/', '', $arStore['PHONE'])?>"><?=$arStore['PHONE']?></a></p>
								<p><?=$arStore['SCHEDULE']?></p>
								
							</div>
						<?
						}
						?>
						
                            <div class="footer__contact col-6 col-md-2">
                                <p>
                                    <strong>ОГРН:</strong> 1149102132112<br>
                                    <strong>ИНН:</strong>  9102061030<br>
                                    <strong>Юрид. адрес:</strong><br>
                                    295023, Респ. Крым, г. Симферополь, ул.&nbsp;Промышленная, д.&nbsp;15<br>
									<strong><a href="mailto:krasnikov.wine@gmail.com ">krasnikov.wine@gmail.com</a></strong>
                                </p>
                            </div>

							</div>

                        </div>
					</div>
				</div>
			</div>
			<div class="footer__bottom">
				<div class="container">
					<div class="row align-items-center">
						<div class="col-md-3 col_copyright">
							<p>
							<?php
								$APPLICATION->IncludeComponent(
									"bitrix:main.include",
									"",
									array(
										"AREA_FILE_SHOW" => "file",
										"PATH" => SITE_DIR."include/main/copyright.php"
									)
								);
							?>
							</p>
						</div>
						<div class="col-md-3">
							<a href="https://sheer82.ru" rel="nofollow noopener noreferrer" class="create">Сделано в <img src="<?=SITE_TEMPLATE_PATH?>/img/copy.svg"></a>
						</div>
						<div class="col-md-3">
							<a href="/privacy/" class="nocreate">Политика конфиденциальности</a><br>
							<a href="/soglasie/" class="nocreate">Согласие на обработку моих персональных данных</a><br>
							<a href="/agreement/" class="nocreate">Пользовательское соглашение</a>
						</div>
						<div class="col-md-3 align_right">
							<a href="#" class="btn_top"><i class="fa fa-arrow-up"></i></a>
						</div>
					</div>
				</div>
			</div>
		</footer>

	</div>

	<div class="cookies-modal" style="display: none;">
		<span>Мы используем cookies для быстрой и удобной работы сайта. Продолжая пользоваться сайтом, вы принимаете <a class="cookie-policy-link" href="/privacy/">условия обработки персональных данных</a></span>
		<div class="cookies-btns">
			<div class="cookies-btn yes-cookie">Согласен</div>
			<div class="cookies-btn no-cookie">Не согласен</div>
		</div>
		<button type="button" class="cookie-policy-button">✕</button>
	</div>

	<div id="modal-consult" class="modal-block">
		<div class="modal-wrap">
			<div class="form-block">
				<form class="js-form">
					<input name="action" type="hidden" value="send-form"/>
					<input name="form-name" type="hidden" value="consult"/>
					<input name="form-title" type="hidden" value="Получить бесплатную консультацию сомелье"/>
					<input name="service" type="hidden" value=""/>
					<div class="title-form">Получить бесплатную консультацию нашего сомелье</div>
					<div class="descr-form">Заполните форму и наш сомелье свяжется с Вами в течение часа</div>
					<div class="item-form">
						<input name="u-name" type="text" placeholder="Имя" required="required">
					</div>
					<div class="item-form">
						<input name="u-phone" type="text" placeholder="Телефон" class="input-phone" required="required">
					</div>
					<button class="btn-main" type="submit">заказать консультацию</button>
					<div class="checkbox">
						<label>
							<input type="checkbox" required="required"/>
							<span>Я даю <a href="/soglasie/">согласие на обработку моих персональных данных</a> ООО "Красников Вайн" в целях обработки заявки. <a href="/privacy/">Политика обработки персональных данных</a></span>
						</label>
					</div>
					<div class="checkbox">
						<label>
							<input type="checkbox"/>
							<span>Я согласен получать от ООО "Красников Вайн" информацию об акциях, дегустациях и новых поступлениях по телефону, в SMS и мессенджерах на указанный номер.</span>
						</label><br>
						<span>Вы можете отозвать своё согласие, написав на почту <a href="mailto:sale@krasnikovwine.ru">sale@krasnikovwine.ru</a></span>
					</div>
				</form>
			</div>
		</div>
	</div>

	<!-- Sheer 21.12.2026: «Собрать подарочный набор» — кнопка слайдов главной (ссылка #modal-gift) -->
	<div id="modal-gift" class="modal-block">
		<div class="modal-wrap">
			<div class="form-block">
				<form class="js-form">
					<input name="action" type="hidden" value="send-form"/>
					<input name="form-name" type="hidden" value="gift"/>
					<input name="form-title" type="hidden" value="Собрать подарочный набор"/>
					<input name="service" type="hidden" value=""/>
					<div class="title-form">Оставьте свои контактные данные</div>
					<div class="descr-form">Соберём подарочный набор под Ваш бюджет — менеджер свяжется с Вами</div>
					<div class="item-form">
						<input name="u-name" type="text" placeholder="Имя" required="required">
					</div>
					<div class="item-form">
						<input name="u-phone" type="text" placeholder="Телефон" class="input-phone" required="required">
					</div>
					<div class="item-form">
						<textarea name="u-msg" placeholder="Какой набор / бюджет" style="height: 90px; padding: 14px 22px; resize: vertical;"></textarea>
					</div>
					<button class="btn-main" type="submit">Отправить</button>
					<div class="checkbox">
						<label>
							<input type="checkbox" required="required"/>
							<span>Я даю <a href="/soglasie/">согласие на обработку моих персональных данных</a> ООО "Красников Вайн" в целях обработки заявки. <a href="/privacy/">Политика обработки персональных данных</a></span>
						</label>
					</div>
					<div class="checkbox">
						<label>
							<input type="checkbox"/>
							<span>Я согласен получать от ООО "Красников Вайн" информацию об акциях, дегустациях и новых поступлениях по телефону, в SMS и мессенджерах на указанный номер.</span>
						</label><br>
						<span>Вы можете отозвать своё согласие, написав на почту <a href="mailto:sale@krasnikovwine.ru">sale@krasnikovwine.ru</a></span>
					</div>
				</form>
			</div>
		</div>
	</div>

	<div id="modal-check-phone" class="modal-block">
		<div class="modal-wrap">
			<div class="form-block">
				<form class="js-form-check-phone">
					<div class="title-form">Подтвердите номер телефона</div>
					<div class="descr-form">Мы отправили код на указанный номер телефона</div>
					<div class="item-form">
						<input name="usr-code" type="text" placeholder="SMS-код" required="required">
					</div>
					<button class="btn-main" type="submit">Отправить</button>
					<div class="checkbox">
						<label>
							<input type="checkbox" required="required"/>
							<span>Я даю <a href="/soglasie/">согласие на обработку моих персональных данных</a> ООО "Красников Вайн" в целях обработки заявки. <a href="/privacy/">Политика обработки персональных данных</a></span>
						</label>
					</div>
				</form>
			</div>
		</div>
	</div>
	
	<div id="modal-subscribe" class="modal-block">
		<div class="modal-wrap">
			<div class="form-block">
				<form class="js-form">
					<input name="action" type="hidden" value="send-form"/>
					<input name="form-name" type="hidden" value="subscribe"/>
					<input name="form-title" type="hidden" value="Принять участие в дегустации"/>
					<input name="service" type="hidden" value=""/>
					<div class="title-form">Принять участие в дегустации</div>
					<div class="descr-form">Заполните форму и мы свяжемся с Вами в течение часа</div>
					<div class="item-form">
						<input name="u-name" type="text" placeholder="Имя" required="required">
					</div>
					<div class="item-form">
						<input name="u-phone" type="text" placeholder="Телефон" class="input-phone" required="required">
					</div>
					<button class="btn-main" type="submit">Отправить</button>
					<div class="checkbox">
						<label>
							<input type="checkbox" required="required"/>
							<span>Я даю <a href="/soglasie/">согласие на обработку моих персональных данных</a> ООО "Красников Вайн" в целях обработки заявки. <a href="/privacy/">Политика обработки персональных данных</a></span>
						</label>
					</div>
					<div class="checkbox">
						<label>
							<input type="checkbox"/>
							<span>Я согласен получать от ООО "Красников Вайн" информацию об акциях, дегустациях и новых поступлениях по телефону, в SMS и мессенджерах на указанный номер.</span>
						</label><br>
						<span>Вы можете отозвать своё согласие, написав на почту <a href="mailto:sale@krasnikovwine.ru">sale@krasnikovwine.ru</a></span>
					</div>
				</form>
			</div>
		</div>
	</div>
	
	<div id="modal-order-later" class="modal-block">
		<div class="modal-wrap">
			<div class="form-block">
				<form class="js-form">
					<input name="action" type="hidden" value="send-form"/>
					<input name="form-name" type="hidden" value="order-later"/>
					<input name="form-title" type="hidden" value="Заказать товар"/>
					<div class="title-form">Заказать товар</div>
					<div class="descr-form">Заполните форму и мы свяжемся с Вами в течение часа</div>
					<div class="item-form">
						<input name="service" type="text" placeholder="Товар" required="required">
					</div>
					<div class="item-form">
						<input name="u-name" type="text" placeholder="Имя" required="required">
					</div>
					<div class="item-form">
						<input name="u-phone" type="text" placeholder="Телефон" class="input-phone" required="required">
					</div>
					<button class="btn-main" type="submit">Отправить</button>
					<div class="checkbox">
						<label>
							<input type="checkbox" required="required"/>
							<span>Я даю <a href="/soglasie/">согласие на обработку моих персональных данных</a> ООО "Красников Вайн" в целях обработки заявки. <a href="/privacy/">Политика обработки персональных данных</a></span>
						</label>
					</div>
					<div class="checkbox">
						<label>
							<input type="checkbox"/>
							<span>Я согласен получать от ООО "Красников Вайн" информацию об акциях, дегустациях и новых поступлениях по телефону, в SMS и мессенджерах на указанный номер.</span>
						</label><br>
						<span>Вы можете отозвать своё согласие, написав на почту <a href="mailto:sale@krasnikovwine.ru">sale@krasnikovwine.ru</a></span>
					</div>
				</form>
			</div>
		</div>
	</div>

	<div class="age-check" style="<?=(isset($_COOKIE["age-check"]) ? 'display: none;' : '')?>">
		<div class="age-check-block">
			<div class="age-check__icon">18+</div>
			<div class="age-check__title">Добро пожаловать на сайт сети винных магазинов Красников Wine. Для доступа необходимо подтвердить совершеннолетний возраст.</div>
			<p>Сайт содержит информацию для лиц совешеннолетнего возраста. Сведения, размещенные на сайте, не являются рекламой, носят исключительно информационный характер, и предназначены только для личного использования.</p>
			<a href="#" class="btn-main">мне исполнилось 18 лет</a>
		</div>
	</div>

<!--[if lt IE 9]>
	<script src="<?=SITE_TEMPLATE_PATH?>/libs/html5shiv/es5-shim.min.js"></script>
	<script src="<?=SITE_TEMPLATE_PATH?>/libs/html5shiv/html5shiv.min.js"></script>
	<script src="<?=SITE_TEMPLATE_PATH?>/libs/html5shiv/html5shiv-printshiv.min.js"></script>
	<script src="<?=SITE_TEMPLATE_PATH?>/libs/respond/respond.min.js"></script>
<![endif]-->

	<script src="<?=SITE_TEMPLATE_PATH?>/js/common.js?v=<?=filemtime($_SERVER['DOCUMENT_ROOT'].SITE_TEMPLATE_PATH.'/js/common.js')?>"></script>
	<script src="<?=SITE_TEMPLATE_PATH?>/js/app.js?v=<?=filemtime($_SERVER['DOCUMENT_ROOT'].SITE_TEMPLATE_PATH.'/js/app.js')?>"></script>
<?php
// «Добавлен в корзину» — здесь, вне кеша: шаблоны каталога кешируются для всех посетителей
$kwInBasket = array_map('intval', array_keys(fv_get_basket()));
if ($kwInBasket) { ?>
	<script>
	(function (ids) {
		document.querySelectorAll('.btn-add-cart[data-pid]').forEach(function (b) {
			if (ids.indexOf(+b.getAttribute('data-pid')) > -1) { b.textContent = 'Добавлен в корзину'; b.classList.add('is-card'); }
		});
	})(<?=json_encode($kwInBasket)?>);
	</script>
<?php } ?>

<!-- Yandex.Metrika counter --><!-- /Yandex.Metrika counter -->
<!-- Google Analytics counter --><!-- /Google Analytics counter -->
</body>
</html>