<?php
/*
 * dados/encomendas.php — encomendas, reservas dos vinis e recibo
 *
 * Ciclo de uma encomenda:  pendente -> paga | falhada | expirada
 *  - checkout:  os vinis passam a 'reservado' (numa transação com FOR UPDATE)
 *  - webhook:   'paga' (vinis -> 'vendido'), 'expirada' ou 'falhada' (vinis -> 'disponivel')
 *  - expiração: as encomendas pendentes vencidas são libertadas (cron.php e, também, ao carregar páginas)
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

const RESERVA_STRIPE_MINUTOS = 31;   // o Stripe exige que a sessão dure pelo menos 30 minutos
const RESERVA_LOCAL_MINUTOS  = 36;   // folga de 5 minutos: a nossa reserva só termina depois de a sessão do Stripe

/**
 * Cria a encomenda 'pendente' e reserva os vinis, tudo numa só transação.
 * O SELECT ... FOR UPDATE bloqueia as linhas dos vinis: se dois clientes tentarem o mesmo vinil
 * ao mesmo tempo, o segundo espera, vê 'reservado' e é recusado.
 * Devolve ['id', 'total_centimos', 'itens'] ou ['erro' => ..., 'indisponiveis' => [ids]].
 */
function encomenda_criar_pendente(PDO $pdo, int $utilizadorId, array $artigoIds, string $morada): array
{
    $ids = array_values(array_unique(array_map('intval', $artigoIds)));
    sort($ids);   // ordem fixa: evita bloqueios cruzados entre pedidos simultâneos
    if (!$ids) {
        return ['erro' => 'vazio'];
    }
    $marcas = implode(',', array_fill(0, count($ids), '?'));

    try {
        $pdo->beginTransaction();

        $st = $pdo->prepare(
            "SELECT id, titulo, artista, preco, disponibilidade
             FROM artigos WHERE id IN ($marcas) ORDER BY id FOR UPDATE"
        );
        $st->execute($ids);
        $artigos = [];
        foreach ($st->fetchAll() as $linha) {
            $artigos[(int) $linha['id']] = $linha;
        }

        $indisponiveis = [];
        foreach ($ids as $id) {
            if (!isset($artigos[$id]) || $artigos[$id]['disponibilidade'] !== 'disponivel') {
                $indisponiveis[] = $id;
            }
        }
        if ($indisponiveis) {
            $pdo->rollBack();
            return ['erro' => 'indisponivel', 'indisponiveis' => $indisponiveis];
        }

        // O total calcula-se aqui, a partir dos preços da BD, em cêntimos
        $totalCentimos = 0;
        $itens = [];
        foreach ($ids as $id) {
            $centimos = (int) round(((float) $artigos[$id]['preco']) * 100);
            $totalCentimos += $centimos;
            $itens[] = ['id' => $id, 'titulo' => $artigos[$id]['titulo'], 'artista' => $artigos[$id]['artista'], 'preco_centimos' => $centimos];
        }

        $pdo->prepare(
            "INSERT INTO encomendas (utilizador_id, total, morada_envio, estado, expira_em)
             VALUES (?, ?, ?, 'pendente', DATE_ADD(NOW(), INTERVAL ? MINUTE))"
        )->execute([$utilizadorId, number_format($totalCentimos / 100, 2, '.', ''), $morada, RESERVA_LOCAL_MINUTOS]);
        $encomendaId = (int) $pdo->lastInsertId();

        $inserir = $pdo->prepare('INSERT INTO encomenda_itens (encomenda_id, artigo_id, preco) VALUES (?, ?, ?)');
        foreach ($itens as $item) {
            $inserir->execute([$encomendaId, $item['id'], number_format($item['preco_centimos'] / 100, 2, '.', '')]);
        }

        $pdo->prepare("UPDATE artigos SET disponibilidade = 'reservado' WHERE id IN ($marcas)")->execute($ids);

        $pdo->commit();
        return ['id' => $encomendaId, 'total_centimos' => $totalCentimos, 'itens' => $itens];
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        if ($ex->getCode() === '23000') {   // UNIQUE (artigo_id, ativo): o vinil já está noutra encomenda ativa
            return ['erro' => 'indisponivel', 'indisponiveis' => $ids];
        }
        throw $ex;
    }
}

/**
 * Liberta uma encomenda PENDENTE (expirou, falhou ou foi cancelada): muda o estado, devolve os
 * vinis ao catálogo e desativa os itens (ativo = NULL). Devolve true se alterou alguma coisa.
 * Funciona sozinha ou dentro de uma transação já aberta (como no webhook).
 */
