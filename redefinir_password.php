<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

// O token vai no URL: não o enviar a outros sites (Referer) nem guardar a página em cache
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

if (esta_autenticado()) {
    redirecionar('index.php');
}

$metodoPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$token      = $metodoPost ? post('token') : (is_string($_GET['token'] ?? null) ? $_GET['token'] : '');
$tokenOk    = preg_match('/^[a-f0-9]{64}$/', $token) === 1;   // tem sempre 64 caracteres hexadecimais
$erros      = [];

if ($tokenOk && $metodoPost) {
    exigir_csrf();

    $password    = post('password');
    $confirmacao = post('confirmacao');

    $erro = validar_password($password);
    if ($erro !== null) {
        $erros[] = $erro;
    }
    if ($password !== $confirmacao) {
        $erros[] = 'As palavras-passe não coincidem.';
    }

    if (!$erros) {
        try {
            $pdo->beginTransaction();
            $utilizadorId = token_consumir($pdo, $token, 'recuperar_password');   // marca o token como usado

            if ($utilizadorId === null) {
                $pdo->rollBack();
                $tokenOk = false;   // expirou, já foi usado ou nunca existiu
            } else {
                atualizar_password($pdo, $utilizadorId, password_hash($password, PASSWORD_DEFAULT));
                token_invalidar_pendentes($pdo, $utilizadorId, 'recuperar_password');
                $pdo->commit();

                flash_definir('sucesso', 'Palavra-passe alterada! Já podes iniciar sessão com a nova.');
                redirecionar('login.php');
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Erro ao redefinir a palavra-passe: ' . $ex->getMessage());
            $erros[] = 'Não foi possível alterar a palavra-passe. Tenta novamente mais tarde.';
        }
    }
} elseif ($tokenOk) {
    // Pedido GET: só se mostra o formulário se o link ainda for válido
    $tokenOk = token_valido($pdo, $token, 'recuperar_password');
}

$titulo_pagina = 'Nova palavra-passe';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="cartao cartao-formulario">
    <?php if (!$tokenOk): ?>
        <h1>Link inválido</h1>
        <div class="flash flash-erro">Este link é inválido, já foi usado ou expirou.</div>
        <a class="botao botao-largo" href="<?= e(url('recuperar_password.php')) ?>">Pedir novo link</a>
    <?php else: ?>
        <p class="eyebrow">Acesso à conta</p>
        <h1>Nova palavra-passe</h1>

        <?php if ($erros): ?>
            <div class="flash flash-erro">
                <ul>
                    <?php foreach ($erros as $erro): ?>
                        <li><?= e($erro) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('redefinir_password.php')) ?>">
            <?= csrf_campo() ?>
            <input type="hidden" name="token" value="<?= e($token) ?>">

            <label for="password">Nova palavra-passe</label>
            <div class="campo-password">
                <input type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">
            </div>

            <label for="confirmacao">Repetir palavra-passe</label>
            <div class="campo-password">
                <input type="password" id="confirmacao" name="confirmacao" minlength="8" maxlength="72" required autocomplete="new-password">
            </div>

            <button type="submit" class="botao-largo">Guardar palavra-passe</button>
        </form>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>