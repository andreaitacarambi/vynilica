<?php
/*
 * validacao.php — limpeza e validação das entradas dos formulários (no servidor)
 * As funções validar_* devolvem a mensagem de erro, ou null se estiver tudo certo.
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Remove espaços nas pontas e junta espaços repetidos. */
function limpar_texto(?string $texto): string
{
    $texto = trim((string) $texto);
    return preg_replace('/\s+/u', ' ', $texto) ?? '';
}

function normalizar_email(?string $email): string
{
    return mb_strtolower(trim((string) $email));
}

function validar_nome(string $nome): ?string
{
    if (!preg_match('/^[\p{L}][\p{L} .\'-]{1,59}$/u', $nome)) {
        return 'O nome deve ter entre 2 e 60 caracteres, só letras e espaços.';
    }
    return null;
}

function validar_email(string $email): ?string
{
    if (strlen($email) > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'O email não é válido.';
    }
    return null;
}

function validar_password(string $password): ?string
{
    if (strlen($password) < 8) {
        return 'A palavra-passe deve ter pelo menos 8 caracteres.';
    }
    if (strlen($password) > 72) {   // limite do algoritmo bcrypt
        return 'A palavra-passe não pode ter mais de 72 caracteres.';
    }
    if (!preg_match('/\p{L}/u', $password) || !preg_match('/[0-9]/', $password)) {
        return 'A palavra-passe deve ter pelo menos uma letra e um número.';
    }
    return null;
}