from helpbase import *

# ------------------------------------------------------------------ 07 LEADS
b = '''
<p>Leads are a light-weight sales diary: someone enquires, you write them down, follow up, send a quotation and – if they buy – make an invoice. You can ignore this whole section if you only need billing.</p>
<div class="toc"><b>On this page</b><ul><li><a href="#add">Adding a lead</a></li><li><a href="#manage">Finding and filtering leads</a></li><li><a href="#follow">Calls, meetings and quotations</a></li><li><a href="#forms">Web forms that capture leads</a></li></ul></div>

<h2 id="add">Adding a lead</h2>
<p>Go to ''' + menu('Lead > Add Lead') + '''.</p>
''' + fig('lead-add','Add Lead',['<b>Contact Name</b> – the person who enquired.','<b>Source</b> – where the enquiry came from (Google, Facebook, referral…).','<b>Contact Details</b> – phone number (and email).','<b>Status</b> – <b>Cold</b>, <b>Warm</b>, <b>Hot</b>, <b>Not Interested</b> or <b>Closed</b>.','<b>Assign To</b> – the staff member who follows up (default: yourself).','<b>Lead Value</b> – expected order value.','<b>Requirement</b> – what they want, in your own words (a rich-text box).','<b>Save Lead</b>.'],wide=False) + '''
<h2 id="manage">Finding and filtering leads</h2>
''' + fig('lead-manage','Manage Leads',['Filter by <b>Lead Status</b>, source, role and whether assigned.','<b>Filter</b> applies the choice.','<b>Import Leads</b> – upload many leads from Excel. <a href="../assets/samples/lead-import-sample.xlsx">Download the sample (.xlsx)</a>.','<b>Export Leads</b> – Excel copy.','<b>Action</b> – open the lead (cog icon), edit, delete.']) + '''
<p>Hot leads are listed first. Use the search box to find a lead by name, phone, email or business.</p>

<h2 id="follow">Calls, meetings and quotations</h2>
<p>Open a lead with the blue <b>cog</b> icon. Inside a lead you get a small side menu:</p>
<table class="t"><tr><th>Tab</th><th>Use it to</th></tr>
<tr><td>Profile</td><td>See everything you know about the lead.</td></tr>
<tr><td>Calls</td><td>Log each phone call and its outcome (<i>Add New Call</i>).</td></tr>
<tr><td>Meetings</td><td>Log or schedule meetings.</td></tr>
<tr><td>Quotations</td><td>Send a priced quotation (below).</td></tr></table>
<h3>Send a quotation</h3>
''' + steps(['Open the lead and choose the <b>Quotations</b> tab.','Press <span class="btnname">Add New Quotation</span>.','Choose <b>Your Billing Address</b> (your GSTIN), add the items with quantity and price, set the taxes, and write the terms and notes.','Press <span class="btnname">Save</span>. The quotation is stored under the lead; open it to view or download the PDF to send to the customer.']) + fig('quotation-manage','Quotation history of a lead',['<b>Add New Quotation</b>.','Each quotation with its number, amount, who quoted and when.']) + fig('quotation-add','Create Quotation',['<b>Your Billing Address</b> – your GSTIN.','<b>Particular</b> – item (or <i>Add Item</i>).','<b>Quantity</b>, price and taxes follow on the same row.','<b>Terms &amp; Conditions</b>.','<b>Notes</b> for the customer.','<b>Save</b>.']) + note('info','A quotation is an offer, not a bill. It does not reduce stock or create an amount due. When the customer accepts, create the real <a href="05-selling.html#invoice">invoice</a>.') + '''
<h2 id="forms">Web forms that capture leads</h2>
<p>''' + menu('Lead > Forms') + ''' lets you create a public enquiry form you can link from your website or social pages. Every submission becomes a lead automatically.</p>
''' + fig('lead-forms','Manage Lead Forms',['<b>Create Lead Form</b> – choose a name and an expiry date.','<b>Form Key</b> – the unique code in the form’s web address. Copy the link to share.']) + '''
<p>Next: <a href="08-assets.html">Fixed assets</a> or <a href="09-reports.html">Reports &amp; GST</a>.</p>
'''
build(7, 'Leads & quotations', 'A simple way to track enquiries and send price quotes. Optional.', b)

