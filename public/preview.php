<?php
declare(strict_types=1);
require __DIR__.'/lib.php';
require __DIR__.'/finance_lib.php';
require __DIR__.'/sales_lib.php';
try{startSession();$v=db(fn($d)=>previewDevice($d,(string)($_GET['id']??'')));session_write_close();header('Cache-Control: private, no-store');header('Referrer-Policy: no-referrer');header('X-Content-Type-Options: nosniff');$html=file_get_contents(__DIR__.'/player.html');$html=str_replace('<script src="player.js?v=3.2.8" defer></script>','<script src="preview.js?v=3.2.8" defer></script>',$html);$html=str_replace('<link rel="manifest" href="manifest.webmanifest">','',$html);$html=str_replace('<title>MídiaTV 3.2.8 · Player</title>','<title>Prévia da TV · MídiaTV</title>',$html);$html=str_replace('<body>','<body class="preview-page">',$html);$html=str_replace('</body>','<div id="preview-status">Carregando prévia…</div></body>',$html);echo $html;}catch(ApiError $e){http_response_code($e->status);echo 'Acesso à prévia não autorizado.';}catch(Throwable $e){http_response_code(500);echo 'Prévia indisponível.';}

