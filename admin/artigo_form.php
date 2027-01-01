<?php
define('VYNILICA', true);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/upload.php';

exigir_admin();

// Sem id = criar; com id = editar
$id      = filter_var($_GET['id'] ?? '', FILTER_VALIDATE_INT);
$editar  = ($id !== false && $id > 0);
$artigo  = $editar ? artigo_para_edicao($pdo, $id) : null;

if ($editar && $artigo === null) {
    http_response_code(404);
    exit('Vinil não encontrado.');
}
// Cada vinil é único: depois de reservado ou vendido já não se altera
$bloqueado = $artigo !== null && $artigo['disponibilidade'] !== 'disponivel';

$categorias    = categorias_todas($pdo);
$idsCategorias = array_map('intval', array_column($categorias, 'id'));
$conservacoes  = ['Mint', 'Near Mint', 'Very Good Plus', 'Very Good', 'Good'];

$v = [   // valores mostrados no formulário
    'titulo'       => $artigo['titulo'] ?? '',
    'artista'      => $artigo['artista'] ?? '',
    'ano_edicao'   => (string) ($artigo['ano_edicao'] ?? ''),
    'categoria_id' => (string) ($artigo['categoria_id'] ?? ''),
    'descricao'    => $artigo['descricao'] ?? '',
    'preco'        => isset($artigo['preco']) ? number_format((float) $artigo['preco'], 2, ',', '') : '',
    'conservacao'  => $artigo['conservacao'] ?? '',
];
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$bloqueado) {
    exigir_csrf();

    $v['titulo']       = limpar_texto(post('titulo'));
    $v['artista']      = limpar_texto(post('artista'));
    $v['ano_edicao']   = trim(post('ano_edicao'));
    $v['categoria_id'] = trim(post('categoria_id'));
    $v['descricao']    = trim(post('descricao'));
    $v['preco']        = trim(post('preco'));
    $v['conservacao']  = post('conservacao');

    // ---- Validação no servidor ----
    if ($v['titulo'] === '' || mb_strlen($v['titulo']) > 120) {
        $erros[] = 'O título é obrigatório (máximo 120 caracteres).';
    }
    if ($v['artista'] === '' || mb_strlen($v['artista']) > 100) {
        $erros[] = 'O artista é obrigatório (máximo 100 caracteres).';
    }
    $ano = null;
    if ($v['ano_edicao'] !== '') {
        $anoInt = filter_var($v['ano_edicao'], FILTER_VALIDATE_INT);
        if ($anoInt === false || $anoInt < 1900 || $anoInt > (int) date('Y') + 1) {
            $erros[] = 'O ano de edição tem de estar entre 1900 e o ano atual.';
        } else {
            $ano = $anoInt;
        }
    }
    $categoriaId = filter_var($v['categoria_id'], FILTER_VALIDATE_INT);
    if ($categoriaId === false || !in_array($categoriaId, $idsCategorias, true)) {
        $erros[] = 'Escolhe um género válido.';
    }
    if (mb_strlen($v['descricao']) > 2000) {
        $erros[] = 'A descrição não pode ter mais de 2000 caracteres.';
    }
    $preco = str_replace(',', '.', $v['preco']);   // aceita 12,50 e 12.50
    if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $preco) || (float) $preco <= 0) {
        $erros[] = 'O preço tem de ser um valor positivo, por exemplo 85,50.';
    }
    if (!in_array($v['conservacao'], $conservacoes, true)) {
        $erros[] = 'Escolhe um estado de conservação válido.';
    }

    // ---- Imagem (só se o resto estiver certo, para não deixar ficheiros órfãos) ----
    $imagemAtual = $artigo['imagem'] ?? null;
    $imagemFinal = $imagemAtual;
    $imagemNova  = null;
    if (!$erros) {
        $r = guardar_imagem($_FILES['imagem'] ?? null);
        if (isset($r['erro'])) {
            $erros[] = $r['erro'];
        } elseif ($r['nome'] !== null) {
            $imagemNova  = $r['nome'];
            $imagemFinal = $imagemNova;
        } elseif (post('remover_imagem') === '1') {
            $imagemFinal = null;
        }
    }

    // ---- Gravar ----
    if (!$erros) {
        $dados = [
            'categoria_id' => $categoriaId,
            'titulo'       => $v['titulo'],
            'artista'      => $v['artista'],
            'ano_edicao'   => $ano,
            'descricao'    => $v['descricao'] === '' ? null : $v['descricao'],
            'preco'        => number_format((float) $preco, 2, '.', ''),
            'conservacao'  => $v['conservacao'],
            'imagem'       => $imagemFinal,
        ];
        try {
            if ($editar) {
                artigo_atualizar($pdo, (int) $id, $dados);
                if ($imagemFinal !== $imagemAtual) {
                    apagar_imagem($imagemAtual);   // a imagem antiga deixa de ser precisa
                }
                flash_definir('sucesso', 'Vinil atualizado.');
            } else {
                artigo_criar($pdo, $dados);
                flash_definir('sucesso', 'Vinil criado.');
            }
            redirecionar('admin/artigos.php');
        } catch (PDOException $ex) {
            apagar_imagem($imagemNova);   // não deixar a imagem nova sem vinil
            error_log('Erro ao gravar o vinil: ' . $ex->getMessage());
            $erros[] = 'Não foi possível gravar o vinil. Tenta novamente.';
        }
    }
}

