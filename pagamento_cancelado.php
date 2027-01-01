<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

exigir_login();

// O cliente voltou do Stripe sem pagar: a encomenda pendente é cancelada, os vinis ficam livres
// e voltam ao carrinho para ele poder tentar de novo.
// (Esta página altera dados num pedido GET porque o Stripe redireciona assim. O impacto é
//  mínimo: só cancela uma encomenda pendente do próprio utilizador.)
$id = filter_var($_GET['encomenda'] ?? '', FILTER_VALIDATE_INT);
$encomenda = ($id !== false && $id > 0) ? encomenda_do_utilizador($pdo, $id, (int) utilizador_atual()['id']) : null;

if ($encomenda !== null && $encomenda['estado'] === 'pendente') {
    try {
        $itens = encomenda_itens_detalhe($pdo, (int) $encomenda['id']);
        if (encomenda_liberar($pdo, (int) $encomenda['id'], 'expirada')) {
            foreach ($itens as $item) {
                carrinho_adicionar((int) $item['artigo_id']);
            }
            // Fecha a sessão no Stripe, para ninguém a conseguir pagar depois de cancelada
            $st = $pdo->prepare('SELECT pagamento_referencia FROM encomendas WHERE id = ?');
            $st->execute([$encomenda['id']]);
            $referencia = $st->fetchColumn();
            if ($referencia) {
                try {
                    stripe_expirar_sessao((string) $referencia);
                } catch (Throwable $ex) {
                    error_log('Não foi possível expirar a sessão do Stripe: ' . $ex->getMessage());
                }
            }
            flash_definir('info', 'Pagamento cancelado. Os vinis voltaram ao teu carrinho.');
        }
    } catch (Throwable $ex) {
        error_log('Erro ao cancelar a encomenda: ' . $ex->getMessage());
    }
}
redirecionar('carrinho.php');
