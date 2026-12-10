const { start, login, go, shot, pickMulti, pickMultiIdx } = require('./lib');
(async()=>{
  const { browser, page } = await start();
  await login(page);
  const S = async (path, name, marks, region, wait=1200) => {
    await go(page, path, wait);
    await shot(page, name, marks, { region: region || {h:800} });
  };
  // leads
  await S('add-lead','lead-add',[{label:'Contact Name',n:1},{label:'Source',n:2},{label:'Contact Details',n:3},{label:'Status',n:4},{label:'Assign To',n:5},{label:'Lead Value',n:6},{label:'Requirement',n:7},{sel:'button',text:'Save Lead',n:8,pos:'tr'}],{h:900});
  await S('manage-leads','lead-manage',[{label:'Lead Status',n:1},{sel:'.btn',text:'Filter',n:2,pos:'bl'},{sel:'.btn',text:'Import Leads',n:3,pos:'bl'},{sel:'.btn',text:'Export Leads',n:4,pos:'br'},{sel:'th',text:'Action',n:5}],{h:900});
  await S('manage-lead-forms','lead-forms',[{sel:'.btn',text:'Create Lead Form',n:1,pos:'bl'},{sel:'th',text:'Form Key',n:2}],{h:450});
  await S('manage-quotations/1','quotation-manage',[{sel:'.btn',text:'Add New Quotation',n:1,pos:'bl'},{sel:'th',text:'Quotation No',n:2}],{h:500});
  await S('add-quotation/1','quotation-add',[{label:'Your Billing Address',n:1},{label:'Particular',n:2},{label:'Quantity',n:3},{label:'Terms & Conditions',n:4},{label:'Notes',n:5},{sel:'button',text:'Save',n:6,pos:'tr'}],{h:1100});
  // assets
  await S('add-asset','asset-add',[{label:'Your GST No',n:1},{label:'Select Vendor',n:2},{label:'Cost of Asset',n:3},{label:'Depreciation Under',n:4},{label:'Date put to use',n:5},{label:'Asset Name',n:6},{label:'Asset Code',n:7},{label:'Asset Class',n:8},{label:'Asset Type',n:9}],{h:1200});
  await S('manage-assets','asset-manage',[{sel:'.btn',text:'Depreciation Register',n:1,pos:'bl'},{sel:'.btn',text:'Fixed Asset Schedule',n:2,pos:'bl'},{sel:'.btn',text:'Tax Blocks',n:3,pos:'bl'},{sel:'.btn',text:'Add Asset',n:4,pos:'br'},{sel:'th',text:'Depreciation Under',n:5}],{h:700});
  await S('asset/1','asset-card',[{sel:'h3,h4,.box-title,.box-header',text:'Book depreciation',n:1},{sel:'h3,h4,.box-title,.box-header',text:'What has happened',n:2},{sel:'h3,h4,.box-title,.box-header',text:'Record an entry',n:3},{sel:'h3,h4,.box-title,.box-header',text:'Physical verification',n:4}],{h:1500});
  await S('depreciation-register','asset-register',[{label:'Financial year',n:1},{sel:'.btn',text:'CSV',n:2,pos:'bl',nth:0}],{h:800});
  await S('fixed-asset-schedule','asset-schedule',[{label:'Financial year',n:1},{sel:'.btn',text:'CSV',n:2,pos:'bl'}],{h:700});
  await S('tax-depreciation','asset-tax',[{label:'Financial year',n:1},{sel:'.btn',text:'CSV',n:2,pos:'bl'},{sel:'th',text:'Block of assets',n:3}],{h:800});
  await S('asset-verification','asset-verify',[{sel:'th',text:'Last verified',n:1},{sel:'th',text:'Outcome',n:2},{sel:'th',text:'Verify now',n:3}],{h:600});
  await S('asset-settings','asset-settings',[{label:'Income tax regime',n:1},{label:'Deferred tax rate',n:2},{label:'Low-value assets',n:3},{label:'Physical verification every',n:4}],{h:700});
  // reports
  await S('financial-report','report-financial',[{label:'Your GST',n:1},{label:'From Date',n:2},{label:'To Date',n:3},{sel:'button',text:'Get Report',n:4,pos:'tr'}],{h:500});
  await go(page,'financial-report',1000);
  await page.evaluate(()=>{ $('select').filter(function(){return this.options.length>1}).first().prop('selectedIndex',1).trigger('change'); });
  await page.fill('input[name="FromDate"], #FromDate','2026-04-01').catch(()=>{});
  await S('gstr','report-gstr',[{label:'Your GSTIN',n:1},{label:'Date from',n:2},{label:'Invoice Type',n:3},{sel:'.btn',text:'Filter',n:4,pos:'bl'},{sel:'.btn',text:'Export GSTR-1',n:5,pos:'bl'},{sel:'.btn',text:'Export GSTR-3B',n:6,pos:'br'}],{h:800});
  await S('tax-saver','tax-saver',[{label:'Financial year',n:1},{label:'Where you stand',n:2,any:true},{label:'Suggestions for you',n:3,any:true},{label:'Red lines',n:4,any:true}],{h:1300});
  await S('manage-reminders','reminders',[],{h:500});
  await go(page,'dashboard',1200);
  await page.evaluate(()=>$('#createReminderModal').modal('show')); await page.waitForTimeout(1000);
  await shot(page,'reminder-modal',[{sel:'#createReminderModal .modal-content',n:1,pos:'tl',pad:0}],{clip:{x:300,y:0,width:800,height:700}});
  await browser.close();
})();
