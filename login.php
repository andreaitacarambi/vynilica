<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

if (esta_autenticado()) {
    redirecionar('index.php');
}

// Limites contra quem tenta adivinhar palavras-passe (contam as falhas dos últimos 15 minutos)
const MAX_FALHAS_EMAIL = 5;     // por email
const MAX_FALHAS_IP    = 20;    // por IP (mais alto: vários utilizadores podem partilhar o mesmo IP)
const JANELA_MINUTOS   = 15;

// Hash sem utilizador associado: permite fazer o password_verify mesmo quando o email não existe,
// para a resposta demorar o mesmo tempo e não revelar quais os emails registados.
const HASH_FALSO = '$2y$10$uAf9w07qtHy5DiflQpz4/eqEKFj7ABJX8fBVZDXDhPJnGu.Alvy/O';

$erros = [];
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();

    $email    = normalizar_email(post('email'));
    $password = post('password');   // no login só se confere a palavra-passe: não se aplicam as regras do registo
    $ip       = ip_cliente();

    if (validar_email($email) !== null || $password === '') {
        $erros[] = 'Indica o teu email e a tua palavra-passe.';
    } elseif (
        tentativas_falhadas_por_email($pdo, $email, 'login', JANELA_MINUTOS) >= MAX_FALHAS_EMAIL
        || tentativas_falhadas_por_ip($pdo, $ip, 'login', JANELA_MINUTOS) >= MAX_FALHAS_IP
    ) {
        // Bloqueado: não se regista esta tentativa nem se verifica a palavra-passe
        $erros[] = 'Demasiadas tentativas. Tenta novamente dentro de ' . JANELA_MINUTOS . ' minutos.';
    } else {
        $utilizador    = utilizador_por_email($pdo, $email);
        $passwordCerta = password_verify($password, $utilizador['password_hash'] ?? HASH_FALSO);

        if ($utilizador === null || !$passwordCerta) {
            registar_tentativa($pdo, $email, $ip, 'login', false);
            // Mesma mensagem para "email não existe" e "palavra-passe errada"
            $erros[] = 'Email ou palavra-passe incorretos.';
        } elseif ($utilizador['email_confirmado_em'] === null) {
            $erros[] = 'Ainda não confirmaste o teu email. Abre o link que te enviámos.';
        } else {
            registar_tentativa($pdo, $email, $ip, 'login', true);
            iniciar_login($utilizador);
            flash_definir('sucesso', 'Bem-vindo de volta, ' . $utilizador['nome'] . '!');
            redirecionar('index.php');
        }
    }
}

$titulo_pagina = 'Entrar';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="cartao cartao-formulario">
    <p class="eyebrow">Bem-vindo de volta</p>
    <h1>Entrar</h1>

    <?php if ($erros): ?>
        <div class="flash flash-erro">
            <ul>
                <?php foreach ($erros as $erro): ?>
                    <li><?= e($erro) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('login.php')) ?>">
        <?= csrf_campo() ?>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" maxlength="120" required autocomplete="email" value="<?= e($email) ?>">

        <label for="password">Palavra-passe</label>
        <div class="campo-password">
            <input type="password" id="password" name="password" maxlength="72" required autocomplete="current-password">
        </div>

        <button type="submit" class="botao-largo">Entrar</button>
    </form>
    <p class="nota">Ainda não tens conta? <a href="<?= e(url('registo.php')) ?>">Criar conta</a></p>
    <p class="nota"><a href="<?= e(url('recuperar_password.php')) ?>">Esqueceste a palavra-passe?</a></p>
    <p class="nota">Não recebeste o email de confirmação? <a href="<?= e(url('reenviar_confirmacao.php')) ?>">Reenviar</a></p>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>