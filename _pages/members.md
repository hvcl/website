---
layout: page
title: Members
permalink: /members/
---

{% assign groups = "Postdoc|Graduate Students|Undergraduate Students|Admin" | split: "|" %}
{% for group in groups %}
  {% assign people = site.data.members | where: "group", group %}
  {% if people.size > 0 %}
  <h2 class="section-heading">{{ group }}</h2>
  <div class="member-grid">
    {% for person in people %}{% include member-card.html person=person %}{% endfor %}
  </div>
  {% endif %}
{% endfor %}

<h2 class="section-heading">Alumni</h2>
<p><a class="button" href="{{ '/alumni/' | relative_url }}">View Alumni</a></p>
