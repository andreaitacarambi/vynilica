<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

$token = $_GET['token'] ?? '';
$confirmado = false;

// O token tem sempre 64 caracteres; qualquer outra coisa é rejeitada logo.
if (is_string($token) && preg_match('/^[a-f0-9]{64}$/', $token)) {
    try {
        $pdo->beginTransaction();
        $utilizadorId = token_consumir($pdo, $token, 'confirmar_email');
        if ($utilizadorId !== null) {
            $pdo->prepare('UPDATE utilizadores SET email_confirmado_em = NOW()
                           WHERE id = ? AND email_confirmado_em IS NULL')
                ->execute([$utilizadorId]);
            $pdo->commit();
            $confirmado = true;
        } else {
            $pdo->rollBack();
        }
    } catch (PDOException $ex) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('Erro ao confirmar email: ' . $ex->getMessage());
    }
}

$titulo_pagina = 'Confirmação de email';
require __DIR__ . '/includes/cabecalho.php';
?>
<h1>Confirmação de email</h1>
<?php if ($confirmado): ?>
    <div class="flash flash-sucesso">Email confirmado! Já podes iniciar sessão.</div>
    <a class="botao" href="<?= e(url('login.php')) ?>">Entrar</a>
<?php else: ?>
    <div class="flash flash-erro">O link de confirmação é inválido, já foi usado ou expirou.</div>
    <a class="botao" href="<?= e(url('registo.php')) ?>">Criar conta</a>
<?php endif; ?>
<?php require __DIR__ . '/includes/rodape.php'; ?>