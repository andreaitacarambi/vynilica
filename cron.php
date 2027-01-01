<?php
/*
 * cron.php — tarefa agendada (um único ficheiro, como pede o enunciado).
 * Liberta as encomendas pendentes cuja reserva já terminou e devolve os vinis ao catálogo.
 *
 * Como se executa:
 *  - por linha de comando (o cron da Hostinger):   php /caminho/do/site/cron.php
 *  - ou por URL, só com a chave secreta:            cron.php?chave=...  (CRON_CHAVE em config.php)
 * Sem uma destas duas formas, a página recusa o acesso.
 */
define('VYNILICA', true);
define('SEM_SESSAO', true);
define('SEM_EXPIRACAO_AUTOMATICA', true);   // o init.php não faz a expiração sozinho: quem a faz e conta é este script
require_once __DIR__ . '/includes/init.php';

if (PHP_SAPI !== 'cli') {
    $chave = defined('CRON_CHAVE') ? (string) CRON_CHAVE : '';
    if ($chave === '' || !hash_equals($chave, (string) ($_GET['chave'] ?? ''))) {
        http_response_code(403);
        exit('Acesso negado.');
    }
    header('Content-Type: text/plain; charset=utf-8');
}

try {
    $libertadas = encomendas_expirar_vencidas($pdo);
    echo date('Y-m-d H:i:s') . " — reservas expiradas libertadas: $libertadas\n";
} catch (Throwable $ex) {
    error_log('cron.php: ' . $ex->getMessage());
    http_response_code(500);
    echo "Erro ao executar a tarefa.\n";
    exit(1);
}
