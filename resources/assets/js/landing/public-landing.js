/*
 * SIAKA public landing interactions (vanilla JS, no new dependencies).
 * Enhancements only: content remains fully visible without JavaScript.
 */

document.documentElement.classList.add('pl-js');

const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

document.addEventListener('DOMContentLoaded', () => {
   /* Dynamic-island header: transparent over hero, floating pill after scroll */
   const header = document.querySelector('.pl-header');
   if (header) {
      const onScroll = () => header.classList.toggle('is-scrolled', window.scrollY > 40);
      onScroll();
      window.addEventListener('scroll', onScroll, { passive: true });
   }

   /* Reading progress bar at the very top */
   const scrollProgress = document.getElementById('plScrollProgress');
   if (scrollProgress) {
      const updateProgress = () => {
         const max = document.documentElement.scrollHeight - window.innerHeight;
         const ratio = max > 0 ? Math.min(window.scrollY / max, 1) : 0;
         scrollProgress.style.transform = `scaleX(${ratio})`;
      };
      updateProgress();
      window.addEventListener('scroll', updateProgress, { passive: true });
      window.addEventListener('resize', updateProgress);
   }

   /* Reveal on scroll */
   const revealItems = document.querySelectorAll('[data-reveal]');
   if (revealItems.length && 'IntersectionObserver' in window && !prefersReducedMotion) {
      const observer = new IntersectionObserver(
         (entries) => {
            entries.forEach((entry) => {
               if (entry.isIntersecting) {
                  entry.target.classList.add('is-visible');
                  observer.unobserve(entry.target);
               }
            });
         },
         { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
      );
      revealItems.forEach((item) => observer.observe(item));
   } else {
      revealItems.forEach((item) => item.classList.add('is-visible'));
   }

   /* Animated counters (final value stays in the DOM for no-JS/SEO) */
   const counters = document.querySelectorAll('[data-counter-target]');
   const format = (value) => value.toLocaleString('id-ID');
   const runCounter = (el) => {
      const target = Number.parseInt(el.dataset.counterTarget || '0', 10);
      if (!Number.isFinite(target) || prefersReducedMotion) {
         el.textContent = format(target);
         return;
      }
      const duration = 900;
      const start = performance.now();
      const tick = (now) => {
         const progress = Math.min((now - start) / duration, 1);
         const eased = 1 - Math.pow(1 - progress, 3);
         el.textContent = format(Math.round(target * eased));
         if (progress < 1) {
            requestAnimationFrame(tick);
         }
      };
      requestAnimationFrame(tick);
   };

   if (counters.length && 'IntersectionObserver' in window) {
      const counterObserver = new IntersectionObserver(
         (entries) => {
            entries.forEach((entry) => {
               if (entry.isIntersecting) {
                  runCounter(entry.target);
                  counterObserver.unobserve(entry.target);
               }
            });
         },
         { threshold: 0.4 }
      );
      counters.forEach((el) => counterObserver.observe(el));
   } else {
      counters.forEach(runCounter);
   }

   /* Hero carousel: pause autoplay for reduced motion / hover / focus */
   const hero = document.querySelector('#landingHero');
   if (hero && window.bootstrap) {
      const carousel = window.bootstrap.Carousel.getOrCreateInstance(hero, {
         interval: prefersReducedMotion ? false : 6000,
         touch: true,
      });
      if (prefersReducedMotion) {
         carousel.pause();
      }
      hero.addEventListener('mouseenter', () => carousel.pause());
      hero.addEventListener('mouseleave', () => {
         if (!prefersReducedMotion) {
            carousel.cycle();
         }
      });
      hero.addEventListener('focusin', () => carousel.pause());
   }

   /* Gallery lightbox */
   const dialog = document.querySelector('#plLightbox');
   const triggers = Array.from(document.querySelectorAll('[data-pl-lightbox]'));
   if (dialog && triggers.length && typeof dialog.showModal === 'function') {
      const image = dialog.querySelector('img');
      const caption = dialog.querySelector('[data-pl-caption]');
      let current = 0;
      let lastTrigger = null;

      const open = (index, trigger) => {
         current = index;
         lastTrigger = trigger;
         const triggerImg = triggers[current].querySelector('img');
         image.src = triggers[current].dataset.plLightbox || triggerImg?.src || '';
         image.alt = triggerImg?.alt || '';
         caption.textContent = triggers[current].dataset.plCaption || triggerImg?.alt || '';
         if (!dialog.open) {
            dialog.showModal();
         }
      };

      triggers.forEach((trigger, index) => {
         trigger.addEventListener('click', (event) => {
            event.preventDefault();
            open(index, trigger);
         });
      });

      dialog.querySelector('[data-pl-close]')?.addEventListener('click', () => dialog.close());
      dialog.querySelector('[data-pl-prev]')?.addEventListener('click', () => open((current - 1 + triggers.length) % triggers.length, lastTrigger));
      dialog.querySelector('[data-pl-next]')?.addEventListener('click', () => open((current + 1) % triggers.length, lastTrigger));
      dialog.addEventListener('close', () => lastTrigger?.focus());
   }

   /* Topbar search toggle */
   const topSearchToggle = document.querySelector('[data-topsearch-toggle]');
   const topSearch = document.getElementById('topSearch');
   if (topSearchToggle && topSearch) {
      topSearchToggle.addEventListener('click', () => {
         const opening = topSearch.hidden;
         topSearch.hidden = !opening;
         topSearchToggle.setAttribute('aria-expanded', String(opening));
         if (opening) {
            document.getElementById('topSearchInput')?.focus();
         }
      });
   }

   /* Program level filter (jenjang) */
   document.querySelectorAll('[data-filter-btn]').forEach((btn) => {
      btn.addEventListener('click', () => {
         const group = btn.dataset.group;
         document.querySelectorAll(`[data-filter-btn][data-group="${group}"]`).forEach((other) => {
            other.setAttribute('aria-pressed', String(other === btn));
         });
         const level = btn.dataset.level;
         document.querySelectorAll(`[data-filter-item="${group}"]`).forEach((item) => {
            item.style.display = level === 'all' || item.dataset.level === level ? '' : 'none';
         });
      });
   });

   /* Contact form: hands off to the visitor's mail client (no backend needed) */
   const contactForm = document.getElementById('contactForm');
   if (contactForm) {
      contactForm.addEventListener('submit', (event) => {
         event.preventDefault();
         const status = document.getElementById('contactStatus');
         const submit = document.getElementById('contactSubmit');
         const field = (id) => document.getElementById(id)?.value.trim() || '';
         const email = contactForm.dataset.contactEmail;
         if (!email) {
            if (status) {
               status.textContent = 'Informasi kontak sedang dikonfirmasi. Silakan kunjungi kampus secara langsung.';
            }
            return;
         }
         const subject = encodeURIComponent(field('cfSubject') || 'Pertanyaan untuk Universitas Cokroaminoto Makassar');
         const body = encodeURIComponent(`${field('cfMessage')}\n\n— ${field('cfName')} (${field('cfEmail')})`);
         if (submit) {
            submit.disabled = true;
            submit.setAttribute('aria-busy', 'true');
         }
         window.location.href = `mailto:${email}?subject=${subject}&body=${body}`;
         if (status) {
            status.textContent = 'Membuka aplikasi surel Anda…';
         }
         setTimeout(() => {
            if (submit) {
               submit.disabled = false;
               submit.removeAttribute('aria-busy');
            }
         }, 1500);
      });
   }

   /* Active anchor highlighting for in-page navigation */
   const anchoredSections = Array.from(document.querySelectorAll('main section[id]'));
   const anchorLinks = Array.from(document.querySelectorAll('.pl-nav a[href*="#"]'));
   if (anchoredSections.length && anchorLinks.length && 'IntersectionObserver' in window) {
      const spy = new IntersectionObserver(
         (entries) => {
            entries.forEach((entry) => {
               if (entry.isIntersecting) {
                  anchorLinks.forEach((link) => {
                     link.classList.toggle('active', link.getAttribute('href')?.endsWith('#' + entry.target.id));
                  });
               }
            });
         },
         { rootMargin: '-40% 0px -55% 0px' }
      );
      anchoredSections.forEach((section) => spy.observe(section));
   }
});
