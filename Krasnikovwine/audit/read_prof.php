<?php
// Прочитать и удалить файл профиля из diag_profile.php
$f = sys_get_temp_dir() . "/kwprof_d41c.txt";
echo is_file($f) ? file_get_contents($f) : "нет файла";
@unlink($f);
