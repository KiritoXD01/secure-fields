# Secure Fields website

Static landing and documentation pages for the Secure Fields project. No build step is required.

## Contents

- `index.html` — project overview, problem statement, how it works, planned packages, security limits, status
- `docs.html` — structured documentation draft with links to repository Markdown sources on GitHub
- `css/site.css` — shared styles
- `js/i18n.js` — Spanish/English language switch (default: Spanish)
- `.nojekyll` — tells GitHub Pages not to run Jekyll

## Local preview

From this directory:

```bash
python3 -m http.server 8765 --bind 127.0.0.1
```

Open `http://127.0.0.1:8765/` for the landing page and `http://127.0.0.1:8765/docs.html` for documentation.

Links to specification and package Markdown files point to GitHub so they work both from a local preview of this directory and from the published site.

## GitHub Pages

The workflow [`.github/workflows/pages.yml`](../.github/workflows/pages.yml) publishes this directory to GitHub Pages. The first successful run also requests Pages enablement (`enablement: true` on `actions/configure-pages`). If that request is denied, a repository admin must set **Settings → Pages → Source** to **GitHub Actions**.

Expected project URL after Pages is enabled and the workflow succeeds:

`https://kiritoxd01.github.io/secure-fields/`

Production deploys run on pushes to `master` that touch `website/` or the Pages workflow. The landing-docs branch can also deploy so the site can be reviewed before merge. Until that first successful deploy, the Pages URL may still return 404.

## Accuracy

The site reflects the experimental, not-audited status of the project. Packages are not released. Do not treat conceptual API examples as implemented.
