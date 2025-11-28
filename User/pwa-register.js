(function registerServiceWorker() {
  if (!('serviceWorker' in navigator)) {
    return;
  }

  window.addEventListener('load', function () {
    navigator.serviceWorker
      .register('service-worker.js')
      .then(function (registration) {
        console.log('[PWA] Service worker registered with scope:', registration.scope);
      })
      .catch(function (error) {
        console.error('[PWA] Service worker registration failed:', error);
      });
  });
})();

