<?php
/*
 * dados/artigos.php — consultas aos artigos (usa a vista v_catalogo)
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Os artigos disponíveis mais caros, para o carrossel da página inicial. */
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
