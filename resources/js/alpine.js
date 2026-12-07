import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import persist from '@alpinejs/persist';

export function startAlpine() {
    Alpine.plugin(collapse);
    Alpine.plugin(persist);

    window.Alpine = Alpine;
    Alpine.start();
}
