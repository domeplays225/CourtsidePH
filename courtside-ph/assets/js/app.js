
document.querySelectorAll('[data-confirm]').forEach(function (el) {
  el.addEventListener('click', function (event) {
    if (!confirm(el.dataset.confirm)) event.preventDefault();
  });
});

document.querySelectorAll('.booking-form').forEach(function (form) {
  const boxes = Array.from(form.querySelectorAll('input[name="hours[]"]'));
  const button = form.querySelector('button[type="submit"]');
  const summary = form.querySelector('.summary');
  function update() {
    const hours = boxes.filter(b => b.checked).map(b => Number(b.value));
    const inRow = hours.every((h, i) => i === 0 || h === hours[i - 1] + 1);
    button.disabled = hours.length === 0 || !inRow;
    if (!hours.length) summary.textContent = 'Select one or more hours.';
    else if (!inRow) summary.textContent = 'Please select back-to-back hours.';
    else summary.textContent = hours.length + ' hour(s): PHP ' + (hours.length * Number(form.dataset.rate)).toFixed(2);
  }
  boxes.forEach(b => b.addEventListener('change', update));
  update();
});

const slotSelect = document.querySelector('#slots');
if (slotSelect) {
  const holder = document.querySelector('#guests');
  const update = function () {
    holder.innerHTML = '';
    for (let i = 2; i <= Number(slotSelect.value); i++) {
      const input = document.createElement('input');
      input.name = 'guests[]';
      input.className = 'form-control mb-2';
      input.placeholder = 'Name of player ' + i;
      input.maxLength = 100;
      input.required = true;
      holder.appendChild(input);
    }
  };
  slotSelect.addEventListener('change', update);
  update();
}

document.querySelectorAll('[data-autosubmit]').forEach(function (el) {
  el.addEventListener('change', () => el.form.submit());
});

// Home page video: visitors can only play or pause it
const videoBox = document.querySelector('.video-box');
if (videoBox) {
  const toggle = videoBox.querySelector('.video-toggle');
  const cover = videoBox.querySelector('.video-cover');
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  let player;

  // YouTube calls this function after its player script has loaded
  window.onYouTubeIframeAPIReady = function () {
    player = new YT.Player('home-video', {
      host: 'https://www.youtube-nocookie.com',
      videoId: videoBox.dataset.video,
      playerVars: { controls: 0, disablekb: 1, fs: 0, rel: 0, playsinline: 1, iv_load_policy: 3 },
      events: {
        onReady: function (event) {
          event.target.getIframe().tabIndex = -1;
          toggle.disabled = cover.disabled = false;
          event.target.mute(); // browsers only autoplay muted videos
          if (!reduceMotion) event.target.playVideo();
        },
        onStateChange: function (event) {
          // Start over at the end so YouTube's end screen does not stay up
          if (event.data === YT.PlayerState.ENDED) event.target.playVideo();
          toggle.textContent = event.data === YT.PlayerState.PLAYING ? 'Pause' : 'Play';
        },
        onError: function () {
          videoBox.querySelector('.video-frame').hidden = true;
          toggle.outerHTML = '<p class="text-muted">The video is unavailable right now.</p>';
        }
      }
    });
  };

  function playOrPause() {
    if (player.getPlayerState() === YT.PlayerState.PLAYING) player.pauseVideo();
    else player.playVideo();
  }
  toggle.addEventListener('click', playOrPause);
  cover.addEventListener('click', playOrPause);

  const script = document.createElement('script');
  script.src = 'https://www.youtube.com/iframe_api';
  document.body.appendChild(script);
}
