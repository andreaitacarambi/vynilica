<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

if (esta_autenticado()) {
    redirecionar('index.php');
}

const REEN_MAX_POR_EMAIL = 3;    // pedidos por email, por hora
const REEN_MAX_POR_IP    = 10;   // pedidos por IP, por hora
const REEN_JANELA_MIN    = 60;

$erros = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();

    $email = normalizar_email(post('email'));
    $ip    = ip_cliente();

    if (validar_email($email) !== null) {
        $erros[] = 'Indica um email válido.';
    } else {
        $dentroDoLimite =
            pedidos_por_email($pdo, $email, 'reenviar_confirmacao', REEN_JANELA_MIN) < REEN_MAX_POR_EMAIL
            && pedidos_por_ip($pdo, $ip, 'reenviar_confirmacao', REEN_JANELA_MIN) < REEN_MAX_POR_IP;

        if ($dentroDoLimite) {
            registar_tentativa($pdo, $email, $ip, 'reenviar_confirmacao', false);
            $utilizador = utilizador_por_email($pdo, $email);

            // Só se envia se a conta existe E ainda não está confirmada
            if ($utilizador !== null && $utilizador['email_confirmado_em'] === null) {
                try {
                    $pdo->beginTransaction();
                    token_invalidar_pendentes($pdo, (int) $utilizador['id'], 'confirmar_email');
                    $token = token_criar($pdo, (int) $utilizador['id'], 'confirmar_email', 24 * 60);
                    $pdo->commit();

                    $link  = url_absoluta('confirmar_email.php?token=' . $token);
                    $corpo = '<p>Olá ' . e($utilizador['nome']) . ',</p>'
                        . '<p>Para confirmares o teu email e ativares a conta na ' . e(NOME_SITE) . ', abre este link:</p>'
                        . '<p><a href="' . e($link) . '">' . e($link) . '</a></p>'
                        . '<p>O link é válido durante 24 horas. O link anterior deixou de funcionar.</p>';
                    enviarMail($utilizador['email'], 'Confirma o teu email — ' . NOME_SITE, $corpo);
                } catch (PDOException $ex) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Erro ao reenviar a confirmação: ' . $ex->getMessage());
                }
            }
        }

        // Resposta igual em todos os casos (não revela se o email existe nem se já está confirmado)
        flash_definir('info', 'Se existir uma conta por confirmar com esse email, enviámos um novo link de confirmação.');
        redirecionar('login.php');
    }
}

$titulo_pagina = 'Reenviar confirmação';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="cartao cartao-formulario">
    <p class="eyebrow">Ativar a conta</p>
    <h1>Reenviar confirmação</h1>
    <p class="nota">Não recebeste o email ou o link expirou? Indica o teu email e enviamos um novo link.</p>

    <?php if ($erros): ?>
        <div class="flash flash-erro">
            <ul>
                <?php foreach ($erros as $erro): ?>
                    <li><?= e($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('reenviar_confirmacao.php')) ?>">
        <?= csrf_campo() ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="120" required autocomplete="email" value="<?= e($email) ?>">

        <button type="submit" class="botao-largo">Reenviar email</button>
    </form>
    <p class="nota"><a href="<?= e(url('login.php')) ?>">Voltar a entrar</a></p>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>