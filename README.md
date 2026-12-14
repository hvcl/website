# HVCL Homepage

High-performance Visual Computing Lab, Korea University: the Jekyll source of https://hvcl.korea.ac.kr/.
Every push to `main` builds the site and puts it on the lab server automatically (see [Deployment](#deployment)).

## Where to edit

| What | File |
| --- | --- |
| Site title, email, address | `_config.yml` |
| Top/footer menu | `_data/navigation.yml` |
| News (home page + News page timeline) | `_data/news.yml` |
| News page gallery (Facebook / LinkedIn posts) | `_data/facebook.yml` |
| Members | `_data/members.yml` (photos in `assets/img/members/`, CV PDFs in `assets/files/cv/`) |
| Former members (visiting professors, alumni, admin) | `_data/alumni.yml` |
| Publications | `_data/publications.yml` (PDFs in `assets/papers/`) |
| Software & Code | `_data/software.yml` (images in `assets/img/software/`) |
| Research topics | `_data/research.yml` |
| Professor / other page text | `_pages/*.md` |
| Home page | `index.html` (photo: `assets/img/group-photo.jpg`) |
| Styles | `_sass/` (colors in `_sass/_variables.scss`) |

## Run locally

With Docker (no Ruby needed), from the project folder:

```
docker run --rm -p 4000:4000 -p 35729:35729 -v "$PWD:/srv" -w /srv ruby:3.3 sh -c "bundle install && bundle exec jekyll serve --host 0.0.0.0 --livereload --force_polling"
```

Then open http://localhost:4000/. Pages rebuild on save; after editing `_config.yml`, stop and start again.
On Windows Git Bash, put `MSYS_NO_PATHCONV=1` in front of the command.

## Deployment

Push to `main`. About 1–3 minutes later the site is updated. Nothing needs to be built or uploaded by hand.

```
git push (main)
   │
   ▼
GitHub Actions: .github/workflows/deploy.yml
   1. check out the source
   2. production build            → _site/
   3. push _site/ to the "deploy" branch
   4. call the server's website-deploy.php
   │
   ▼
Lab server: website-deploy.php (web root, next to index.php)
   5. check the secret
   6. ask GitHub for the latest commit of the "deploy" branch
   7. download it (tar.gz) and unpack into a temporary folder
   8. move it into the web root (only what deploy installed is replaced)
```

### On GitHub (`.github/workflows/deploy.yml`)

Runs on GitHub's machines, so your own computer does not need to be on.

1. **Check out** the pushed `main`.
2. **Build** with `JEKYLL_ENV=production bundle exec jekyll build`, the same as a local production build. The result is `_site/`.
3. **Push `_site/` to the `deploy` branch** of this repository. The branch is overwritten each time, so it always holds only the latest built site. Do not edit it by hand.
4. **Call the server**: a POST to `https://hvcl.korea.ac.kr/website-deploy.php` with the secret `DEPLOY_TOKEN` and the commit id just pushed.

### On the server (`deploy/website-deploy.php`)

5. **Check the secret.** The file holds only the SHA-256 hash of `DEPLOY_TOKEN`. A call with a wrong or missing secret gets 403 and changes nothing.
6. **Ask GitHub for the latest `deploy` commit.** The caller cannot choose what is installed. If GitHub does not show the new commit yet, the script asks again a few times, 5 seconds apart.
7. **Download and unpack** that commit into `website-deploy.tmp/`. The server's PHP has no zip extension, so it uses tar.gz with PHP's built-in Phar. A build without `index.html` is refused.
8. **Swap.** What the last deploy installed in the web root (`index.html`, `news/`, `css/`, ...; listed in `website-deploy.manifest`) is moved into `website-deploy.old/`, and the new files and folders are moved in. Moving (renaming) instead of copying makes the switch almost instant. Anything the new build no longer has (e.g. a deleted page) goes away with `website-deploy.old/`.

   The web root also holds WordPress and other folders, so the script never touches anything it did not install: WordPress files (`wp-*`), `index.php`, `.well-known`, `phpMyAdmin`, `wiki` and the like are protected. If the build contains a name that already exists in the web root and was not installed by deploy, it stops without changing anything.

### Checking a deploy

- GitHub repository → **Actions** tab. A green check means the site was updated. A red X shows which step stopped.
- Run it again without a code change: Actions → **Deploy** → **Run workflow**.
- Opening https://hvcl.korea.ac.kr/website-deploy.php in a browser shows whether the server is ready (all lines should say `yes`). It changes nothing.

### When something fails

| Fails at | Result |
| --- | --- |
| 2. Build (e.g. a Liquid or YAML error) | Steps 3–4 do not run. The site stays as it was. |
| 5. Secret | Refused. The site stays as it was. |
| 7. Download or unpack | The temporary folder is deleted. The site stays as it was. |
| 8. Swap | If any file or folder cannot be moved, everything moved so far is put back. |

In every case the last working version stays online. The site is never left half updated.

### Good to know

- **The only way to change the site is to push to `main`.** Editing on github.com and committing there works too. Files that deploy installed in the server's web root (see `website-deploy.manifest`) are replaced by the next deploy, so do not edit them there.
- `index.php` and `website-deploy.php` in the server's web root are not touched by deploys. Their sources are `deploy/index.php` and `deploy/website-deploy.php`; to change them, edit them here and upload them with WP File Manager.
- `website-deploy.lock` (keeps two deploys from running at the same time) and `website-deploy.manifest` (what deploy installed) stay in the server's web root. Do not delete the manifest: without it, the next deploy refuses to replace the site.
- The root `index.php` shows the new homepage (`index.html`) at https://hvcl.korea.ac.kr/, and sends old WordPress links (`?page_id=...`) to the matching new page. Other requests, such as the admin login, still go to WordPress. The old WordPress pages can still be opened by adding any word to the address, e.g. `/?old` or `/?page_id=5770&old`.

### Setup (already done; needed again only if the secret is replaced)

1. Make a secret and its hash in PowerShell:
   ```powershell
   $s = "$([guid]::NewGuid())$([guid]::NewGuid())" -replace '-',''; "secret: $s"; "hash:   " + (-join ([Security.Cryptography.SHA256]::Create().ComputeHash([Text.Encoding]::UTF8.GetBytes($s)) | % { $_.ToString('x2') }))
   ```
2. GitHub repository → Settings → Secrets and variables → Actions → set `DEPLOY_TOKEN` to the **secret**.
3. Put the **hash** in `$TOKEN_SHA256` in `deploy/website-deploy.php`, commit it, and upload the file to the server's web root. The hash is safe to commit; the secret itself goes only into GitHub Secrets.
