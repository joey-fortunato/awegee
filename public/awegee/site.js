(() => {
  const root = document.body.dataset.root;
  const language = document.documentElement.lang;
  const useEnglish = language === 'en';
  const selector = (value) => document.querySelector(value);
  const header = selector('[data-header]');
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  const { gsap, ScrollTrigger, ScrollToPlugin } = window;
  const motion = gsap && ScrollTrigger ? gsap.matchMedia() : null;
  const shouldAnimate = () => Boolean(motion && !reducedMotion.matches);
  let overlayAnimation;
  if (ScrollToPlugin) gsap?.registerPlugin(ScrollToPlugin);

  const dialog = selector('#menu-painel');
  const menuToggle = selector('[data-menu-toggle]');
  const desktopMenu = window.matchMedia('(min-width: 1024px)');
  const pageSearch = selector('[data-full-search]');

  function animateMenu(opening, complete = () => {}) {
    overlayAnimation?.revert();
    if (!shouldAnimate()) { complete(); return; }
    const shifted = { x: 25, opacity: 0 };
    const normal = { x: 0, opacity: 1 };
    const timeline = gsap.timeline({ onComplete: complete, defaults: { duration: 0.24, ease: 'power2.out' } });
    timeline.fromTo(dialog, opening ? shifted : normal, opening ? normal : shifted);
    if (opening) timeline.from(dialog.querySelectorAll('.mobile-dialog-navigation a'), { x: 7, opacity: 0.65, stagger: 0.045 }, 0.04);
    overlayAnimation = timeline;
  }

  function openMenu() {
    menuToggle.setAttribute('aria-expanded', 'true');
    dialog.showModal();
    document.body.classList.add('dialog-open');
    selector('[data-menu-close]').focus();
    animateMenu(true);
  }
  function closeMenu() {
    if (!dialog.open || menuToggle.getAttribute('aria-expanded') === 'false') return;
    menuToggle.setAttribute('aria-expanded', 'false');
    animateMenu(false, () => dialog.close());
  }
  menuToggle.addEventListener('click', openMenu);
  selector('[data-menu-close]').addEventListener('click', () => closeMenu());
  dialog.addEventListener('cancel', (event) => { event.preventDefault(); closeMenu(); });
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) closeMenu();
  });
  dialog.addEventListener('close', () => {
    document.body.classList.remove('dialog-open');
    menuToggle.setAttribute('aria-expanded', 'false');
    if (getComputedStyle(menuToggle).display !== 'none') {
      menuToggle.focus({ preventScroll: true });
    }
  });
  desktopMenu.addEventListener('change', (event) => {
    if (!event.matches || !dialog.open) return;
    overlayAnimation?.revert();
    dialog.close();
    const desktopLink = selector('.desktop-nav [aria-current="page"]') ?? selector('.desktop-nav a');
    desktopLink.focus({ preventScroll: true });
  });

  const normalise = (value) => value.toLowerCase().normalize('NFD').replace(/\p{Diacritic}/gu, '');
  const getMatches = (query) => {
    if (!Array.isArray(window.AWEGEE_SEARCH_INDEX)) throw new Error('Índice indisponível');
    const terms = normalise(query.trim()).split(/\s+/).filter(Boolean);
    return window.AWEGEE_SEARCH_INDEX.filter((item) => item.language === language &&
      terms.every((term) => normalise([item.title, item.excerpt, item.category].join(' ')).includes(term)));
  };
  const element = (tag, className, value) => {
    const node = document.createElement(tag);
    if (className) node.className = className;
    if (value) node.textContent = value;
    return node;
  };
  let searchAnimation;
  function animateSearchResults(results) {
    searchAnimation?.revert();
    if (!shouldAnimate() || !results.length) return;
    searchAnimation = gsap.from(results, {
      y: 8, opacity: .74, stagger: .045, duration: .28, ease: 'power2.out', clearProps: 'transform,opacity',
    });
  }
  if (pageSearch) {
    const query = new URLSearchParams(location.search).get('q')?.slice(0, 180).trim() ?? '';
    selector('#pesquisa-pagina').value = query;
    if (query) {
      try {
        const results = getMatches(query);
        const count = results.length;
        const summary = useEnglish
          ? (count ? `${count} ${count === 1 ? 'result' : 'results'} for “${query}”` : `No results for “${query}”.`)
          : (count ? `${count} ${count === 1 ? 'resultado' : 'resultados'} para «${query}»` : `Nenhum resultado para «${query}».`);
        pageSearch.replaceChildren(element('p', 'field-status', summary));
        if (results.length) {
          const grid = element('div', 'collection-grid');
          for (const item of results) {
            const result = element('article', 'story-card story-card--compact');
            const photo = element('a', 'story-picture picture picture--square');
            photo.href = root + item.route;
            photo.setAttribute('aria-label', item.title);
            const image = element('img');
            image.src = item.image;
            image.alt = item.alt;
            image.width = 240;
            image.height = 240;
            image.loading = 'lazy';
            photo.append(image);
            const copy = element('div', 'story-copy');
            const title = element('h3');
            const link = element('a', '', item.title);
            link.href = root + item.route;
            title.append(link);
            const category = element('a', 'category', item.category);
            category.href = root + item.categoryRoute;
            const meta = element('div', 'meta');
            meta.append(element('span', 'meta-time', item.readingTime));
            copy.append(category, title, element('p', '', item.excerpt), meta);
            result.append(photo, copy);
            grid.append(result);
          }
          pageSearch.append(grid);
          animateSearchResults(grid.children);
        }
      } catch {
        pageSearch.replaceChildren(element('p', 'field-status', useEnglish ? 'Search is unavailable.' : 'A pesquisa está indisponível.'));
      }
    }
  }

  const newsletter = selector('[data-newsletter]');
  const newsletterStatus = selector('#newsletter-status');
  newsletter?.addEventListener('invalid', (event) => {
    newsletterStatus.textContent = event.target.name === 'consent'
      ? (useEnglish ? 'Confirm your consent.' : 'Confirme o consentimento.')
      : (useEnglish ? 'Enter a valid email address.' : 'Introduza um endereço de email válido.');
    newsletterStatus.dataset.error = '';
  }, true);
  newsletter?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const submit = newsletter.querySelector('button');
    const label = submit.textContent;
    const report = (value, error) => {
      newsletterStatus.textContent = value;
      newsletterStatus.toggleAttribute('data-error', error);
    };
    if (location.protocol === 'file:') {
      report(useEnglish ? 'Open the site at its web address to subscribe.' : 'Abra o site no navegador através do seu endereço web para subscrever.', true);
      return;
    }
    submit.disabled = true;
    submit.setAttribute('aria-busy', 'true');
    submit.textContent = useEnglish ? 'Subscribing…' : 'A registar…';
    report(useEnglish ? 'Registering your subscription.' : 'A registar a subscrição.', false);
    try {
      const response = await fetch(newsletter.action, { method: 'POST', body: new URLSearchParams(new FormData(newsletter)) });
      const result = await response.json();
      report(result.message, !response.ok);
      if (response.ok) newsletter.reset();
    } catch {
      report(useEnglish ? 'The subscription could not be registered. Try again.' : 'Não foi possível registar a subscrição. Tente novamente.', true);
    } finally {
      submit.disabled = false;
      submit.removeAttribute('aria-busy');
      submit.textContent = label;
    }
  });

  const article = selector('[data-article]');
  const gallery = selector('[data-article-gallery]');
  const lightbox = gallery?.querySelector('[data-gallery-dialog]');
  if (typeof lightbox?.showModal === 'function') {
    const links = [...gallery.querySelectorAll('[data-gallery-image]')];
    const photo = lightbox.querySelector('[data-gallery-photo]');
    const count = lightbox.querySelector('[data-gallery-count]');
    let current = 0;
    let opener;
    let photoAnimation;

    function showImage(index) {
      current = (index + links.length) % links.length;
      const link = links[current];
      photoAnimation?.revert();
      photo.alt = link.querySelector('img').alt;
      photo.loading = 'eager';
      photo.src = link.href;
      count.textContent = useEnglish ? `${current + 1} of ${links.length}` : `${current + 1} de ${links.length}`;
      if (shouldAnimate()) {
        photoAnimation = gsap.from(photo, { opacity: .7, duration: .22, ease: 'power2.out', clearProps: 'opacity' });
      }
    }

    links.forEach((link, index) => {
      link.setAttribute('aria-haspopup', 'dialog');
      link.addEventListener('click', (event) => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        opener = link;
        showImage(index);
        lightbox.showModal();
        document.body.classList.add('dialog-open');
      });
    });

    lightbox.querySelector('[data-gallery-close]').addEventListener('click', () => lightbox.close());
    lightbox.querySelector('[data-gallery-previous]').addEventListener('click', () => showImage(current - 1));
    lightbox.querySelector('[data-gallery-next]').addEventListener('click', () => showImage(current + 1));
    lightbox.addEventListener('keydown', (event) => {
      if (links.length < 2 || (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight')) return;
      event.preventDefault();
      showImage(current + (event.key === 'ArrowLeft' ? -1 : 1));
    });
    lightbox.addEventListener('click', (event) => {
      if (event.target === lightbox) lightbox.close();
    });
    lightbox.addEventListener('close', () => {
      photoAnimation?.revert();
      document.body.classList.remove('dialog-open');
      opener?.focus({ preventScroll: true });
    });
    reducedMotion.addEventListener('change', (event) => {
      if (event.matches) photoAnimation?.revert();
    });
  }

  const readingBody = selector('[data-reading-body]');
  const progressElement = selector('[data-reading-progress]');
  const progressBar = progressElement.firstElementChild;
  const setReadingProgress = gsap ? gsap.quickSetter(progressBar, 'scaleX') : (amount) => {
    progressBar.style.transform = `scaleX(${amount})`;
  };
  const backToTop = selector('.to-top');
  const headerLogo = header.querySelector('.brand img');
  let scrollAnimation;
  let logoAnimation;
  backToTop.addEventListener('click', (event) => {
    event.preventDefault();
    document.body.focus({ preventScroll: true });
    scrollAnimation?.kill();
    if (shouldAnimate() && ScrollToPlugin) {
      scrollAnimation = gsap.to(window, { scrollTo: { y: 0, autoKill: true }, duration: .56, ease: 'power2.inOut' });
    } else {
      window.scrollTo({ top: 0, behavior: 'instant' });
    }
  });
  if (readingBody) progressElement.hidden = false;
  let pendingFrame;
  function updateScroll(animateLogo = false) {
    pendingFrame = null;
    const stickyOffset = -parseFloat(getComputedStyle(header).top);
    const compactAt = stickyOffset > 0 ? stickyOffset : header.offsetHeight / 2;
    const compact = window.scrollY >= compactAt;
    if (header.classList.contains('is-compact') !== compact) {
      logoAnimation?.revert();
      logoAnimation = undefined;
      header.classList.toggle('is-compact', compact);
      if (compact && animateLogo && shouldAnimate()) {
        logoAnimation = gsap.from(headerLogo, {
          x: 12, scale: .965, opacity: .62, transformOrigin: 'left center',
          duration: .36, ease: 'power2.out', clearProps: 'transform,transformOrigin,opacity',
          onComplete: () => { logoAnimation = undefined; },
        });
      }
    }
    backToTop.hidden = window.scrollY <= window.innerHeight / 2;
    if (!readingBody) return;
    const range = readingBody.getBoundingClientRect();
    const top = Math.max(0, header.getBoundingClientRect().bottom);
    const readable = window.innerHeight - top;
    const distance = range.height - readable;
    const amount = distance > 0 ? Math.max(0, Math.min(1, (top - range.top) / distance)) : Number(range.bottom <= window.innerHeight);
    setReadingProgress(amount);
  }
  function requestScrollUpdate(event) {
    if (!pendingFrame) pendingFrame = requestAnimationFrame(() => updateScroll(event?.type === 'scroll'));
  }
  window.addEventListener('scroll', requestScrollUpdate, { passive: true });
  window.addEventListener('resize', requestScrollUpdate);
  if (readingBody && window.ResizeObserver) new ResizeObserver(requestScrollUpdate).observe(readingBody);
  updateScroll();
  if (article) {
    const status = selector('[data-share-status]');
    const english = article.lang === 'en';
    const title = article.querySelector('h1').textContent;
    async function copyLink() {
      try {
        await navigator.clipboard.writeText(location.href);
        status.textContent = english ? 'Link copied.' : 'Ligação copiada.';
      } catch {
        replaceWithCopyField();
      }
    }
    function replaceWithCopyField() {
      const field = element('input', 'copy-field');
      field.type = 'url';
      field.value = location.href;
      field.readOnly = true;
      field.setAttribute('aria-label', english ? 'Article link' : 'Ligação do artigo');
      status.replaceChildren(field);
      field.focus();
      field.select();
    }
    selector('[data-copy]').addEventListener('click', copyLink);
    selector('[data-share]').addEventListener('click', async () => {
      if (!navigator.share || location.protocol === 'file:') { await copyLink(); return; }
      try { await navigator.share({ title, url: location.href }); }
      catch (error) { if (error.name !== 'AbortError') await copyLink(); }
    });
    for (const control of article.querySelectorAll('[data-share-channel]')) {
      control.addEventListener('click', () => {
        if (location.protocol === 'file:') { copyLink(); return; }
        const url = encodeURIComponent(location.href);
        if (control.dataset.shareChannel === 'email') {
          location.href = `mailto:?subject=${encodeURIComponent(title)}&body=${url}`;
        } else {
          window.open(`https://wa.me/?text=${encodeURIComponent(title + '\n' + location.href)}`, '_blank', 'noopener,noreferrer');
        }
      });
    }
  }

  const slider = selector('[data-hero-slider]');
  let slideAnimation;
  if (slider) {
    const slides = [...slider.querySelectorAll('[data-hero-slide]')];
    const controls = slider.querySelector('.edition-slide-controls');
    const buttons = [...controls.querySelectorAll('[data-slide-to]')];
    const labels = buttons.map((button) => button.getAttribute('aria-label'));
    const rotationDelay = 6000;
    let current = 0;
    let countdown;
    let resumeControl;
    let autoplay = !reducedMotion.matches;
    let hovered = false;
    let onScreen = !window.IntersectionObserver;
    if (window.IntersectionObserver) {
      new IntersectionObserver(([entry]) => {
        onScreen = entry.isIntersecting;
        updateRotation();
      }, { threshold: .1 }).observe(slider);
    }
    slider.classList.add('is-interactive');
    controls.hidden = false;

    function startCountdown() {
      const button = buttons[current];
      const fill = button.querySelector('[data-slide-progress]');
      button.setAttribute('data-countdown', '');
      const advance = () => {
        showSlide((current + 1) % slides.length);
        updateRotation();
      };
      if (gsap) {
        const tween = gsap.fromTo(fill, { scaleX: 0 }, {
          scaleX: 1, duration: rotationDelay / 1000, ease: 'none', onComplete: advance,
        });
        return { play: () => tween.play(), pause: () => tween.pause(), cancel: () => tween.revert() };
      }
      const animation = fill.animate([{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], {
        duration: rotationDelay, fill: 'forwards',
      });
      animation.onfinish = advance;
      return animation;
    }

    function updateRotation() {
      const focus = document.activeElement;
      if (!autoplay || !onScreen || document.hidden || hovered || (slider.contains(focus) && focus !== resumeControl)) {
        countdown?.pause();
        return;
      }
      if (countdown) countdown.play();
      else countdown = startCountdown();
    }

    function labelActiveIndicator() {
      const action = useEnglish
        ? (autoplay ? 'Pause rotation' : 'Resume rotation')
        : (autoplay ? 'Pausar rotação' : 'Retomar rotação');
      buttons[current].setAttribute('aria-label', `${labels[current]}. ${action}`);
    }

    function setAutoplay(value, control) {
      autoplay = value;
      resumeControl = control;
      labelActiveIndicator();
      updateRotation();
    }

    function showSlide(index) {
      if (index === current) return;
      slideAnimation?.revert();
      slideAnimation = undefined;
      countdown?.cancel();
      countdown = undefined;
      const outgoing = slides[current];
      outgoing.inert = true;
      outgoing.hidden = true;
      buttons[current].removeAttribute('data-countdown');
      buttons[current].setAttribute('aria-pressed', 'false');
      buttons[current].setAttribute('aria-label', labels[current]);
      current = index;
      const incoming = slides[current];
      incoming.hidden = false;
      incoming.inert = false;
      buttons[current].setAttribute('aria-pressed', 'true');
      labelActiveIndicator();
      if (shouldAnimate()) {
        const transition = gsap.timeline({
          defaults: { ease: 'power2.out' },
          onComplete: () => {
            transition.revert();
            if (slideAnimation === transition) slideAnimation = undefined;
          },
        });
        slideAnimation = transition;
        transition
          .set(outgoing, { visibility: 'visible', zIndex: 0 }, 0)
          .set(incoming, { zIndex: 1 }, 0)
          .to(outgoing.querySelectorAll('[data-intro]'), { opacity: 0, duration: .18 }, 0)
          .from(incoming, { opacity: 0, duration: .5, ease: 'sine.inOut' }, 0)
          .from(incoming.querySelector('img'), { scale: 1.025, duration: .68 }, 0)
          .from(incoming.querySelectorAll('[data-intro]'), { y: 8, opacity: 0, duration: .4, stagger: .065 }, .16);
      }
    }
    buttons.forEach((button, index) => button.addEventListener('click', () => {
      if (index === current) {
        setAutoplay(!autoplay, button);
        return;
      }
      showSlide(index);
      setAutoplay(false);
    }));
    controls.addEventListener('keydown', (event) => {
      if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
      const active = buttons.indexOf(document.activeElement);
      if (active === -1) return;
      event.preventDefault();
      const index = (active + (event.key === 'ArrowRight' ? 1 : -1) + buttons.length) % buttons.length;
      buttons[index].focus();
      showSlide(index);
      setAutoplay(false);
    });
    slider.addEventListener('pointerenter', (event) => {
      if (event.pointerType !== 'mouse') return;
      hovered = true;
      updateRotation();
    });
    slider.addEventListener('pointerleave', () => { hovered = false; updateRotation(); });
    slider.addEventListener('focusin', updateRotation);
    slider.addEventListener('focusout', (event) => {
      if (event.target === resumeControl) resumeControl = undefined;
      queueMicrotask(updateRotation);
    });
    document.addEventListener('visibilitychange', updateRotation);
    reducedMotion.addEventListener('change', (event) => { if (event.matches) setAutoplay(false); });
    setAutoplay(autoplay);
  }

  if (motion) {
    gsap.registerPlugin(ScrollTrigger);
    motion.add('(prefers-reduced-motion: no-preference)', (context) => {
      const entrance = selector('[data-entrance]');
      if (entrance) {
        const timeline = gsap.timeline({ defaults: { ease: 'power2.out' } });
        const heroPhoto = entrance.querySelector('.hero-image img');
        const copy = (entrance.querySelector('[data-hero-slide]:not([hidden])') || entrance).querySelectorAll('[data-intro]');
        if (heroPhoto) timeline.from(heroPhoto, { scale: 1.035, duration: .78, clearProps: 'transform' }, 0);
        if (copy.length) timeline.from(copy, {
          y: heroPhoto ? 12 : 6, opacity: .82, duration: .44, stagger: .065, clearProps: 'transform,opacity',
        }, heroPhoto ? .1 : 0);
      }

      const revealItems = document.querySelectorAll('[data-reveal] [data-reveal-item]');
      const grids = '.edition-grid, .edition-columns-grid, .interior-card-grid, .article-related .three-grid, .article-media-grid';
      const rows = new Map();
      for (const item of revealItems) {
        if (item.parentElement.closest('[data-reveal-item]')) continue;
        const grid = item.parentElement.closest(grids);
        if (grid) {
          if (!rows.has(grid)) rows.set(grid, []);
          rows.get(grid).push(item);
          continue;
        }
        gsap.from(item, {
          y: 8, opacity: .85, duration: .4, ease: 'power2.out', clearProps: 'transform,opacity',
          scrollTrigger: { trigger: item, start: 'top 90%', once: true },
        });
      }
      const revealRow = context.add(null, (items) => {
        gsap.to(items, {
          y: 0, opacity: 1, duration: .42, stagger: .065, ease: 'power2.out', clearProps: 'transform,opacity',
        });
      });
      for (const items of rows.values()) {
        gsap.set(items, { y: 10, opacity: .78 });
        ScrollTrigger.batch(items, { start: 'top 92%', once: true, interval: .055, batchMax: 5, onEnter: revealRow });
      }
      for (const picture of document.querySelectorAll('.picture[data-image-reveal]')) {
        if (picture.closest('[data-hero-slider]')) continue;
        gsap.from(picture, {
          clipPath: 'inset(0 0 8% 0)', duration: .55, ease: 'power2.out', clearProps: 'clipPath',
          scrollTrigger: { trigger: picture, start: 'top 92%', once: true },
        });
      }
    });

    motion.add('(prefers-reduced-motion: no-preference) and (hover: hover) and (pointer: fine)', () => {
      const controls = [];
      for (const link of document.querySelectorAll('.story-picture, .category-tile')) {
        const image = link.querySelector('img');
        if (!image) continue;
        const zoom = gsap.to(image, { scale: 1.035, duration: .42, ease: 'power2.out', paused: true });
        const enter = () => zoom.play();
        const leave = () => zoom.reverse();
        link.addEventListener('mouseenter', enter);
        link.addEventListener('mouseleave', leave);
        if (link.matches(':hover')) enter();
        controls.push({ link, enter, leave });
      }
      return () => {
        for (const { link, enter, leave } of controls) {
          link.removeEventListener('mouseenter', enter);
          link.removeEventListener('mouseleave', leave);
        }
      };
    });

    reducedMotion.addEventListener('change', () => {
      if (reducedMotion.matches) {
        overlayAnimation?.progress(1);
        slideAnimation?.progress(1);
        logoAnimation?.progress(1);
        searchAnimation?.progress(1);
        scrollAnimation?.progress(1);
      }
    });
    window.addEventListener('pagehide', (event) => {
      if (event.persisted) return;
      overlayAnimation?.revert();
      slideAnimation?.revert();
      logoAnimation?.revert();
      searchAnimation?.revert();
      scrollAnimation?.kill();
      motion.revert();
    });
  }
})();
