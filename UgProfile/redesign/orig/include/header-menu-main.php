<ul class="menu">
	<li class="menu__catalog">
		<a href="/catalog/">Каталог продукции</a>
			<ul>
			<?
				CModule::IncludeModule("iblock");
				$section_list = CIBlockSection::GetList(["sort" => "ASC"], ['IBLOCK_ID' => CATALOG, 'GLOBAL_ACTIVE' => 'Y', 'ACTIVE' => 'Y', 'SECTION_ID' => 0], false, []);
				while($section = $section_list->GetNext()){
			?>
				<li><a href="<?=$section['SECTION_PAGE_URL']?>" title="<?=$section['NAME']?> в Ростове-на-Дону"><?=$section['NAME']?></a></li>
			<? } ?>
			</ul>
	</li>
	<li><a href="/about/">О компании</a></li>
	<li class="menu__haschild">
		<a href="#">Клиентам</a>
		<ul>
			<li><a href="/about/wholesale/">Оптовым покупателям</a></li>
			<li><a href="/about/retails/">Розничным покупателям</a></li>
			<li><a href="/about/payment-delivery/">Оплата и доставка</a></li>
			<li><a href="/about/guarantee/">Гарантии</a></li>
		</ul>
	</li>
	<li><a href="/calculator_test/">Калькулятор</a></li>
	<li><a href="/news/">Новости</a></li>
	<li><a href="/about/contacts/">Контакты</a></li>
</ul>