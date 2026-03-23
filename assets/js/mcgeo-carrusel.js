(function () {
  function mount(selector, perGroup) {
    document.querySelectorAll(selector).forEach(function (wrap) {
      if (wrap.swiper) { try { wrap.swiper.destroy(true, true); } catch(e) {} }
      wrap.swiper = null;

      const el = wrap.querySelector('.swiper');
      if (!el || typeof Swiper === 'undefined') return;

      const space = parseInt(wrap.getAttribute('data-space') || '16', 10);

      const s = new Swiper(el, {
        speed: 350,
        loop: true,                 // si prefieres sin loop, pon false
        loopAdditionalSlides: perGroup,
        initialSlide: 0,
        normalizeSlideIndex: true,
        watchOverflow: true,
        slidesPerView: 1,           // SIEMPRE 1 slide (cada slide ya es un grupo)
        slidesPerGroup: 1,
        spaceBetween: space,
        navigation: {
          nextEl: wrap.querySelector('.mcgeo-next'),
          prevEl: wrap.querySelector('.mcgeo-prev')
        },
        observer: true,
        observeParents: true,
        updateOnWindowResize: true
      });

      try { s.slideToLoop(0, 0, true); } catch(e) {}
      wrap.swiper = s;
    });
  }

  function initAll() {
    // Desktop: 8 por grupo
    if (window.innerWidth >= 768) {
      mount('.mcgeo-swiper--desk', 8);
      // destruye móvil si existiera
      document.querySelectorAll('.mcgeo-swiper--mob').forEach(w => { if (w.swiper){ w.swiper.destroy(true,true); w.swiper=null; }});
    } else {
      // Móvil: 4 por grupo
      mount('.mcgeo-swiper--mob', 2);
      // destruye desktop si existiera
      document.querySelectorAll('.mcgeo-swiper--desk').forEach(w => { if (w.swiper){ w.swiper.destroy(true,true); w.swiper=null; }});
    }
  }

  document.addEventListener('DOMContentLoaded', initAll);
  let t;
  window.addEventListener('resize', function () {
    clearTimeout(t);
    t = setTimeout(initAll, 150);
  });
})();
