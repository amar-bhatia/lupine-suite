# shared builder for the help pages
import html, os
OUT = 'd:/apps/wamp64/www/pos_single/help/'
PAGES = [
  ('index.html', 'Start here', 'Overview and “I want to…” finder'),
  ('01-getting-started.html', '1. Getting around', 'Login, screen layout, tables, forms'),
  ('02-first-time-setup.html', '2. First-time setup', 'Company, GSTIN, masters, users'),
  ('03-clients-vendors.html', '3. Clients, vendors, projects', 'The people you trade with'),
  ('04-items-stock.html', '4. Items & stock', 'Products, inward stock, expiry'),
  ('05-selling.html', '5. Selling', 'Invoice, POS, receipts, returns, challan'),
  ('06-buying.html', '6. Buying', 'Purchase orders, expenses, debit notes'),
  ('07-leads-quotations.html', '7. Leads & quotations', 'Simple CRM'),
  ('08-assets.html', '8. Fixed assets', 'Register, depreciation, reports'),
  ('09-reports.html', '9. Reports & GST', 'Financial report, GSTR, Tax Saver'),
  ('10-faq.html', '10. FAQ & glossary', 'Problems, terms, who can do what'),
]
def fig(name, title, items, wide=False):
    lis = ''.join('<li>%s</li>' % i for i in items)
    return ('<figure class="shot%s"><a href="img/%s.png" class="zoom" title="Click to enlarge"><img src="img/%s.png" alt="%s" loading="lazy"></a>'
            '<figcaption><strong>%s</strong><ol class="legend">%s</ol></figcaption></figure>') % (' wide' if wide else '', name, name, html.escape(title), title, lis)
def steps(items):
    return '<ol class="steps">' + ''.join('<li>%s</li>' % i for i in items) + '</ol>'
def note(kind, text):
    label = {'tip':'Tip','warn':'Careful','info':'Good to know'}[kind]
    return '<div class="note %s"><b>%s:</b> %s</div>' % (kind, label, text)
def menu(path):
    return '<span class="menupath">%s</span>' % ' <i>›</i> '.join(path.split(' > '))
def build(idx, title, lead, body):
    fn = PAGES[idx][0]
    nav = ''.join('<a href="%s"%s><b>%s</b><small>%s</small></a>' % (f, ' class="on"' if f == fn else '', t, d) for f, t, d in PAGES)
    prev = ('<a class="pn" href="%s">← %s</a>' % (PAGES[idx-1][0], PAGES[idx-1][1])) if idx > 0 else '<span></span>'
    nxt = ('<a class="pn" href="%s">%s →</a>' % (PAGES[idx+1][0], PAGES[idx+1][1])) if idx < len(PAGES)-1 else '<span></span>'
    doc = '''<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>%(title)s · Lupine Suite User Guide</title>
<link rel="stylesheet" href="help.css"></head>
<body>
<header class="top"><button id="navtoggle" aria-label="Menu">☰</button><a class="brand" href="index.html">Lupine Suite <span>User Guide</span></a>
<a class="backapp" href="../dashboard">← Back to the application</a></header>
<div class="layout">
<nav class="side" id="side">%(nav)s</nav>
<main class="doc">
<h1>%(title)s</h1>
<p class="lead">%(lead)s</p>
%(body)s
<div class="pager">%(prev)s%(nxt)s</div>
<p class="foot">Screenshots are taken from the demo company “Sunrise Trading Company”. Red numbered markers match the numbered list under each screenshot. Click any screenshot to enlarge it.</p>
</main></div>
<div id="lightbox" hidden><img alt=""></div>
<script src="help.js"></script>
</body></html>''' % dict(title=title, lead=lead, body=body, nav=nav, prev=prev, nxt=nxt)
    open(OUT + fn, 'w', encoding='utf8').write(doc)
    print('wrote', fn, len(doc)//1024, 'KB')
