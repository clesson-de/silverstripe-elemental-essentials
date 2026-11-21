(function () {
  'use strict';

  const motion = window.matchMedia('(prefers-reduced-motion: reduce)');

  function playbackError(video, error) {
    // Pausing or closing a dialog can abort an outstanding play request.
    if (error.name === 'AbortError' && video.paused) {
      return;
    }
    video.controls = true;
    const element = video.closest('.ee');
    const status = element.querySelector('[data-ee-status]');
    if (status) {
      status.textContent = element.dataset.eePlayError;
    }
  }

  function play(video) {
    const status = video.closest('.ee').querySelector('[data-ee-status]');
    if (status) {
      status.textContent = '';
    }
    return video.play().catch((error) => playbackError(video, error));
  }

  function prepareDialog(trigger) {
    const dialog = document.getElementById(trigger.dataset.eeDialog);
    if (!dialog || typeof dialog.showModal !== 'function') {
      return;
    }
    const button = document.createElement('button');
    button.type = 'button';
    button.className = trigger.className;
    button.setAttribute('aria-label', trigger.getAttribute('aria-label'));
    button.setAttribute('aria-haspopup', 'dialog');
    button.setAttribute('aria-controls', dialog.id);
    button.append(...trigger.childNodes);
    trigger.replaceWith(button);

    button.addEventListener('click', () => {
      dialog.querySelectorAll('[data-ee-src]').forEach((media) => {
        if (!media.getAttribute('src')) {
          media.src = media.dataset.eeSrc;
        }
      });
      dialog.showModal();
      const video = dialog.querySelector('video');
      if (video) {
        play(video);
      }
    });
    dialog.querySelector('[data-ee-close]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
      const rect = dialog.getBoundingClientRect();
      if (event.target === dialog && (
        event.clientX < rect.left || event.clientX > rect.right ||
        event.clientY < rect.top || event.clientY > rect.bottom
      )) {
        dialog.close();
      }
    });
    dialog.addEventListener('close', () => {
      dialog.querySelectorAll('video').forEach((video) => {
        video.pause();
        video.currentTime = 0;
      });
      button.focus();
    });
  }

  function prepareDecorative(video) {
    const button = video.closest('.ee').querySelector('[data-ee-playback]');
    video.controls = false;
    video.muted = true;
    button.hidden = false;
    const updateLabel = () => {
      button.textContent = video.paused ? button.dataset.eePlay : button.dataset.eePause;
    };
    button.addEventListener('click', () => {
      if (video.paused) {
        play(video);
      } else {
        video.pause();
      }
    });
    video.addEventListener('play', updateLabel);
    video.addEventListener('pause', updateLabel);
    video.addEventListener('error', () => {
      playbackError(video, { name: 'MediaError' });
    });
    motion.addEventListener('change', (event) => {
      if (event.matches) {
        video.pause();
      }
    });
    updateLabel();
    if (!motion.matches) {
      play(video);
    }
  }

  function initialise() {
    document.querySelectorAll('[data-ee-dialog]').forEach(prepareDialog);
    document.querySelectorAll('[data-ee-decorative]').forEach(prepareDecorative);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initialise, { once: true });
  } else {
    initialise();
  }

})();
