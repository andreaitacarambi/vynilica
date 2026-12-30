<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

// Filtro por género (opcional): ?categoria=3
$categoriaId = filter_var($_GET['categoria'] ?? '', FILTER_VALIDATE_INT);
$categoriaId = ($categoriaId !== false && $categoriaId > 0) ? $categoriaId : null;

$categorias = categorias_todas($pdo);
$artigos    = artigos_catalogo($pdo, $categoriaId);

$titulo_pagina = 'Catálogo';
require __DIR__ . '/includes/cabecalho.php';
?>
<p class="eyebrow">O acervo</p>
<h1>Catálogo</h1>

<form class="filtro" method="get" action="<?= e(url('catalogo.php')) ?>">
    <label for="categoria">Género</label>
    <select id="categoria" name="categoria">
        <option value="">Todos</option>
        <?php foreach ($categorias as $c): ?>
            <option value="<?= (int) $c['id'] ?>" <?= $categoriaId === (int) $c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="botao-filtro">Filtrar</button>
</form>

<?php if ($artigos): ?>
    <div class="grelha">
        <?php foreach ($artigos as $a): ?>
            <article class="cartao-vinil estado-<?= e($a['disponibilidade']) ?>">
                <a class="cartao-vinil-capa" href="<?= e(url('artigo.php?id=' . (int) $a['id'])) ?>" aria-label="<?= e($a['titulo']) ?>">
                    <?= capa_vinil($a) ?>
                </a>
                <div class="cartao-vinil-info">
                    <span class="etiqueta etiqueta-<?= e($a['disponibilidade']) ?>"><?= e(rotulo_disponibilidade($a['disponibilidade'])) ?></span>
                    <h3><a href="<?= e(url('artigo.php?id=' . (int) $a['id'])) ?>"><?= e($a['titulo']) ?></a></h3>
                    <p class="cartao-vinil-artista"><?= e($a['artista']) ?><?php if ($a['ano_edicao']): ?> · <?= (int) $a['ano_edicao'] ?><?php endif; ?></p>
                    <p class="cartao-vinil-detalhes"><?= e($a['categoria']) ?> · <?= e($a['conservacao']) ?></p>
                    <p class="cartao-vinil-preco"><?= e(formatar_preco($a['preco'])) ?></p>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="nota">Não há vinis neste género por agora.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/rodape.php'; ?>