<?php
/*
 * webhook.php — recebe os eventos do Stripe. É o ÚNICO sítio que marca uma encomenda como paga.
 * Fluxo: 1) só aceita POST  2) verifica a assinatura  3) regista o evento
 *        4) atualiza a encomenda  5) tudo numa transação  6) envia o recibo.
 */
define('VYNILICA', true);
define('SEM_SESSAO', true);   // não há browser: não se cria sessão
require_once __DIR__ . '/includes/init.php';

header('Content-Type: text/plain; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Método não permitido.');
}

// A assinatura calcula-se sobre o corpo EXATO recebido, por isso lê-se em bruto (sem json_decode antes)
$corpo     = file_get_contents('php://input');
$cabecalho = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
$segredo   = defined('STRIPE_WEBHOOK_SECRET') ? STRIPE_WEBHOOK_SECRET : '';

if (!stripe_verificar_assinatura($corpo, $cabecalho, $segredo)) {
    http_response_code(400);
    exit('Assinatura inválida.');
}

$evento = json_decode($corpo, true);
if (!is_array($evento) || empty($evento['id']) || empty($evento['type'])) {
    http_response_code(400);
    exit('Evento inválido.');
}

$tipo       = (string) $evento['type'];
$objeto     = $evento['data']['object'] ?? [];
$sessaoId   = (string) ($objeto['id'] ?? '');
$reciboPara = null;
$tentativas = 0;

// Se o Stripe entregar o mesmo evento várias vezes ao mesmo tempo, a base de dados pode "desfazer"
// uma das transações por bloqueio cruzado. Nesse caso repete-se: na segunda vez o
// evento já está registado e é tratado como duplicado.
while (true) {
    $tentativas++;
    try {
        $pdo->beginTransaction();

        // Idempotência: o id do evento é UNIQUE. Se o Stripe reenviar o mesmo evento, este INSERT
        // falha e não se faz nada de novo. Como está dentro da mesma transação, se algo correr mal
        // mais abaixo o registo desfaz-se e o Stripe volta a tentar mais tarde.
        try {
            $pdo->prepare('INSERT INTO pagamento_eventos (evento_id, tipo) VALUES (?, ?)')
                ->execute([(string) $evento['id'], mb_substr($tipo, 0, 80)]);
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                $pdo->rollBack();
                http_response_code(200);
                exit('Evento já processado.');
            }
            throw $ex;
        }

        $encomendaId = ($sessaoId !== '') ? encomenda_id_por_referencia($pdo, $sessaoId) : null;

        switch ($tipo) {
            case 'checkout.session.completed':
            case 'checkout.session.async_payment_succeeded':
                if (($objeto['payment_status'] ?? '') === 'paid') {
                    $r = encomenda_marcar_paga($pdo, $sessaoId);
                    $encomendaId = $r['id'] ?? $encomendaId;
                    if ($r['resultado'] === 'paga') {
                        $reciboPara = $r['id'];
                    }
                }
                break;

            case 'checkout.session.expired':
                if ($encomendaId !== null) {
                    encomenda_liberar($pdo, $encomendaId, 'expirada');
                }
                break;

            case 'checkout.session.async_payment_failed':
                if ($encomendaId !== null) {
                    encomenda_liberar($pdo, $encomendaId, 'falhada');
                }
                break;

            default:
                // Outros eventos: ficam registados e ignorados 
                break;
        }

        if ($encomendaId !== null) {
            $pdo->prepare('UPDATE pagamento_eventos SET encomenda_id = ? WHERE evento_id = ?')
                ->execute([$encomendaId, (string) $evento['id']]);
        }

        $pdo->commit();
        break;   // tudo certo: sai do ciclo

    } catch (Throwable $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $reciboPara = null;
        $codigoMysql = ($ex instanceof PDOException) ? ($ex->errorInfo[1] ?? 0) : 0;
        if (in_array($codigoMysql, [1213, 1205], true) && $tentativas < 4) {
            usleep(random_int(50000, 150000));
            continue;
        }
        error_log('Erro no webhook (' . $tipo . '): ' . $ex->getMessage());
        http_response_code(500);   // o Stripe volta a tentar
        exit('Erro ao processar o evento.');
    }
}

// O recibo envia-se depois de a transação estar gravada; se o email falhar, o pagamento continua válido
if ($reciboPara !== null) {
    try {
        recibo_enviar($pdo, (int) $reciboPara);
    } catch (Throwable $ex) {
        error_log('Erro ao enviar o recibo: ' . $ex->getMessage());
    }
}

http_response_code(200);
echo 'OK';
