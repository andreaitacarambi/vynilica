<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

// Só aceita POST com token CSRF: um link ou imagem de outro site não consegue terminar a sessão
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirecionar('index.php');
}
exigir_csrf();

terminar_sessao();
iniciar_sessao();   // sessão nova só para mostrar a mensagem
flash_definir('info', 'Sessão terminada.');
redirecionar('index.php');
