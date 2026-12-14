<?php
/*
 * ajudas.php — funções pequenas usadas em todas as páginas
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Escapa texto para o HTML (proteção contra XSS). Usar em TODA a saída de dados. */
function e(?string $texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Caminho do site a partir da raiz do servidor.
 * Em localhost devolve algo como "/pw_tpsi_2627/vynilica"; na hospedagem devolve "".
 * Assim os links funcionam nos dois sítios sem alterar o código.
 */
function url_base(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $raiz = str_replace('\\', '/', (string) realpath(__DIR__ . '/..'));
    $doc  = rtrim(str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $base = ($doc !== '' && stripos($raiz, $doc) === 0) ? substr($raiz, strlen($doc)) : '';
    return $base;
}

/** Constrói um URL a partir da raiz do site: url('login.php') */
function url(string $caminho = ''): string
{
    return url_base() . '/' . ltrim($caminho, '/');
}

/** Redireciona para uma página do site e termina o script. */
function redirecionar(string $caminho): never
{
    header('Location: ' . url($caminho));
    exit;
}

/** IP do cliente (usado no limite de tentativas). Não se confia em cabeçalhos X-Forwarded-For. */
function ip_cliente(): string
{
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}