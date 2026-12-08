---
layout: page
title: Publication
permalink: /publication/
---

{% comment %} Content lives in _data/publications.yml. Keyword buttons, in this order: {% endcomment %}
{% assign keywords = "Scientific Visualization|Information Visualization|Visual Analytics|VR/AR|Biomedical Visualization|Connectomics|Biomedical Imaging|Image Processing|Histopathology|Deep Learning|Parallel Computing/GPGPU|Bioinformatics|Other" | split: "|" %}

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
  <h2 class="section-heading">{{ group.name }}</h2>
  {% for pub in group.items %}{% include pub-item.html pub=pub %}{% endfor %}
</section>
{% endfor %}

<p class="pub-empty" hidden>No publications with this keyword.</p>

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
  var btns = document.querySelectorAll('.pub-filter-btn');
  var items = document.querySelectorAll('.pub-year .pub-item');
  var years = document.querySelectorAll('.pub-year');
  var empty = document.querySelector('.pub-empty');
  var archive = document.querySelector('.pub-archive');

  // Show only publications tagged with the keyword ("" = all); hide years left empty.
  // The before-2011 archive has no keywords, so it is shown only for All.
  function filter(keyword) {
    archive.hidden = keyword !== '';
    btns.forEach(function (b) { b.classList.toggle('active', b.dataset.keyword === keyword); });
    items.forEach(function (it) {
      var tags = it.dataset.keywords.split('|');
      it.hidden = keyword !== '' && tags.indexOf(keyword) === -1;
    });
    var any = false;
    years.forEach(function (y) {
      var visible = y.querySelector('.pub-item:not([hidden])');
      y.hidden = !visible;
      any = any || !!visible;
    });
    empty.hidden = any;
  }

  btns.forEach(function (b) {
    b.addEventListener('click', function () {
      // Clicking the active keyword again goes back to All, like the old site.
      var k = b.classList.contains('active') ? '' : b.dataset.keyword;
      filter(k);
      history.replaceState(null, '', k ? '#' + encodeURIComponent(k) : location.pathname);
    });
  });

  // /publication/#Deep%20Learning opens with that keyword selected.
  var start = decodeURIComponent(location.hash.slice(1));
  if (start && document.querySelector('.pub-filter-btn[data-keyword="' + start.replace(/"/g, '') + '"]')) filter(start);
})();
</script>
