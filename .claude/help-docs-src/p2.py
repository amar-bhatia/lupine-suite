from helpbase import *

# ------------------------------------------------------------------ 03 CLIENTS VENDORS
b = '''
<div class="toc"><b>On this page</b><ul><li><a href="#clients">Clients (customers)</a></li><li><a href="#vendors">Vendors (suppliers)</a></li><li><a href="#projects">Projects (optional)</a></li></ul></div>
<p>A <b>client</b> is someone you sell to. A <b>vendor</b> is someone you buy from. Add them <i>before</i> you make the first invoice or stock entry for them – though you can also add a missing one on the spot with the blue <i>Add Client / Add Vendor</i> link inside those forms.</p>

<h2 id="clients">Clients (customers)</h2>
<h3>Add a client</h3>
<p>Go to ''' + menu('Relationships > Clients > Add Client') + '''.</p>
''' + fig('client-add','Add Client',['<b>Business Name</b> – the name printed on invoices.','<b>Firm Type</b> – Proprietorship, Private Limited etc. (optional).','<b>Industry</b> – optional; <i>Add Industry</i> creates a new one.','<b>PAN</b> – optional 10-character PAN.','<b>First name</b> / last name of your contact person.','<b>Contact No</b> – 10-digit mobile number. It is copied onto invoices.','<b>State</b> and <b>city</b> – the state decides CGST+SGST vs IGST when it matches / differs from yours.','<b>Save Client</b>.'],wide=False) + '''
<p>Also on this form: client logo, contact person’s role, email id, full address and a star rating (how good a customer they are).</p>
<h3>Add the client’s GSTIN</h3>
<p>A client’s <b>GSTIN is not typed on this form</b>. It is stored separately because one customer can have several GST registrations (one per state).</p>
''' + steps(['Open ' + menu('Relationships > Clients > Manage Clients') + '.','Click the green <b>+</b> at the start of the client’s row.','Press the blue <b>Manage details</b> button.','Press <span class="btnname">Add GSTIN</span>, enter the GSTIN, choose the state (its first two digits must match) and the billing address, and save.']) + fig('client-row-actions','Open the row to reach Manage details',['<b>Manage details</b> – the client’s GSTINs.','<b>Edit</b>.','<b>Delete</b> (admin only).','The <b>+</b> that opens the row.']) + fig('client-gstin-manage','A client’s GSTIN list',[]).replace('<ol class="legend"></ol>','') + '''
''' + note('tip','If your customer is a consumer without GST (B2C), you do not need a GSTIN for them – just the state. On the invoice choose the state in <i>Client Billing state</i>.') + note('warn','Always check the GSTIN against the customer’s own invoice. A wrong state or GSTIN gives the wrong tax split (and an error in your GSTR-1).') + '''
<h3>Find, edit, export</h3>
<p>''' + menu('Relationships > Clients > Manage Clients') + ''' lists every client. Search by name or city, press <span class="btnname">Export Clients</span> for an Excel copy. Edit and delete are for admins only. A client with invoices cannot be sensibly deleted – keep them.</p>

<h2 id="vendors">Vendors (suppliers)</h2>
<p>Go to ''' + menu('Relationships > Vendors > Add Vendor') + '''.</p>
''' + fig('vendor-add','Add Vendor',['<b>Vendor Name</b>.','<b>Vendor Services</b> – what they supply (pick or <i>Add Service</i>).','<b>Udyam number</b> and <b>MSME type</b> – fill in for micro and small suppliers. The <a href="09-reports.html#tax-saver">Tax Saver</a> uses it to remind you to pay them within 45 days.','<b>PAN</b>.','<b>State</b> and city.','<b>Contact No</b>, email, role and address of your contact person.','<b>Vendor Bank Details</b> – bank name, IFSC, account holder, account number (typed twice to avoid mistakes) and a cancelled cheque image. Required.'],wide=False) + '''
<p>Like clients, a vendor’s <b>GSTIN</b> is added afterwards from the row’s <b>Manage details</b> button in ''' + menu('Relationships > Vendors > Manage Vendors') + '''. Documents (e.g. agreements) can be attached there too.</p>
''' + fig('vendor-manage','Manage Vendors',['<b>Add Vendor</b>.','<b>Action</b> – edit, delete, manage details (admin for edit/delete).']) + '''

<h2 id="projects">Projects (optional)</h2>
<p>If you do work for a client in separate jobs (“Website redesign”, “Shop fit-out”), you can create a <b>project</b> and then pick it on invoices so you can later filter all invoices of that project. If you do not need it, ignore Projects completely.</p>
<p>Go to ''' + menu('Projects > Add Project') + ''' (admin only). Everyone can then choose the project on an invoice (<i>Client Project</i> dropdown) and filter by it on Manage Invoices.</p>
''' + fig('project-add','Add Project',['<b>Select Client</b> – who the project is for.','<b>Project Name</b>.','Optional description.','<b>Save Project</b>.']) + '''
<p>Next: <a href="04-items-stock.html">Items &amp; stock</a>.</p>
'''
build(3, 'Clients, vendors & projects', 'The people you sell to and buy from. Their state and GSTIN drive the GST on every document, so get them right.', b)

