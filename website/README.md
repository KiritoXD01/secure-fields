# Secure Fields website

Static landing and documentation pages for the Secure Fields project. No build step is required.

## Contents

- `index.html` — project overview, problem statement, how it works, experimental PHP/JS packages, Laravel still planned, security limits, status
- `docs.html` — structured documentation with experimental package APIs and links to repository Markdown sources on GitHub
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

The workflow [`.github/workflows/pages.yml`](../.github/workflows/pages.yml) publishes this directory to GitHub Pages.

Published URL:

`https://kiritoxd01.github.io/secure-fields/`

Production deploys run on pushes to `master` that touch `website/` or the Pages workflow. Changes on a feature branch do not update the live site until they are merged to `master`.

## Accuracy

The site reflects the experimental, not-audited status of the project. PHP and JavaScript implementations exist in the repository and are unreleased. Laravel is not implemented. Do not treat experimental API examples as production-ready, and do not invent published Composer or npm install commands.

The published Pages site is static. The runnable decrypting example is [`examples/client-server/`](../examples/client-server/) and must be started locally.
