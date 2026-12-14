<?php
/*
 * flash.php — mensagens que sobrevivem a um redirecionamento (padrão Post/Redirect/Get)
 * Ex.: guardar "Registo efetuado" e redirecionar; a página seguinte mostra-a uma só vez.
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** tipo: 'sucesso', 'erro' ou 'info' */
function flash_definir(string $tipo, string $mensagem): void
{
    $_SESSION['flash'][] = ['tipo' => $tipo, 'mensagem' => $mensagem];
}

/** Devolve o HTML das mensagens pendentes e apaga-as da sessão. */
function flash_mostrar(): string
{
    $html = '';
    foreach ($_SESSION['flash'] ?? [] as $m) {
        $html .= '<div class="flash flash-' . e($m['tipo']) . '">' . e($m['mensagem']) . '</div>';
    }
    unset($_SESSION['flash']);
    return $html;
}