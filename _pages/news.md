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
  <a class="fb-follow" href="https://www.linkedin.com/company/hvcl-korea-university/home" target="_blank" rel="noopener">
    <i class="fa-brands fa-linkedin"></i> Follow us on LinkedIn
  </a>
  <!-- <a class="fb-follow" href="https://www.facebook.com/hvcl.ku/" target="_blank" rel="noopener">
    <i class="fa-brands fa-facebook"></i> Follow us on Facebook
  </a> -->
</div>

{% comment %}
  Each post is Facebook's embed iframe (no SDK), like the old site: its links ("See more", the post)
  open Facebook in a new tab. Width is fixed at 360px; height comes from _data/facebook.yml.
  The iframe src is set by the script below only when the Gallery tab is shown.
{% endcomment %}
<div class="tab-panel active" id="tab-gallery" role="tabpanel">
  <div class="fb-grid">
    {% for post in site.data.facebook %}
    {% assign h = post.height | default: 500 %}
    {% if post.url contains "linkedin.com" %}
    {% comment %} LinkedIn is too wide for 360px: drawn at 504px, then scaled down to 360px. height (as for Facebook) is the card height on the page; the iframe is drawn taller by the same ratio. {% endcomment %}
    <div class="fb-card is-linkedin" style="height: {{ h }}px">
      <iframe data-src="{{ post.url }}"
        width="504" height="{{ h | times: 504 | divided_by: 360 }}" title="LinkedIn post" loading="lazy" scrolling="no"
        frameborder="0" allowfullscreen="true"></iframe>
    </div>
    {% else %}
    <div class="fb-card" style="height: {{ h }}px">
      <iframe data-src="https://www.facebook.com/plugins/post.php?href={{ post.url | url_encode }}&amp;show_text=true&amp;width=360"
        width="360" height="{{ h }}" title="Facebook post" loading="lazy"
        scrolling="no" frameborder="0" allowfullscreen="true"
        allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share"></iframe>
    </div>
    {% endif %}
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

  // Facebook embeds: start loading the post iframes the first time the Gallery tab is shown
  // (the browser then loads each one lazily as it scrolls into view).
  // Keep the grey placeholder on each card until its iframe has loaded.
  var fbLoaded = false;
  function loadFacebook() {
    if (fbLoaded) return;
    fbLoaded = true;
    document.querySelectorAll('.fb-card iframe[data-src]').forEach(function (f) {
      f.addEventListener('load', function () { f.closest('.fb-card').classList.add('is-loaded'); });
      f.src = f.getAttribute('data-src');
    });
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
