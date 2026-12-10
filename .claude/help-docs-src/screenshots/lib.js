const { chromium } = require('playwright-core');
const fs = require('fs');
const BASE = 'http://localhost/pos_single/';
const OUT = 'd:/apps/wamp64/www/pos_single/help/img/';
fs.mkdirSync(OUT, { recursive: true });
async function start() {
  const browser = await chromium.launch({ executablePath: 'C:/Program Files/Google/Chrome/Application/chrome.exe', headless: true });
  const ctx = await browser.newContext({ viewport: { width: 1366, height: 800 }, deviceScaleFactor: 1 });
  const page = await ctx.newPage();
  return { browser, page };
}
async function login(page, email='admin@example.com') {
  await page.goto(BASE + 'login');
  await page.fill('input[name="Username"]', email);
  await page.fill('input[name="Password"]', '123456');
  await Promise.all([page.waitForNavigation().catch(()=>{}), page.click('button.login100-form-btn')]);
}
// marks: [{sel, n, pos:'tl'|'tr'|'bl'|'br'|'l'|'r', nth, pad}]
async function shot(page, name, marks = [], opts = {}) {
  await page.evaluate(async (marks) => {
    document.querySelectorAll('.hx-mark').forEach(e => e.remove());
    for (const m of marks) {
      let els;
      if (m.label) {
        els = Array.from(document.querySelectorAll('.content-wrapper label, .content-wrapper th, .content-wrapper h3, .content-wrapper h4, .content-wrapper .box-title'))
          .filter(l => { const t = l.textContent.replace(/\s+/g,' ').trim().toLowerCase(); const q = m.label.toLowerCase(); return m.any ? t.includes(q) : t.startsWith(q); })
          .map(l => m.whole ? (l.closest('.box, .panel') || l) : (l.closest('.form-group') || l.parentElement));
      } else els = Array.from(document.querySelectorAll(m.sel));
      els = els.filter(e => { const r = e.getBoundingClientRect(); return r.width > 0 && r.height > 0; });
      if (m.text) els = els.filter(e => e.textContent.trim().toLowerCase().includes(m.text.toLowerCase()));
      const el = els[m.nth || 0];
      if (!el) { console.log('NOT FOUND ' + m.sel); window.__missing = (window.__missing||[]).concat(m.sel); continue; }
      const r = el.getBoundingClientRect();
      const pad = m.pad == null ? 3 : m.pad;
      const x = r.left + window.scrollX - pad, y = r.top + window.scrollY - pad, w = r.width + pad*2, h = r.height + pad*2;
      const box = document.createElement('div');
      box.className = 'hx-mark';
      box.style.cssText = `position:absolute;left:${x}px;top:${y}px;width:${w}px;height:${h}px;border:3px solid #e11d48;border-radius:6px;box-shadow:0 0 0 2px rgba(255,255,255,.7);z-index:2147483000;pointer-events:none;box-sizing:border-box`;
      document.body.appendChild(box);
      const b = document.createElement('div');
      b.className = 'hx-mark';
      b.textContent = m.n;
      const pos = m.pos || 'tl';
      let bx = x - 14, by = y - 14;
      if (pos.includes('r')) bx = x + w - 14;
      if (pos === 'l') { bx = x - 34; by = y + h/2 - 14; }
      if (pos === 'r') { bx = x + w + 6; by = y + h/2 - 14; }
      if (pos.includes('b')) by = y + h - 14;
      b.style.cssText = `position:absolute;left:${bx}px;top:${by}px;width:28px;height:28px;border-radius:50%;background:#e11d48;color:#fff;font:700 15px/28px Arial,sans-serif;text-align:center;border:2px solid #fff;box-shadow:0 1px 4px rgba(0,0,0,.5);z-index:2147483001;pointer-events:none`;
      document.body.appendChild(b);
    }
  }, marks);
  const file = OUT + name + '.png';
  let clip = opts.clip, full = !!opts.full;
  if (opts.region) {
    const r = opts.region; full = true;
    const sh = await page.evaluate(() => Math.max(document.documentElement.scrollHeight, document.body.scrollHeight));
    const y0 = r.y == null ? 52 : r.y;
    clip = { x: r.x == null ? 230 : r.x, y: y0, width: r.w || 1136, height: Math.max(100, Math.min(r.h || 800, sh - y0)) };
  }
  await page.screenshot({ path: file, fullPage: full, clip });
  const miss = await page.evaluate(() => { const m = window.__missing || []; window.__missing = []; return m; });
  if (miss.length) console.log('  MISSING in ' + name + ': ' + miss.join(' | '));
  await page.evaluate(() => document.querySelectorAll('.hx-mark').forEach(e => e.remove()));
  console.log('saved ' + name);
}
async function go(page, path, wait=700) {
  await page.goto(BASE + path, { waitUntil: 'networkidle' }).catch(()=>{});
  await page.waitForTimeout(wait);
}
module.exports = { start, login, shot, go, BASE };
// pick an option in a bootstrap-multiselect single select by visible text (substring)
async function pickMulti(page, selSelector, text) {
  const grp = page.locator(selSelector + ' + .btn-group');
  await grp.locator('button.multiselect').click();
  await page.waitForTimeout(250);
  const opt = grp.locator('ul.multiselect-container li', { hasText: text }).first();
  await opt.locator('label, a').first().click();
  await page.waitForTimeout(1200);
  await page.keyboard.press('Escape');
  await page.mouse.click(800, 25).catch(()=>{});
}
module.exports.pickMulti = pickMulti;

async function pickMultiIdx(page, selSelector, idx=0) {
  const grp = page.locator(selSelector + ' + .btn-group');
  await grp.locator('button.multiselect').click();
  await page.waitForTimeout(250);
  await grp.locator('ul.multiselect-container li').nth(idx).locator('label, a').first().click();
  await page.waitForTimeout(1200);
  await page.mouse.click(800, 25).catch(()=>{});
}
module.exports.pickMultiIdx = pickMultiIdx;
