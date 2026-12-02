import Alpine from '@alpinejs/csp';

Alpine.data('drawer', () => ({
    show() {
        this.$refs.dialog.showModal();
    },
    close() {
        this.$refs.dialog.close();
    },
}));
Alpine.start();
