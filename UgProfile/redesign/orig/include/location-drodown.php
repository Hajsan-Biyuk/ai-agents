<ul class="js-list-cities">
	<?
		$cities_list = getCities();
		foreach($cities_list as $elem){
	?>
	<li><a <?=(getCurrentCity() == $elem['CODE'] ? 'class="active"' : '')?> rel="<?=$elem['CODE']?>" href="#" onclick="return false;" rel="nofollow"><?=$elem['NAME']?></a></li>
	<? } ?>
</ul>
