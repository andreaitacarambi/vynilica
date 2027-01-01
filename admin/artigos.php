<?php
define('VYNILICA', true);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin.php';
require_once __DIR__ . '/../includes/upload.php';

exigir_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    exigir_csrf();

    $id = filter_var(post('id'), FILTER_VALIDATE_INT);
    if (post('acao') === 'eliminar' && $id !== false && $id > 0) {
        $artigo = artigo_para_edicao($pdo, $id);

        if ($artigo === null) {
            flash_definir('erro', 'Esse vinil não existe.');
        } elseif ($artigo['disponibilidade'] !== 'disponivel') {
            flash_definir('erro', 'Não se pode eliminar um vinil reservado ou vendido.');
        } elseif (artigo_tem_encomendas($pdo, $id)) {
            // Há histórico de encomendas (mesmo expiradas): eliminar apagaria esse registo
            flash_definir('erro', 'Este vinil já fez parte de encomendas e não pode ser eliminado.');
        } else {
            try {
                if (artigo_eliminar($pdo, $id)) {
                    apagar_imagem($artigo['imagem']);
                    flash_definir('sucesso', '«' . $artigo['titulo'] . '» foi eliminado.');
                } else {
                    flash_definir('erro', 'Não foi possível eliminar o vinil.');
                }
            } catch (PDOException $ex) {
                error_log('Erro ao eliminar o vinil: ' . $ex->getMessage());
                flash_definir('erro', 'Não foi possível eliminar o vinil.');
            }
        }
    }
    redirecionar('admin/artigos.php');
}

$artigos = artigos_admin_lista($pdo);

$titulo_pagina = 'Vinis';
require __DIR__ . '/../includes/cabecalho.php';
?>
<p class="eyebrow">Administração</p>
<h1>Vinis</h1>
<?= menu_admin('vinis') ?>

<p><a class="botao" href="<?= e(url('admin/artigo_form.php')) ?>">Novo vinil</a></p>

<?php if ($artigos): ?>
    <div class="tabela-rolar">
        <table class="tabela">
            <thead>
                <tr>
                    <th>Vinil</th>
                    <th>Género</th>
                    <th>Preço</th>
                    <th>Estado</th>
                    <th>Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($artigos as $a): ?>
                    <tr>
                        <td><strong><?= e($a['titulo']) ?></strong><br><small><?= e($a['artista']) ?> · <?= e($a['conservacao']) ?></small></td>
                        <td><?= e($a['categoria']) ?></td>
                        <td><?= e(formatar_preco($a['preco'])) ?></td>
                        <td><span class="etiqueta etiqueta-<?= e($a['disponibilidade']) ?>"><?= e(rotulo_disponibilidade($a['disponibilidade'])) ?></span></td>
                        <td class="acoes">
                            <a href="<?= e(url('artigo.php?id=' . (int) $a['id'])) ?>">Ver</a>
                            <?php if ($a['disponibilidade'] === 'disponivel'): ?>
                                <a href="<?= e(url('admin/artigo_form.php?id=' . (int) $a['id'])) ?>">Editar</a>
                                <form class="form-inline" method="post" action="<?= e(url('admin/artigos.php')) ?>"
                                    onsubmit="return confirm('Eliminar este vinil?');">
                                    <?= csrf_campo() ?>
                                    <input type="hidden" name="acao" value="eliminar">
                                    <input type="hidden" name="id" value="<?= (int) $a['id'] ?>">
                                    <button type="submit" class="botao-remover">Eliminar</button>
                                </form>
                            <?php else: ?>
                                <small class="nota">bloqueado</small>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="nota">Ainda não há vinis.</p>
<?php endif; ?>
<?php require __DIR__ . '/../includes/rodape.php'; ?>