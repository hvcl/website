---
layout: page
title: Software & Code
permalink: /software/
---

{% comment %}
  Content lives in _data/software.yml. Same look as the Publication page (thumbnail left, keyword filter).
  Only categories used by at least one project get a button, in the Publication page's order.
{% endcomment %}
{% assign all_keywords = "Scientific Visualization|Information Visualization|Visual Analytics|VR/AR|Biomedical Visualization|Connectomics|Biomedical Imaging|Image Processing|Histopathology|Deep Learning|Parallel Computing/GPGPU|Bioinformatics|Other" | split: "|" %}
{% assign used = site.data.software | map: "keywords" | join: "|" | split: "|" %}

<div class="pub-filter-box">
<h3 class="pub-filter-title" id="categories">Categories</h3>
<div class="pub-filter" role="toolbar" aria-labelledby="categories">
  <button class="pub-filter-btn active" data-keyword="">All</button>
  {% for k in all_keywords %}{% if used contains k %}<button class="pub-filter-btn" data-keyword="{{ k }}">{{ k }}</button>{% endif %}{% endfor %}
</div>
</div>

{% assign by_year = site.data.software | group_by: "year" %}
{% for group in by_year %}
<section class="pub-year">
  <h2>{{ group.name }}</h2>
  {% for sw in group.items %}
  <article class="pub-item software-item{% unless sw.image %} no-thumb{% endunless %}" data-keywords="{{ sw.keywords | join: '|' }}">
    {% if sw.image %}
    <a class="pub-thumb" href="{{ sw.image | relative_url }}" target="_blank" rel="noopener">
      <img src="{{ sw.image | relative_url }}" alt="" loading="lazy">
    </a>
    {% endif %}
    <div class="pub-body">
      {% if sw.keywords %}<div class="pub-tags">{% for k in sw.keywords %}<span>{{ k }}</span>{% endfor %}</div>{% endif %}
      <h3 class="pub-title"><a href="{{ sw.url }}" target="_blank" rel="noopener">{{ sw.title }}</a></h3>
      {% if sw.description %}<p>{{ sw.description }}</p>{% endif %}
      <p class="pub-links">
        {% if sw.url contains "github.com" %}<a href="{{ sw.url }}" target="_blank" rel="noopener"><i class="fa-brands fa-github"></i> GitHub</a>
        {% else %}<a href="{{ sw.url }}" target="_blank" rel="noopener"><i class="fa-solid fa-display"></i> Demo</a>{% endif %}
      </p>
    </div>
  </article>
  {% endfor %}
</section>
{% endfor %}

<p class="pub-empty" hidden>No software with this keyword.</p>

<script>
(function () {
  var btns = document.querySelectorAll('.pub-filter-btn');
  var items = document.querySelectorAll('.pub-year .pub-item');
  var years = document.querySelectorAll('.pub-year');
  var empty = document.querySelector('.pub-empty');

  // Show only projects tagged with the keyword ("" = all); hide years left empty.
  function filter(keyword) {
    btns.forEach(function (b) { b.classList.toggle('active', b.dataset.keyword === keyword); });
    items.forEach(function (it) {
      it.hidden = keyword !== '' && it.dataset.keywords.split('|').indexOf(keyword) === -1;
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
      // Clicking the active keyword again goes back to All.
      var k = b.classList.contains('active') ? '' : b.dataset.keyword;
      filter(k);
      history.replaceState(null, '', k ? '#' + encodeURIComponent(k) : location.pathname);
    });
  });

  // /software/#Histopathology opens with that keyword selected.
  var start = decodeURIComponent(location.hash.slice(1));
  if (start && document.querySelector('.pub-filter-btn[data-keyword="' + start.replace(/"/g, '') + '"]')) filter(start);
})();
</script>
