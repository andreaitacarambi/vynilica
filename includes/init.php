<?php

if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

require_once __DIR__ . '/../config/ligacao.php';   // carrega config.php e cria $pdo
require_once __DIR__ . '/ajudas.php';
require_once __DIR__ . '/sessao.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/flash.php';
require_once __DIR__ . '/validacao.php';
require_once __DIR__ . '/email.php';
require_once __DIR__ . '/dados/utilizadores.php';
require_once __DIR__ . '/dados/tokens.php';
require_once __DIR__ . '/dados/tentativas.php';
require_once __DIR__ . '/dados/artigos.php';
require_once __DIR__ . '/componentes.php';
require_once __DIR__ . '/carrinho.php';
require_once __DIR__ . '/stripe.php';
require_once __DIR__ . '/dados/encomendas.php';

// O webhook do Stripe não usa sessão (não há browser nem cookies)
if (!defined('SEM_SESSAO')) {
    iniciar_sessao();
}

// Liberta as reservas vencidas. O cron.php faz o mesmo, mas assim a expiração não depende só do cron.
try {
    encomendas_expirar_vencidas($pdo);
} catch (Throwable $ex) {
    error_log('Erro ao expirar encomendas: ' . $ex->getMessage());
}
