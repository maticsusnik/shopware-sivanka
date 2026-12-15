const PluginManager = window.PluginManager;

PluginManager.register(
    'OwPopupBanner',
    () => import('./js/popup-banner.plugin'),
    '[data-ow-popup-banner]'
);

if (module.hot) {
    module.hot.accept();
}
