<?php
/*
 * stripe.php — comunicação com o Stripe (API por cURL) e verificação de webhooks
 * Só modo de teste: qualquer chave que não comece por sk_test_ é recusada.
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/** Chave secreta de teste (definida em config/config.php). */
function stripe_chave(): string
{
    $chave = defined('STRIPE_SECRET_KEY') ? STRIPE_SECRET_KEY : '';
    if (strncmp($chave, 'sk_test_', 8) !== 0) {
        throw new RuntimeException('Chave do Stripe em falta ou não é de teste (tem de começar por sk_test_).');
    }
    return $chave;
}

/**
 * Pedido à API do Stripe. $dados vai no corpo, codificado como formulário
 */
function stripe_pedido(string $metodo, string $caminho, array $dados = [], ?string $idempotencia = null): array
{
    $base = defined('STRIPE_API_BASE') ? STRIPE_API_BASE : 'https://api.stripe.com';

    $cabecalhos = ['Content-Type: application/x-www-form-urlencoded'];
    if ($idempotencia !== null) {
        $cabecalhos[] = 'Idempotency-Key: ' . $idempotencia;
    }

    $ch = curl_init($base . $caminho);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST  => $metodo,
        CURLOPT_USERPWD        => stripe_chave() . ':',   // autenticação básica: chave como utilizador, sem palavra-passe
        CURLOPT_HTTPHEADER     => $cabecalhos,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 30,
    ]);
    if ($dados) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($dados, '', '&'));
    }

    $resposta = curl_exec($ch);
    if ($resposta === false) {
        $erro = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Falha na ligação ao Stripe: ' . $erro);
    }
    $estado = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);

    $json = json_decode($resposta, true);
    if (!is_array($json)) {
        throw new RuntimeException('Resposta inválida do Stripe (HTTP ' . $estado . ').');
    }
    if ($estado >= 400) {
        throw new RuntimeException('O Stripe devolveu o erro ' . $estado . ': ' . ($json['error']['message'] ?? 'desconhecido'));
    }
    return $json;
}

/**
 * Cria uma sessão do Stripe Checkout (página de pagamento alojada no Stripe).
 * $itens: lista de ['titulo', 'artista', 'preco_centimos']. $expiraEm: timestamp (mínimo 30 minutos).
 */
function stripe_criar_sessao(int $encomendaId, array $itens, string $emailCliente, int $expiraEm): array
{
    $dados = [
        'mode'                => 'payment',
        'success_url'         => url_absoluta('pagamento_sucesso.php?encomenda=' . $encomendaId),
        'cancel_url'          => url_absoluta('pagamento_cancelado.php?encomenda=' . $encomendaId),
        'customer_email'      => $emailCliente,
        'client_reference_id' => (string) $encomendaId,
        'metadata'            => ['encomenda_id' => (string) $encomendaId],
        'expires_at'          => $expiraEm,
        'locale'              => 'pt',
        'line_items'          => [],
    ];
    foreach (array_values($itens) as $i => $item) {
        $dados['line_items'][$i] = [
            'quantity'   => 1,
            'price_data' => [
                'currency'     => 'eur',
                'unit_amount'  => (int) $item['preco_centimos'],   // o Stripe trabalha em cêntimos
                'product_data' => ['name' => $item['titulo'] . ' — ' . $item['artista']],
            ],
        ];
    }
    return stripe_pedido('POST', '/v1/checkout/sessions', $dados, 'vynilica-encomenda-' . $encomendaId);
}

/** Pede ao Stripe para fechar uma sessão ainda aberta (ninguém consegue pagar depois). */
function stripe_expirar_sessao(string $sessaoId): void
{
    stripe_pedido('POST', '/v1/checkout/sessions/' . rawurlencode($sessaoId) . '/expire');
}

/**
 * Confirma que um webhook veio mesmo do Stripe.
 * O cabeçalho Stripe-Signature tem a forma "t=<timestamp>,v1=<assinatura>". A assinatura é o
 * HMAC-SHA256 de "<timestamp>.<corpo>" com o segredo do webhook. Rejeita-se também um pedido
 * com mais de 5 minutos (para ninguém reenviar um pedido antigo).
 */
function stripe_verificar_assinatura(string $corpo, string $cabecalho, string $segredo, int $tolerancia = 300): bool
{
    if ($segredo === '' || strncmp($segredo, 'whsec_', 6) !== 0 || strpos($segredo, 'PREENCHER') !== false) {
        error_log('Webhook: STRIPE_WEBHOOK_SECRET não está configurado.');
        return false;
    }

    $instante    = null;
    $assinaturas = [];
    foreach (explode(',', $cabecalho) as $parte) {
        $par = explode('=', trim($parte), 2);
        if (count($par) !== 2) {
            continue;
        }
        if ($par[0] === 't') {
            $instante = $par[1];
        } elseif ($par[0] === 'v1') {
            $assinaturas[] = $par[1];
        }
    }
    if ($instante === null || !ctype_digit($instante) || !$assinaturas) {
        return false;
    }
    if (abs(time() - (int) $instante) > $tolerancia) {
        return false;
    }

    $esperada = hash_hmac('sha256', $instante . '.' . $corpo, $segredo);
    foreach ($assinaturas as $assinatura) {
        if (hash_equals($esperada, $assinatura)) {   // comparação que não revela nada pelo tempo
            return true;
        }
    }
    return false;
}
