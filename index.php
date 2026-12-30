<?php
define('VYNILICA', true);
require_once __DIR__ . '/includes/init.php';

$destaques = artigos_destaque($pdo, 5);

$titulo_pagina = 'Início';
require __DIR__ . '/includes/cabecalho.php';
?>
<section class="hero">
    <div class="hero-texto">
        <p class="eyebrow">Acervo de vinis raros</p>
        <h1>Bem-vindo à Vynilica</h1>
        <p class="hero-sub">Aqui podes mergulhar no mundo dos vinis clássicos e inesquecíveis.</p>
        <div class="hero-acoes">
            <a class="botao" href="#destaques">Ver raridades</a>
            <a class="botao botao-secundario" href="<?= e(url('catalogo.php')) ?>">Explorar catálogo</a>
            <?php if (!esta_autenticado()): ?>
                <a class="botao botao-secundario" href="<?= e(url('registo.php')) ?>">Criar conta</a>
            <?php endif; ?>
        </div>
    </div>
    <div class="hero-disco" aria-hidden="true"></div>
</section>

<section id="destaques" class="destaques">
    <p class="eyebrow">Em destaque</p>
    <h2>Raridades do acervo</h2>

    <?php if ($destaques): ?>
        <div class="carrossel" data-carrossel tabindex="0" aria-roledescription="carrossel" aria-label="Vinis raros em destaque">
            <div class="carrossel-pista">
                <?php foreach ($destaques as $i => $a): ?>
                    <article class="slide" aria-roledescription="slide" aria-label="<?= $i + 1 ?> de <?= count($destaques) ?>">
                        <div class="slide-capa"><?= capa_vinil($a) ?></div>
                        <div class="slide-info">
                            <span class="selo">Raridade</span>
                            <h3><a class="link-titulo" href="<?= e(url('artigo.php?id=' . (int) $a['id'])) ?>"><?= e($a['titulo']) ?></a></h3>
                            <p class="slide-artista">
                                <?= e($a['artista']) ?><?php if ($a['ano_edicao']): ?> · <?= (int) $a['ano_edicao'] ?><?php endif; ?>
                            </p>
                            <p class="slide-detalhes">Estado: <?= e($a['conservacao']) ?></p>
                            <p class="slide-preco"><?= e(formatar_preco($a['preco'])) ?></p>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <div class="carrossel-controlos">
                <button type="button" class="seta" data-anterior aria-label="Vinil anterior">&#8592;</button>
                <div class="carrossel-pontos"></div>
                <button type="button" class="seta" data-seguinte aria-label="Vinil seguinte">&#8594;</button>
                <button type="button" class="pausa" data-pausa aria-pressed="false">Pausar</button>
            </div>
        </div>
    <?php else: ?>
        <p class="nota">Ainda não há vinis em destaque. Volta em breve.</p>
    <?php endif; ?>
</section>

<section class="pilares">
    <article class="pilar">
        <h3>Uma cópia de cada</h3>
        <p>Cada vinil é único: quando alguém o reserva, deixa de estar disponível para os outros.</p>
    </article>
    <article class="pilar">
        <h3>Estado à vista</h3>
        <p>De Mint a Good, cada disco indica o seu estado de conservação, para saberes o que levas.</p>
    </article>
    <article class="pilar">
        <h3>Clássicos com história</h3>
        <p>Primeiras edições, prensagens limitadas e discos que marcaram várias gerações.</p>
    </article>
</section>
<?php require __DIR__ . '/includes/rodape.php'; ?>