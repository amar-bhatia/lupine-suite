---
name: finance-review
description: Review checklist for changes to the Lupine POS/Finance codebase — tenant isolation (CompID), route auth filters, subscription gating, money/tax math, stock consistency, SQL injection, XSS, and GST report impact. Use before committing or when asked to review a diff, branch or file in this repo.
---

# Review a change

1. Get the diff: `git diff` (unstaged) / `git diff --staged` / `git diff main...HEAD`.
2. For each changed file, read the full function, not only the hunk; copied logic is common, so
   `grep` for siblings of anything you flag.
3. Go through the checklist. Report only real problems, with `file:line`, a concrete failure scenario,
   and a suggested fix. Separate **new** problems from pre-existing ones (see
   `.claude/docs/known-issues.md`; don't re-report those unless the diff makes them worse).

## Checklist

**Tenant isolation**
- [ ] Every new/changed query on tenant data filters `CompID` from `$this->userdata`/`$this->user_data`, never from request input.
- [ ] Fetch-by-ID model methods take `$comp_id` **and use it** (or join a parent that does).
- [ ] Updates/deletes include `CompID` in the WHERE, or are preceded by an ownership fetch.

**Auth**
- [ ] New routes have `['filter' => 'auth_filter']` / `api_auth_filter` as the **3rd** argument.
- [ ] Admin-only actions check `Privilege == 'Admin'`.
- [ ] New public methods in `Webservices` controllers are intended to be endpoints.
- [ ] State changes are not reachable by plain GET links (new code).

**GST (India edition)**
- [ ] Document saves call `india_gst_normalize_post()` before reading `$_POST['Tax']`; no tax names trusted from the browser.
- [ ] Items keep ONE GST rate (`Tax='GST'`); intra-state = CGST+SGST (UTGST in UTs), inter-state = IGST.
- [ ] No new subscription gates (list queries keep the harmless `<= $subscription_end_date` cap).

**Money & tax**
- [ ] Amounts recomputed server-side; discount → tax order matches the invoice formula; `round(x, 2)`.
- [ ] JS totals (`assets/js/*.js`), detail view, PDF and Excel agree with the stored numbers.
- [ ] Tax names stay `CGST`/`SGST`/`IGST`; empty tax arrays handled.
- [ ] Receipts can't exceed outstanding; dates validated against the document date.
- [ ] GSTR-1/3B queries still produce correct figures (or the change is called out).

**Stock**
- [ ] Every Good-line create/delete/return moves `items.Qty`, `stock_inward_logs.RemainingQty` and `inward_outward_reports` together.
- [ ] Correct `reduceItemQty` argument order for the model used.
- [ ] Service lines don't touch stock.

**Data safety**
- [ ] No request data concatenated into SQL strings (`where('... "'.$x.'"')`, `orderBy($x)` unvalidated).
- [ ] User text escaped in views (`esc()`), including data rendered via DataTables `render_html`.
- [ ] Multi-table writes: failure part-way leaves a recoverable state (transaction on one connection).
- [ ] No hard delete of financial records without considering FK cascades.
- [ ] No secrets, `.env` values, or debug `print_r/echo/exit` left in.

**Mechanics**
- [ ] `php -l` passes on every changed PHP file.
- [ ] New table constants added; correct DB connection used.
- [ ] Style matches the surrounding file; no unrelated refactors mixed in.

## Output
A short list ordered by severity: **Blocker** (wrong money, cross-tenant access, data loss, auth bypass),
**Should fix**, **Nit**. If nothing is wrong, say so plainly.
