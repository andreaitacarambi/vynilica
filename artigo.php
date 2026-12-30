<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

$id     = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$artigo = ($id !== false && $id > 0) ? artigo_por_id($pdo, $id) : null;

if ($artigo === null) {
    http_response_code(404);
    $titulo_pagina = 'Vinil não encontrado';
    require __DIR__ . '/includes/cabecalho.php';
?>
    <h1>Vinil não encontrado</h1>
    <p class="nota">Este vinil não existe ou já não faz parte do acervo.</p>
    <a class="botao" href="<?= e(url('catalogo.php')) ?>">Ver o catálogo</a>
<?php
    require __DIR__ . '/includes/rodape.php';
    exit;
}

$noCarrinho = carrinho_tem((int) $artigo['id']);

$titulo_pagina = $artigo['titulo'];
require __DIR__ . '/includes/cabecalho.php';
?>
<p class="nota"><a href="<?= e(url('catalogo.php')) ?>">&larr; Voltar ao catálogo</a></p>

<section class="detalhe">
    <div class="detalhe-capa"><?= capa_vinil($artigo) ?></div>

    <div class="detalhe-info">
        <span class="etiqueta etiqueta-<?= e($artigo['disponibilidade']) ?>"><?= e(rotulo_disponibilidade($artigo['disponibilidade'])) ?></span>
        <h1><?= e($artigo['titulo']) ?></h1>
        <p class="slide-artista"><?= e($artigo['artista']) ?><?php if ($artigo['ano_edicao']): ?> · <?= (int) $artigo['ano_edicao'] ?><?php endif; ?></p>

        <dl class="ficha">
            <dt>Género</dt>
            <dd><?= e($artigo['categoria']) ?></dd>
            <dt>Estado</dt>
            <dd><?= e($artigo['conservacao']) ?></dd>
        </dl>

        <?php if (!empty($artigo['descricao'])): ?>
            <p><?= nl2br(e($artigo['descricao'])) ?></p>
        <?php endif; ?>

        <p class="slide-preco"><?= e(formatar_preco($artigo['preco'])) ?></p>

        <?php if ($artigo['disponibilidade'] === 'disponivel' && !$noCarrinho): ?>
            <form method="post" action="<?= e(url('carrinho.php')) ?>">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="adicionar">
                <input type="hidden" name="artigo_id" value="<?= (int) $artigo['id'] ?>">
                <button type="submit">Adicionar ao carrinho</button>
            </form>
        <?php elseif ($noCarrinho): ?>
            <p class="flash flash-info">Este vinil já está no teu carrinho.</p>
            <a class="botao" href="<?= e(url('carrinho.php')) ?>">Ver carrinho</a>
        <?php else: ?>
            <p class="flash flash-info">Este vinil já não está disponível: cada disco é único.</p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>