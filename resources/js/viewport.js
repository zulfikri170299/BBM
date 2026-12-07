const viewport = window.visualViewport;

if (viewport) {
    const supportsDynamicHeight = CSS.supports('height', '100dvh');
    const syncViewport = () => {
        // Pinch zoom should not resize panels or move them away from the user.
        if (Math.abs(viewport.scale - 1) > 0.01) return;

        const root = document.documentElement;
        const bottomInset = Math.max(0, root.clientHeight - viewport.height - viewport.offsetTop);
        root.style.setProperty('--visual-height', `${viewport.height}px`);
        root.style.setProperty('--keyboard-inset', `${bottomInset}px`);
        if (!supportsDynamicHeight) {
            root.style.setProperty('--bbm-viewport-height', `${viewport.height}px`);
        }
    };

    viewport.addEventListener('resize', syncViewport);
    viewport.addEventListener('scroll', syncViewport);
    window.addEventListener('resize', syncViewport);
    window.addEventListener('pageshow', syncViewport);
    syncViewport();
}
