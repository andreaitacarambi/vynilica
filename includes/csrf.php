<?php
/*
 * csrf.php — proteção contra CSRF (pedidos forjados a partir de outros sites)
 * Cada sessão tem um token secreto. Os formulários enviam-no e o servidor confirma-o.
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Token da sessão (criado na primeira utilização). */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

/** Campo escondido para colocar dentro de cada <form method="post">. */
function csrf_campo(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** True se o token enviado coincide com o da sessão (comparação segura contra timing). */
function csrf_validar(): bool
{
    $enviado = $_POST['csrf_token'] ?? '';
    return is_string($enviado) && hash_equals(csrf_token(), $enviado);
}

/** Chamar no início de cada página que processa um POST. */
function exigir_csrf(): void
{
    if (!csrf_validar()) {
        http_response_code(403);
        exit('Pedido inválido. Volta atrás, recarrega a página e tenta de novo.');
    }
}