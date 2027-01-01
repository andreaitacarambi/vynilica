<?php
/*
 * config.example.php — modelo de configuração (SEM credenciais reais)
 * Para usar: copiar para config/config.php e preencher os valores.
 * O config.php está no .gitignore e nunca vai para o GitHub.
 */

// Bloqueia o acesso direto pelo browser: cada página pública define VYNILICA antes de incluir a ligação
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

// Deteta o ambiente: XAMPP (localhost) ou hospedagem
$emLocal = in_array($_SERVER['SERVER_NAME'] ?? '', ['localhost', '127.0.0.1'], true);

if ($emLocal) {
    // XAMPP
    define('DB_HOST', 'localhost');
    define('DB_NOME', 'lojabd');
    define('DB_USER', 'root');
    define('DB_PASS', '');
    ini_set('display_errors', '1');   // em desenvolvimento mostra os erros
} else {
    // Hospedagem
    define('DB_HOST', 'localhost');
    define('DB_NOME', 'nome_da_base_de_dados');
    define('DB_USER', 'utilizador_da_bd');
    define('DB_PASS', 'palavra_passe_da_bd');
    ini_set('display_errors', '0');   // em produção os erros vão só para o log
}

error_reporting(E_ALL);
ini_set('log_errors', '1');

define('NOME_SITE', 'Vynilica');
date_default_timezone_set('Europe/Lisbon');

// Pagamentos (Stripe, MODO DE TESTE). As chaves ficam só neste ficheiro, nunca no repositório.
define('STRIPE_SECRET_KEY', 'sk_test_COLOCAR_AQUI');
define('STRIPE_WEBHOOK_SECRET', 'whsec_COLOCAR_AQUI');
define('CRON_CHAVE', 'COLOCAR_AQUI');