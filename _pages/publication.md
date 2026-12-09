---
layout: page
title: Publication
permalink: /publication/
---

{% comment %} Content lives in _data/publications.yml. Keyword buttons, in this order: {% endcomment %}
{% assign keywords = "Scientific Visualization|Information Visualization|Visual Analytics|VR/AR|Biomedical Visualization|Connectomics|Biomedical Imaging|Image Processing|Histopathology|Deep Learning|Parallel Computing/GPGPU|Bioinformatics|Other" | split: "|" %}

{% comment %} International / Domestic tabs, same look as the News tabs. Domestic = venue mentions Korea. {% endcomment %}
<div class="tabs" role="tablist">
  <button class="tab-btn active" role="tab" data-region="international" aria-selected="true">
    <i class="fa-solid fa-earth-americas"></i> International
  </button>
  <button class="tab-btn" role="tab" data-region="domestic" aria-selected="false">
    <i class="fa-solid fa-location-dot"></i> Domestic
  </button>
</div>

<div class="pub-filter-box">
<h3 class="pub-filter-title" id="categories">Categories</h3>
<div class="pub-filter" role="toolbar" aria-labelledby="categories">
  <button class="pub-filter-btn active" data-keyword="">All</button>
  {% for k in keywords %}<button class="pub-filter-btn" data-keyword="{{ k }}">{{ k }}</button>{% endfor %}
</div>
</div>

{% assign recent = site.data.publications | where_exp: "p", "p.archive == nil" %}
{% assign by_year = recent | group_by: "year" %}
{% for group in by_year %}
<section class="pub-year">
  <h2>{{ group.name }}</h2>
  {% for pub in group.items %}{% include pub-item.html pub=pub %}{% endfor %}
</section>
{% endfor %}

<p class="pub-empty" hidden>No publications found.</p>

{% comment %} Before 2011: collapsed, grouped by type, no keywords {% endcomment %}
{% assign archive_groups = "Journal Papers|Peer Reviewed Conference Papers|Book Chapters|Patents" | split: "|" %}
<details class="pub-archive">
  <summary>View More (before 2011)</summary>
  {% for g in archive_groups %}
  {% assign pubs = site.data.publications | where: "archive", g %}
  {% if pubs.size > 0 %}
  <section class="pub-archive-group">
    <h2 class="section-heading">{{ g }}</h2>
    {% for pub in pubs %}{% include pub-item.html pub=pub %}{% endfor %}
  </section>
  {% endif %}
  {% endfor %}
</details>

<script>
(function () {
  var tabs = document.querySelectorAll('.tab-btn[data-region]');
  var btns = document.querySelectorAll('.pub-filter-btn');
  var items = document.querySelectorAll('.pub-year .pub-item');
  var years = document.querySelectorAll('.pub-year');
  var empty = document.querySelector('.pub-empty');
  var archive = document.querySelector('.pub-archive');
  var region = 'international', keyword = '';

  // Show publications of the selected tab and keyword ("" = all); hide years left empty.
  // The before-2011 archive is all international and has no keywords: shown only for International + All.
  function apply() {
    archive.hidden = region !== 'international' || keyword !== '';
    tabs.forEach(function (t) {
      var on = t.dataset.region === region;
      t.classList.toggle('active', on);
      t.setAttribute('aria-selected', on);
    });
    btns.forEach(function (b) { b.classList.toggle('active', b.dataset.keyword === keyword); });
    items.forEach(function (it) {
      var tags = it.dataset.keywords.split('|');
      it.hidden = it.dataset.region !== region || (keyword !== '' && tags.indexOf(keyword) === -1);
    });
    var any = false;
    years.forEach(function (y) {
      var visible = y.querySelector('.pub-item:not([hidden])');
      y.hidden = !visible;
      any = any || !!visible;
    });
    empty.hidden = any;

    // Address: #domestic, #Deep%20Learning, #domestic/Deep%20Learning
    var parts = [];
    if (region === 'domestic') parts.push('domestic');
    if (keyword) parts.push(encodeURIComponent(keyword));
    history.replaceState(null, '', parts.length ? '#' + parts.join('/') : location.pathname);
  }

  tabs.forEach(function (t) {
    t.addEventListener('click', function () { region = t.dataset.region; apply(); });
  });
  btns.forEach(function (b) {
    b.addEventListener('click', function () {
      // Clicking the active keyword again goes back to All, like the old site.
      keyword = b.classList.contains('active') ? '' : b.dataset.keyword;
      apply();
    });
  });

  // Open with the tab / keyword given in the address, if any.
  location.hash.slice(1).split('/').forEach(function (p) {
    p = decodeURIComponent(p);
    if (p === 'domestic') region = 'domestic';
    else if (p && document.querySelector('.pub-filter-btn[data-keyword="' + p.replace(/"/g, '') + '"]')) keyword = p;
  });
  apply();
})();
</script>
