<?php
define('VYNILICA', true);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin.php';

exigir_admin();

$vinis      = artigos_contagem_por_estado($pdo);
$encomendas = encomendas_contagem_por_estado($pdo);
$vendidoCentimos = total_vendido_centimos($pdo);

$titulo_pagina = 'Administração';
require __DIR__ . '/../includes/cabecalho.php';
?>
<p class="eyebrow">Administração</p>
<h1>Painel</h1>
<?= menu_admin('painel') ?>

<section class="estatisticas">
    <article class="cartao estatistica">
        <h3>Vinis</h3>
        <p><strong><?= $vinis['disponivel'] ?></strong> disponíveis</p>
        <p><strong><?= $vinis['reservado'] ?></strong> reservados</p>
        <p><strong><?= $vinis['vendido'] ?></strong> vendidos</p>
        <a href="<?= e(url('admin/artigos.php')) ?>">Gerir vinis &rarr;</a>
    </article>
    <article class="cartao estatistica">
        <h3>Encomendas</h3>
        <p><strong><?= $encomendas['pendente'] ?></strong> a aguardar pagamento</p>
        <p><strong><?= $encomendas['paga'] ?></strong> pagas</p>
        <p><strong><?= $encomendas['expirada'] + $encomendas['falhada'] ?></strong> expiradas ou falhadas</p>
        <a href="<?= e(url('admin/encomendas.php')) ?>">Ver encomendas &rarr;</a>
    </article>
    <article class="cartao estatistica">
        <h3>Vendas (teste)</h3>
        <p class="estatistica-valor"><?= e(formatar_preco($vendidoCentimos / 100)) ?></p>
        <p class="nota">Soma das encomendas pagas (modo de teste do Stripe).</p>
    </article>
</section>
<?php require __DIR__ . '/../includes/rodape.php'; ?>