/* SplitView — painel de navegação recolhível (compacto/expandido) + gaveta em telemóvel */
(function () {
    var layout = document.querySelector('.layout');
    if (!layout) return;
    var CHAVE = 'rhaz_splitview';
    var movel = window.matchMedia('(max-width: 900px)');
    var botao = document.querySelector('.sv-toggle');

    // Restaura o último estado antes de pintar (evita "salto" ao mudar de página)
    try { if (!movel.matches && localStorage.getItem(CHAVE) === 'compacto') layout.classList.add('sv-compacto'); } catch (e) {}

    var fundo = document.createElement('div');
    fundo.className = 'sv-fundo';
    layout.appendChild(fundo);

    var abrirMovel = document.createElement('button');
    abrirMovel.type = 'button';
    abrirMovel.className = 'sv-movel';
    abrirMovel.setAttribute('aria-label', 'Abrir menu');
    abrirMovel.innerHTML = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M4 6h16M4 12h16M4 18h16"/></svg>';
    document.body.appendChild(abrirMovel);

    function expandido() {
        return movel.matches ? layout.classList.contains('sv-aberto') : !layout.classList.contains('sv-compacto');
    }
    function atualizar() { if (botao) botao.setAttribute('aria-expanded', expandido() ? 'true' : 'false'); }
    function fechar() { layout.classList.remove('sv-aberto'); atualizar(); }
    function alternar() {
        if (movel.matches) {
            layout.classList.toggle('sv-aberto');
        } else {
            var compacto = layout.classList.toggle('sv-compacto');
            try { localStorage.setItem(CHAVE, compacto ? 'compacto' : 'expandido'); } catch (e) {}
        }
        atualizar();
    }

    if (botao) botao.addEventListener('click', alternar);
    abrirMovel.addEventListener('click', alternar);
    fundo.addEventListener('click', fechar);
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape') fechar();
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'b') { ev.preventDefault(); alternar(); }   // atalho Ctrl+B
    });
    if (movel.addEventListener) movel.addEventListener('change', fechar);
    atualizar();
})();
