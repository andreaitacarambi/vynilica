<?php
define('VYNILICA', true);
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/admin.php';

exigir_admin();

$estados = ['pendente', 'paga', 'falhada', 'expirada'];
$filtro  = $_GET['estado'] ?? '';
$filtro  = (is_string($filtro) && in_array($filtro, $estados, true)) ? $filtro : null;   // só valores conhecidos

$encomendas = encomendas_admin_lista($pdo, $filtro);

$titulo_pagina = 'Encomendas';
require __DIR__ . '/../includes/cabecalho.php';
?>
<p class="eyebrow">Administração</p>
<h1>Encomendas</h1>
<?= menu_admin('encomendas') ?>

<form class="filtro" method="get" action="<?= e(url('admin/encomendas.php')) ?>">
    <label for="estado">Estado</label>
    <select id="estado" name="estado">
        <option value="">Todos</option>
        <?php foreach ($estados as $est): ?>
            <option value="<?= e($est) ?>" <?= $filtro === $est ? ' selected' : '' ?>><?= e(rotulo_estado_encomenda($est)) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="botao-filtro">Filtrar</button>
</form>

<?php if ($encomendas): ?>
    <div class="tabela-rolar">
        <table class="tabela">
            <thead>
                <tr>
                    <th>N.º</th>
                    <th>Cliente</th>
                    <th>Vinis</th>
                    <th>Total</th>
                    <th>Estado</th>
                    <th>Data</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($encomendas as $enc): ?>
                    <tr>
                        <td>#<?= (int) $enc['id'] ?></td>
                        <td><?= e($enc['nome']) ?><br><small><?= e($enc['email']) ?></small></td>
                        <td><?= e($enc['vinis'] ?? '—') ?><br><small><?= e($enc['morada_envio']) ?></small></td>
                        <td><?= e(formatar_preco($enc['total'])) ?></td>
                        <td><span class="etiqueta etiqueta-<?= $enc['estado'] === 'paga' ? 'disponivel' : ($enc['estado'] === 'pendente' ? 'reservado' : 'vendido') ?>"><?= e(rotulo_estado_encomenda($enc['estado'])) ?></span></td>
                        <td><?= e(date('d/m/Y H:i', strtotime($enc['criado_em']))) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="nota">Não há encomendas<?= $filtro ? ' neste estado' : '' ?>.</p>
<?php endif; ?>
<?php require __DIR__ . '/../includes/rodape.php'; ?>