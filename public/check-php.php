<?php
echo 'Loaded INI: ' . php_ini_loaded_file() . '<br>';
echo 'Upload limit: ' . ini_get('upload_max_filesize') . '<br>';
echo 'POST limit: ' . ini_get('post_max_size') . '<br>';