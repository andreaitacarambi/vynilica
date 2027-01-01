<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

exigir_login();

$utilizador = utilizador_atual();
$idsCarrinho = carrinho_ids();
if (!$idsCarrinho) {
    flash_definir('info', 'O teu carrinho está vazio.');
    redirecionar('carrinho.php');
}

// Se algum vinil já não estiver disponível, volta-se ao carrinho (que o retira e avisa)
$artigos = artigos_por_ids($pdo, $idsCarrinho);
$itens = [];
$totalCentimos = 0;
foreach ($idsCarrinho as $artigoId) {
    $a = $artigos[$artigoId] ?? null;
    if ($a === null || $a['disponibilidade'] !== 'disponivel') {
        flash_definir('erro', 'Algum vinil do carrinho já não está disponível.');
        redirecionar('carrinho.php');
    }
    $itens[] = $a;
    $totalCentimos += (int) round(((float) $a['preco']) * 100);
}

$erros  = [];
$morada = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();

    $morada = limpar_texto(post('morada'));
    if (mb_strlen($morada) < 10 || mb_strlen($morada) > 255) {
        $erros[] = 'Indica uma morada de envio completa (entre 10 e 255 caracteres).';
    }

    if (!$erros) {
        // 1. Encomenda pendente + reserva dos vinis (transação com bloqueio)
        $resultado = null;
        try {
            $resultado = encomenda_criar_pendente($pdo, (int) $utilizador['id'], $idsCarrinho, $morada);
        } catch (Throwable $ex) {
            error_log('Erro ao criar a encomenda: ' . $ex->getMessage());
            $erros[] = 'Não foi possível criar a encomenda. Tenta novamente mais tarde.';
        }

        if ($resultado !== null && isset($resultado['erro'])) {
            if ($resultado['erro'] === 'indisponivel') {
                // Alguém reservou entretanto: tira-se do carrinho o que já não está livre
                foreach ($resultado['indisponiveis'] as $idIndisponivel) {
                    carrinho_remover((int) $idIndisponivel);
                }
                flash_definir('erro', 'Alguém foi mais rápido: pelo menos um vinil já não está disponível e saiu do carrinho.');
                redirecionar('carrinho.php');
            }
            redirecionar('carrinho.php');
        }

        // 2. Sessão de pagamento no Stripe (fora da transação: não se seguram bloqueios durante um pedido HTTP)
        if ($resultado !== null && !$erros) {
            try {
                $conta  = utilizador_por_id($pdo, (int) $utilizador['id']);
                $sessao = stripe_criar_sessao(
                    $resultado['id'],
                    $resultado['itens'],
                    $conta['email'],
                    time() + RESERVA_STRIPE_MINUTOS * 60
                );
                $pdo->prepare('UPDATE encomendas SET pagamento_referencia = ? WHERE id = ?')
                    ->execute([$sessao['id'], $resultado['id']]);

                carrinho_esvaziar();               // os vinis já estão reservados na encomenda
                header('Location: ' . $sessao['url']);
                exit;
            } catch (Throwable $ex) {
                error_log('Erro ao criar o pagamento: ' . $ex->getMessage());
                encomenda_liberar($pdo, $resultado['id'], 'falhada');   // os vinis voltam ao catálogo
                $erros[] = 'Não foi possível iniciar o pagamento. Os vinis continuam no teu carrinho: tenta novamente.';
            }
        }
    }
}

$titulo_pagina = 'Finalizar compra';
require __DIR__ . '/includes/cabecalho.php';
?>
<p class="eyebrow">Último passo</p>
<h1>Finalizar compra</h1>

<section class="cartao checkout">
    <h2>Resumo</h2>
    <ul class="resumo">
        <?php foreach ($itens as $a): ?>
            <li>
                <span><?= e($a['titulo']) ?> <small>— <?= e($a['artista']) ?></small></span>
                <strong><?= e(formatar_preco($a['preco'])) ?></strong>
            </li>
        <?php endforeach; ?>
    </ul>
    <div class="carrinho-total">
        <span>Total</span>
        <strong><?= e(formatar_preco($totalCentimos / 100)) ?></strong>
    </div>

    <?php if ($erros): ?>
        <div class="flash flash-erro">
            <ul>
                <?php foreach ($erros as $erro): ?>
                    <li><?= e($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('checkout.php')) ?>">
        <?= csrf_campo() ?>

        <label for="morada">Morada de envio</label>
        <textarea id="morada" name="morada" rows="3" maxlength="255" required><?= e($morada) ?></textarea>

        <p class="nota">Ao continuar, os vinis ficam reservados para ti durante cerca de 30 minutos, enquanto pagas no Stripe.</p>
        <p class="flash flash-info">Pagamento em <strong>modo de teste</strong>: usa o cartão <strong>4242 4242 4242 4242</strong>, uma data futura e qualquer CVC. Não é cobrado dinheiro real.</p>

        <button type="submit" class="botao-largo">Pagar com cartão</button>
    </form>
    <p class="nota"><a href="<?= e(url('carrinho.php')) ?>">&larr; Voltar ao carrinho</a></p>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>