<?php
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

function menu_admin(string $ativo): string
{
    $itens = [
        'painel'     => ['admin/index.php', 'Painel'],
        'vinis'      => ['admin/artigos.php', 'Vinis'],
        'encomendas' => ['admin/encomendas.php', 'Encomendas'],
    ];
    $html = '<nav class="menu-admin" aria-label="Administração">';
    foreach ($itens as $chave => [$caminho, $texto]) {
        $html .= '<a href="' . e(url($caminho)) . '"' . ($chave === $ativo ? ' class="ativo" aria-current="page"' : '') . '>' . e($texto) . '</a>';
    }
    return $html . '</nav>';
}
