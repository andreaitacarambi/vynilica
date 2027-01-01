<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

exigir_login();

$encomendas = encomendas_do_utilizador($pdo, (int) utilizador_atual()['id']);

$titulo_pagina = 'As minhas encomendas';
require __DIR__ . '/includes/cabecalho.php';
?>
<p class="eyebrow">A tua conta</p>
<h1>As minhas encomendas</h1>

<?php if ($encomendas): ?>
    <div class="lista-encomendas">
        <?php foreach ($encomendas as $enc): ?>
            <article class="cartao encomenda encomenda-<?= e($enc['estado']) ?>">
                <header>
                    <h3>Encomenda n.º <?= (int) $enc['id'] ?></h3>
                    <span class="etiqueta etiqueta-<?= $enc['estado'] === 'paga' ? 'disponivel' : ($enc['estado'] === 'pendente' ? 'reservado' : 'vendido') ?>">
                        <?= e(rotulo_estado_encomenda($enc['estado'])) ?>
                    </span>
                </header>
                <ul class="resumo">
                    <?php foreach (encomenda_itens_detalhe($pdo, (int) $enc['id']) as $item): ?>
                        <li><span><?= e($item['titulo']) ?> <small>— <?= e($item['artista']) ?></small></span><strong><?= e(formatar_preco($item['preco'])) ?></strong></li>
                    <?php endforeach; ?>
                </ul>
                <p class="nota">
                    Total: <strong><?= e(formatar_preco($enc['total'])) ?></strong>
                    · Feita a <?= e(date('d/m/Y H:i', strtotime($enc['criado_em']))) ?>
                </p>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <p class="nota">Ainda não fizeste nenhuma encomenda.</p>
    <a class="botao" href="<?= e(url('catalogo.php')) ?>">Explorar o catálogo</a>
<?php endif; ?>
<?php require __DIR__ . '/includes/rodape.php'; ?>