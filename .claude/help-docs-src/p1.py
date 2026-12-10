from helpbase import *

# ------------------------------------------------------------------ INDEX
b = '''
<p>Lupine Suite is one program that does your <b>billing</b>, <b>stock</b>, <b>purchases</b>, <b>expenses</b>, <b>fixed assets</b> and <b>GST reports</b>.
Because it does a lot, the menu looks long the first time. You do <b>not</b> need to learn all of it. Most people use five or six screens every day.
This guide shows you which ones, in what order, with a marked screenshot for every step.</p>

<h2>If you are new, read in this order</h2>
<div class="cards">
<a class="card" href="01-getting-started.html"><b>1. Getting around</b><span>Log in, find your way around the menu, use tables and forms. 10 minutes.</span></a>
<a class="card" href="02-first-time-setup.html"><b>2. First-time setup</b><span>Company details, your GSTIN, units, categories, users. Do this once.</span></a>
<a class="card" href="03-clients-vendors.html"><b>3. Clients &amp; vendors</b><span>Who you sell to and buy from.</span></a>
<a class="card" href="04-items-stock.html"><b>4. Items &amp; stock</b><span>What you sell, and how stock goes in.</span></a>
<a class="card" href="05-selling.html"><b>5. Selling</b><span>Invoice, POS bill, receipts, returns, delivery challan.</span></a>
<a class="card" href="06-buying.html"><b>6. Buying</b><span>Purchase orders, expenses, debit notes.</span></a>
</div>
<p>Then, only if you need them:</p>
<div class="cards">
<a class="card" href="07-leads-quotations.html"><b>7. Leads &amp; quotations</b><span>Track enquiries and send price quotes.</span></a>
<a class="card" href="08-assets.html"><b>8. Fixed assets</b><span>Computers, furniture, machinery and their depreciation.</span></a>
<a class="card" href="09-reports.html"><b>9. Reports &amp; GST</b><span>Financial report, GSTR-1 / GSTR-3B export, Tax Saver.</span></a>
<a class="card" href="10-faq.html"><b>10. FAQ &amp; glossary</b><span>Something went wrong? A word you do not know? Look here.</span></a>
</div>

<h2>I want to… (task finder)</h2>
<table class="t">
<tr><th style="width:42%">I want to…</th><th>Go to</th><th>Guide</th></tr>
<tr><td>Make a GST invoice for a customer</td><td>''' + menu('Finance > Invoice > Create') + '''</td><td><a href="05-selling.html#invoice">Selling → Invoice</a></td></tr>
<tr><td>Bill a walk-in customer quickly at the counter</td><td>''' + menu('Point of Sale') + '''</td><td><a href="05-selling.html#pos">Selling → POS</a></td></tr>
<tr><td>Record that a customer paid me</td><td>''' + menu('Finance > Invoice > Manage') + ''' → receipts icon</td><td><a href="05-selling.html#receipt">Selling → Receipts</a></td></tr>
<tr><td>Customer returned goods</td><td>''' + menu('Finance > Sales Return > Credit Note > Create') + '''</td><td><a href="05-selling.html#credit">Selling → Credit note</a></td></tr>
<tr><td>Send goods without billing yet</td><td>''' + menu('Finance > Delivery Challan > Create Challan') + '''</td><td><a href="05-selling.html#challan">Selling → Delivery challan</a></td></tr>
<tr><td>Bring new stock in (I bought goods)</td><td>''' + menu('Inventory > Add Stock') + '''</td><td><a href="04-items-stock.html#stock">Items &amp; stock → Add stock</a></td></tr>
<tr><td>Add a new product / service</td><td>''' + menu('Items > Add Item') + '''</td><td><a href="04-items-stock.html#item">Items &amp; stock → Items</a></td></tr>
<tr><td>Check how much stock is left</td><td>''' + menu('Items > Manage Items') + ''' or ''' + menu('Inventory > Inward/Outward Reports') + '''</td><td><a href="04-items-stock.html#reports">Items &amp; stock → Stock reports</a></td></tr>
<tr><td>See which goods are about to expire</td><td>''' + menu('Inventory > Expiring Stocks') + '''</td><td><a href="04-items-stock.html#expiry">Items &amp; stock → Expiry</a></td></tr>
<tr><td>Record a bill I paid (rent, electricity, travel…)</td><td>''' + menu('Finance > Expense > Add Expense') + '''</td><td><a href="06-buying.html#expense">Buying → Expense</a></td></tr>
<tr><td>Send a purchase order to a vendor</td><td>''' + menu('Finance > Purchase Order > Create') + '''</td><td><a href="06-buying.html#po">Buying → Purchase order</a></td></tr>
<tr><td>Return goods to a vendor</td><td>''' + menu('Finance > Purchase Return > Debit Note > Create') + '''</td><td><a href="06-buying.html#debit">Buying → Debit note</a></td></tr>
<tr><td>File GSTR-1 / GSTR-3B</td><td>''' + menu('Finance > Reports > GSTR') + '''</td><td><a href="09-reports.html#gstr">Reports → GSTR</a></td></tr>
<tr><td>See profit, sales and expenses for a period</td><td>''' + menu('Finance > Reports > Financial Report') + '''</td><td><a href="09-reports.html#financial">Reports → Financial report</a></td></tr>
<tr><td>Add a new employee login</td><td>''' + menu('Relationships > Users > Add User') + ''' (admin)</td><td><a href="02-first-time-setup.html#users">Setup → Users</a></td></tr>
<tr><td>Change my password</td><td>Your name (top right) → Reset Password</td><td><a href="01-getting-started.html#password">Getting around → Password</a></td></tr>
</table>

<h2>The big picture in one minute</h2>
<p>Everything in the software follows the way a normal business works:</p>
<ol class="steps">
<li><b>Set up once</b> – your company, your GSTIN, units of measure, item categories, users.</li>
<li><b>Add your people and products</b> – clients (customers), vendors (suppliers), items.</li>
<li><b>Buy</b> – record stock coming in (<i>Add Stock</i>), plus expenses and purchase orders.</li>
<li><b>Sell</b> – make invoices or POS bills; the software reduces stock for you and works out CGST / SGST / IGST.</li>
<li><b>Get paid</b> – record receipts against invoices; the invoice list shows what is still outstanding.</li>
<li><b>Correct</b> – use credit notes (customer returns) and debit notes (returns to vendors) instead of editing old bills.</li>
<li><b>Report</b> – export GSTR-1 / GSTR-3B, check the financial report, read Tax Saver suggestions.</li>
</ol>
''' + note('info', 'Stock and GST are automatic. When you save an invoice the stock goes down; when you add stock, a credit note, or a purchase it goes up. GST is split into CGST + SGST (same state) or IGST (different state) by the software from the GSTINs and states – you cannot and do not need to type the tax type yourself.') + '''
<h2>Three golden rules</h2>
<ul>
<li><b>Do not delete to “fix”.</b> A wrong invoice with payments or credit notes cannot be deleted at all. Use a credit note or ask your admin.</li>
<li><b>Fill the red-star (<span style="color:#c00">*</span>) fields.</b> The form will not save without them and shows a message next to the missing field.</li>
<li><b>Get the master data right first.</b> Correct HSN code and GST rate on every item, and correct GSTIN + state on every client and vendor, saves you from wrong GST later.</li>
</ul>
<p>Not sure where something is? Type part of its name in the <b>Search…</b> box at the top of the left menu – it filters the menu as you type (see <a href="01-getting-started.html#sidebar">Getting around</a>).</p>
'''
build(0, 'Lupine Suite – User Guide', 'Plain-language, step-by-step help for everyone using the software. Start with the order below.', b)

