<?php

if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}
$titulo_completo = !empty($titulo_pagina) ? $titulo_pagina . ' — ' . NOME_SITE : NOME_SITE;
?>
<!DOCTYPE html>
<html lang="pt">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($titulo_completo) ?></title>
    <link rel="stylesheet" href="<?= e(url('css/estilo.css')) ?>">
</head>

<body>
    <header class="topo">
        <div class="contentor">
            <a class="marca" href="<?= e(url('index.php')) ?>">
                <img src="<?= e(url('img/vynilica.jpeg')) ?>" alt="<?= e(NOME_SITE) ?>">
            </a>
            <nav class="menu">
                <a href="<?= e(url('index.php')) ?>">Catálogo</a>
                <?php if (esta_autenticado()): ?>
                    <span class="saudacao">Olá, <?= e(utilizador_atual()['nome']) ?></span>
                    <?php if (e_admin()): ?>
                        <a href="<?= e(url('admin/index.php')) ?>">Administração</a>
                    <?php endif; ?>
                    <form class="form-inline" method="post" action="<?= e(url('logout.php')) ?>">
                        <?= csrf_campo() ?>
                        <button type="submit">Sair</button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>">Entrar</a>
                    <a href="<?= e(url('registo.php')) ?>">Criar conta</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="contentor">
        <?= flash_mostrar() ?>