<script src="https://cdn.jsdelivr.net/npm/lenis@1.3.4/dist/lenis.min.js" data-navigate-once></script>
<script data-navigate-once>
(() => {
    if (window.rihlahMotion || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    window.rihlahMotion = true;
    const ease = 'cubic-bezier(.16,1,.3,1)';
    let lenis, seen = new WeakSet();
    if (window.Lenis && !document.querySelector('[data-sidebar]')) {
        lenis = new Lenis({ autoRaf: true, lerp: .09, anchors: true, allowNestedScroll: true });
    }
    const io = new IntersectionObserver(es => es.filter(e => e.isIntersecting).forEach((e, i) => {
        io.unobserve(e.target);
        e.target.animate([{ opacity: 0, translate: '0 60px', scale: '.96' }, { opacity: 1, translate: '0 0', scale: '1' }],
            { duration: 1100, delay: i * 110, easing: ease, fill: 'backwards' });
    }), { threshold: .08 });
    const scan = () => document.querySelectorAll('main h2, main [wire\\:key^="pkg-"], main .rounded-2xl, [wire\\:key^="dest-"], main tbody tr, main dl > div')
        .forEach(el => { if (!seen.has(el)) { seen.add(el); io.observe(el); } });
    const bar = () => {
        const max = document.documentElement.scrollHeight - innerHeight;
        document.documentElement.style.setProperty('--p', max > 0 ? scrollY / max : 0);
        document.documentElement.style.setProperty('--y', Math.min(scrollY, innerHeight) + 'px');
    };
    addEventListener('scroll', bar, { passive: true });
    document.addEventListener('livewire:navigated', () => {
        lenis?.resize(); scan(); bar();
        document.querySelector('main')?.animate([{ opacity: 0 }, { opacity: 1 }], { duration: 600, easing: ease });
    });
    document.addEventListener('DOMContentLoaded', scan);
})();
</script>