# ------------------------------------------------------------------ 01 GETTING STARTED
b = '''
<div class="toc"><b>On this page</b><ul>
<li><a href="#login">Logging in</a></li><li><a href="#dashboard">The dashboard</a></li><li><a href="#sidebar">The left menu</a></li>
<li><a href="#password">Your name menu &amp; password</a></li><li><a href="#tables">Working with lists (tables)</a></li><li><a href="#forms">Working with forms</a></li><li><a href="#reminders">Reminders</a></li></ul></div>

<h2 id="login">Logging in</h2>
<p>Open the address your administrator gave you (for example <code>http://your-server/pos_single/</code>). You will see the login page.</p>
''' + steps(['Type your <b>email id</b> and <b>password</b>.','Press <span class="btnname">LOGIN</span>. You land on the <a href="#dashboard">dashboard</a>.','Forgot your password? Use the <b>Forgot Password?</b> link under the button – you are asked for a one-time code (OTP) to set a new one.']) + fig('login','The login page',['Your email id (this is your user name).','Your password.','The LOGIN button.']) + note('tip','There is no “organisation name” to type. Only email and password.') + note('warn','The demo database comes with the logins <code>admin@example.com</code> and <code>user@example.com</code> (password <code>123456</code>). In a real installation, change these passwords on the first day.') + '''

<h2 id="dashboard">The dashboard</h2>
<p>The dashboard is your home page (click <b>Dashboard</b> in the menu or the logo at any time). It is a summary only – you do not enter anything here.</p>
''' + fig('dashboard','The dashboard',['The left <b>menu</b>. Everything in the program is reached from here.','<b>Search…</b> box – filters the menu so you can find a screen by typing.','The <b>bell with +</b> – create a reminder for yourself.','<b>Your name</b> – opens the account menu (reset password, sign out).','<b>Today’s Revenue</b> – what you billed today.','<b>Items</b> – how many items you have. Click “More info” to open the item list.','<b>Reminders</b> – your upcoming reminders (nearest first).','<b>Inward/Outward report</b> – the most recent stock movement per item: opening, in, out and closing quantity.','<b>Help</b> – opens this user guide in a new tab (the same as <b>User Guide</b> in the left menu).'],wide=True) + '''
<p>Further down the dashboard you also get <b>Items expiring / perishing</b> in the next 7, 15 or 30 days (red boxes – click <i>Return</i> or <i>View</i>), and three charts: <b>Category-wise sale</b>, <b>Received v/s Outstanding</b> and <b>Month-on-month sales growth</b>.</p>

<h2 id="sidebar">The left menu</h2>
<p>The menu is grouped by <i>what you are doing</i>. Click a group to open it; click again to close it. Groups with an arrow (›) open sub-groups. The current page is highlighted.</p>
''' + fig('sidebar-invoice','The menu with Finance › Invoice opened',['<b>Finance</b> – a group (click to open).','<b>Invoice</b> – a sub-group inside Finance.','<b>Create</b> – the actual page. “Manage” lists existing invoices; “Settings” sets default terms.','<b>Search…</b> – type e.g. “debit” and the menu shows only the matching entries.']) + '''
<table class="t">
<tr><th>Menu group</th><th>What it is for</th></tr>
<tr><td><b>Dashboard</b></td><td>Summary home page.</td></tr>
<tr><td><b>Lead</b></td><td>Enquiries from prospective customers (a small CRM). <a href="07-leads-quotations.html">Guide 7</a>.</td></tr>
<tr><td><b>Relationships</b></td><td><b>Users</b> (your staff logins, admin only), <b>Clients</b> (customers), <b>Vendors</b> (suppliers). <a href="03-clients-vendors.html">Guide 3</a>.</td></tr>
<tr><td><b>Projects</b></td><td>Optional: group invoices under a client’s project. <a href="03-clients-vendors.html#projects">Guide 3</a>.</td></tr>
<tr><td><b>Items</b></td><td>Products and services you sell, and their categories. <a href="04-items-stock.html">Guide 4</a>.</td></tr>
<tr><td><b>Inventory</b></td><td>Stock coming in (Add Stock), movement history, expiring and perishing stock. <a href="04-items-stock.html">Guide 4</a>.</td></tr>
<tr><td><b>Point of Sale</b></td><td>Fast counter billing. <a href="05-selling.html#pos">Guide 5</a>.</td></tr>
<tr><td><b>Finance</b></td><td>The accounting heart: Delivery Challan, Assets, Purchase Order, Invoice, Sales Return (credit note), Expense, Purchase Return (debit note), Your GSTIN, Reports.</td></tr>
<tr><td><b>Reminders</b></td><td>List of your reminders.</td></tr>
<tr><td><b>User Guide</b></td><td>Opens this help in a new tab.</td></tr>
<tr><td><b>Settings</b></td><td>Company profile and masters (admin), Reset Password. <a href="02-first-time-setup.html">Guide 2</a>.</td></tr>
</table>
''' + note('info','You may not see every entry. Staff with <b>Limited Access</b> do not see Users, Add Project, View Expenses, Company settings or Masters. Only an <b>Admin</b> sees them. See <a href="10-faq.html#access">who can do what</a>.') + '''

<h2 id="password">Your name menu &amp; password</h2>
<p>Click your name at the top right.</p>
''' + fig('user-menu','The account menu',['Your name and the date your login was created.','<b>Reset Password</b> – change your own password (you will be asked for the old one).','<b>Sign out</b> – always sign out on a shared computer.']) + '''

<h2 id="tables">Working with lists (tables)</h2>
<p>Every “Manage …” page is a list with the same tools. Learn them once and you know all lists.</p>
''' + fig('client-manage','A typical list – Manage Clients',['<b>Add</b> button – opens the empty form to create a new record.','<b>Export</b> – downloads the list as an Excel file (not on every list).','<b>Search</b> – type any part of a name, number or city; the list filters instantly.','Click a <b>column heading</b> to sort A→Z / Z→A. Click again to reverse.','Star <b>ratings</b> and other columns are display only.']) + steps(['<b>Show 10 entries</b> (top-left of the table) – change to 25, 50 or 100 rows per page. Use the page numbers at the bottom-right to move between pages.','On a narrow screen, extra columns are hidden. Click the round green <b>+</b> at the start of a row to open it and see the hidden columns and the <b>Action</b> buttons.']) + fig('client-row-actions','Row opened with the green + – the action buttons',['<b>Manage details</b> (blue) – opens the record’s sub-pages (here: the client’s GSTINs).','<b>Edit</b> (orange) – change the record. Admin only for clients, vendors and items.','<b>Delete</b> (red) – asks for confirmation. Admin only.','Click the <b>+</b> at the row start to open / close this panel.']) + '''
<h3>Filter panels on finance lists</h3>
<p>Invoice, credit note, debit note, challan, purchase order and expense lists have a <b>Filters</b> box on top. Choose your options (GSTIN, dates, client…) and press <span class="btnname">Filter</span>; press <span class="btnname">Reset</span> to clear. The coloured tiles above the invoice filter (Total Sales, Total Received, Outstandings, Overdue) follow the filter.</p>

<h2 id="forms">Working with forms</h2>
<p>All “Add …” and “Create …” pages follow the same pattern.</p>
''' + fig('client-add','A typical form – Add Client',['Label with a red <b>*</b> = required. The form will not save while it is empty.','Dropdowns with a search icon let you type to find a value.','Blue link next to a label (e.g. <i>Add Industry</i>) = <b>quick add</b>: create the missing master value without leaving the page.','Selecting a state fills the list of cities.','The green <b>Save</b> button is at the bottom (or top-right) of the form.','The <b>Manage …</b> button on the top-right switches to the list page.'], wide=False).replace('</ol>','</ol>') + '''
<ul>
<li>After you press Save, a <b>green</b> bar means success; a <b>red</b> bar or red text under a field means something needs correcting. Fix it and save again.</li>
<li>Dates are typed as <code>YYYY-MM-DD</code> (for example <code>2026-12-11</code>) or picked from the calendar.</li>
<li>Money amounts are in rupees with two decimals. The software rounds each line to the paisa.</li>
<li>Do not press the browser Back button after saving – you may save twice. Use the menu instead.</li>
</ul>
''' + note('warn','If a page ever shows <b>“Sorry, But you do not have authorization to access this page”</b>, your login is Limited Access and the action needs an Admin.') + '''

<h2 id="reminders">Reminders</h2>
<p>Click the <b>bell +</b> icon (top right) to leave yourself a note with a date and time – for example “File GSTR-3B for November”. Saved reminders show on the dashboard and under <b>Reminders</b> in the menu.</p>
''' + fig('reminder-modal','Create Reminder pop-up',['Pick the date &amp; time, write the task, press <b>Set Reminder</b>.']) + '''
<h2>Next</h2><p>Go on to <a href="02-first-time-setup.html">First-time setup</a> if this is a new installation, otherwise jump to the task you need from the <a href="index.html">start page</a>.</p>
'''
build(1, 'Getting around', 'Log in, understand the menu and learn the three screen types you will meet everywhere: dashboard, lists and forms.', b)

