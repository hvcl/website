---
layout: page
title: Research
permalink: /research/
---

{% comment %} Content lives in _data/research.yml {% endcomment %}
{% for area in site.data.research %}
<section class="research-area">
  <h2 class="section-heading">{{ area.area }}</h2>
  <p class="research-intro">{{ area.description }}</p>
  <div class="research-grid">
    {% for topic in area.topics %}
    <details class="research-card">
      <summary>
        {% if topic.image %}
        <img class="research-image" src="{{ topic.image | relative_url }}" alt="{{ topic.title }}" loading="lazy">
        {% endif %}
        <h3>{{ topic.title }}</h3>
      </summary>
      <p>{{ topic.text }}</p>
    </details>
    {% endfor %}
  </div>
</section>
{% endfor %}
