<?php
/*
 * sessao.php — sessões seguras e controlo de acesso
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Inicia a sessão com cookie protegido (só uma vez por pedido). */
function iniciar_sessao(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    ini_set('session.use_strict_mode', '1');   // recusa IDs de sessão que o servidor não criou
    ini_set('session.use_only_cookies', '1');  // o ID nunca vai no URL
    session_set_cookie_params([
        'lifetime' => 0,          // o cookie morre quando o browser fecha
        'path'     => '/',
        'secure'   => $https,     // só por HTTPS quando o site está em HTTPS
        'httponly' => true,       // o JavaScript não consegue ler o cookie
        'samesite' => 'Lax',      // não é enviado em pedidos vindos de outros sites
    ]);
    session_start();
}

/** Dados do utilizador com sessão iniciada (id, nome, perfil) ou null. */
function utilizador_atual(): ?array
{
    return $_SESSION['utilizador'] ?? null;
}

function esta_autenticado(): bool
{
    return isset($_SESSION['utilizador']['id']);
}

function e_admin(): bool
{
    return ($_SESSION['utilizador']['perfil'] ?? '') === 'admin';
}

/**
 * Regista o utilizador na sessão depois de o login estar validado.
 * session_regenerate_id(true) gera um ID novo e apaga o antigo (evita fixação de sessão).
 */
function iniciar_login(array $utilizador): void
{
    session_regenerate_id(true);
    unset($_SESSION['csrf']);   // token CSRF novo para a sessão autenticada
    $_SESSION['utilizador'] = [
        'id'     => (int) $utilizador['id'],
        'nome'   => $utilizador['nome'],
        'perfil' => $utilizador['perfil'],
    ];
}

/** Logout: limpa os dados, apaga o cookie e destrói a sessão. */
function terminar_sessao(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/** Páginas só para quem tem sessão iniciada. */
function exigir_login(): void
{
    if (!esta_autenticado()) {
        flash_definir('erro', 'Inicia sessão para continuar.');
        redirecionar('login.php');
    }
}

/** Páginas só para administradores. */
function exigir_admin(): void
{
    exigir_login();
    if (!e_admin()) {
        http_response_code(403);
        exit('Acesso negado.');
    }
}