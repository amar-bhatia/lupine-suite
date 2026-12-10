from helpbase import *

# ------------------------------------------------------------------ 05 SELLING
b = '''
<div class="toc"><b>On this page</b><ul>
<li><a href="#invoice">Create an invoice</a></li><li><a href="#manage">Find and manage invoices</a></li><li><a href="#receipt">Record a payment (receipt)</a></li>
<li><a href="#pos">Point of Sale (counter billing)</a></li><li><a href="#credit">Customer returned goods (credit note)</a></li><li><a href="#challan">Delivery challan</a></li><li><a href="#which">Which document do I use?</a></li></ul></div>

<h2 id="which">Which document do I use?</h2>
<table class="t"><tr><th>Situation</th><th>Use</th><th>Stock</th></tr>
<tr><td>Normal sale to a business or customer, to be paid now or later</td><td><b>Invoice</b></td><td>goes down</td></tr>
<tr><td>Quick over-the-counter sale, paid immediately</td><td><b>POS bill</b></td><td>goes down</td></tr>
<tr><td>Customer paid (full or part) against an invoice</td><td><b>Receipt</b></td><td>no change</td></tr>
<tr><td>Customer returned goods or you gave a price correction</td><td><b>Credit note</b></td><td>goes up (goods returned)</td></tr>
<tr><td>Goods leave your premises but the bill comes later</td><td><b>Delivery challan</b></td><td>no change</td></tr></table>

<h2 id="invoice">Create an invoice</h2>
<p>Go to ''' + menu('Finance > Invoice > Create') + '''. The form has three parts: <b>who and when</b> (top), <b>what you sold</b> (Billing) and <b>totals</b> (bottom). Fill it from top to bottom.</p>

<h3>Part 1 – Who and when</h3>
''' + fig('invoice-create-top','Create Invoice – top part',['<b>Your billing Address</b> – choose which of your GST registrations issues this invoice. Your tax type and <b>GSTIN</b> fill in by themselves.','<b>Your GSTIN</b> (filled automatically).','<b>Select Client</b> – pick the customer (or <i>Add Client</i> if new). Their contact number fills in.','<b>Invoice No</b> – <b>leave blank</b>. The software numbers invoices consecutively per financial year, like <code>INV/26-27/00151</code>.','<b>Invoice Date</b>.','<b>Due Date</b> – when payment is expected. The invoice shows as overdue after this date.','<b>Client Billing state</b> – the customer’s state (the <b>place of supply</b>). It picks CGST+SGST or IGST. Selecting the client’s GSTIN fills this in for you.','<b>Billing Address</b> of the customer (and shipping address if different).'],wide=True) + '''
<p>Other optional fields on this part: <i>Purchase Order No.</i> (the customer’s PO number), <i>Customer Notes</i>, <i>Client Project</i> and <i>Terms &amp; Conditions</i> (pre-filled from <a href="02-first-time-setup.html#settings">Invoice Settings</a>).</p>

<h3>Part 2 – What you sold (Billing)</h3>
''' + fig('invoice-create-lines','Create Invoice – the billing lines',['<b>Particular</b> – pick the item. The list shows how many are in stock, e.g. “Wireless Mouse (56 In Stock)”. You cannot sell more goods than you have.','<b>HSN/SAC</b> – fills in from the item.','<b>Quantity</b>.','<b>Price per unit</b> – fills from the item’s selling price (before tax). You can change it on this invoice.','<b>Discount (%)</b> – optional discount on the line.','<b>Taxes</b> – the GST rows are <b>read-only</b> and chosen by the software (here CGST 9 + SGST 9). Items with cess also show a Cess row.','<b>Add Particular</b> – adds another line (“Detail 2”, “Detail 3”…).','<b>Remove</b> – deletes that line.'],wide=True) + '''
<ul>
<li>Have a barcode scanner? Click the orange <b>Barcode No</b> box and scan – the item is added.</li>
<li>The <b>Total</b> box on each line already includes tax. Amount = quantity × price − discount.</li>
<li>Service items have no stock limit. Goods cannot go below zero stock.</li>
</ul>

<h3>Part 3 – Totals, TDS and extra charges</h3>
''' + fig('invoice-create-bottom','Create Invoice – bottom part',['<b>Deductibles at source</b> – only if your customer will deduct <b>TDS</b>. Pick the <i>nature of payment</i> and the percentage (it fills in; you can change it). The TDS is subtracted from what you will actually receive.','<b>Total Billing</b> – <b>Bill Amount</b> (invoice value), <b>TDS</b> and <b>Receivable Amount</b> (what the customer should pay you).','<b>Additional Charges</b> – freight, packing etc. as a flat amount. Not taxed. Press <i>Add</i> for more rows.','<b>Save</b>.']) + note('warn','Check the <b>client state</b> and your <b>GSTIN</b> before saving. They decide whether the customer sees CGST+SGST or IGST. After saving you cannot edit the invoice; you correct mistakes with a <a href="#credit">credit note</a>.') + note('info','If your GSTIN is under the <b>Composition scheme</b>, the document is automatically a <b>Bill of Supply</b> and no GST is charged.') + '''

<h2 id="manage">Find and manage invoices</h2>
<p>Go to ''' + menu('Finance > Invoice > Manage') + '''.</p>
''' + fig('invoice-manage','Manage Invoices',['<b>Your GSTIN</b> filter (if you have several).','<b>Invoice Date from / to</b> and <b>Due from</b> – date filters. You can also filter by client and project.','<b>Filter</b> applies the choices; <i>Reset</i> clears them.','<b>Add Invoice</b> – opens Create Invoice.','<b>Export Excel</b> – download the filtered list.','<b>Outstanding</b> – what the customer still owes on each invoice. Zero = fully paid.'],wide=True) + '''
<p>The four coloured tiles on top show <b>Total Sales</b>, <b>Total Received</b>, <b>Outstandings</b> (not yet due) and <b>Overdue</b> (past due date and unpaid) for the filter you chose – change the filters above to see the numbers for another period or client.</p>
<h3>The four buttons on each invoice row</h3>
''' + fig('invoice-actions','Row action buttons',['<b>Download</b> – the PDF invoice (with HSN-wise tax summary, amount in words, place of supply and bank details). Print or WhatsApp it.','<b>View details</b> – the invoice on screen, with the Mail Invoice button.','<b>Receipts</b> – record and see payments for this invoice.','<b>Delete</b> (red) – only appears while the invoice has no payments and no credit notes. Deleting puts the goods back in stock.']) + fig('invoice-details','Invoice details page',['<b>Manage Receipts</b> – jump to payments.','<b>Mail Invoice</b> – email the PDF to the client (works only if the server’s email is configured).','<b>Download Invoice</b> – PDF.','<b>Add Signature</b> – shown when no signature is saved yet; takes you to Company settings to upload it.'],wide=False) + '''

<h2 id="receipt">Record a payment (receipt)</h2>
<p>When a customer pays – in full or in part – record it against the invoice so “Outstanding” stays right.</p>
''' + steps(['Open ' + menu('Finance > Invoice > Manage') + ' and press the maroon <b>Receipts</b> button of the invoice (or press <b>Manage Receipts</b> on the invoice page).','Press <span class="btnname">Create Receipt</span>.','Enter the <b>Amount Received</b>, the <b>Payment Date</b> and the <b>Payment Mode</b> (Cash, Cheque, Bank Transfer, Bank remittance or Credit Card).','Press <span class="btnname">Save Receipt</span>.']) + fig('receipt-manage','Manage Receipts',['<b>Create Receipt</b>.','<b>Paid Amount</b> of each receipt.','<b>Action</b> – view or download a receipt PDF to give to the customer.']) + fig('receipt-create','Create Receipt',['<b>Amount Received</b> – cannot be more than the invoice outstanding.','<b>Payment Date</b> – cannot be earlier than the invoice date.','<b>Payment Mode</b>.','<b>Save Receipt</b>.']) + note('tip','A customer pays in instalments? Create one receipt per payment. When the receipts add up to the invoice total, Outstanding becomes 0.') + note('info','<b>TDS.</b> If the customer deducted TDS and you entered it on the invoice, the receivable is already reduced, so you only receive (and record) the net amount.') + '''

<h2 id="pos">Point of Sale (counter billing)</h2>
<p>POS is the fast version of an invoice for the counter: no client to choose, the customer pays at once. Go to ''' + menu('Point of Sale') + '''.</p>
''' + fig('pos','Point of Sale',['<b>Your billing Address</b> – your GSTIN. (The tax type and GSTIN fill in.)','<b>Payment Mode</b> – Cash, Bank Transfer, Credit Card… (required).','<b>Particular</b> – pick the item, or scan its barcode in the orange Barcode box.','<b>Quantity</b>.','<b>Add Particular</b> for more items.','<b>Totals</b> – the amount to collect.'],wide=True) + steps(['Pick your billing address and the payment mode.','Add the items (or scan barcodes) and quantities.','Check the total and press <span class="btnname">Save</span>.']) + '''
<ul>
<li>Each POS bill gets a number like <code>POS/26-27/00071</code> and a receipt for the full amount is created automatically – so it is <b>never outstanding</b>.</li>
<li>POS bills count as <b>B2C</b> in GSTR-1 and the GST is based on your own GSTIN’s state.</li>
<li>Stock goes down just like on an invoice.</li>
</ul>
''' + note('tip','Selling to a business that needs its GSTIN on the bill? Use a normal <a href="#invoice">invoice</a>, not POS.') + '''

<h2 id="credit">Customer returned goods (credit note)</h2>
<p>A <b>credit note</b> reduces what a customer owes you – because they returned goods or you agreed a correction. It always refers to an original invoice. Go to ''' + menu('Finance > Sales Return > Credit Note > Create') + '''.</p>
''' + fig('credit-note-create','Create Credit Note',['<b>Select Client</b>.','<b>Select Invoice No.</b> – the invoice being corrected. Its lines and taxes load.','<b>Credit Note Date</b>.','<b>Payment Status</b> – <b>Paid</b> if the amount has already been settled with the customer (refunded or adjusted), <b>Unpaid</b> if not yet.','<b>Reason</b> – e.g. “Damaged goods returned”.','<b>Add Particular</b> – pick the returned item(s) and the quantity returned.'],wide=True) + '''
<ul><li>Returned <b>goods</b> are added back to stock; service lines do not touch stock.</li>
<li>The tax is taken from the original invoice (same rates, same CGST/SGST/IGST).</li>
<li>The credit note number looks like <code>CN/26-27/00001</code>. Leave the number blank to auto-generate it.</li></ul>
''' + fig('credit-note-manage','Manage Credit Notes',['<b>Create Credit Note</b>.','<b>Original Invoice No</b>.','<b>Payment Status</b> – Paid or Unpaid.','<b>Action</b> – view or delete; download the PDF from the details page.']) + note('warn','An invoice that already has a credit note cannot be deleted. That is intentional: the credit note is the audit trail.') + '''

<h2 id="challan">Delivery challan</h2>
<p>A <b>delivery challan</b> is a transport document: you send goods to a customer (for example on approval, for job work or before the price is fixed) and prepare the invoice later. It does <b>not</b> change stock and does <b>not</b> create an amount due. Go to ''' + menu('Finance > Delivery Challan > Create Challan') + '''.</p>
''' + fig('challan-create','Create Delivery Challan',['<b>Select Client</b> (and their GSTIN / state).','<b>Challan No</b> – leave blank to auto-generate <code>DC/26-27/00001</code>.','<b>Delivery Date</b>.','<b>Shipping Address</b> – where the goods are going.']) + fig('challan-manage','Manage Delivery Challans',['<b>Create Delivery Challan</b>.','<b>Challan No</b>.','<b>Action</b> – view, download PDF or delete.'],wide=False) + '''
<p>When the sale is confirmed, create the normal <a href="#invoice">invoice</a>; that is the moment stock goes down.</p>
<p>Next: <a href="06-buying.html">Buying</a>.</p>
'''
build(5, 'Selling', 'Invoices, POS bills, receipts, credit notes and delivery challans – everything between “I sold something” and “I got paid”.', b)

