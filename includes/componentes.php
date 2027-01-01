<?php
/*
 * componentes.php — pequenos blocos de HTML reutilizáveis
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** 1234.5 -> "1.234,50 €" */
function formatar_preco(string|float $valor): string
{
    return number_format((float) $valor, 2, ',', '.') . ' €';
}

/**
 * Capa do vinil: a fotografia do artigo, se existir; caso contrário um disco desenhado em SVG
 * com a inicial do artista no rótulo (cor escolhida a partir do id do artigo).
 */
function capa_vinil(array $artigo): string
{
    if (!empty($artigo['imagem'])) {
        return '<img class="capa" src="' . e(url('uploads/' . $artigo['imagem'])) . '"'
            . ' alt="Capa de ' . e($artigo['titulo']) . ', de ' . e($artigo['artista']) . '" loading="lazy">';
    }

    $cores   = ['#d9763a', '#b8975a', '#f3ead7', '#7fa5a8', '#c4553f'];
    $rotulo  = $cores[(int) $artigo['id'] % count($cores)];
    $inicial = e(mb_strtoupper(mb_substr($artigo['artista'], 0, 1)));
    $id      = (int) $artigo['id'];

    $sulcos = '';
    foreach ([90, 82, 74, 66, 58, 50, 42] as $raio) {
        $sulcos .= '<circle cx="100" cy="100" r="' . $raio . '" fill="none" stroke="#1d3640" stroke-width=".7"/>';
    }

    return '<svg class="disco" viewBox="0 0 200 200" role="img" aria-label="Disco de vinil de ' . e($artigo['artista']) . '">'
        . '<defs><linearGradient id="brilho' . $id . '" x1="0" y1="0" x2="1" y2="1">'
        . '<stop offset="0" stop-color="#fff" stop-opacity=".22"/>'
        . '<stop offset=".45" stop-color="#fff" stop-opacity="0"/>'
        . '<stop offset=".55" stop-color="#fff" stop-opacity="0"/>'
        . '<stop offset="1" stop-color="#fff" stop-opacity=".14"/></linearGradient></defs>'
        . '<circle cx="100" cy="100" r="98" fill="#0b0f11"/>'
        . $sulcos
        . '<circle cx="100" cy="100" r="98" fill="url(#brilho' . $id . ')"/>'
        . '<circle cx="100" cy="100" r="34" fill="' . $rotulo . '"/>'
        . '<circle cx="100" cy="100" r="30" fill="none" stroke="#1a0d05" stroke-opacity=".35" stroke-width="1"/>'
        . '<text x="100" y="110" text-anchor="middle" font-size="30" font-family="Georgia, serif" fill="#1a0d05">' . $inicial . '</text>'
        . '<circle cx="100" cy="100" r="3.5" fill="#061820"/>'
        . '</svg>';
}

/** Texto legível do estado de disponibilidade de um vinil. */
function rotulo_disponibilidade(string $disponibilidade): string
{
    return match ($disponibilidade) {
        'disponivel' => 'Disponível',
        'reservado'  => 'Reservado',
        'vendido'    => 'Vendido',
        default      => $disponibilidade,
    };
}

/** Texto legível do estado de uma encomenda. */
function rotulo_estado_encomenda(string $estado): string
{
    return match ($estado) {
        'pendente' => 'A aguardar pagamento',
        'paga'     => 'Paga',
        'falhada'  => 'Pagamento falhado',
        'expirada' => 'Expirada',
        default    => $estado,
    };
}
