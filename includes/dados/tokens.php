<?php

if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Cria um token válido durante $validadeMinutos e devolve o token em texto (para o link). */
function token_criar(PDO $pdo, int $utilizadorId, string $tipo, int $validadeMinutos): string
{
    $token = bin2hex(random_bytes(32));   // 64 caracteres hexadecimais
    $st = $pdo->prepare(
        'INSERT INTO tokens (utilizador_id, tipo, token_hash, expira_em)
         VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE))'
    );
    $st->execute([$utilizadorId, $tipo, hash('sha256', $token), $validadeMinutos]);
    return $token;
}

function token_consumir(PDO $pdo, string $token, string $tipo): ?int
{
    $st = $pdo->prepare(
        'SELECT id, utilizador_id FROM tokens
         WHERE token_hash = ? AND tipo = ? AND usado_em IS NULL AND expira_em > NOW()
         FOR UPDATE'
    );
    $st->execute([hash('sha256', $token), $tipo]);
    $linha = $st->fetch();
    if (!$linha) {
        return null;
    }
    $pdo->prepare('UPDATE tokens SET usado_em = NOW() WHERE id = ?')->execute([$linha['id']]);
    return (int) $linha['utilizador_id'];
}