# ------------------------------------------------------------------ 06 BUYING
b = '''
<div class="toc"><b>On this page</b><ul><li><a href="#po">Purchase order (ask a vendor for goods)</a></li><li><a href="#stock">Receiving the goods (Add Stock)</a></li><li><a href="#expense">Expenses (bills you pay)</a></li><li><a href="#debit">Returning goods to a vendor (debit note)</a></li></ul></div>

<h2>How buying works</h2>
<table class="t"><tr><th>Step</th><th>Document</th><th>What it does</th></tr>
<tr><td>1. You ask for goods</td><td><b>Purchase order</b></td><td>A request to the vendor. No money, no stock yet.</td></tr>
<tr><td>2. Goods arrive</td><td><b>Add Stock</b> (Inventory)</td><td>Stock goes up. Records the vendor’s bill and GST. See <a href="04-items-stock.html#stock">Items &amp; stock</a>.</td></tr>
<tr><td>3. You pay for services / overheads</td><td><b>Expense</b></td><td>Rent, power, travel, fees… with the GST you can claim.</td></tr>
<tr><td>4. You return goods</td><td><b>Debit note</b></td><td>Stock goes down; reduces what you owe / claim.</td></tr></table>

<h2 id="po">Purchase order</h2>
<p>Go to ''' + menu('Finance > Purchase Order > Create') + '''.</p>
''' + fig('po-create','Create Purchase Order',['<b>Select Vendor</b> (and the vendor’s GSTIN).','<b>PO No</b> – leave blank to auto-generate <code>PO/26-27/00001</code>.','<b>Delivery Date</b> – when you need the goods.','<b>Payment Terms</b> – pre-filled from PO Settings.','<b>Purchase Order Status</b> – New, Released, Received or Canceled.','<b>Particular</b> and quantity – what you want. (A PO has quantities but no prices.)'],wide=False) + '''
<p>Manage them in ''' + menu('Finance > Purchase Order > Manage') + '''. Update the status as things move: <b>New</b> (drafted) → <b>Released</b> (sent to vendor) → <b>Received</b> (goods arrived) or <b>Canceled</b>. Open the PO (details icon) to change the status with <b>Change PO Status</b> and to download the PDF for the vendor. Once a PO is Received or Canceled it is locked.</p>
''' + fig('po-manage','Manage Purchase Orders',['<b>Create purchase order</b>.','Filter by <b>status</b> and delivery dates.','<b>PO Status</b>.','<b>Action</b> – open the PO and download the PDF.']) + '''
<p>Set the default shipping and payment terms once at ''' + menu('Finance > Purchase Order > Settings') + '''.</p>
''' + fig('po-settings','PO settings',['Default shipping terms &amp; conditions.','Default payment terms.','<b>Save</b>.']) + note('info','A purchase order does <b>not</b> add stock. When the goods arrive, record them with <a href="04-items-stock.html#stock">Add Stock</a> and set the PO to Received.') + '''

<h2 id="stock">Receiving the goods</h2>
<p>Use ''' + menu('Inventory > Add Stock') + ''' – covered in <a href="04-items-stock.html#stock">Items &amp; stock</a>.</p>

<h2 id="expense">Expenses (bills you pay)</h2>
<p>Use an <b>expense</b> for anything you pay that is not stock: rent, electricity, internet, repairs, professional fees, travel. Recording the GST on it lets you claim <b>input tax credit</b> in GSTR-3B. Go to ''' + menu('Finance > Expense > Add Expense') + '''.</p>
''' + fig('expense-add','Add Expense',['<b>Your GSTIN</b> – which registration the bill is in the name of.','<b>Vendor</b> (and their GSTIN and state) – who billed you.','<b>Expense Head</b> – the category, e.g. Rent, Electricity. <i>Add Expense Heading</i> creates a new one.','<b>Type</b> – <b>Good</b> or <b>Service</b>.','<b>Expense Date</b>.','<b>Total Expense Amount (Pre Tax)</b> – the amount <b>before</b> GST.','<b>Attach Document</b> – photo or PDF of the bill (max 2 MB).'],wide=False) + steps(['Choose your GSTIN, vendor and the expense head.','Enter the date and the amount <b>before GST</b>.','In the <b>Taxes</b> box, choose <b>On Buying</b> (normal) and enter the GST rate on the bill – leave it empty if the bill has no GST. Choose <b>RCM</b> only when you pay the tax under reverse charge.','Attach the bill and <span class="btnname">Save</span>.']) + note('warn','Enter the amount <b>pre-tax</b>, then the tax separately. If you enter the bill total as the amount and then add tax too, the GST is counted twice.') + '''
<p>Admins can review all expenses at ''' + menu('Finance > Expense > View Expenses') + ''', filter them by GSTIN and dates, and export to Excel.</p>
''' + fig('expense-view','View Expenses (admin)',['Date range filter.','<b>Filter Taxable Expense</b> – show only those carrying GST.','<b>Add Expense</b>.','<b>Export Excel</b>.','<b>Tax Amount</b> – the GST on each bill.']) + '''
<h2 id="debit">Returning goods to a vendor (debit note)</h2>
<p>A <b>debit note</b> is the mirror of a credit note: you send goods back to a vendor (damaged, wrong item, expired) or claim a price correction. The goods leave your stock. Go to ''' + menu('Finance > Purchase Return > Debit Note > Create') + '''.</p>
''' + fig('debit-note-create','Create Debit Note',['<b>Your GSTIN</b>.','<b>Vendor</b> (and GSTIN / state).','<b>Invoice No.</b> – the vendor’s bill you are returning against.','<b>Debit Note Date</b>.','<b>Payment Status</b> – Paid if the vendor has already settled it, Unpaid if not yet.','<b>Remarks</b> – the reason.'],wide=False) + '''
<p>Then add the returned <b>Particulars</b> (item, quantity, price) and the tax rows exactly as on the vendor’s bill, and Save. Goods lines reduce stock.</p>
''' + fig('debit-note-manage','Manage Debit Notes',['<b>Create Debit Note</b>.','<b>Payment Status</b>.','<b>Action</b> – view details; mark the note <b>paid</b> once the vendor refunds you; download PDF; delete.']) + '''
<p>Next: <a href="07-leads-quotations.html">Leads &amp; quotations</a> or <a href="09-reports.html">Reports &amp; GST</a>.</p>
'''
build(6, 'Buying', 'Ask vendors for goods, record what you pay, and send goods back when needed.', b)
