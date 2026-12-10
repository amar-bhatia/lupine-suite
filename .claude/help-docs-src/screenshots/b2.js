const { start, login, go, shot, pickMulti } = require('./lib');
(async()=>{
  const { browser, page } = await start();
  await login(page);
  const S = async (path, name, marks, region, wait=1200, pre) => {
    await go(page, path, wait);
    if (pre) await pre();
    await shot(page, name, marks, { region: region || {h:800} });
  };
  // ---- setup
  await S('edit-comp-details','company-edit',[
    {label:'Company Name',n:1},{label:'Email',n:2},{label:'Firm Type',n:3},{label:'PAN',n:4},
    {sel:'a.btn,button',text:'Edit banking details',n:5,pos:'bl'},
    {sel:'a.btn,button',text:'Manage billing addresses',n:6,pos:'bl'},
    {sel:'button,input[type=submit]',text:'Update Company Details',n:7,pos:'bl'},
  ],{h:900});
  await S('add-company-service-tax','gstin-add',[
    {label:'GSTIN',n:1},{label:'Select state',n:2},{label:'Composition Scheme',n:3,any:true},{label:'Billing Address',n:4},
    {sel:'button',text:'Save',n:5,pos:'tr'}],{h:700});
  await S('manage-company-service-taxes','gstin-manage',[
    {sel:'.btn',text:'Add Billing Address',n:1,pos:'bl'},{sel:'th',text:'GSTIN',n:2},{sel:'th',text:'Action',n:3}],{h:500});
  await S('add-user','user-add',[
    {label:'Full Name',n:1},{label:'Gender',n:2},{label:'Roles',n:3},{label:'Email ID',n:4},{label:'Permission',n:5},
    {sel:'button',text:'Save User',n:6,pos:'tr'}],{h:600});
  await S('manage-users','user-manage',[
    {sel:'.btn',text:'Add User',n:1,pos:'bl'},{sel:'th',text:'Status',n:2},{sel:'th',text:'Action',n:3}],{h:600});
  await S('add-role','role-add',[{label:'Role',n:1},{sel:'button',text:'Save',n:2,pos:'tr'}],{h:350});
  await S('manage-uoms','uom-manage',[{sel:'.btn',text:'Add UOM',n:1,pos:'bl'},{sel:'th',text:'Action',n:2}],{h:600});
  await S('add-item-category','category-add',[{label:'Item Category',n:1},{sel:'button',text:'Save',n:2,pos:'tr'}],{h:350});
  await S('invoice-settings','invoice-settings',[{label:'Invoice Terms',n:1},{sel:'button',text:'Save',n:2,pos:'tr'}],{h:500});
  // ---- parties
  await S('add-client','client-add',[
    {label:'Business Name',n:1},{label:'Firm Type',n:2},{label:'Industry',n:3},{label:'PAN',n:4},
    {label:'First Name',n:5},{label:'Contact No',n:6},{label:'Select state',n:7},{sel:'button',text:'Save Client',n:8,pos:'tr'}],{h:1000});
  await S('manage-clients','client-manage',[
    {sel:'.btn',text:'Add Client',n:1,pos:'bl'},{sel:'.btn',text:'Export Clients',n:2,pos:'br'},
    {sel:'.dataTables_filter input',n:3,pos:'bl'},{sel:'th',text:'Business Name',n:4},{sel:'th',text:'Ratings',n:5}],{h:700});
  await S('add-vendor','vendor-add',[
    {label:'Vendor Name',n:1},{label:'Vendor Services',n:2},{label:'Udyam number',n:3},{label:'PAN',n:4},{label:'Select State',n:5},{label:'Contact No',n:6},
    {sel:'h3,h4,.box-title',text:'Vendor Bank Details',n:7}],{h:1100});
  await S('manage-vendors','vendor-manage',[
    {sel:'.btn',text:'Add Vendor',n:1,pos:'bl'},{sel:'th',text:'Action',n:2}],{h:600});
  await S('add-project','project-add',[{label:'Select Client',n:1},{label:'Project Name',n:2},{label:'Project Description',n:3},{sel:'button',text:'Save Project',n:4,pos:'tr'}],{h:500});
  // ---- items
  await S('add-item','item-add',[
    {label:'Item *',n:1},{label:'Buying Price',n:2},{label:'Selling Price',n:3},{label:'Type *',n:4},{label:'HSN/SAC',n:5},{label:'Barcode',n:6},
    {label:'Item Category',n:7},{label:'Unit of Measurement',n:8},{label:'GST Rate',n:9},{label:'Cess Rate',n:10},{sel:'button',text:'Save',n:11,pos:'tr'}],{h:900});
  await S('manage-items','item-manage',[
    {sel:'.btn',text:'Add Item',n:1,pos:'bl'},{sel:'.btn',text:'Import Items',n:2,pos:'br'},{sel:'th',text:'Type',n:3},{sel:'th',text:'Taxes',n:4},{sel:'th',text:'Action',n:5}],{h:700});
  await S('manage-item-categories','category-manage',[{sel:'.btn',text:'Add',n:1,pos:'bl'},{sel:'th',text:'Action',n:2}],{h:500});
  await S('add-stock','stock-add',[
    {label:'Select Your GSTIN',n:1},{label:'Select Vendor *',n:2},{label:'Invoice No',n:3},{label:'Select Item',n:4},{label:'Qty',n:5},{label:'Batch No',n:6},{label:'Expiry Date',n:7},{label:'Start Expiry Reminder',n:8},{sel:'.box-footer button',n:9,pos:'tl'}],{h:1100});
  await S('stock-inward-history','stock-inward',[{label:'Inward Date From',n:1},{sel:'button',text:'Filter',n:2,pos:'tr'},{sel:'th',text:'Qty',n:3}],{h:600});
  await S('stock-inward-outward-report','stock-report',[{label:'Report Date From',n:1},{sel:'th',text:'Opening',n:2},{sel:'th',text:'Closing',n:3}],{h:600});
  await S('view-expiring-items','stock-expiring',[{label:'Items expiring in',n:1},{label:'Select Vendor',n:2},{sel:'.btn',text:'Export Expiring',n:3,pos:'bl'}],{h:600});
  await browser.close();
})();