# ------------------------------------------------------------------ 04 ITEMS & STOCK
b = '''
<div class="toc"><b>On this page</b><ul><li><a href="#item">Items (products and services)</a></li><li><a href="#import">Importing many items from Excel</a></li><li><a href="#stock">Adding stock (purchases)</a></li><li><a href="#history">Stock history</a></li><li><a href="#reports">Stock reports</a></li><li><a href="#expiry">Expiring and perishing stock</a></li></ul></div>

<h2 id="item">Items (products and services)</h2>
<p>An <b>item</b> is anything you put on an invoice: a product you stock (“Wireless Mouse”) or a service you charge for (“Annual Maintenance”). The item remembers its price, HSN/SAC code and GST rate so you never retype them.</p>
<p>Go to ''' + menu('Items > Add Item') + '''.</p>
''' + fig('item-add','Add Item',['<b>Item</b> – the name. Names must be unique.','<b>Buying Price</b> – what you pay (before tax). Optional.','<b>Selling Price</b> – what you charge (before tax). This is pre-filled on invoices.','<b>Type</b> – <b>Good</b> = physical product, <b>stock is tracked</b>. <b>Service</b> = no stock.','<b>HSN / SAC code</b> – HSN for goods, SAC for services. Required: it is printed on invoices and used in GSTR-1.','<b>Barcode</b> – optional; lets you scan items at billing.','<b>Item Category</b> – for grouping and reports.','<b>Unit of Measurement</b> – pcs, kg, box…','<b>GST Rate (%)</b> – one rate: 0, 0.25, 3, 5, 12, 18, 28 or 40. See below.','<b>Cess Rate (%)</b> – only for cess goods (tobacco, aerated drinks, pan masala). Leave blank otherwise.','<b>Save</b>.'],wide=False) + '''
''' + note('info','<b>One GST rate per item.</b> You enter the total rate (say 18). On every invoice the software splits it correctly: 9% CGST + 9% SGST for a customer in your own state, or 18% IGST for another state, or CGST + UTGST for certain union territories. You never type CGST/SGST yourself.') + note('warn','Selling price is <b>before tax</b>. If you sell at a tax-inclusive price, divide it by 1 + GST rate (e.g. ₹118 ÷ 1.18 = ₹100) before entering.') + '''
<h3>Manage items</h3>
<p>''' + menu('Items > Manage Items') + '''. The <b>Taxes</b> column shows each item’s GST (and cess) rate.</p>
''' + fig('item-manage','Manage Items',['<b>Add Item</b>.','<b>Import Items</b> – upload many items from Excel (next section).','<b>Type</b> – Good or Service.','<b>Taxes</b> – e.g. <code>GST:18.00%</code>.','<b>Action</b> – edit / delete (admin only). The current stock quantity is shown in the item dropdown on invoices, e.g. “Wireless Mouse (56 In Stock)”.']) + '''

<h3>Item categories</h3>
<p>''' + menu('Items > Item Categories > Manage Categories') + ''' / ''' + menu('Add Category') + '''. A category is just a name. Edit or delete from the list.</p>
''' + fig('category-manage','Manage Item Categories',['Add a category.','Edit / delete.']) + '''

<h2 id="import">Importing many items from Excel</h2>
<p>Starting with hundreds of products? On Manage Items press <span class="btnname">Import Items</span>, download the sample file, fill it, and upload it. <a href="../assets/samples/item-import-sample.xlsx">Download the item import sample (.xlsx)</a>.</p>
<ul><li>Keep the column headings exactly as in the sample.</li>
<li>GST can be given as <code>18</code> or <code>GST:18</code>.</li>
<li>Try 5 rows first to check the result, then upload the rest.</li></ul>

<h2 id="stock">Adding stock (purchases)</h2>
<p>Stock goes <b>down automatically</b> when you sell. It goes <b>up</b> when you record a purchase here (or when a credit note takes goods back). Use this screen each time goods arrive from a vendor.</p>
<p>Go to ''' + menu('Inventory > Add Stock') + '''.</p>
''' + fig('stock-add','Add Stock',['<b>Your GSTIN</b> – which of your registrations received the goods.','<b>Vendor</b> – who supplied them (<i>Add Vendor</i> if new), then the vendor’s GSTIN and billing state.','<b>Invoice No</b> – the vendor’s bill number.','<b>Item (Goods)</b> – only physical items are listed. HSN and price fill in automatically.','<b>Qty</b> – quantity received.','<b>Batch No</b> – required, and it cannot repeat for the same item from the same vendor. Use the vendor’s batch / lot number, or invent one (e.g. <code>B-2026-12-01</code>).','<b>Expiry Date</b> – for goods that expire (food, medicine). Leave blank otherwise. Manufacturing date is also available.','<b>Start Expiry Reminder From</b> – the date from which weekly reminders are emailed.','<b>Add</b> – saves the stock entry. Taxes on the purchase (On Buying / RCM) are entered in the Taxes box.'],wide=False) + '''
''' + steps(['Choose your GSTIN, the vendor and type the vendor’s invoice number.','Select the item, enter the quantity, batch number and (if it expires) the expiry date.','Check the <b>Taxes</b> box: enter the GST rate shown on the vendor’s bill (type <b>On Buying</b> for normal purchases; <b>RCM</b> only for reverse-charge purchases). The software splits it into CGST + SGST or IGST from the states.','Press <span class="btnname">Add</span>. The stock quantity of the item increases immediately.']) + note('tip','One batch = one line. If three batches of the same item arrived, add the stock three times with three batch numbers. This is what lets the program show you which batch expires first.') + note('info','If you entered the buying price, the purchase is also recorded as an expense under the head <b>Stock Purchase</b>, so you do not need to add it again in Expenses (and your GST input credit is counted once).') + '''

<h2 id="history">Stock history</h2>
<p>''' + menu('Inventory > Inward History') + ''' shows every purchase (vendor, invoice, item, qty, amount, expiry). ''' + menu('Inventory > Outward History') + ''' shows what left through sales and returns. Use the date filter and press <span class="btnname">Filter</span>.</p>
''' + fig('stock-inward','Inward History',['Pick the dates to look at.','<b>Filter</b>.','<b>Qty</b> bought in each batch.']) + '''

<h2 id="reports">Stock reports</h2>
<p>''' + menu('Inventory > Inward/Outward Reports') + ''' gives, for each item and day: opening stock, stock in, stock out and closing stock. Use it for stock checks and to explain “where did my stock go?”.</p>
''' + fig('stock-report','Inward/Outward Reports',['Choose a date range.','<b>Opening Stocks</b> at the start of that day.','<b>Closing Stocks</b> = opening + inward − outward.']) + '''
<h2 id="expiry">Expiring and perishing stock</h2>
<p>For goods with an expiry date the program watches the calendar for you.</p>
<table class="t"><tr><th>Menu entry</th><th>Shows</th></tr>
<tr><td>Inventory › Expiring Stocks › <b>View expiring Stocks</b></td><td>Batches that will expire within the period you choose (7 / 15 / 30 days…). You can <b>return</b> them to the vendor.</td></tr>
<tr><td>… › <b>Returned expiring Stocks</b></td><td>Batches you already sent back.</td></tr>
<tr><td>Inventory › Perishable Stocks › <b>View Perishing Stocks</b></td><td>Batches about to perish.</td></tr>
<tr><td>… › <b>View Perished Stocks</b></td><td>Batches that have perished (written off the stock automatically by a scheduled job).</td></tr></table>
''' + fig('stock-expiring','View expiring items',['Show items expiring within this many days.','Limit to one vendor.','<b>Export Expiring Items</b> to Excel.']) + steps(['Open <b>View expiring Stocks</b>, choose the period and press <span class="btnname">Filter</span>.','For a batch you are sending back, press the red <b>Returned</b> button on its row.','Enter the units returned, return date and the vendor’s representative name and email, then <b>Save</b>. These units are taken off the stock.']) + note('info','Reminder emails go out weekly from the “Start Expiry Reminder From” date, but only if the server’s email (SMTP) is configured. Otherwise check these screens yourself or watch the red boxes on the dashboard.') + '''
<p>Next: <a href="05-selling.html">Selling</a>.</p>
'''
build(4, 'Items & stock', 'What you sell, and how stock moves in and out. Get this right and your stock figures stay correct on their own.', b)
