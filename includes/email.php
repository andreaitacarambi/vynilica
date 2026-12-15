<?php

if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

/**
 * Envia um email HTML. Devolve true se foi enviado (ou registado, em local).
 *
 * Em localhost NÃO envia nada: escreve o email em logs/emails.log, para se poder
 * copiar o link de confirmação. Na hospedagem usará SMTP (por configurar).
 */
function enviarMail(string $para, string $assunto, string $corpoHtml): bool
{
    if (em_local()) {
        $pasta = __DIR__ . '/../logs';
        if (!is_dir($pasta)) {
            mkdir($pasta, 0775, true);
        }
        $texto = '=== ' . date('Y-m-d H:i:s') . " ===\nPara: $para\nAssunto: $assunto\n$corpoHtml\n\n";
        return file_put_contents($pasta . '/emails.log', $texto, FILE_APPEND | LOCK_EX) !== false;
    }

    // Hospedagem: SMTP ainda não configurado. Não se regista o email num ficheiro
    // público, porque contém links com tokens.
    error_log('enviarMail: SMTP não configurado; email para ' . $para . ' não foi enviado.');
    return false;
}