# ------------------------------------------------------------------ 08 ASSETS
b = '''
<p>A <b>fixed asset</b> is something you buy to use in the business for years – a computer, furniture, a vehicle, machinery, a building. Its cost is not an expense in one go; it is spread over its life as <b>depreciation</b>. The software keeps the register and calculates depreciation for you.</p>
''' + note('warn','Depreciation rates, useful lives and tax rules are set by the Companies Act and the Income-tax Act and change over time. The software ships with the rates known at the time of release. <b>Ask your chartered accountant to confirm</b> the class, type and settings before you rely on the numbers in a return.') + '''
<div class="toc"><b>On this page</b><ul><li><a href="#why">Two rule books: Companies Act and Income Tax Act</a></li><li><a href="#add">Add an asset</a></li><li><a href="#manage">The asset list</a></li><li><a href="#card">The asset card</a></li><li><a href="#reports">The asset reports</a></li><li><a href="#settings">Asset settings (admin)</a></li></ul></div>

<h2 id="why">Two rule books</h2>
<p>An asset is depreciated differently in your <b>books</b> (Companies Act, Schedule II – by useful life, straight-line or written-down value) and for <b>income tax</b> (Income-tax Act – by block of assets at a fixed % rate). So each asset normally has <b>two entries</b>, one under each Act, linked together. Tick <i>“Then add the matching entry under the other Act”</i> when saving and the software prepares the second entry for you.</p>

<h2 id="add">Add an asset</h2>
<p>Go to ''' + menu('Finance > Assets > Add Asset') + '''.</p>
''' + fig('asset-add','Add Asset',['<b>Your GST No.</b> – the registration the invoice was issued to.','<b>Vendor</b> you bought it from (and invoice date).','<b>Cost of Asset</b> – the cost to be depreciated (see the help text under the box about GST credit).','<b>Depreciation Under (Act)</b> – Companies Act (book) or Income Tax Act. Tick the box below to also create the other one.','<b>Date put to use</b> – depreciation starts from this date. If the asset is not ready yet, tick “capital work in progress”: no depreciation until you capitalise it.','<b>Asset Name</b>.','<b>Asset Code</b> – your own unique tag, e.g. AST-001.','<b>Asset Class</b> – e.g. Computers, Furniture and fittings, Plant and machinery.','<b>Asset Type</b> – the more specific type. The depreciation percentage / life fills in from the class and type.'],wide=False) + steps(['Fill the purchase facts (vendor, invoice date, cost).','Choose the Act, the date put to use, the class and the type.','Give it a name, code and location, and attach the invoice if you wish.','Tick “Then add the matching entry…” if you want both book and tax entries, and press <span class="btnname">Save</span>.']) + '''
<h2 id="manage">The asset list</h2>
<p>''' + menu('Finance > Assets > Manage Assets') + '''. Each asset appears once per Act. The buttons on top jump to the three reports.</p>
''' + fig('asset-manage','Manage Assets',['<b>Depreciation Register</b> report.','<b>Fixed Asset Schedule</b> report.','<b>Tax Blocks</b> report.','<b>Add Asset</b>.','<b>Depreciation Under (Act)</b> – which rule book that line follows.']) + '''
<h2 id="card">The asset card</h2>
<p>Click an asset to open its card. It shows the facts, the year-by-year depreciation and everything that happened to the asset.</p>
''' + fig('asset-card','Asset card',['<b>Book depreciation, year by year</b> – gross block, depreciation for the year, accumulated depreciation and net block. The current year is highlighted.','<b>What has happened to this asset</b> – record an event: addition (capex), revaluation, impairment, change of life or method, opening balance, or <b>disposal</b> (sale, scrap, write-off, transfer). Choose what happened, the date and amount, then <i>Save entry</i>.','<b>Physical verification</b> – record that you checked the asset exists (date, who, where, found / not found).'],wide=False) + note('tip','Sold or scrapped an asset? Record a disposal on its card. Depreciation stops on that date and the profit or loss on disposal appears in the Fixed Asset Schedule.') + '''
<h2 id="reports">The asset reports</h2>
<p>All reports work per <b>financial year</b> (April–March): pick it at the top, and use <b>CSV</b> to download.</p>
<table class="t"><tr><th>Report</th><th>Menu</th><th>Use it for</th></tr>
<tr><td>Depreciation Register</td><td>''' + menu('Finance > Assets > Depreciation Register') + '''</td><td>Per-asset depreciation for the year, book vs tax, and deferred tax.</td></tr>
<tr><td>Fixed Asset Schedule</td><td>''' + menu('Finance > Assets > Fixed Asset Schedule') + '''</td><td>Schedule III style reconciliation: opening, additions, disposals, closing – for your financial statements.</td></tr>
<tr><td>Tax Depreciation (Blocks)</td><td>''' + menu('Finance > Assets > Tax Depreciation (Blocks)') + '''</td><td>Income-tax depreciation by block (rate), in the layout used for the return.</td></tr>
<tr><td>Physical Verification</td><td>''' + menu('Finance > Assets > Physical Verification') + '''</td><td>Which assets are due for verification; record a check in one click.</td></tr></table>
''' + fig('asset-register','Depreciation Register',['Choose the financial year.','<b>CSV</b> – download.']) + fig('asset-schedule','Fixed Asset Schedule',['Financial year.','<b>CSV</b>.']) + fig('asset-tax','Tax Depreciation (Blocks)',['Financial year.','<b>CSV</b>.','<b>Block of assets</b> – opening value, additions, sales, depreciation and closing value for each rate block.']) + fig('asset-verify','Physical Verification',['<b>Last verified</b> date per asset.','<b>Outcome</b> – Found, Not found…','<b>Verify now</b> – record today’s check (<i>Save</i>).']) + '''
<h2 id="settings">Asset settings (admin)</h2>
<p>''' + menu('Finance > Assets > Asset Settings') + ''' holds company-wide choices that change the figures.</p>
''' + fig('asset-settings','Asset Settings',['<b>Income tax regime</b> – normal, or the concessional regimes. The concessional ones switch off additional depreciation.','<b>Deferred tax rate</b> – used for the deferred-tax estimate.','<b>Low-value assets</b> – items below this cost can be written off in the year of purchase (books).','<b>Physical verification every</b> – how often assets must be re-checked.']) + '''
<p>Next: <a href="09-reports.html">Reports &amp; GST</a>.</p>
'''
build(8, 'Fixed assets', 'Register your long-life assets and let the software work out depreciation, schedules and tax blocks.', b)

