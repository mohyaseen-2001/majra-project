const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

function motionEnabled() {
    return !reducedMotion.matches && document.documentElement.dataset.weatherMotion !== 'paused';
}

const atlas = document.querySelector('[data-atlas-motion]');
const mapPanel = document.querySelector('[data-map-detail]');

if (atlas || mapPanel) {
    if (atlas && motionEnabled()) {
        import('motion/mini').then(({ animate }) => {
            if (motionEnabled()) animate(atlas, { transform: ['translateY(7px)', 'translateY(0)'] }, { duration: .36 });
        });
    }
    if (mapPanel) mapPanel.addEventListener('majra:map-selection', () => {
        if (!motionEnabled()) return;
        import('motion/mini').then(({ animate }) => {
            if (motionEnabled()) animate(mapPanel, { opacity: [.8, 1], transform: ['translateY(4px)', 'translateY(0)'] }, { duration: .18 });
        });
    });
}
