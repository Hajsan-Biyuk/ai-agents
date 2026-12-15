					<?if(!$isIndex):?>
						<?CAllcorp3::checkRestartBuffer();?>
					<?endif;?>
					<?IncludeTemplateLangFile(__FILE__);?>
					<?global $arTheme, $isIndex, $is404;?>
					<?$rcOn = function_exists('rc_on') && rc_on(); // Sheer: редизайн, см. header.php?>
					<?if(!$isIndex):?>
							<?if($is404):?>
								</div>
							<?else:?>
									<?CAllcorp3::get_banners_position('CONTENT_BOTTOM');?>
									</div> <?// class=right_block?>
									<?if($APPLICATION->GetProperty("MENU") != "N" && !defined("ERROR_404")):?>
										<?CAllcorp3::ShowPageType('left_block');?>
									<?endif;?>
								</div><?// class=col-md-12 col-sm-12 col-xs-12 content-md?>
							<?endif;?>
	
							</div><?// class="maxwidth-theme?>
							
						</div><?// class=row?>
					<?else:?>
						<?if($rcOn):?>
							<?include($_SERVER['DOCUMENT_ROOT'].'/local/templates/.default/rc/home.php');?>
						<?else:?>
							<?CAllcorp3::ShowPageType('indexblocks');?>
						<?endif;?>
					<?endif;?>
				</div><?// class=container?>
				<?CAllcorp3::get_banners_position('FOOTER');?>
			</div><?// class=main?>
		</div><?// class=body?>
		<?if($rcOn):?>
			<?@include_once(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].'/'.SITE_DIR.'include/footer/above_footer.php'));?>
			<?include($_SERVER['DOCUMENT_ROOT'].'/local/templates/.default/rc/footer.php');?>
			<?@include_once(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].'/'.SITE_DIR.'include/footer/under_footer.php'));?>
		<?else:?>
			<?CAllcorp3::ShowPageType('footer');?>
		<?endif;?>
		<?include_once(str_replace('//', '/', $_SERVER['DOCUMENT_ROOT'].'/'.SITE_DIR.'include/footer/bottom_footer.php'));?>
	</body>
</html>