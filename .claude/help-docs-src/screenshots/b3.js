const { start, login, go, shot, pickMulti, pickMultiIdx } = require('./lib');
(async()=>{
  const { browser, page } = await start();
  await login(page);
  const S = async (path, name, marks, region, wait=1200, pre) => {
    await go(page, path, wait);
    if (pre) await pre();
    await shot(page, name, marks, { region: region || {h:800} });
  };
  // ---------- invoice (filled)
  await go(page,'create-invoice',1200);
  await page.evaluate(()=>{ $('#CompanyAddress').prop('selectedIndex',1).trigger('change'); });
  await page.waitForTimeout(600);
  await pickMulti(page,'#ClientID','Asterline');
  await pickMultiIdx(page,'#ClientServiceTaxIdentificationNumber',0).catch(e=>console.log('gstin pick fail'));
  await page.fill('#ClientInvoiceDate','2026-12-11'); await page.fill('#ClientInvoiceDueDate','2026-12-26');
  await pickMulti(page,'.particular-selector','Wireless Mouse');
  await page.fill('.qty','3'); await page.fill('.discount','5'); await page.keyboard.press('Tab');
  await page.waitForTimeout(900);
  await shot(page,'invoice-create-top',[
    {label:'Your billing Address',n:1},{label:'Your GSTIN',n:2},{label:'Select Client',n:3},{label:'GSTIN',n:9},{label:'Invoice No',n:4},
    {label:'Invoice Date',n:5},{label:'Due Date',n:6},{label:'Client Billing state',n:7},{label:'Billing Address',n:8}],{region:{h:640}});
  await shot(page,'invoice-create-lines',[
    {label:'Particular',n:1},{label:'HSN/SAC',n:2},{label:'Quantity',n:3},{label:'Price per unit',n:4},{label:'Discount',n:5},
    {label:'Taxes (Detail 1)',n:6,whole:false},{sel:'.add-particular',n:7,pos:'bl'},{sel:'.remove-particular-btn',n:8,pos:'br'}],{region:{y:640,h:700}});
  await shot(page,'invoice-create-bottom',[
    {label:'Deductibles at source',n:1},{sel:'table',text:'Receivable Amount',n:2},{label:'Additional Charges',n:3},{sel:'.btn-success.pull-left',text:'Save',n:4,pos:'tr'}],{region:{y:1320,h:640}});
  // ---------- manage invoices
  await S('manage-invoices','invoice-manage',[
    {label:'Your GSTIN',n:1},{label:'Invoice Date from',n:2},{sel:'#form-filter-btn',n:3,pos:'bl'},{sel:'.btn',text:'Add Invoice',n:4,pos:'bl'},{sel:'.btn',text:'Export Excel',n:5,pos:'br'},
    {sel:'th',text:'Outstanding',n:6}],{h:900});
  await shot(page,'invoice-actions',[
    {sel:'td a.btn-primary',n:1,pos:'bl',nth:0},{sel:'td a.btn-info',n:2,pos:'bl',nth:0},{sel:'td a.bg-maroon',n:3,pos:'bl',nth:0},{sel:'td button.btn-danger',n:4,pos:'br',nth:0}],{region:{x:800,y:420,w:566,h:260}});
  await S('manage-invoice-details/430','invoice-details',[
    {sel:'.btn',text:'Manage Receipts',n:1,pos:'bl'},{sel:'.btn',text:'Mail Invoice',n:2,pos:'bl'},{sel:'.btn',text:'Download Invoice',n:3,pos:'bl',nth:0},{sel:'.btn',text:'Add Signature',n:4,pos:'bl'}],{h:1000});
  await S('manage-receipts/430','receipt-manage',[{sel:'.btn',text:'Create Receipt',n:1,pos:'bl'},{sel:'th',text:'Paid Amount',n:2},{sel:'th',text:'Action',n:3}],{h:450});
  await S('create-receipt/430','receipt-create',[],{h:700});
  // ---------- POS (filled)
  await go(page,'pos',1200);
  await page.evaluate(()=>{ $('#CompanyAddress').prop('selectedIndex',1).trigger('change'); });
  await page.waitForTimeout(600);
  await pickMulti(page,'.particular-selector','Wireless Mouse');
  await page.fill('.qty','2'); await page.keyboard.press('Tab'); await page.waitForTimeout(700);
  await shot(page,'pos',[
    {label:'Your billing Address',n:1},{label:'Payment Mode',n:2},{sel:'.bg-yellow,.btn-warning',text:'Barcode',n:3,pos:'bl'},
    {label:'Particular',n:4},{label:'Quantity',n:5},{sel:'.add-particular',n:6,pos:'bl'},{sel:'table',text:'Receivable Amount',n:7}],{region:{h:1100}});
  // ---------- credit note
  await go(page,'create-credit-note',1200);
  await pickMulti(page,'#ClientID','Asterline').catch(()=>{});
  await shot(page,'credit-note-create',[
    {label:'Select Client',n:1},{label:'Select Invoice No',n:2},{label:'Credit Note Date',n:3},{label:'Payment Status',n:4},{label:'Reason',n:5},{sel:'button,.btn',text:'Add Particular',n:6,pos:'bl'}],{region:{h:900}});
  await S('manage-credit-notes','credit-note-manage',[{sel:'.btn',text:'Create Credit Note',n:1,pos:'bl'},{sel:'th',text:'Original Invoice',n:2},{sel:'th',text:'Payment Status',n:3},{sel:'th',text:'Action',n:4}],{h:650});
  // ---------- challan
  await S('create-delivery-challan','challan-create',[
    {label:'Select Client',n:1},{label:'Challan No',n:2},{label:'Delivery Date',n:3},{label:'Shipping Address',n:4}],{h:700});
  await S('manage-delivery-challans','challan-manage',[{sel:'.btn',text:'Create Delivery Challan',n:1,pos:'bl'},{sel:'th',text:'Challan No',n:2},{sel:'th',text:'Action',n:3}],{h:600});
  // ---------- purchase order
  await S('create-purchase-order','po-create',[
    {label:'Select Vendor',n:1},{label:'PO No',n:2},{label:'Delivery Date',n:3},{label:'Payment Terms',n:4},{label:'Purchase Order Status',n:5},{label:'Particular',n:6}],{h:1000});
  await S('manage-purchase-orders','po-manage',[{sel:'.btn',text:'Create purchase order',n:1,pos:'bl'},{label:'Purchase order status',n:2},{sel:'th',text:'PO Status',n:3},{sel:'th',text:'Action',n:4}],{h:650});
  await S('edit-purchase-order-settings','po-settings',[{label:'Shipping Terms',n:1},{label:'Payment Terms',n:2},{sel:'button',text:'Save',n:3,pos:'tr'}],{h:500});
  // ---------- expense
  await S('add-expense','expense-add',[
    {label:'Select Your GSTIN',n:1},{label:'Select Vendor',n:2},{label:'Expense Head',n:3},{label:'Type *',n:4},{label:'Expense Date',n:5},{label:'Total Expense Amount',n:6},{label:'Attach Document',n:7}],{h:1000});
  await S('view-expenses','expense-view',[{label:'Expense Date from',n:1},{label:'Filter Taxable',n:2},{sel:'.btn',text:'Add Expense',n:3,pos:'bl'},{sel:'.btn',text:'Export Excel',n:4,pos:'br'},{sel:'th',text:'Tax Amount',n:5}],{h:800});
  // ---------- debit note
  await S('create-debit-note','debit-note-create',[
    {label:'Select Your GSTIN',n:1},{label:'Select Vendor',n:2},{label:'Invoice No.',n:3},{label:'Debit Note Date',n:4},{label:'Payment Status',n:5},{label:'Remarks',n:6}],{h:900});
  await S('manage-debit-notes','debit-note-manage',[{sel:'.btn',text:'Create Debit Note',n:1,pos:'bl'},{sel:'th',text:'Payment Status',n:2},{sel:'th',text:'Action',n:3}],{h:650});
  await browser.close();
})();
