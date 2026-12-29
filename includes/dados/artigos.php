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
