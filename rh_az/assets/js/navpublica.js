/* Menu recolhível da barra pública: abre/fecha com animação (botão, clique fora, Esc) */
(function () {
    var barra = document.querySelector('.navbar-publica');
    if (!barra) return;
    var botao = barra.querySelector('.np-toggle');
    var menu = barra.querySelector('.np-menu');
    var fundo = document.querySelector('.np-fundo');
    if (!botao || !menu) return;

    function aberto() { return barra.classList.contains('np-aberto'); }
    function definir(abrir) {
        barra.classList.toggle('np-aberto', abrir);
        if (fundo) fundo.classList.toggle('np-visivel', abrir);
        botao.setAttribute('aria-expanded', abrir ? 'true' : 'false');
        botao.setAttribute('aria-label', abrir ? 'Fechar menu' : 'Abrir menu');
    }

    botao.addEventListener('click', function (ev) { ev.stopPropagation(); definir(!aberto()); });
    if (fundo) fundo.addEventListener('click', function () { definir(false); });
    document.addEventListener('click', function (ev) {
        if (aberto() && !menu.contains(ev.target) && !botao.contains(ev.target)) definir(false);
    });
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && aberto()) { definir(false); botao.focus(); }
    });
    menu.addEventListener('click', function (ev) { if (ev.target.closest('a')) definir(false); });
})();
