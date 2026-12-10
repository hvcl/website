---
layout: page
title: Former Members
permalink: /alumni/
---

{% comment %} Content lives in _data/alumni.yml {% endcomment %}
{% assign groups = "Visiting Professor|Alumni|Admin" | split: "|" %}
{% for group in groups %}
  {% assign people = site.data.alumni | where: "group", group %}
  {% if people.size > 0 %}
  <h2 class="section-heading">{{ group }}</h2>
  {% assign with_photo = people | where_exp: "p", "p.photo" %}
  {% assign no_photo = people | where_exp: "p", "p.photo == nil" %}
  <div class="member-grid">
    {% for person in with_photo %}{% include member-card.html person=person %}{% endfor %}
  </div>
  {% if no_photo.size > 0 %}
  <ul class="alumni-list">
    {% for person in no_photo %}<li><strong>{{ person.name }}</strong>{% if person.role %}<span>{{ person.role }}</span>{% endif %}</li>{% endfor %}
  </ul>
  {% endif %}
  {% endif %}
{% endfor %}
