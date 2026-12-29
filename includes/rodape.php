<?php
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}
?>
</main>
<footer class="rodape">
    <a href="<?= e(url('index.php')) ?>" aria-label="<?= e(NOME_SITE) ?> — página inicial">
        <img class="rodape-logo" src="<?= e(url('img/logo.jpg')) ?>" alt="<?= e(NOME_SITE) ?>" width="621" height="326">
    </a>
    <p>Vinis raros e clássicos, uma cópia de cada.</p>
    <p class="rodape-nota">&copy; <?= date('Y') ?> · Projeto de Programação para a Web</p>
</footer>
</body>

</html>