$titulo_pagina = $editar ? 'Editar vinil' : 'Novo vinil';
require __DIR__ . '/../includes/cabecalho.php';
?>
<p class="eyebrow">Administração</p>
<h1><?= $editar ? 'Editar vinil' : 'Novo vinil' ?></h1>
<?= menu_admin('vinis') ?>

<section class="cartao formulario-largo">
    <?php if ($bloqueado): ?>
        <div class="flash flash-info">Este vinil está <?= e(mb_strtolower(rotulo_disponibilidade($artigo['disponibilidade']))) ?> e já não pode ser alterado.</div>
        <a class="botao" href="<?= e(url('admin/artigos.php')) ?>">Voltar</a>
    <?php else: ?>
        <?php if ($erros): ?>
            <div class="flash flash-erro">
                <ul><?php foreach ($erros as $erro): ?><li><?= e($erro) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data"
            action="<?= e(url('admin/artigo_form.php' . ($editar ? '?id=' . (int) $id : ''))) ?>">
            <?= csrf_campo() ?>

            <label for="titulo">Título</label>
            <input type="text" id="titulo" name="titulo" maxlength="120" required value="<?= e($v['titulo']) ?>">

            <label for="artista">Artista</label>
            <input type="text" id="artista" name="artista" maxlength="100" required value="<?= e($v['artista']) ?>">

            <div class="linha-campos">
                <div>
                    <label for="ano_edicao">Ano de edição</label>
                    <input type="number" id="ano_edicao" name="ano_edicao" min="1900" max="<?= (int) date('Y') + 1 ?>" value="<?= e($v['ano_edicao']) ?>">
                </div>
                <div>
                    <label for="preco">Preço (€)</label>
                    <input type="text" id="preco" name="preco" inputmode="decimal" required placeholder="85,50" value="<?= e($v['preco']) ?>">
                </div>
            </div>

            <div class="linha-campos">
                <div>
                    <label for="categoria_id">Género</label>
                    <select id="categoria_id" name="categoria_id" required>
                        <option value="">Escolhe…</option>
                        <?php foreach ($categorias as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= $v['categoria_id'] === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="conservacao">Estado de conservação</label>
                    <select id="conservacao" name="conservacao" required>
                        <option value="">Escolhe…</option>
                        <?php foreach ($conservacoes as $c): ?>
                            <option value="<?= e($c) ?>" <?= $v['conservacao'] === $c ? ' selected' : '' ?>><?= e($c) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <label for="descricao">Descrição</label>
            <textarea id="descricao" name="descricao" rows="4" maxlength="2000"><?= e($v['descricao']) ?></textarea>

            <label for="imagem">Imagem (JPG, PNG ou WebP, até 2 MB)</label>
            <?php if (!empty($artigo['imagem'])): ?>
                <div class="imagem-atual"><?= capa_vinil($artigo) ?></div>
                <label class="opcao"><input type="checkbox" name="remover_imagem" value="1"> Remover a imagem atual</label>
            <?php endif; ?>
            <input type="file" id="imagem" name="imagem" accept="image/jpeg,image/png,image/webp">

            <button type="submit" class="botao-largo"><?= $editar ? 'Guardar alterações' : 'Criar vinil' ?></button>
        </form>
        <p class="nota"><a href="<?= e(url('admin/artigos.php')) ?>">&larr; Voltar à lista</a></p>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../includes/rodape.php'; ?>