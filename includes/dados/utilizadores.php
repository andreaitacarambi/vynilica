<?php

if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Utilizador com este email, ou null se não existir. */
function utilizador_por_email(PDO $pdo, string $email): ?array
{
    $st = $pdo->prepare(
        'SELECT id, nome, email, password_hash, perfil, email_confirmado_em
         FROM utilizadores WHERE email = ?'
    );
    $st->execute([$email]);
    $linha = $st->fetch();
    return $linha ?: null;
}

/** Cria um cliente (o perfil por defeito é 'cliente') e devolve o id novo. */
function criar_utilizador(PDO $pdo, string $nome, string $email, string $passwordHash): int
{
    $st = $pdo->prepare('INSERT INTO utilizadores (nome, email, password_hash) VALUES (?, ?, ?)');
    $st->execute([$nome, $email, $passwordHash]);
    return (int) $pdo->lastInsertId();
}

/**
 * Guarda uma palavra-passe nova (já com hash). Quem consegue redefinir a palavra-passe
 * recebeu o email, por isso o endereço fica também confirmado.
 */
function atualizar_password(PDO $pdo, int $utilizadorId, string $passwordHash): void
{
    $pdo->prepare(
        'UPDATE utilizadores
         SET password_hash = ?, email_confirmado_em = COALESCE(email_confirmado_em, NOW())
         WHERE id = ?'
    )->execute([$passwordHash, $utilizadorId]);
}

/** Utilizador pelo id, ou null se não existir. */
function utilizador_por_id(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare('SELECT id, nome, email, perfil, email_confirmado_em FROM utilizadores WHERE id = ?');
    $st->execute([$id]);
    $linha = $st->fetch();
    return $linha ?: null;
}
