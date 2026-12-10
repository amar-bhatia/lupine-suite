# Sources of the user guide (`/help/`)

The user guide is static HTML in `help/` (served at `http://localhost/pos_single/help/`), linked from the app via
**User Guide** (left menu) and **Help** (top bar) in `app/Modules/Layouts/Views/default_layout.php`.
The HTML and the screenshots (`help/img/*.png`) are generated; edit the sources here, then re-run.

* `p1.py`..`p4.py` + `helpbase.py` – page text (Python strings). `python p1.py` ... `python p4.py` rewrites `help/*.html`.
  Legends (`fig(...)`) must list the numbered markers in the same order as the marks in the screenshot scripts.
* `screenshots/` – Playwright (`npm i playwright-core`, uses the installed Chrome) scripts. `lib.js` logs in with the
  demo admin (`admin@example.com` / `123456`) and draws the numbered red boxes (`shot(page, name, marks, opts)`).
  They only READ and fill forms in the browser; nothing is ever saved. Run against the demo database (`pos_single_demo.sql`).
  Paths inside the scripts are absolute for the original machine: adjust `OUT` in `lib.js`.
* After a UI change: re-run the affected `bN.js`, check the picture, update the legend in the matching `pN.py`.
