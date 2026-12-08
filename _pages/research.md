---
layout: page
title: Research Areas
permalink: /research/
---

{% comment %} Content lives in _data/research.yml {% endcomment %}
{% for area in site.data.research %}
<section class="research-area">
  <h2 class="section-heading">{{ area.area }}</h2>
  <p class="research-intro">{{ area.description }}</p>
  <div class="research-grid">
    {% for topic in area.topics %}
    <div class="research-card">
      {% if topic.image %}
      <img class="research-image" src="{{ topic.image | relative_url }}" alt="{{ topic.title }}" loading="lazy">
      {% endif %}
      <h3>{{ topic.title }}</h3>
      <p>{{ topic.text }}</p>
    </div>
    {% endfor %}
  </div>
</section>
{% endfor %}
