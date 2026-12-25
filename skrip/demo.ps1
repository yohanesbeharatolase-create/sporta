# Hanya untuk pengembangan: menjalankan SPORTA dengan basis data percobaan sporta_demo di port 8001.
$akar = Split-Path $PSScriptRoot -Parent
$env:DB_DATABASE = 'sporta_demo'; $env:APP_URL = 'http://127.0.0.1:8001'
$env:SPORTA_FOLDER_SCAN = "$akar\storage\framework\testing\demo\scan"
$env:SPORTA_FOLDER_ASET = "$akar\storage\framework\testing\demo\aset"
$env:SPORTA_FOLDER_BAWAAN = "$akar\storage\framework\testing\demo\bawaan"
$env:SPORTA_FOLDER_BACA = "$akar\storage\framework\testing\demo\baca"
$env:SESSION_COOKIE = 'sporta_demo'
php -d upload_max_filesize=64M -d post_max_size=70M -d memory_limit=1G -d zend_extension=opcache -d opcache.enable_cli=1 -d opcache.jit=off -S 127.0.0.1:8001 -t "$akar\public" "$akar\skrip\server.php"
