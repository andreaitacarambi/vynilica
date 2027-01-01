<?php
/*
 * upload.php — carregamento seguro de imagens dos vinis
 * Regras: só JPG, PNG ou WebP (confirmado pelo conteúdo, não pela extensão), máximo 2 MB,
 * e o ficheiro é guardado com um nome aleatório, por isso o nome enviado pelo utilizador nunca é usado.
 */
if (!defined('VYNILICA')) {
    http_response_code(403);
    exit('Acesso negado.');
}

const UPLOAD_MAX_BYTES = 2 * 1024 * 1024;

function pasta_uploads(): string
{
    return __DIR__ . '/../uploads';
}

/**
 * Valida e guarda a imagem de $_FILES['imagem'].
 */
function guardar_imagem(?array $ficheiro): array
{
    if ($ficheiro === null || ($ficheiro['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return ['nome' => null];
    }

    switch ($ficheiro['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['erro' => 'A imagem é demasiado grande (máximo 2 MB).'];
        default:
            return ['erro' => 'Não foi possível carregar a imagem.'];
    }

    if (!is_uploaded_file($ficheiro['tmp_name'])) {
        return ['erro' => 'Ficheiro inválido.'];
    }
    if ($ficheiro['size'] > UPLOAD_MAX_BYTES) {
        return ['erro' => 'A imagem é demasiado grande (máximo 2 MB).'];
    }

    // O tipo confirma-se pelo CONTEÚDO do ficheiro (getimagesize e finfo), nunca pelo nome nem pelo tipo que o browser diz
    $permitidos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $info = @getimagesize($ficheiro['tmp_name']);
    if ($info === false || !isset($permitidos[$info['mime']])) {
        return ['erro' => 'A imagem tem de ser JPG, PNG ou WebP.'];
    }
    if (function_exists('finfo_open')) {
        $fi   = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($fi, $ficheiro['tmp_name']);
        finfo_close($fi);
        if ($mime !== $info['mime']) {
            return ['erro' => 'A imagem tem de ser JPG, PNG ou WebP.'];
        }
    }

    $pasta = pasta_uploads();
    if (!is_dir($pasta) && !mkdir($pasta, 0755, true)) {
        return ['erro' => 'Não foi possível guardar a imagem.'];
    }
    $nome = bin2hex(random_bytes(10)) . '.' . $permitidos[$info['mime']];
    if (!move_uploaded_file($ficheiro['tmp_name'], $pasta . '/' . $nome)) {
        return ['erro' => 'Não foi possível guardar a imagem.'];
    }
    return ['nome' => $nome];
}

/** Apaga uma imagem guardada. Só aceita nomes no formato que nós geramos (protege contra nomes maliciosos). */
function apagar_imagem(?string $nome): void
{
    if ($nome !== null && preg_match('/^[a-f0-9]{20}\.(jpg|png|webp)$/', $nome)) {
        @unlink(pasta_uploads() . '/' . $nome);
    }
}
