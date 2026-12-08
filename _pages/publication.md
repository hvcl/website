---
layout: page
title: Publication
permalink: /publication/
---

{% assign years = site.data.publications | map: "year" | uniq %}
{% for year in years %}
<h2>{{ year }}</h2>
<ul class="pub-list">
  {% assign pubs = site.data.publications | where: "year", year %}
  {% for pub in pubs %}
  <li>
    <span class="pub-authors">{{ pub.authors }}</span>,
    <span class="pub-title">"{{ pub.title }}"</span>,
    <em class="pub-venue">{{ pub.venue }}</em>, {{ pub.year }}.
    {% for link in pub.links %}<a class="pub-link" href="{{ link.url }}">[{{ link.name }}]</a> {% endfor %}
  </li>
  {% endfor %}
</ul>
{% endfor %}