# ------------------------------------------------------------------ 09 REPORTS
b = '''
<div class="toc"><b>On this page</b><ul><li><a href="#financial">Financial report</a></li><li><a href="#gstr">GSTR-1 and GSTR-3B</a></li><li><a href="#tax-saver">Tax Saver</a></li><li><a href="#monthly">Your monthly routine</a></li></ul></div>

<h2 id="financial">Financial report</h2>
<p>A quick look at how you are doing between two dates. Go to ''' + menu('Finance > Reports > Financial Report') + '''.</p>
''' + steps(['Choose <b>Your GSTIN</b> (the registration to report on).','Pick the <b>From Date</b> and <b>To Date</b> – for a financial year use 1 April to 31 March.','Press <span class="btnname">Get Report</span>.']) + fig('report-financial','Financial Reports',['Which of your GSTINs.','From date.','To date.','<b>Get Report</b>.','The result tiles: <b>Total Sales</b>, <b>Goods &amp; Service Tax</b>, <b>Expenses</b>, <b>Profit</b> and <b>Total Received</b>.'],wide=False) + '''
<p>Sales, expenses and tax on credit and debit notes are all taken into account. The profit figure is a quick indication, not a full profit &amp; loss statement; your accountant’s books remain the final word.</p>

<h2 id="gstr">GSTR-1 and GSTR-3B</h2>
<p>The software prepares the data for your two main monthly GST returns. Go to ''' + menu('Finance > Reports > GSTR') + '''.</p>
''' + fig('report-gstr','GSTR Reports',['<b>Your GSTIN</b> to report for.','<b>Date from / to</b> – the month (e.g. 1 to 31 December).','<b>Invoice Type</b> – <b>Regular B2B</b>, <b>Regular B2C</b>…, or Show All.','<b>Filter</b> – shows the matching invoice lines on screen.','<b>Export GSTR-1</b> – Excel file of your outward supplies: one sheet for B2B (registered customers), one for B2C (consumers incl. POS).','<b>Export GSTR-3B</b> – Excel summary: outward supplies, input tax credit from expenses (net of debit notes), reverse-charge liability and inter-state supplies.','<b>Place of Supply</b> – the state used for the tax split on each line.'],wide=True) + steps(['Choose your GSTIN and the first and last day of the month.','Press <span class="btnname">Filter</span> and look through the lines – the on-screen list should match your sales for the month.','Press <span class="btnname">Export GSTR-1</span> and <span class="btnname">Export GSTR-3B</span> and download the files.','Use the numbers to file on the GST portal (or give the files to your accountant).']) + note('warn','The exports are <b>working papers</b>, not an automatic filing. Always compare totals with your own records and have your accountant confirm before you file. Checks that catch most mistakes: every invoice has the right customer state; every item has the right HSN and GST rate; every purchase and expense has been entered with its GST.') + '''
<p>Credit notes and debit notes already reduce the figures; you do not need to adjust anything by hand.</p>

<h2 id="tax-saver">Tax Saver</h2>
<p>''' + menu('Finance > Reports > Tax Saver') + ''' reads your own invoices, expenses and assets for a financial year and shows <b>legal</b> ways to pay less tax – for example whether the GST composition scheme or presumptive taxation would suit your turnover, whether you are claiming all your input credit, and reminders such as the 45-day payment rule for micro and small suppliers.</p>
''' + fig('tax-saver','Tax Saver',['<b>Financial year</b> – choose the year to analyse (April–March).','<b>Where you stand</b> – your projected turnover against the legal limits (GST registration, composition, presumptive tax, tax audit…).','<b>Suggestions for you</b> – each card explains one idea, what changes, the estimated saving and what to watch out for.'],wide=True) + note('warn','Tax Saver is a planning aid <b>based on assumptions</b>, using limits and rates as reviewed in 2026. It never suggests evasion – a “red lines” box lists what is not allowed. Always confirm with your accountant. It is <b>read-only</b>: it changes nothing in your data.') + '''

<h2 id="monthly">Your monthly routine</h2>
<ol class="steps">
<li>Make sure every sale of the month is billed (invoices and POS) and every payment is recorded (receipts).</li>
<li>Enter every purchase (<b>Add Stock</b>) and every bill you paid (<b>Expense</b>); record returns with credit and debit notes.</li>
<li>Check <b>Manage Invoices</b> for overdue amounts and follow up.</li>
<li>Run <b>GSTR</b> for the month: Filter, review, export GSTR-1 and GSTR-3B.</li>
<li>Look at the <b>Financial Report</b> and, once a year, <b>Tax Saver</b> and the asset reports.</li>
</ol>
<p>Then read the <a href="10-faq.html">FAQ</a> if something does not behave as expected.</p>
'''
build(9, 'Reports & GST', 'Check how the business is doing, export GSTR-1 and GSTR-3B, and see legal tax-planning ideas.', b)

