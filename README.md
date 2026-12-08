# HVCL Homepage (GitHub Pages)

High-performance Visual Computing Lab, Korea University — Jekyll site for GitHub Pages.
Layout and colors follow the current https://hvcl.korea.ac.kr/ (crimson nav bar, purple headings).

## Where to edit

| What | File |
| --- | --- |
| Site title, email, address | `_config.yml` |
| Top/footer menu | `_data/navigation.yml` |
| News (home page + News page) | `_data/news.yml` |
| Members | `_data/members.yml` (photos in `img/`) |
| Publications | `_data/publications.yml` |
| Professor / Research / Software / Alumni | `_pages/*.md` |
| Home page | `index.html` (banner: `img/hero.png`) |
| Styles | `_sass/` (colors in `_sass/_variables.scss`) |

## Run locally

```
bundle install
bundle exec jekyll serve
```

Or with Docker:

```
docker run --rm -p 4000:4000 -v "$PWD:/srv/jekyll" jekyll/jekyll:pages jekyll serve
```
