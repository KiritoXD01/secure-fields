# Secure Fields website

Static landing and documentation pages for the Secure Fields project. No build step is required.

## Contents

- `index.html` — project overview, problem statement, how it works, planned packages, security limits, status
- `docs.html` — structured documentation draft with links to repository Markdown sources
- `css/site.css` — shared styles
- `js/i18n.js` — Spanish/English language switch (default: Spanish)

## Local preview

From this directory:

```bash
python3 -m http.server 8765 --bind 127.0.0.1
```

Open `http://127.0.0.1:8765/` for the landing page and `http://127.0.0.1:8765/docs.html` for documentation.

Links to specification files use paths such as `../specification/PROTOCOL.md`. Those work when browsing from a full repository checkout; they are not served by `http.server` when it is started only from `website/`.

## Accuracy

The site reflects the experimental, not-audited status of the project. Packages are not released. Do not treat conceptual API examples as implemented.