# ------------------------------------------------------------------ 10 FAQ
b = '''
<div class="toc"><b>On this page</b><ul><li><a href="#trouble">Something does not work</a></li><li><a href="#access">Who can do what</a></li><li><a href="#undo">How do I correct a mistake?</a></li><li><a href="#glossary">Glossary</a></li></ul></div>

<h2 id="trouble">Something does not work</h2>
<details open><summary>The first dropdown on the invoice (“Your billing Address”) is empty.</summary><p>You have not added your GSTIN yet. Add it at ''' + menu('Finance > Your GSTIN > Add GSTIN') + ''' – see <a href="02-first-time-setup.html#gstin">First-time setup</a>.</p></details>
<details><summary>“This Item is out of stock.” or “Your selected qty exceeds the limit of qty in stock.”</summary><p>You are selling more goods than the stock the program holds. Record the purchase first with <a href="04-items-stock.html#stock">Add Stock</a>, or lower the quantity. Check the item’s balance in ''' + menu('Inventory > Inward/Outward Reports') + '''. Services have no stock limit.</p></details>
<details><summary>“The GSTIN state code (xx) does not match the selected state (yy).”</summary><p>The first two digits of a GSTIN are the state code (27 = Maharashtra, 29 = Karnataka, 07 = Delhi…). Select the state that belongs to the GSTIN, or correct the GSTIN.</p></details>
<details><summary>“Enter a valid 15 character GSTIN”.</summary><p>Re-type it from the registration certificate: 2 digits + 10-character PAN + 1 digit + Z + 1 check character, e.g. <code>27ABCDE1234F1Z5</code>.</p></details>
<details><summary>“This Batch No already exists for this item and against this vendor”.</summary><p>Each stock entry needs its own batch number for the same item and vendor. Add a suffix (<code>B-001</code>, <code>B-002</code>) or use the vendor’s lot number.</p></details>
<details><summary>I cannot delete an invoice.</summary><p>The delete button only exists while the invoice has no receipts and no credit notes. If it has payments, correct it with a <a href="05-selling.html#credit">credit note</a>.</p></details>
<details><summary>I made a mistake on a saved invoice. Can I edit it?</summary><p>No. Saved invoices, credit notes, debit notes, expenses and challans are not editable, to keep your GST records intact. Issue a <b>credit note</b> for the wrong invoice and create a new correct one; for a wrong expense, ask an admin to delete it and add it again.</p></details>
<details><summary>Receipt will not save.</summary><p>The amount is more than what is still outstanding, or the date is before the invoice date. Fix the amount or date.</p></details>
<details><summary>The tax on my invoice is IGST but the customer is in my state (or the other way round).</summary><p>The software compares <b>your GSTIN’s state</b> with the <b>customer’s billing state</b> (place of supply). Check the customer’s state on the invoice and the state on your GSTIN. Fix the state on the client’s GSTIN under ''' + menu('Relationships > Clients') + ''' → Manage details if it is wrong there.</p></details>
<details><summary>“Sorry, But you do not have authorization to access this page”.</summary><p>Your login has Limited Access and this action is for admins. See the table below.</p></details>
<details><summary>Mail Invoice / reminder emails / forgot-password OTP are not arriving.</summary><p>Email needs the server’s mail (SMTP) settings. Ask your administrator to configure them. Until then, download the PDF and send it yourself.</p></details>
<details><summary>A list looks empty or has fewer columns.</summary><p>Check the filters above it and press <b>Reset</b>. On a small screen columns are hidden: click the green <b>+</b> on a row to see them.</p></details>
<details><summary>I clicked Save twice / went Back and the page repeated.</summary><p>Check the list (e.g. Manage Invoices) before saving again. Invoices cannot be duplicated by number but stock entries and expenses can.</p></details>

<h2 id="access">Who can do what</h2>
<table class="t"><tr><th>Action</th><th>Admin (Full Access)</th><th>User (Limited Access)</th></tr>
<tr><td>Create invoices, POS bills, receipts, challans, credit / debit notes, purchase orders</td><td>✔</td><td>✔</td></tr>
<tr><td>Add stock, add expense, add client / vendor / item / project*</td><td>✔</td><td>✔ (*projects: admin)</td></tr>
<tr><td>Edit or delete a client, vendor, item</td><td>✔</td><td>✘</td></tr>
<tr><td>Delete invoices, credit notes, debit notes</td><td>✔</td><td>✔ (only when nothing depends on them)</td></tr>
<tr><td>Delete delivery challans and expenses</td><td>✔</td><td>✘</td></tr>
<tr><td>View the Expenses list</td><td>✔</td><td>✘</td></tr>
<tr><td>Add / manage users, enable / disable logins</td><td>✔</td><td>✘</td></tr>
<tr><td>Company settings, bank details, masters (UOM, industries, services, roles)</td><td>✔</td><td>✘</td></tr>
<tr><td>Asset settings, change tax depreciation inputs</td><td>✔</td><td>✘</td></tr>
<tr><td>Reports (financial, GSTR, Tax Saver, asset reports)</td><td>✔</td><td>✔</td></tr>
<tr><td>Reset own password</td><td>✔</td><td>✔</td></tr></table>

<h2 id="undo">How do I correct a mistake?</h2>
<table class="t"><tr><th>I made a mistake in…</th><th>Do this</th></tr>
<tr><td>An invoice (wrong price, quantity, client)</td><td>Credit note against it, then a new invoice. If it has no receipts or credit notes you may delete it (stock returns) and create it again.</td></tr>
<tr><td>A receipt amount</td><td>Receipts cannot be edited or deleted on screen, so check the amount, date and mode before pressing Save. If one is wrong, ask your administrator for help.</td></tr>
<tr><td>A stock purchase</td><td>Return the goods with a debit note and re-add the stock correctly.</td></tr>
<tr><td>An expense</td><td>Admin deletes it from <b>View Expenses</b> and adds it again.</td></tr>
<tr><td>An item’s GST rate or HSN</td><td>Edit the item (admin). Old invoices keep the old rate; new ones use the new rate.</td></tr>
<tr><td>A client / vendor GSTIN</td><td>Edit it under Manage details. Old documents keep the details they were issued with.</td></tr></table>

<h2 id="glossary">Glossary</h2>
<table class="t">
<tr><th style="width:22%">Term</th><th>Meaning</th></tr>
<tr><td><b>GSTIN</b></td><td>15-character GST registration number. First 2 digits = state, next 10 = PAN.</td></tr>
<tr><td><b>HSN / SAC</b></td><td>Classification code for goods (HSN) / services (SAC). Required on every invoice line.</td></tr>
<tr><td><b>CGST + SGST</b></td><td>Central and State GST, half each, charged when you and the customer are in the <i>same state</i>.</td></tr>
<tr><td><b>IGST</b></td><td>Integrated GST, charged when the customer is in a <i>different state</i>.</td></tr>
<tr><td><b>UTGST</b></td><td>Union Territory GST – used instead of SGST in some union territories (e.g. Chandigarh, Ladakh).</td></tr>
<tr><td><b>Cess</b></td><td>Extra levy on a few goods (e.g. tobacco, aerated drinks). Set on the item.</td></tr>
<tr><td><b>Place of supply</b></td><td>The state where the sale is deemed to happen – normally the customer’s billing state.</td></tr>
<tr><td><b>B2B / B2C</b></td><td>Sale to a GST-registered business / to a consumer. POS bills are B2C.</td></tr>
<tr><td><b>Composition scheme</b></td><td>A simplified GST scheme for small taxpayers: pay a flat % and issue a <b>Bill of Supply</b> without charging GST.</td></tr>
<tr><td><b>Bill of Supply</b></td><td>The document a composition dealer issues instead of a tax invoice.</td></tr>
<tr><td><b>ITC</b></td><td>Input Tax Credit – GST you paid on purchases and expenses, which you set off against GST you collect.</td></tr>
<tr><td><b>RCM</b></td><td>Reverse Charge Mechanism – in some purchases <i>you</i> pay the GST instead of the supplier.</td></tr>
<tr><td><b>TDS</b></td><td>Tax Deducted at Source – a part of the payment the customer keeps and deposits with the government on your behalf.</td></tr>
<tr><td><b>GSTR-1 / GSTR-3B</b></td><td>Monthly GST returns: details of sales (1) and the summary of tax payable (3B).</td></tr>
<tr><td><b>Credit note</b></td><td>Document reducing a sale (customer return or correction).</td></tr>
<tr><td><b>Debit note</b></td><td>Document reducing a purchase (return to vendor or correction).</td></tr>
<tr><td><b>Delivery challan</b></td><td>Transport document for goods sent without billing yet. No stock change.</td></tr>
<tr><td><b>Receipt</b></td><td>Record of a payment received against an invoice.</td></tr>
<tr><td><b>Outstanding</b></td><td>Invoice total minus receipts (and TDS).</td></tr>
<tr><td><b>Batch</b></td><td>A lot of the same item received together, with its own batch number and optional expiry date.</td></tr>
<tr><td><b>UOM</b></td><td>Unit of measure: pcs, kg, box…</td></tr>
<tr><td><b>Particular</b></td><td>A line on an invoice, i.e. an item or service being billed.</td></tr>
<tr><td><b>Udyam / MSME</b></td><td>Registration of micro, small and medium enterprises. Payments to micro and small vendors are due within 45 days.</td></tr>
<tr><td><b>Financial year</b></td><td>1 April to 31 March. Document numbers like <code>INV/26-27/…</code> restart each financial year.</td></tr>
<tr><td><b>Depreciation</b></td><td>Spreading an asset’s cost over its useful life.</td></tr>
<tr><td><b>Block of assets</b></td><td>Income-tax way of grouping assets of the same rate and depreciating them together.</td></tr>
</table>
<p>Need more help? Ask your company administrator, or return to the <a href="index.html">start page</a>.</p>
'''
build(10, 'FAQ & glossary', 'Quick answers, who can do what, and plain-language meanings of the terms used in the program.', b)
