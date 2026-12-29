
(function () {
    'use strict';

    var OLHO = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>';
    var OLHO_RISCADO = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18"/><path d="M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A16.8 16.8 0 0 0 2 12s3.6 7 10 7a10 10 0 0 0 4-.8"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>';

    /* ---- Botão para ver a palavra-passe ---- */
    document.querySelectorAll('.campo-password').forEach(function (campo) {
        var input = campo.querySelector('input');
        if (!input) { return; }

        var botao = document.createElement('button');
        botao.type = 'button';
        botao.className = 'btn-ver';
        botao.setAttribute('aria-label', 'Mostrar palavra-passe');
        botao.setAttribute('aria-pressed', 'false');
        botao.innerHTML = OLHO;

        botao.addEventListener('click', function () {
            var estavaVisivel = input.type === 'text';
            input.type = estavaVisivel ? 'password' : 'text';
            botao.setAttribute('aria-pressed', estavaVisivel ? 'false' : 'true');
            botao.setAttribute('aria-label', estavaVisivel ? 'Mostrar palavra-passe' : 'Ocultar palavra-passe');
            botao.innerHTML = estavaVisivel ? OLHO : OLHO_RISCADO;
        });

        campo.appendChild(botao);
    });

    /* ---- Carrossel ---- */
    document.querySelectorAll('[data-carrossel]').forEach(function (carrossel) {
        var pista    = carrossel.querySelector('.carrossel-pista');
        var slides   = Array.prototype.slice.call(carrossel.querySelectorAll('.slide'));
        var anterior = carrossel.querySelector('[data-anterior]');
        var seguinte = carrossel.querySelector('[data-seguinte]');
        var pausa    = carrossel.querySelector('[data-pausa]');
        var pontos   = carrossel.querySelector('.carrossel-pontos');
        var reduzir  = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var atual = 0, temporizador = null, emPausa = reduzir;   

        if (slides.length < 2) {
            carrossel.classList.add('carrossel-simples');
            if (slides[0]) { slides[0].classList.add('ativo'); }
            return;
        }

        var botoesPontos = slides.map(function (_, n) {
            var p = document.createElement('button');
            p.type = 'button';
            p.className = 'ponto';
            p.setAttribute('aria-label', 'Ir para o vinil ' + (n + 1));
            p.addEventListener('click', function () { ir(n); reiniciar(); });
            pontos.appendChild(p);
            return p;
        });

        function ir(n) {
            atual = (n + slides.length) % slides.length;
            pista.style.transform = 'translateX(' + (-100 * atual) + '%)';
            slides.forEach(function (s, i) {
                s.classList.toggle('ativo', i === atual);
                s.setAttribute('aria-hidden', i === atual ? 'false' : 'true');
            });
            botoesPontos.forEach(function (p, i) {
                p.classList.toggle('ativo', i === atual);
                p.setAttribute('aria-current', i === atual ? 'true' : 'false');
            });
        }

        function parar()    { if (temporizador) { clearInterval(temporizador); temporizador = null; } }
        function arrancar() { parar(); if (!emPausa) { temporizador = setInterval(function () { ir(atual + 1); }, 5500); } }
        function reiniciar() { arrancar(); }

        function atualizarBotaoPausa() {
            if (!pausa) { return; }
            pausa.setAttribute('aria-pressed', emPausa ? 'true' : 'false');
            pausa.textContent = emPausa ? 'Retomar' : 'Pausar';
        }

        anterior.addEventListener('click', function () { ir(atual - 1); reiniciar(); });
        seguinte.addEventListener('click', function () { ir(atual + 1); reiniciar(); });
        if (pausa) {
            pausa.addEventListener('click', function () { emPausa = !emPausa; atualizarBotaoPausa(); arrancar(); });
        }

        carrossel.addEventListener('mouseenter', parar);
        carrossel.addEventListener('mouseleave', arrancar);
        carrossel.addEventListener('focusin', parar);
        carrossel.addEventListener('focusout', arrancar);
        document.addEventListener('visibilitychange', function () { if (document.hidden) { parar(); } else { arrancar(); } });

        carrossel.addEventListener('keydown', function (ev) {
            if (ev.key === 'ArrowLeft')  { ir(atual - 1); reiniciar(); }
            if (ev.key === 'ArrowRight') { ir(atual + 1); reiniciar(); }
        });

        // Arrastar com o dedo (telemóvel)
        var inicioX = null;
        carrossel.addEventListener('pointerdown', function (ev) { inicioX = ev.clientX; });
        carrossel.addEventListener('pointerup', function (ev) {
            if (inicioX === null) { return; }
            var dx = ev.clientX - inicioX;
            inicioX = null;
            if (Math.abs(dx) > 50) { ir(atual + (dx < 0 ? 1 : -1)); reiniciar(); }
        });

        ir(0);
        atualizarBotaoPausa();
        arrancar();
    });
})();