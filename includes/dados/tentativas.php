<?php
/*
 * dados/tentativas.php — registo e contagem de tentativas (limite por email e por IP)
 * Cada tentativa de login fica na tabela tentativas_login; contam-se as falhadas recentes.
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Falhas deste email nos últimos $minutos minutos. */
function tentativas_falhadas_por_email(PDO $pdo, string $email, string $tipo, int $minutos): int
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM tentativas_login
         WHERE email = ? AND tipo = ? AND sucesso = 0
           AND criado_em > DATE_SUB(NOW(), INTERVAL ? MINUTE)'
    );
    $st->execute([$email, $tipo, $minutos]);
    return (int) $st->fetchColumn();
}

/** Falhas deste IP nos últimos $minutos minutos. */
function tentativas_falhadas_por_ip(PDO $pdo, string $ip, string $tipo, int $minutos): int
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM tentativas_login
         WHERE ip = ? AND tipo = ? AND sucesso = 0
           AND criado_em > DATE_SUB(NOW(), INTERVAL ? MINUTE)'
    );
    $st->execute([$ip, $tipo, $minutos]);
    return (int) $st->fetchColumn();
}

/** Regista uma tentativa. $tipo: 'login', 'recuperar_password' ou 'reenviar_confirmacao'. */
function registar_tentativa(PDO $pdo, string $email, string $ip, string $tipo, bool $sucesso): void
{
    $st = $pdo->prepare('INSERT INTO tentativas_login (email, ip, tipo, sucesso) VALUES (?, ?, ?, ?)');
    $st->execute([$email, $ip, $tipo, $sucesso ? 1 : 0]);
}


/**
 * Pedidos (de recuperação de palavra-passe ou reenvio de confirmação) feitos por este email
 * nos últimos minutos. Aqui contam TODOS os pedidos, e não só os falhados.
 */
function pedidos_por_email(PDO $pdo, string $email, string $tipo, int $minutos): int
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM tentativas_login
         WHERE email = ? AND tipo = ? AND criado_em > DATE_SUB(NOW(), INTERVAL ? MINUTE)'
    );
    $st->execute([$email, $tipo, $minutos]);
    return (int) $st->fetchColumn();
}

/** Pedidos feitos a partir deste IP nos últimos minutos. */
function pedidos_por_ip(PDO $pdo, string $ip, string $tipo, int $minutos): int
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM tentativas_login
         WHERE ip = ? AND tipo = ? AND criado_em > DATE_SUB(NOW(), INTERVAL ? MINUTE)'
    );
    $st->execute([$ip, $tipo, $minutos]);
    return (int) $st->fetchColumn();
}
