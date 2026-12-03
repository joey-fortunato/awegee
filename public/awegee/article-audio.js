(() => {
  const player = document.querySelector('[data-article-audio]');
  const speech = window.speechSynthesis;
  if (!player || !speech || !window.SpeechSynthesisUtterance || !Intl.Segmenter) return;

  const article = player.closest('[data-article]');
  const language = article.lang === 'en' ? 'en-GB' : 'pt-PT';
  const english = language === 'en-GB';
  const play = player.querySelector('[data-audio-play]');
  const playIcon = player.querySelector('[data-audio-icon="play"]');
  const pauseIcon = player.querySelector('[data-audio-icon="pause"]');
  const range = player.querySelector('[data-audio-position]');
  const elapsed = player.querySelector('[data-audio-time]');
  const total = player.querySelector('[data-audio-duration]');
  const status = player.querySelector('[data-audio-status]');
  const labelPlay = play.getAttribute('aria-label');
  const labelPause = english ? 'Pause narration' : 'Pausar narração';
  const unavailable = english ? 'A local English voice is unavailable on this device.' : 'Não está disponível uma voz local em português neste dispositivo.';
  const text = [...article.querySelectorAll('.article-heading h1, [data-reading-body] :is(p,h2,h3,li,blockquote)')]
    .map((node) => node.textContent.trim()).filter(Boolean).join('\n');
  if (!text) return;

  const sentences = [...new Intl.Segmenter(language, { granularity: 'sentence' }).segment(text)];
  const duration = Math.max(1, Math.round(Number(player.dataset.seconds) * 1.2));
  const formatTime = (seconds) => [Math.floor(seconds / 60), seconds % 60]
    .map((part) => String(part).padStart(2, '0')).join(':');
  let position = 0;
  let current;
  let playing = false;

  function setPlaying(value) {
    playing = value;
    playIcon.hidden = value;
    pauseIcon.hidden = !value;
    play.setAttribute('aria-label', value ? labelPause : labelPlay);
  }

  function showPosition(seconds) {
    range.value = String(seconds);
    elapsed.textContent = formatTime(seconds);
    range.style.setProperty('--audio-progress', `${seconds * 100 / duration}%`);
    range.setAttribute('aria-valuetext', formatTime(seconds));
  }

  function stop() {
    if (current) {
      current = null;
      speech.cancel();
    }
    setPlaying(false);
  }

  function speak(index, voice) {
    if (index >= sentences.length) {
      current = null;
      position = text.length;
      showPosition(duration);
      setPlaying(false);
      return;
    }
    const sentence = sentences[index];
    const utterance = new SpeechSynthesisUtterance(sentence.segment);
    utterance.lang = voice.lang;
    utterance.voice = voice;
    utterance.onboundary = ({ charIndex }) => {
      if (current !== utterance) return;
      position = sentence.index + charIndex;
      showPosition(Math.min(duration, Math.floor(position * duration / text.length)));
    };
    utterance.onend = () => {
      if (current !== utterance) return;
      position = sentence.index + sentence.segment.length;
      showPosition(Math.floor(position * duration / text.length));
      speak(index + 1, voice);
    };
    utterance.onerror = () => {
      if (current !== utterance) return;
      current = null;
      setPlaying(false);
      status.textContent = english ? 'Narration could not be played.' : 'Não foi possível reproduzir a narração.';
    };
    current = utterance;
    speech.speak(utterance);
  }

  function start() {
    const voices = speech.getVoices().filter(({ lang, localService }) => localService && lang.toLowerCase().startsWith(language.slice(0, 2)));
    const voice = voices.find(({ lang }) => lang.toLowerCase() === language.toLowerCase()) || voices[0];
    if (!voice) { status.textContent = unavailable; return; }
    if (position >= text.length) position = 0;
    const index = sentences.findLastIndex((sentence) => sentence.index <= position);
    status.textContent = '';
    setPlaying(true);
    if (speech.paused) speech.resume();
    speak(Math.max(index, 0), voice);
  }

  play.addEventListener('click', () => {
    if (!current) { start(); return; }
    if (playing) speech.pause();
    else speech.resume();
    setPlaying(!playing);
  });
  range.addEventListener('input', () => showPosition(Number(range.value)));
  range.addEventListener('change', () => {
    const wasPlaying = playing;
    position = Math.round(Number(range.value) * text.length / duration);
    stop();
    if (wasPlaying) start();
  });
  window.addEventListener('pagehide', stop);
  range.max = String(duration);
  total.textContent = '≈ ' + formatTime(duration);
  showPosition(0);
  player.hidden = false;
})();
