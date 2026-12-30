<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

if (esta_autenticado()) {
    redirecionar('index.php');
}

const REC_MAX_POR_EMAIL = 3;    // pedidos por email, por hora
const REC_MAX_POR_IP    = 10;   // pedidos por IP, por hora
const REC_JANELA_MIN    = 60;
const REC_VALIDADE_MIN  = 30;   // 30 minutos (como pede no enunciado)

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
            pedidos_por_email($pdo, $email, 'recuperar_password', REC_JANELA_MIN) < REC_MAX_POR_EMAIL
            && pedidos_por_ip($pdo, $ip, 'recuperar_password', REC_JANELA_MIN) < REC_MAX_POR_IP;

        if ($dentroDoLimite) {
            registar_tentativa($pdo, $email, $ip, 'recuperar_password', false);   // cada pedido fica registado
            $utilizador = utilizador_por_email($pdo, $email);

            if ($utilizador !== null) {
                try {
                    $pdo->beginTransaction();
                    token_invalidar_pendentes($pdo, (int) $utilizador['id'], 'recuperar_password');
                    $token = token_criar($pdo, (int) $utilizador['id'], 'recuperar_password', REC_VALIDADE_MIN);
                    $pdo->commit();

                    $link  = url_absoluta('redefinir_password.php?token=' . $token);
                    $corpo = '<p>Olá ' . e($utilizador['nome']) . ',</p>'
                        . '<p>Recebemos um pedido para redefinir a palavra-passe da tua conta na ' . e(NOME_SITE) . '. '
                        . 'Para escolheres uma nova, abre este link:</p>'
                        . '<p><a href="' . e($link) . '">' . e($link) . '</a></p>'
                        . '<p>O link é válido durante ' . REC_VALIDADE_MIN . ' minutos e só pode ser usado uma vez. '
                        . 'Se não foste tu, ignora este email: a tua palavra-passe não muda.</p>';
                    enviarMail($utilizador['email'], 'Redefinir a palavra-passe — ' . NOME_SITE, $corpo);
                } catch (PDOException $ex) {
                    if ($pdo->inTransaction()) {
                        $pdo->rollBack();
                    }
                    error_log('Erro na recuperação de palavra-passe: ' . $ex->getMessage());
                }
            }
        }

        // A resposta é SEMPRE a mesma (email existente, inexistente ou acima do limite),
        // para ninguém conseguir descobrir quais os emails registados.
        flash_definir('info', 'Se existir uma conta com esse email, enviámos as instruções para redefinir a palavra-passe. O link é válido durante ' . REC_VALIDADE_MIN . ' minutos.');
        redirecionar('login.php');
    }
}

$titulo_pagina = 'Recuperar palavra-passe';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="cartao cartao-formulario">
    <p class="eyebrow">Acesso à conta</p>
    <h1>Recuperar palavra-passe</h1>
    <p class="nota">Indica o email da tua conta e enviamos-te um link para escolheres uma nova palavra-passe.</p>

    <?php if ($erros): ?>
        <div class="flash flash-erro">
            <ul>
                <?php foreach ($erros as $erro): ?>
                    <li><?= e($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('recuperar_password.php')) ?>">
        <?= csrf_campo() ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="120" required autocomplete="email" value="<?= e($email) ?>">

        <button type="submit" class="botao-largo">Enviar link</button>
    </form>
    <p class="nota"><a href="<?= e(url('login.php')) ?>">Voltar a entrar</a></p>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>