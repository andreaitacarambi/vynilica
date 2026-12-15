<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

if (esta_autenticado()) {
    redirecionar('index.php');
}

$erros = [];
$nome  = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();

    $nome        = limpar_texto(post('nome'));
    $email       = normalizar_email(post('email'));
    $password    = post('password');
    $confirmacao = post('confirmacao');

    // 1. Validar no servidor 
    foreach ([validar_nome($nome), validar_email($email), validar_password($password)] as $erro) {
        if ($erro !== null) {
            $erros[] = $erro;
        }
    }
    if ($password !== $confirmacao) {
        $erros[] = 'As palavras-passe não coincidem.';
    }
    if (!$erros && utilizador_por_email($pdo, $email) !== null) {
        $erros[] = 'Já existe uma conta com este email.';
    }

    // 2. Criar utilizador e token na mesma transação: ou ficam os dois, ou nenhum
    if (!$erros) {
        try {
            $pdo->beginTransaction();
            $id    = criar_utilizador($pdo, $nome, $email, password_hash($password, PASSWORD_DEFAULT));
            $token = token_criar($pdo, $id, 'confirmar_email', 24 * 60);   // válido 24 horas
            $pdo->commit();
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($ex->getCode() === '23000') {   // violação do UNIQUE
                $erros[] = 'Já existe uma conta com este email.';
            } else {
                error_log('Erro no registo: ' . $ex->getMessage());
                $erros[] = 'Não foi possível criar a conta. Tenta novamente mais tarde.';
            }
        }
    }

    // 3. Enviar o email de confirmação e redirecionar (Post/Redirect/Get)
    if (!$erros) {
        $link  = url_absoluta('confirmar_email.php?token=' . $token);
        $corpo = '<p>Olá ' . e($nome) . ',</p>'
            . '<p>Para confirmares o teu email e ativares a conta na ' . e(NOME_SITE) . ', abre este link:</p>'
            . '<p><a href="' . e($link) . '">' . e($link) . '</a></p>'
            . '<p>O link é válido durante 24 horas.</p>';

        flash_definir('sucesso', 'Conta criada! Enviámos um email para confirmares o teu endereço.');
        if (!enviarMail($email, 'Confirma o teu email — ' . NOME_SITE, $corpo)) {
            flash_definir('erro', 'Não foi possível enviar o email de confirmação neste momento.');
        }
        redirecionar('login.php');
    }
}

$titulo_pagina = 'Criar conta';
require __DIR__ . '/includes/cabecalho.php';
?>
<h1>Criar conta</h1>

<section class="cartao">
    <?php if ($erros): ?>
        <div class="flash flash-erro">
            <ul>
                <?php foreach ($erros as $erro): ?>
                    <li><?= e($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('registo.php')) ?>">
        <?= csrf_campo() ?>

        <label for="nome">Nome</label>
        <input type="text" id="nome" name="nome" maxlength="60" required value="<?= e($nome) ?>">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="120" required value="<?= e($email) ?>">

        <label for="password">Palavra-passe</label>
        <input type="password" id="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password">

        <label for="confirmacao">Repetir palavra-passe</label>
        <input type="password" id="confirmacao" name="confirmacao" minlength="8" maxlength="72" required autocomplete="new-password">

        <button type="submit">Criar conta</button>
    </form>
    <p>Já tens conta? <a href="<?= e(url('login.php')) ?>">Entrar</a></p>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>