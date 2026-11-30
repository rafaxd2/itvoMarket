document.body.classList.add('iv-js');

const elementosReveal = document.querySelectorAll('.iv-seller-page .reveal');
const movimientoReducido = window.matchMedia('(prefers-reduced-motion: reduce)');

const tarjetasAccion = document.querySelectorAll('.iv-action-grid .iv-action-card');
tarjetasAccion.forEach((tarjeta, indice) => {
    tarjeta.style.setProperty('--iv-delay', `${indice * 120}ms`);
});

if (movimientoReducido.matches || !('IntersectionObserver' in window)) {
    elementosReveal.forEach((elemento) => {
        elemento.classList.add('reveal--visible');
    });
} else {
    const observadorReveal = new IntersectionObserver((entradas, observador) => {
        entradas.forEach((entrada) => {
            if (!entrada.isIntersecting) {
                return;
            }

            entrada.target.classList.add('reveal--visible');
            observador.unobserve(entrada.target);
        });
    }, {
        threshold: 0.12,
        rootMargin: '0px 0px -40px',
    });

    elementosReveal.forEach((elemento) => observadorReveal.observe(elemento));
}
