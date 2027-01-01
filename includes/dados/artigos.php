<?php

if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Os artigos disponíveis mais caros (as "raridades"), para o carrossel da página inicial. */
function artigos_destaque(PDO $pdo, int $limite = 5): array
{
    $st = $pdo->prepare(
        "SELECT id, titulo, artista, ano_edicao, preco, conservacao, imagem
         FROM v_catalogo
         WHERE disponibilidade = 'disponivel'
         ORDER BY preco DESC, id
         LIMIT ?"
    );
    $st->bindValue(1, $limite, PDO::PARAM_INT);   // o LIMIT exige um inteiro
    $st->execute();
    return $st->fetchAll();
}

/** Géneros musicais, por ordem alfabética (para o filtro do catálogo). */
function categorias_todas(PDO $pdo): array
{
    return $pdo->query('SELECT id, nome FROM categorias ORDER BY nome')->fetchAll();
}

/**
 * Catálogo completo (opcionalmente só de um género): primeiro os disponíveis,
 * depois os reservados e por fim os vendidos.
 */
function artigos_catalogo(PDO $pdo, ?int $categoriaId = null): array
{
    $sql    = 'SELECT id, titulo, artista, ano_edicao, preco, conservacao, imagem, disponibilidade, categoria
               FROM v_catalogo';
    $params = [];
    if ($categoriaId !== null) {
        $sql    .= ' WHERE categoria_id = ?';
        $params[] = $categoriaId;
    }
    $sql .= " ORDER BY FIELD(disponibilidade, 'disponivel', 'reservado', 'vendido'), id DESC";

    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

/** Um artigo com todos os detalhes (inclui a descrição), ou null se não existir. */
function artigo_por_id(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare(
        'SELECT a.id, a.titulo, a.artista, a.ano_edicao, a.descricao, a.preco, a.conservacao,
                a.imagem, a.disponibilidade, c.nome AS categoria
         FROM artigos a
         JOIN categorias c ON c.id = a.categoria_id
         WHERE a.id = ?'
    );
    $st->execute([$id]);
    $linha = $st->fetch();
    return $linha ?: null;
}

/** Vários artigos de uma vez (para o carrinho), indexados pelo id. */
function artigos_por_ids(PDO $pdo, array $ids): array
{
    if (!$ids) {
        return [];
    }
    $marcas = implode(',', array_fill(0, count($ids), '?'));   // ?,?,? (um por id)
    $st = $pdo->prepare(
        "SELECT id, titulo, artista, ano_edicao, preco, conservacao, imagem, disponibilidade
         FROM artigos WHERE id IN ($marcas)"
    );
    $st->execute(array_values($ids));

    $porId = [];
    foreach ($st->fetchAll() as $linha) {
        $porId[(int) $linha['id']] = $linha;
    }
    return $porId;
}

/** Todos os vinis (qualquer estado) para a tabela da administração. */
function artigos_admin_lista(PDO $pdo): array
{
    return $pdo->query(
        'SELECT a.id, a.titulo, a.artista, a.preco, a.conservacao, a.disponibilidade, a.imagem, c.nome AS categoria
         FROM artigos a JOIN categorias c ON c.id = a.categoria_id
         ORDER BY a.id DESC'
    )->fetchAll();
}

/** Um vinil tal como está na tabela (com categoria_id), para preencher o formulário de edição. */
function artigo_para_edicao(PDO $pdo, int $id): ?array
{
    $st = $pdo->prepare(
        'SELECT id, categoria_id, titulo, artista, ano_edicao, descricao, preco, conservacao, imagem, disponibilidade
         FROM artigos WHERE id = ?'
    );
    $st->execute([$id]);
    $linha = $st->fetch();
    return $linha ?: null;
}

/** Cria um vinil (nasce 'disponivel') e devolve o id. $d: categoria_id, titulo, artista, ano_edicao, descricao, preco, conservacao, imagem. */
function artigo_criar(PDO $pdo, array $d): int
{
    $pdo->prepare(
        'INSERT INTO artigos (categoria_id, titulo, artista, ano_edicao, descricao, preco, conservacao, imagem)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$d['categoria_id'], $d['titulo'], $d['artista'], $d['ano_edicao'], $d['descricao'], $d['preco'], $d['conservacao'], $d['imagem']]);
    return (int) $pdo->lastInsertId();
}

/** Atualiza um vinil. O "AND disponibilidade = 'disponivel'" impede alterar um vinil que entretanto foi reservado. */
function artigo_atualizar(PDO $pdo, int $id, array $d): void
{
    $st = $pdo->prepare(
        "UPDATE artigos
         SET categoria_id = ?, titulo = ?, artista = ?, ano_edicao = ?, descricao = ?, preco = ?, conservacao = ?, imagem = ?
         WHERE id = ? AND disponibilidade = 'disponivel'"
    );
    $st->execute([$d['categoria_id'], $d['titulo'], $d['artista'], $d['ano_edicao'], $d['descricao'], $d['preco'], $d['conservacao'], $d['imagem'], $id]);
}

/** True se o vinil aparece em alguma encomenda (nesse caso não se pode eliminar: há histórico). */
function artigo_tem_encomendas(PDO $pdo, int $id): bool
{
    $st = $pdo->prepare('SELECT 1 FROM encomenda_itens WHERE artigo_id = ? LIMIT 1');
    $st->execute([$id]);
    return $st->fetchColumn() !== false;
}

/** Elimina um vinil disponível. Devolve true se eliminou. */
function artigo_eliminar(PDO $pdo, int $id): bool
{
    $st = $pdo->prepare("DELETE FROM artigos WHERE id = ? AND disponibilidade = 'disponivel'");
    $st->execute([$id]);
    return $st->rowCount() === 1;
}

/** ['disponivel' => n, 'reservado' => n, 'vendido' => n] */
function artigos_contagem_por_estado(PDO $pdo): array
{
    $contagem = ['disponivel' => 0, 'reservado' => 0, 'vendido' => 0];
    foreach ($pdo->query('SELECT disponibilidade, COUNT(*) AS n FROM artigos GROUP BY disponibilidade')->fetchAll() as $l) {
        $contagem[$l['disponibilidade']] = (int) $l['n'];
    }
    return $contagem;
}
