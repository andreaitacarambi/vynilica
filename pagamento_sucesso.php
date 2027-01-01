<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

exigir_login();

// O Stripe devolve o cliente a esta página, mas ESTA PÁGINA NÃO CONFIRMA O PAGAMENTO:
// só mostra o estado que o webhook já gravou na base de dados.
$id = filter_var($_GET['encomenda'] ?? '', FILTER_VALIDATE_INT);
$encomenda = ($id !== false && $id > 0) ? encomenda_do_utilizador($pdo, $id, (int) utilizador_atual()['id']) : null;

if ($encomenda === null) {
    http_response_code(404);
    $titulo_pagina = 'Encomenda não encontrada';
    require __DIR__ . '/includes/cabecalho.php';
    echo '<h1>Encomenda não encontrada</h1><a class="botao" href="' . e(url('minhas_encomendas.php')) . '">As minhas encomendas</a>';
    require __DIR__ . '/includes/rodape.php';
    exit;
}

$aConfirmar = $encomenda['estado'] === 'pendente';
$titulo_pagina = 'Pagamento';
require __DIR__ . '/includes/cabecalho.php';
?>
<?php if ($aConfirmar): ?>
    <meta http-equiv="refresh" content="4">
<?php endif; ?>
<p class="eyebrow">Encomenda n.º <?= (int) $encomenda['id'] ?></p>
<?php if ($encomenda['estado'] === 'paga'): ?>
    <h1>Obrigada pela compra!</h1>
    <div class="flash flash-sucesso">Pagamento confirmado. Enviámos o recibo para o teu email.</div>
<?php elseif ($aConfirmar): ?>
    <h1>A confirmar o pagamento…</h1>
    <div class="flash flash-info">Estamos à espera da confirmação do Stripe. Esta página atualiza-se sozinha.</div>
<?php else: ?>
    <h1>Pagamento não concluído</h1>
    <div class="flash flash-erro">Estado da encomenda: <?= e(rotulo_estado_encomenda($encomenda['estado'])) ?>.</div>
<?php endif; ?>

<ul class="resumo cartao">
    <?php foreach (encomenda_itens_detalhe($pdo, (int) $encomenda['id']) as $item): ?>
        <li><span><?= e($item['titulo']) ?> <small>— <?= e($item['artista']) ?></small></span><strong><?= e(formatar_preco($item['preco'])) ?></strong></li>
    <?php endforeach; ?>
    <li class="resumo-total"><span>Total</span><strong><?= e(formatar_preco($encomenda['total'])) ?></strong></li>
</ul>
<a class="botao" href="<?= e(url('minhas_encomendas.php')) ?>">As minhas encomendas</a>
<?php require __DIR__ . '/includes/rodape.php'; ?>