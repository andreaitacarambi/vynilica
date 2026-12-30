<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

// ---------- Ações (POST + CSRF), seguidas de redirecionamento ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();

    $acao = post('acao');
    $id   = filter_var(post('artigo_id'), FILTER_VALIDATE_INT);

    if ($acao === 'adicionar' && $id !== false && $id > 0) {
        $artigo = artigo_por_id($pdo, $id);   // o preço e a disponibilidade vêm sempre da BD
        if ($artigo === null) {
            flash_definir('erro', 'Esse vinil não existe.');
        } elseif ($artigo['disponibilidade'] !== 'disponivel') {
            flash_definir('erro', 'Esse vinil já não está disponível.');
        } elseif (carrinho_tem($id)) {
            flash_definir('info', 'Esse vinil já está no teu carrinho.');
        } else {
            carrinho_adicionar($id);
            flash_definir('sucesso', '«' . $artigo['titulo'] . '» foi adicionado ao carrinho.');
        }
    } elseif ($acao === 'remover' && $id !== false && $id > 0) {
        carrinho_remover($id);
        flash_definir('info', 'Vinil retirado do carrinho.');
    } elseif ($acao === 'esvaziar') {
        carrinho_esvaziar();
        flash_definir('info', 'Carrinho esvaziado.');
    }
    redirecionar('carrinho.php');
}

// ---------- Mostrar o carrinho ----------
// Entre a escolha e a compra, alguém pode ter reservado o vinil: os que já não estão
// disponíveis saem do carrinho e o utilizador é avisado.
$artigos   = artigos_por_ids($pdo, carrinho_ids());
$itens     = [];
$removidos = [];
$totalCentimos = 0;

foreach (carrinho_ids() as $artigoId) {
    $a = $artigos[$artigoId] ?? null;
    if ($a === null || $a['disponibilidade'] !== 'disponivel') {
        carrinho_remover($artigoId);
        $removidos[] = $a['titulo'] ?? 'Um vinil';
        continue;
    }
    $itens[] = $a;
    $totalCentimos += (int) round(((float) $a['preco']) * 100);   // em cêntimos: evita erros de arredondamento
}
if ($removidos) {
    flash_definir('erro', 'Já não estão disponíveis e saíram do carrinho: ' . implode(', ', $removidos) . '.');
}

$titulo_pagina = 'Carrinho';
require __DIR__ . '/includes/cabecalho.php';
?>
<p class="eyebrow">A tua escolha</p>
<h1>Carrinho</h1>

<?php if ($itens): ?>
    <section class="carrinho">
        <?php foreach ($itens as $a): ?>
            <article class="carrinho-linha">
                <div class="carrinho-capa"><?= capa_vinil($a) ?></div>
                <div class="carrinho-info">
                    <h3><a href="<?= e(url('artigo.php?id=' . (int) $a['id'])) ?>"><?= e($a['titulo']) ?></a></h3>
                    <p class="cartao-vinil-artista"><?= e($a['artista']) ?></p>
                    <p class="cartao-vinil-detalhes">Estado: <?= e($a['conservacao']) ?></p>
                </div>
                <div class="carrinho-preco"><?= e(formatar_preco($a['preco'])) ?></div>
                <form method="post" action="<?= e(url('carrinho.php')) ?>">
                    <?= csrf_campo() ?>
                    <input type="hidden" name="acao" value="remover">
                    <input type="hidden" name="artigo_id" value="<?= (int) $a['id'] ?>">
                    <button type="submit" class="botao-remover" aria-label="Retirar <?= e($a['titulo']) ?> do carrinho">Retirar</button>
                </form>
            </article>
        <?php endforeach; ?>

        <div class="carrinho-total">
            <span>Total</span>
            <strong><?= e(formatar_preco($totalCentimos / 100)) ?></strong>
        </div>

        <div class="carrinho-acoes">
            <?php if (esta_autenticado()): ?>
                <a class="botao" href="<?= e(url('checkout.php')) ?>">Finalizar compra</a>
            <?php else: ?>
                <p class="nota">Inicia sessão para finalizar a compra. O carrinho fica guardado.</p>
                <a class="botao" href="<?= e(url('login.php')) ?>">Entrar</a>
                <a class="botao botao-secundario" href="<?= e(url('registo.php')) ?>">Criar conta</a>
            <?php endif; ?>
            <form class="form-inline" method="post" action="<?= e(url('carrinho.php')) ?>">
                <?= csrf_campo() ?>
                <input type="hidden" name="acao" value="esvaziar">
                <button type="submit" class="botao-remover">Esvaziar carrinho</button>
            </form>
        </div>
        <p class="nota">Os vinis só ficam reservados para ti quando finalizas a compra.</p>
    </section>
<?php else: ?>
    <p class="nota">O teu carrinho está vazio.</p>
    <a class="botao" href="<?= e(url('catalogo.php')) ?>">Explorar o catálogo</a>
<?php endif; ?>
<?php require __DIR__ . '/includes/rodape.php'; ?>