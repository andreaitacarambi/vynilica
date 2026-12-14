<?php
/*
 * init.php — arranque comum. Cada página pública começa com:
 *     <?php
 *     define('VYNILICA', true);
 *     require_once __DIR__ . '/includes/init.php';     (em admin/: '/../includes/init.php')
 * Depois disto a página tem: $pdo, sessão iniciada e todas as funções auxiliares.
 */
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

iniciar_sessao();