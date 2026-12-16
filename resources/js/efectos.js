// Efectos de desplazamiento del sitio: barra de progreso, aparición de secciones,
// iconos de fondo con parallax (scroll y mouse) y la figura de la portada.
const reducir = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const ICONOS = ['📐', '∑', 'π', '⚛️', '🧪', '💻', '📚', '✏️', '∫', '√', '🔬', '🧮', '💡', '📖', '∞', '🎯'];
let mx = 0;
let my = 0;

function construirDeco() {
    document.querySelectorAll('[data-deco]').forEach((contenedor) => {
        contenedor.innerHTML = '';
        const alto = contenedor.parentElement.offsetHeight;
        const n = Math.max(7, Math.round(alto / 150));
        let semilla = 7;
        const rnd = () => { const r = Math.sin(semilla++) * 10000; return r - Math.floor(r); };

        for (let i = 0; i < n; i++) {
            const e = document.createElement('div');
            e.className = 'di';
            e.dataset.sp = ((rnd() - 0.5) * 0.3).toFixed(3);
            e.dataset.d = (8 + rnd() * 28).toFixed(0);
            e.style.left = (2 + rnd() * 94) + '%';
            e.style.top = ((i + 0.4 + rnd() * 0.4) / n * 100) + '%';
            e.style.fontSize = (34 + Math.round(rnd() * 34)) + 'px';
            e.style.opacity = (0.16 + rnd() * 0.18).toFixed(2);
            const s = document.createElement('span');
            s.textContent = ICONOS[Math.floor(rnd() * ICONOS.length)];
            s.style.animationDelay = (-rnd() * 6).toFixed(1) + 's';
            e.appendChild(s);
            contenedor.appendChild(e);
        }
    });
}

function actualizar() {
    const y = window.scrollY;
    const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
    const p = Math.min(1, y / max);

    const barra = document.getElementById('progreso');
    if (barra) barra.style.width = (p * 100) + '%';

    if (reducir) return;

    document.querySelectorAll('[data-deco]').forEach((c) => {
        const desplazamiento = -c.parentElement.getBoundingClientRect().top;
        c.querySelectorAll('.di').forEach((e) => {
            const d = Number(e.dataset.d);
            const s = Number(e.dataset.sp);
            e.style.transform = `translate(${mx * d}px, ${desplazamiento * s + my * d}px)`;
        });
    });

    document.querySelectorAll('[data-blob]').forEach((b) => {
        b.style.transform = `translateY(${y * Number(b.dataset.blob)}px) rotate(${y * 0.05}deg)`;
    });

    const m = document.getElementById('mascota');
    if (m) {
        m.style.transform = `translate(${Math.sin(p * Math.PI * 6) * -140}px, ${Math.sin(p * Math.PI * 3) * 110}px) rotate(${p * 720}deg)`;
    }
}

function confeti() {
    const simbolos = ['🎉', '✨', '⭐', '🎊', '📚'];
    for (let i = 0; i < 36; i++) {
        const e = document.createElement('span');
        e.textContent = simbolos[i % simbolos.length];
        e.style.cssText = `position:fixed;top:-30px;left:${Math.random() * 100}vw;font-size:${18 + Math.random() * 18}px;z-index:60;pointer-events:none;`
            + `animation:confeti ${1.8 + Math.random() * 1.4}s ease-in ${Math.random() * 0.6}s forwards`;
        document.body.appendChild(e);
        setTimeout(() => e.remove(), 4200);
    }
}

function iniciar() {
    document.documentElement.classList.add('js');
    construirDeco();

    const observador = new IntersectionObserver((entradas) => {
        entradas.forEach((en) => {
            if (en.isIntersecting) {
                en.target.classList.add('visto');
                observador.unobserve(en.target);
            }
        });
    }, { threshold: 0.12 });

    document.querySelectorAll('.rv').forEach((e, i) => {
        if (e.dataset.retardo) e.style.transitionDelay = e.dataset.retardo + 'ms';
        observador.observe(e);
    });

    if (document.getElementById('confeti-disparar') && !reducir) confeti();

    const boton = document.getElementById('menu-boton');
    const menu = document.getElementById('menu-movil');
    if (boton && menu) {
        boton.addEventListener('click', () => {
            const abierto = menu.classList.toggle('hidden') === false;
            boton.setAttribute('aria-expanded', abierto ? 'true' : 'false');
            boton.setAttribute('aria-label', abierto ? 'Cerrar menú' : 'Abrir menú');
            boton.textContent = abierto ? '✕' : '☰';
        });
    }

    window.addEventListener('scroll', actualizar, { passive: true });
    window.addEventListener('mousemove', (e) => {
        mx = e.clientX / window.innerWidth - 0.5;
        my = e.clientY / window.innerHeight - 0.5;
        actualizar();
    }, { passive: true });
    window.addEventListener('load', () => { construirDeco(); actualizar(); });
    window.addEventListener('resize', () => { construirDeco(); actualizar(); });
    actualizar();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar);
else iniciar();
