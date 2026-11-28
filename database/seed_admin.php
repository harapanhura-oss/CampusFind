<?php
if(PHP_SAPI!=='cli'){
    http_response_code(403);
    exit('Seeder hanya dapat dijalankan melalui PHP CLI.');
}
require __DIR__.'/../scripts/create_admin.php';