function encomenda_liberar(PDO $pdo, int $encomendaId, string $novoEstado): bool
{
    $propria = !$pdo->inTransaction();
    if ($propria) {
        $pdo->beginTransaction();
    }
    try {
        $st = $pdo->prepare('SELECT estado FROM encomendas WHERE id = ? FOR UPDATE');
        $st->execute([$encomendaId]);
        $linha = $st->fetch();
        if (!$linha || $linha['estado'] !== 'pendente') {
            if ($propria) {
                $pdo->rollBack();
            }
            return false;   // já foi tratada (paga, expirada...): não se faz nada
        }

        $pdo->prepare('UPDATE encomendas SET estado = ? WHERE id = ?')->execute([$novoEstado, $encomendaId]);
        $pdo->prepare(
            "UPDATE artigos a JOIN encomenda_itens i ON i.artigo_id = a.id
             SET a.disponibilidade = 'disponivel'
             WHERE i.encomenda_id = ? AND a.disponibilidade = 'reservado'"
        )->execute([$encomendaId]);
        $pdo->prepare('UPDATE encomenda_itens SET ativo = NULL WHERE encomenda_id = ?')->execute([$encomendaId]);

        if ($propria) {
            $pdo->commit();
        }
        return true;
    } catch (Throwable $ex) {
        if ($propria && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $ex;
    }
}

/**
 * Confirma o pagamento (chamado só pelo webhook, dentro da sua transação).
 * Devolve ['resultado' => 'paga' | 'ja_paga' | 'desconhecida' | 'sem_stock', 'id' => ?int].
 */
function encomenda_marcar_paga(PDO $pdo, string $referencia): array
{
    $st = $pdo->prepare('SELECT id, estado FROM encomendas WHERE pagamento_referencia = ? FOR UPDATE');
    $st->execute([$referencia]);
    $enc = $st->fetch();
    if (!$enc) {
        return ['resultado' => 'desconhecida', 'id' => null];
    }
    $id = (int) $enc['id'];

    if ($enc['estado'] === 'paga') {
        return ['resultado' => 'ja_paga', 'id' => $id];
    }

    if ($enc['estado'] !== 'pendente') {
        // Pagamento tardio (a reserva já tinha expirado): só se aceita se os vinis ainda estiverem livres
        $st = $pdo->prepare(
            'SELECT a.id, a.disponibilidade FROM artigos a
             JOIN encomenda_itens i ON i.artigo_id = a.id
             WHERE i.encomenda_id = ? ORDER BY a.id FOR UPDATE'
        );
        $st->execute([$id]);
        foreach ($st->fetchAll() as $artigo) {
            if ($artigo['disponibilidade'] !== 'disponivel') {
                error_log("Pagamento recebido da encomenda $id, já expirada e com vinis indisponíveis: reembolso manual necessário.");
                return ['resultado' => 'sem_stock', 'id' => $id];
            }
        }
        $pdo->prepare('UPDATE encomenda_itens SET ativo = 1 WHERE encomenda_id = ?')->execute([$id]);
    }

    $pdo->prepare("UPDATE encomendas SET estado = 'paga', pago_em = NOW() WHERE id = ?")->execute([$id]);
    $pdo->prepare(
        "UPDATE artigos a JOIN encomenda_itens i ON i.artigo_id = a.id
         SET a.disponibilidade = 'vendido'
         WHERE i.encomenda_id = ?"
    )->execute([$id]);
    return ['resultado' => 'paga', 'id' => $id];
}

/** Id da encomenda associada a uma sessão de pagamento, ou null. */
function encomenda_id_por_referencia(PDO $pdo, string $referencia): ?int
{
    $st = $pdo->prepare('SELECT id FROM encomendas WHERE pagamento_referencia = ?');
    $st->execute([$referencia]);
    $id = $st->fetchColumn();
    return $id === false ? null : (int) $id;
}

/** Liberta todas as encomendas pendentes cuja reserva já terminou. Devolve quantas libertou. */
function encomendas_expirar_vencidas(PDO $pdo): int
{
    $ids = $pdo->query("SELECT id FROM encomendas WHERE estado = 'pendente' AND expira_em < NOW()")
        ->fetchAll(PDO::FETCH_COLUMN);
    $libertadas = 0;
    foreach ($ids as $id) {
        if (encomenda_liberar($pdo, (int) $id, 'expirada')) {
            $libertadas++;
        }
    }
    return $libertadas;
}

/** Uma encomenda (do utilizador indicado, para ninguém ver encomendas alheias). */
function encomenda_do_utilizador(PDO $pdo, int $encomendaId, int $utilizadorId): ?array
{
    $st = $pdo->prepare(
        'SELECT id, utilizador_id, total, morada_envio, estado, expira_em, pago_em, criado_em
         FROM encomendas WHERE id = ? AND utilizador_id = ?'
    );
    $st->execute([$encomendaId, $utilizadorId]);
    $linha = $st->fetch();
    return $linha ?: null;
}

/** Vinis de uma encomenda (com o preço pago, congelado na compra). */
function encomenda_itens_detalhe(PDO $pdo, int $encomendaId): array
{
    $st = $pdo->prepare(
        'SELECT a.id AS artigo_id, a.titulo, a.artista, i.preco
         FROM encomenda_itens i JOIN artigos a ON a.id = i.artigo_id
         WHERE i.encomenda_id = ? ORDER BY a.id'
    );
    $st->execute([$encomendaId]);
    return $st->fetchAll();
}

/** Encomendas de um utilizador, da mais recente para a mais antiga. */
function encomendas_do_utilizador(PDO $pdo, int $utilizadorId): array
{
    $st = $pdo->prepare(
        'SELECT id, total, estado, expira_em, pago_em, criado_em
         FROM encomendas WHERE utilizador_id = ? ORDER BY id DESC'
    );
    $st->execute([$utilizadorId]);
    return $st->fetchAll();
}

/** Envia o recibo por email depois de o pagamento ser confirmado. */
function recibo_enviar(PDO $pdo, int $encomendaId): bool
{
    $st = $pdo->prepare(
        'SELECT e.id, e.total, e.morada_envio, e.pago_em, u.nome, u.email
         FROM encomendas e JOIN utilizadores u ON u.id = e.utilizador_id
         WHERE e.id = ?'
    );
    $st->execute([$encomendaId]);
    $enc = $st->fetch();
    if (!$enc) {
        return false;
    }

    $linhas = '';
    foreach (encomenda_itens_detalhe($pdo, $encomendaId) as $item) {
        $linhas .= '<li>' . e($item['titulo']) . ' — ' . e($item['artista']) . ': ' . e(formatar_preco($item['preco'])) . '</li>';
    }
    $corpo = '<p>Olá ' . e($enc['nome']) . ',</p>'
        . '<p>Recebemos o teu pagamento. Obrigada pela compra na ' . e(NOME_SITE) . '!</p>'
        . '<p><strong>Encomenda n.º ' . (int) $enc['id'] . '</strong></p>'
        . '<ul>' . $linhas . '</ul>'
        . '<p><strong>Total pago: ' . e(formatar_preco($enc['total'])) . '</strong></p>'
        . '<p>Morada de envio: ' . e($enc['morada_envio']) . '</p>'
        . '<p>(Pagamento em modo de teste: não foi cobrado dinheiro real.)</p>';

    return enviarMail($enc['email'], 'Recibo da encomenda n.º ' . (int) $enc['id'] . ' — ' . NOME_SITE, $corpo);
}

/** ['pendente' => n, 'paga' => n, 'falhada' => n, 'expirada' => n] */
function encomendas_contagem_por_estado(PDO $pdo): array
{
    $contagem = ['pendente' => 0, 'paga' => 0, 'falhada' => 0, 'expirada' => 0];
    foreach ($pdo->query('SELECT estado, COUNT(*) AS n FROM encomendas GROUP BY estado')->fetchAll() as $l) {
        $contagem[$l['estado']] = (int) $l['n'];
    }
    return $contagem;
}

/** Soma das encomendas pagas, em cêntimos. */
function total_vendido_centimos(PDO $pdo): int
{
    return (int) round(((float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM encomendas WHERE estado = 'paga'")->fetchColumn()) * 100);
}

/** Encomendas de todos os clientes (opcionalmente só de um estado), com o nome dos vinis. */
function encomendas_admin_lista(PDO $pdo, ?string $estado = null): array
{
    $sql = "SELECT e.id, e.total, e.estado, e.criado_em, e.pago_em, e.morada_envio, u.nome, u.email,
                   GROUP_CONCAT(a.titulo ORDER BY a.id SEPARATOR ' · ') AS vinis
            FROM encomendas e
            JOIN utilizadores u ON u.id = e.utilizador_id
            LEFT JOIN encomenda_itens i ON i.encomenda_id = e.id
            LEFT JOIN artigos a ON a.id = i.artigo_id";
    $params = [];
    if ($estado !== null) {
        $sql .= ' WHERE e.estado = ?';
        $params[] = $estado;
    }
    $sql .= ' GROUP BY e.id ORDER BY e.id DESC LIMIT 200';

    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}
