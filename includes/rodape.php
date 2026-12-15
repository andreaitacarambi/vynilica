<?php

if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}
?>
</main>
<footer class="rodape">
    &copy; <?= date('Y') ?> <?= e(NOME_SITE) ?> — projeto de Programação para a Web
</footer>
</body>

</html>