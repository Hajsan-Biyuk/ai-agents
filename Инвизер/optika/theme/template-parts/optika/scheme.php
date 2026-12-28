<?php
/**
 * Оптика: схема размеров оправы. Рисунок один для всех товаров, числа — из полей.
 *
 * @package maintheme
 */

?>
<svg viewBox="0 0 320 225" role="img" aria-label="Размеры оправы: ширина линзы <?php echo (int) $args['width']; ?> мм, переносица <?php echo (int) $args['bridge']; ?> мм, заушник <?php echo (int) $args['temple']; ?> мм"><g stroke="#9aa7b3" stroke-width="5" fill="#fff"><path d="M36 56Q36 36 60 34L118 34Q140 36 139 58Q136 114 88 114Q40 114 36 56Z"/><g transform="translate(320) scale(-1 1)"><path d="M36 56Q36 36 60 34L118 34Q140 36 139 58Q136 114 88 114Q40 114 36 56Z"/></g><path d="M139 66Q160 50 181 66" fill="none"/></g><path d="M36 130H139M36 124v12M139 124v12M139 24H181M139 18v12M181 18v12" stroke="#00559f" stroke-width="2" fill="none"/><text x="87" y="154" font-family="Onest,sans-serif" font-size="17" font-weight="600" fill="#00559f" text-anchor="middle"><?php echo (int) $args['width']; ?> мм</text><text x="160" y="15" font-family="Onest,sans-serif" font-size="17" font-weight="600" fill="#00559f" text-anchor="middle"><?php echo (int) $args['bridge']; ?> мм</text><path d="M40 190H250Q270 192 282 210" stroke="#9aa7b3" stroke-width="5" fill="none"/><path d="M40 176H282M40 170v12M282 170v12" stroke="#00559f" stroke-width="2" fill="none"/><text x="160" y="170" font-family="Onest,sans-serif" font-size="17" font-weight="600" fill="#00559f" text-anchor="middle"><?php echo (int) $args['temple']; ?> мм</text></svg>
