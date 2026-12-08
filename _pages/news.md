---
layout: page
title: News
permalink: /news/
---

<div class="tabs" role="tablist">
  <button class="tab-btn active" role="tab" data-tab="gallery" aria-selected="true">
    <i class="fa-regular fa-images"></i> Gallery
  </button>
  <button class="tab-btn" role="tab" data-tab="list" aria-selected="false">
    <i class="fa-solid fa-list"></i> Timeline
  </button>
  <a class="fb-follow" href="https://www.facebook.com/hvcl.ku/" target="_blank" rel="noopener">
    <i class="fa-brands fa-facebook"></i> Follow us on Facebook
  </a>
</div>

<div id="fb-root"></div>
<div class="tab-panel active" id="tab-gallery" role="tabpanel">
  <div class="fb-grid">
    {% for post in site.data.facebook %}
    <div class="fb-card">
      <div class="fb-post" data-href="{{ post.url }}" data-show-text="true" data-lazy="true"></div>
    </div>
    {% endfor %}
  </div>
</div>

<div class="tab-panel" id="tab-list" role="tabpanel">
  <div class="news-grid">
    {% for item in site.data.news %}
      <span class="news-date">{{ item.date }}</span>
      <span class="news-text">{{ item.text | markdownify | remove: '<p>' | remove: '</p>' | strip }}</span>
    {% endfor %}
  </div>
</div>

<script>
(function () {
  var btns = document.querySelectorAll('.tab-btn');

  // Facebook embeds: give each post the real width of its card (FB allows 350–750px),
  // then load the SDK, which renders the posts and sizes their height automatically.
  var fbLoaded = false;
  function loadFacebook() {
    if (fbLoaded) return;
    fbLoaded = true;
    document.querySelectorAll('.fb-card').forEach(function (card) {
      var w = Math.max(350, Math.min(750, Math.floor(card.clientWidth)));
      card.querySelector('.fb-post').setAttribute('data-width', w);
    });

    // Keep the grey placeholder on each card until its post's iframe has loaded.
    var grid = document.querySelector('.fb-grid');
    new MutationObserver(function () {
      grid.querySelectorAll('.fb-card:not(.is-loaded) iframe:not([data-watched])').forEach(function (f) {
        f.setAttribute('data-watched', '');
        f.addEventListener('load', function () { f.closest('.fb-card').classList.add('is-loaded'); });
      });
    }).observe(grid, { childList: true, subtree: true });

    var s = document.createElement('script');
    s.async = true; s.defer = true; s.crossOrigin = 'anonymous';
    s.src = 'https://connect.facebook.net/en_US/sdk.js#xfbml=1&version=v27.0';
    document.body.appendChild(s);
  }

  function show(name) {
    if (name === 'gallery') setTimeout(loadFacebook, 0);
    btns.forEach(function (b) {
      var on = b.dataset.tab === name;
      b.classList.toggle('active', on);
      b.setAttribute('aria-selected', on);
    });
    document.querySelectorAll('.tab-panel').forEach(function (p) {
      p.classList.toggle('active', p.id === 'tab-' + name);
    });
  }
  btns.forEach(function (b) {
    b.addEventListener('click', function () {
      show(b.dataset.tab);
      history.replaceState(null, '', '#' + b.dataset.tab);
    });
  });
  show(location.hash === '#list' ? 'list' : 'gallery');   // /news/#list opens the List tab
})();
</script>
