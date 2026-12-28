let revealObserver = null;
let activeThemeTransitions = 0;

function initScrollReveal() {
    if (revealObserver) {
        revealObserver.disconnect();
        revealObserver = null;
    }

    const targets = document.querySelectorAll(".rihlah-reveal");
    if (targets.length === 0) return;

    const prefersReduced = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;
    if (prefersReduced || !("IntersectionObserver" in window)) {
        targets.forEach((el) => el.classList.add("is-visible"));
        return;
    }

    document.documentElement.classList.add("rihlah-motion");

    revealObserver = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add("is-visible");
                    revealObserver?.unobserve(entry.target);
                }
            });
        },
        {
            rootMargin: "0px 0px -40px 0px",
            threshold: 0.01,
        },
    );

    targets.forEach((el) => {
        if (el.classList.contains("is-visible")) return;
        const rect = el.getBoundingClientRect();
        if (rect.top < window.innerHeight * 0.95 && rect.bottom > 0) {
            el.classList.add("is-visible");
            return;
        }
        revealObserver.observe(el);
    });
}

// Cross-fade halus saat ganti tema Light / Dark / System
window.rihlahTransition = (callback) => {
    const prefersReduced = window.matchMedia(
        "(prefers-reduced-motion: reduce)",
    ).matches;
    if (!document.startViewTransition || prefersReduced) {
        callback();
        return;
    }

    activeThemeTransitions += 1;
    document.documentElement.classList.add("rihlah-theme-switching");

    const transition = document.startViewTransition(async () => {
        callback();
        await new Promise((resolve) => requestAnimationFrame(() => resolve()));
    });

    transition.finished.finally(() => {
        activeThemeTransitions = Math.max(0, activeThemeTransitions - 1);
        if (activeThemeTransitions === 0) {
            document.documentElement.classList.remove("rihlah-theme-switching");
        }
    });
};

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initScrollReveal, {
        once: true,
    });
} else {
    initScrollReveal();
}

document.addEventListener("livewire:navigated", () => {
    initScrollReveal();
});
