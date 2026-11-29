(() => {
  'use strict';

  const SOUND_URL = '/assets/sounds/button-click.wav';
  const pool = [];
  const POOL_SIZE = 5;

  // Preload multiple audio players
  for (let i = 0; i < POOL_SIZE; i++) {
    const audio = new Audio(SOUND_URL);
    audio.preload = 'auto';
    audio.volume = 1;
    audio.load();
    pool.push(audio);
  }

  let playerIndex = 0;

  document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;

    const control = target.closest(
      'button, a, [role="button"], [onclick], ' +
      'input[type="button"], input[type="submit"], input[type="reset"], ' +
      'summary, label, .btn, .pdf-button, .hero-button, ' +
      '.theme-toggle, .menu-toggle, .thumb'
    );

    if (!control || control.disabled) return;
    if (control.getAttribute('aria-disabled') === 'true') return;

    const audio = pool[playerIndex];
    playerIndex = (playerIndex + 1) % POOL_SIZE;

    try {
      audio.pause();
      audio.currentTime = 0;

      const playback = audio.play();
      if (playback) {
        playback.catch(error =>
          console.warn('Click sound playback error:', error)
        );
      }
    } catch (error) {
      console.warn('Click sound error:', error);
    }
  }, true);
})();
