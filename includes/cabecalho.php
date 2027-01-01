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
    <meta name="theme-color" content="#061820">
    <title><?= e($titulo_completo) ?></title>
    <link rel="stylesheet" href="<?= e(url('css/estilo.css')) ?>?v=<?= filemtime(__DIR__ . '/../css/estilo.css') ?>">
    <script src="<?= e(url('js/app.js')) ?>?v=<?= filemtime(__DIR__ . '/../js/app.js') ?>" defer></script>
</head>

<body>
    <header class="topo">
        <div class="contentor">
            <a class="marca" href="<?= e(url('index.php')) ?>" aria-label="<?= e(NOME_SITE) ?> — página inicial">
                <img src="<?= e(url('img/logo.jpg')) ?>" alt="<?= e(NOME_SITE) ?>" width="621" height="326">
            </a>
            <nav class="menu" aria-label="Menu principal">
                <a href="<?= e(url('index.php')) ?>">Início</a>
                <a href="<?= e(url('catalogo.php')) ?>">Catálogo</a>
                <a href="<?= e(url('carrinho.php')) ?>">Carrinho<?php if (carrinho_contar() > 0): ?> <span class="contador"><?= carrinho_contar() ?></span><?php endif; ?></a>
                <?php if (esta_autenticado()): ?>
                    <span class="saudacao">Olá, <?= e(utilizador_atual()['nome']) ?></span>
                    <a href="<?= e(url('minhas_encomendas.php')) ?>">As minhas encomendas</a>
                    <?php if (e_admin()): ?>
                        <a href="<?= e(url('admin/index.php')) ?>">Administração</a>
                    <?php endif; ?>
                    <form class="form-inline" method="post" action="<?= e(url('logout.php')) ?>">
                        <?= csrf_campo() ?>
                        <button type="submit" class="botao-menu">Sair</button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('login.php')) ?>">Entrar</a>
                    <a class="botao-menu" href="<?= e(url('registo.php')) ?>">Criar conta</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <main class="contentor">
        <?= flash_mostrar() ?>