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

    // Hospedagem: usa mail() enquanto o SMTP (PHPMailer) não estiver configurado.
    // O remetente pode ser fixado em config.php com define('MAIL_REMETENTE', 'caixa@dominio').
    $dominio   = preg_replace('/^www\./', '', $_SERVER['SERVER_NAME'] ?? 'localhost');
    $remetente = defined('MAIL_REMETENTE') ? MAIL_REMETENTE : 'no-reply@' . $dominio;
    $assunto   = str_replace(["\r", "\n"], ' ', $assunto);   // evita injeção de cabeçalhos
    $cabecalhos = "MIME-Version: 1.0\r\n"
        . "Content-Type: text/html; charset=UTF-8\r\n"
        . 'From: ' . mb_encode_mimeheader(NOME_SITE, 'UTF-8') . ' <' . $remetente . ">\r\n";

    $enviado = mail($para, mb_encode_mimeheader($assunto, 'UTF-8'), $corpoHtml, $cabecalhos);
    if (!$enviado) {
        error_log('enviarMail: mail() falhou para ' . $para);
    }
    return $enviado;
}