# ------------------------------------------------------------------ 02 FIRST TIME SETUP
b = '''
<div class="toc"><b>Do these in this order (about 30 minutes)</b><ul>
<li><a href="#company">1. Company profile</a></li><li><a href="#gstin">2. Your GSTIN</a></li><li><a href="#masters">3. Units, categories and other masters</a></li>
<li><a href="#settings">4. Default terms for invoices and purchase orders</a></li><li><a href="#users">5. Users, roles and permissions</a></li></ul></div>
''' + note('info','Most of this page is for the <b>Admin</b>. If you cannot see <i>Settings › Company</i> in your menu you have Limited Access; ask your admin to do these steps.') + '''

<h2 id="company">1. Company profile</h2>
<p>This is the name, address and identity printed on your documents.</p>
<p>Go to ''' + menu('Settings > Company') + '''.</p>
''' + fig('company-edit','Edit Company Details',['<b>Company Name</b> – printed at the top of every invoice.','<b>Email</b> – used as the sender / contact on documents.','<b>Firm Type</b> – Proprietorship, Partnership, Private Limited etc.','<b>PAN</b> – your 10-character PAN (like <code>ABCDE1234F</code>). CIN is optional and only for companies.','<b>Edit banking details</b> – your bank account (and optional UPI QR code) printed on invoices under “Payment Options”.','<b>Manage billing addresses</b> – extra addresses. (Your GST registrations are separate – see step 2.)','<b>Update Company Details</b> saves. Also upload your <b>logo</b> and <b>signature</b> (PNG) on this page; they appear on invoices.'],wide=True) + note('tip','Fill in the bank details now. Without them the “Payment Options” block on the invoice shows an “Add Bank Details” button instead of your account.') + '''

<h2 id="gstin">2. Your GSTIN (GST registration)</h2>
<p>Every invoice needs to know <i>which of your GST registrations</i> it is issued under. Add each GSTIN you hold (one per state).</p>
<p>Go to ''' + menu('Finance > Your GSTIN > Add GSTIN') + '''.</p>
''' + fig('gstin-add','Add Billing Address (your GSTIN)',['<b>GSTIN</b> – your 15-character GST number. The first two digits are the state code and must match the state you choose.','<b>Select state</b> – the state of this registration. The software compares it with your customer’s state to choose CGST+SGST or IGST.','<b>Composition scheme</b> – tick only if this GSTIN is under composition. Then documents are issued as a <b>Bill of Supply</b> with no GST charged.','<b>Billing Address</b> – the address printed for this GSTIN.','<b>Save</b>.']) + '''
<p>See all your registrations at ''' + menu('Finance > Your GSTIN > Manage GSTIN') + '''. You pick one of them on every invoice, POS bill, expense and stock entry.</p>
''' + fig('gstin-manage','Manage GSTIN list',['<b>Add Billing Address</b> – add another GSTIN.','Your GSTIN number.','<b>Action</b> – edit or delete.'],wide=False) + note('warn','You cannot create an invoice until at least one GSTIN is added: the first dropdown on the invoice form would be empty.') + '''

<h2 id="masters">3. Units, categories and other masters</h2>
<p>“Masters” are the small pick-lists that other forms use. They are quick to set up, and you can also add any of them later from the blue <i>Add …</i> link next to the dropdown while filling a form.</p>
<table class="t"><tr><th>Master</th><th>Where</th><th>Used for</th></tr>
<tr><td>Units of measure (UOM)</td><td>''' + menu('Settings > Masters > UOM') + '''</td><td>pcs, kg, litre, box… on item and invoice lines</td></tr>
<tr><td>Item categories</td><td>''' + menu('Items > Item Categories') + '''</td><td>Grouping items; the dashboard “category-wise sale” uses it</td></tr>
<tr><td>Industries</td><td>''' + menu('Settings > Masters > Industries') + '''</td><td>Describing clients and leads</td></tr>
<tr><td>Services</td><td>''' + menu('Settings > Masters > Services') + '''</td><td>What a vendor supplies</td></tr>
<tr><td>Roles</td><td>''' + menu('Settings > Masters > Roles') + '''</td><td>Job titles of contact persons and users (Manager, Director…)</td></tr></table>
''' + fig('uom-manage','Manage UOMs',['<b>Add UOM</b> – type a name such as “pcs” or “box” and save.','<b>Action</b> – edit or delete an existing one.']) + fig('category-add','Add Item Category',['Category name.','<b>Save</b>.']) + note('tip','Add the units you really use (pcs, kg, box, litre, hour…) and 5–10 categories. Do not over-think it; you can add more any time.') + '''

<h2 id="settings">4. Default terms for invoices and purchase orders</h2>
<p>The text you write once is copied onto every new document (you can still edit it on each document).</p>
<h3>Invoice terms &amp; conditions</h3>
<p>''' + menu('Finance > Invoice > Settings') + '''</p>
''' + fig('invoice-settings','Invoice Settings',['Your standard terms (payment due date, return policy, interest on late payment, jurisdiction).','<b>Save</b>.']) + '''
<h3>Purchase order terms</h3>
<p>''' + menu('Finance > Purchase Order > Settings') + ''' – set the default shipping terms and payment terms. See <a href="06-buying.html#po">Buying → Purchase order</a>.</p>

<h2 id="users">5. Users, roles and permissions</h2>
<p>Everyone who uses the software gets a personal login. Only an <b>Admin</b> can add users.</p>
<p>Go to ''' + menu('Relationships > Users > Add User') + '''.</p>
''' + fig('user-add','Add User',['<b>Full Name</b>.','<b>Gender</b>.','<b>Roles</b> – the person’s job title (Manager, Operations…). Informational only.','<b>Email ID</b> – their login name. It must be unique.','<b>Permission</b> – <b>Admin</b> (full access) or <b>User</b> (limited access). This is what controls what they can do.','<b>Save User</b>.']) + '''
<p>Manage existing users at ''' + menu('Relationships > Users > Manage Users') + ''': you can edit a user or <b>Disable</b> / enable the login when someone leaves. A disabled user cannot log in but their old documents stay.</p>
''' + fig('user-manage','Manage Users',['<b>Add User</b> (also <b>Import Users</b> from an Excel file).','<b>Status</b> – Active or Disabled. Click the red <i>Disable</i> button to switch off a login.','<b>Action</b> – edit the user.']) + note('info','<b>Admin</b> vs <b>User</b>: a User can create invoices, POS bills, receipts, stock entries, expenses etc. A User cannot edit or delete clients/vendors/items, add other users, open Company settings and Masters, or view the Expenses list. Full table in the <a href="10-faq.html#access">FAQ</a>.') + '''
<h2>Setup checklist</h2>
<ul>
<li>☐ Company name, PAN, firm type, logo, signature saved</li>
<li>☐ Bank details added</li>
<li>☐ At least one GSTIN added with the right state</li>
<li>☐ Units of measure and item categories added</li>
<li>☐ Invoice terms &amp; conditions written</li>
<li>☐ Staff logins created; default passwords changed</li>
</ul>
<p>Done? Continue with <a href="03-clients-vendors.html">Clients, vendors &amp; projects</a>.</p>
'''
build(2, 'First-time setup', 'Do these five things once, in this order, and the rest of the program just works.', b)
