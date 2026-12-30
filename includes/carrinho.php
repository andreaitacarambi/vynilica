<?php
/*
 * carrinho.php — carrinho de compras guardado na sessão
 * Só guarda os ids dos vinis. Cada vinil é único, por isso nunca há quantidades,
 * e os preços lêem-se sempre da base de dados (nunca da sessão nem do formulário).
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Ids dos vinis no carrinho. */
function carrinho_ids(): array
{
    return array_values(array_map('intval', $_SESSION['carrinho'] ?? []));
}

function carrinho_contar(): int
{
    return count($_SESSION['carrinho'] ?? []);
}

function carrinho_tem(int $artigoId): bool
{
    return in_array($artigoId, carrinho_ids(), true);
}

function carrinho_adicionar(int $artigoId): void
{
    if (!carrinho_tem($artigoId)) {
        $_SESSION['carrinho'][] = $artigoId;
    }
}

function carrinho_remover(int $artigoId): void
{
    $_SESSION['carrinho'] = array_values(array_filter(
        carrinho_ids(),
        fn(int $id): bool => $id !== $artigoId
    ));
}

function carrinho_esvaziar(): void
{
    unset($_SESSION['carrinho']);
}
