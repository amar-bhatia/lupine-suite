<?php

namespace Config;

// Create a new instance of our RouteCollection class.
$routes = Services::routes();

/*
 * --------------------------------------------------------------------
 * Router Setup
 * --------------------------------------------------------------------
 */
$routes->setDefaultNamespace('App\Controllers');
$routes->setDefaultController('Home');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
// The Auto Routing (Legacy) is very dangerous. It is easy to create vulnerable apps
// where controller filters or CSRF protection are bypassed.
// If you don't want to define all routes, please use the Auto Routing (Improved).
// Set `$autoRoutesImproved` to true in `app/Config/Feature.php` and set the following to true.
// $routes->setAutoRoute(false);

/*
 * --------------------------------------------------------------------
 * Route Definitions
 * --------------------------------------------------------------------
 */

// We get a performance increase by specifying the default
// route since we don't have to scan directories.

// $routes->get('/', 'Home::index');

/* Frontend routes start */
$routes->get('/', '\Modules\Layouts\Controllers\Pilot::index');
$routes->add('login', '\Modules\Layouts\Controllers\Pilot::login',['get','post']);
$routes->get('logout', '\Modules\Layouts\Controllers\Pilot::logout');
$routes->add('forgot-password', '\Modules\Layouts\Controllers\Pilot::forgotPassword',['get','post']);
$routes->add('lead-form/(:any)', '\Modules\Layouts\Controllers\Pilot::leadForm/$1',['get','post']);
$routes->get('lead-form-thank-you', '\Modules\Layouts\Controllers\Pilot::leadFormThankYou');
/* Frontend routes end */

/* Registered users module routes start */
$routes->get('dashboard', '\Modules\Registered_users\Controllers\Registered_user_controller::dashboard',['filter' => 'auth_filter']);
$routes->get('inventory-overview', '\Modules\Registered_users\Controllers\Registered_user_controller::inventoryOverviewDashboard',['filter' => 'auth_filter']);
$routes->add('add-user', '\Modules\Registered_users\Controllers\Registered_user_controller::saveUser',['filter' => 'auth_filter']);
$routes->add('edit-user/(:num)', '\Modules\Registered_users\Controllers\Registered_user_controller::saveUser/$1',['filter' => 'auth_filter']);
$routes->add('manage-users', '\Modules\Registered_users\Controllers\Registered_user_controller::manageUsers',['filter' => 'auth_filter']);
$routes->get('change-user-status/(:num)', '\Modules\Registered_users\Controllers\Registered_user_controller::changeUserStatus/$1',['filter' => 'auth_filter']);
$routes->add('reset-password', '\Modules\Registered_users\Controllers\Registered_user_controller::resetPassword',['filter' => 'auth_filter']);
$routes->get('manage-reminders', '\Modules\Registered_users\Controllers\Registered_user_controller::manageReminders',['filter' => 'auth_filter']);
/* Registered user module routes End */

/* Lead module routes start */
$routes->add('add-lead', '\Modules\Leads\Controllers\Lead_controller::saveLead',['filter' => 'auth_filter']);
$routes->add('edit-lead/(:num)', '\Modules\Leads\Controllers\Lead_controller::saveLead/$1',['filter' => 'auth_filter']);
$routes->add('manage-leads', '\Modules\Leads\Controllers\Lead_controller::manageLeads',['filter' => 'auth_filter']);
$routes->get('delete-lead/(:num)', '\Modules\Leads\Controllers\Lead_controller::deleteLead/$1',['filter' => 'auth_filter']);
$routes->get('manage-lead-details/(:num)', '\Modules\Leads\Controllers\Lead_controller::manageLeadDetails/$1',['filter' => 'auth_filter']);
$routes->add('manage-lead-calls/(:num)', '\Modules\Leads\Controllers\Lead_controller::manageLeadCalls/$1',['filter' => 'auth_filter']);
$routes->add('manage-lead-meetings/(:num)', '\Modules\Leads\Controllers\Lead_controller::manageLeadMeetings/$1',['filter' => 'auth_filter']);
$routes->get('export-leads','\Modules\Leads\Controllers\Lead_controller::exportLeads',['filter' => 'auth_filter']);
$routes->get('manage-lead-forms','\Modules\Leads\Controllers\Lead_controller::manageLeadForms',['filter' => 'auth_filter']);
$routes->add('create-lead-form','\Modules\Leads\Controllers\Lead_controller::saveLeadForm',['filter' => 'auth_filter']);
$routes->get('delete-lead-form/(:num)','\Modules\Leads\Controllers\Lead_controller::deleteLeadForm/$1',['filter' => 'auth_filter']);
/* Lead module routes end */

/* Quotations routes start */
$routes->add('add-quotation/(:num)','\Modules\Leads\Controllers\Quotation_controller::saveQuotation/$1',['filter' => 'auth_filter']);
$routes->add('manage-quotations/(:num)','\Modules\Leads\Controllers\Quotation_controller::manageQuotations/$1',['filter' => 'auth_filter']);
$routes->get('view-lead-quotation-details/(:num)','\Modules\Leads\Controllers\Quotation_controller::viewLeadQuotationDetails/$1',['filter' => 'auth_filter']);
$routes->get('download-lead-quotation-pdf/(:num)','\Modules\Leads\Controllers\Quotation_controller::downloadLeadQuotationPDF/$1',['filter' => 'auth_filter']);
/* Quotations routes end */


/* Client module routes Start */
$routes->add('add-client', '\Modules\Clients\Controllers\Client_controller::saveClient',['filter' => 'auth_filter']);
$routes->add('edit-client/(:num)', '\Modules\Clients\Controllers\Client_controller::saveClient/$1',['filter' => 'auth_filter']);
$routes->get('manage-clients', '\Modules\Clients\Controllers\Client_controller::manageClients',['filter' => 'auth_filter']);
$routes->get('delete-client/(:num)', '\Modules\Clients\Controllers\Client_controller::deleteClient/$1',['filter' => 'auth_filter']);
$routes->get('manage-client-service-taxes/(:num)', '\Modules\Clients\Controllers\Client_controller::manageClientServiceTaxes/$1',['filter' => 'auth_filter']);
$routes->add('add-client-service-tax/(:num)', '\Modules\Clients\Controllers\Client_controller::saveClientServiceTax/$1',['filter' => 'auth_filter']);
$routes->add('edit-client-service-tax/(:num)/(:num)', '\Modules\Clients\Controllers\Client_controller::saveClientServiceTax/$1/$2',['filter' => 'auth_filter']);
$routes->add('delete-client-service-tax/(:num)', '\Modules\Clients\Controllers\Client_controller::deleteClientServiceTax/$1',['filter' => 'auth_filter']);
$routes->add('export-clients', '\Modules\Clients\Controllers\Client_controller::exportClients',['filter' => 'auth_filter']);
/* Client module routes End */

/* Vendor module routes Start */
$routes->add('add-vendor', '\Modules\Vendors\Controllers\Vendor_controller::saveVendor',['filter' => 'auth_filter']);
$routes->add('edit-vendor/(:num)', '\Modules\Vendors\Controllers\Vendor_controller::saveVendor/$1',['filter' => 'auth_filter']);
$routes->get('manage-vendors', '\Modules\Vendors\Controllers\Vendor_controller::manageVendors',['filter' => 'auth_filter']);
$routes->get('manage-vendor-documents/(:num)', '\Modules\Vendors\Controllers\Vendor_controller::manageVendorDocuments/$1',['filter' => 'auth_filter']);
$routes->add('add-vendor-document/(:num)', '\Modules\Vendors\Controllers\Vendor_controller::saveVendorDocument/$1',['filter' => 'auth_filter']);
$routes->get('manage-vendor-service-taxes/(:num)', '\Modules\Vendors\Controllers\Vendor_controller::manageVendorServiceTax/$1',['filter' => 'auth_filter']);
$routes->add('add-vendor-service-tax/(:num)', '\Modules\Vendors\Controllers\Vendor_controller::saveVendorServiceTax/$1',['filter' => 'auth_filter']);
$routes->add('edit-vendor-service-tax/(:num)/(:num)', '\Modules\Vendors\Controllers\Vendor_controller::saveVendorServiceTax/$1/$2',['filter' => 'auth_filter']);
$routes->add('delete-vendor-service-tax/(:num)', '\Modules\Vendors\Controllers\Vendor_controller::deleteVendorServiceTax/$1',['filter' => 'auth_filter']);
$routes->get('delete-vendor/(:num)', '\Modules\Vendors\Controllers\Vendor_controller::deleteVendor/$1',['filter' => 'auth_filter']);
/* Vendor module routes End */

/* Project routes start */
$routes->add('add-project','\Modules\Projects\Controllers\Project_controller::saveProject',['filter' => 'auth_filter']);
$routes->add('edit-project/(:num)','\Modules\Projects\Controllers\Project_controller::saveProject/$1',['filter' => 'auth_filter']);
$routes->get('manage-projects','\Modules\Projects\Controllers\Project_controller::manageProjects',['filter' => 'auth_filter']);
$routes->get('delete-project/(:num)','\Modules\Projects\Controllers\Project_controller::deleteProject/$1',['filter' => 'auth_filter']);
/* Project routes end */

/* Inventory module routes Start */
$routes->add('add-item', '\Modules\Inventory\Controllers\Item_controller::saveItem',['filter' => 'auth_filter']);
$routes->add('edit-item/(:num)', '\Modules\Inventory\Controllers\Item_controller::saveItem/$1',['filter' => 'auth_filter']);
$routes->get('manage-items', '\Modules\Inventory\Controllers\Item_controller::manageItems',['filter' => 'auth_filter']);
$routes->get('delete-item/(:num)', '\Modules\Inventory\Controllers\Item_controller::deleteItem/$1',['filter' => 'auth_filter']);
$routes->get('manage-item-categories', '\Modules\Inventory\Controllers\Item_controller::manageItemCategories',['filter' => 'auth_filter']);
$routes->add('add-item-category', '\Modules\Inventory\Controllers\Item_controller::saveItemCategory',['filter' => 'auth_filter']);
$routes->add('edit-item-category/(:num)', '\Modules\Inventory\Controllers\Item_controller::saveItemCategory/$1',['filter' => 'auth_filter']);
$routes->add('upload-items', '\Modules\Inventory\Controllers\Item_controller::uploadItems',['filter' => 'auth_filter']);
$routes->add('add-stock', '\Modules\Inventory\Controllers\Stock_controller::saveStock',['filter' => 'auth_filter']);
$routes->get('stock-inward-history', '\Modules\Inventory\Controllers\Stock_controller::stockInwardHistory',['filter' => 'auth_filter']);
$routes->get('stock-outward-history', '\Modules\Inventory\Controllers\Stock_controller::stockOutwardHistory',['filter' => 'auth_filter']);
$routes->get('stock-inward-outward-report', '\Modules\Inventory\Controllers\Stock_controller::stockInwardOutwardReports',['filter' => 'auth_filter']);
$routes->get('view-expiring-items', '\Modules\Inventory\Controllers\Stock_controller::viewExpiringItems',['filter' => 'auth_filter']);
$routes->get('view-returned-expiring-items', '\Modules\Inventory\Controllers\Stock_controller::viewReturnedExpiringItems',['filter' => 'auth_filter']);
$routes->get('export-expiring-items', '\Modules\Inventory\Controllers\Stock_controller::exportExpiringItems',['filter' => 'auth_filter']);
$routes->get('view-perishing-items', '\Modules\Inventory\Controllers\Stock_controller::viewPerishingitems',['filter' => 'auth_filter']);
$routes->get('view-perished-items', '\Modules\Inventory\Controllers\Stock_controller::viewPerishedItems',['filter' => 'auth_filter']);
/* Inventory module routes End */

/* Finance module routes Start */
$routes->add('pos', '\Modules\Finance\Controllers\Pos_controller::pos',['filter' => 'auth_filter']);
$routes->add('create-purchase-order', '\Modules\Finance\Controllers\Purchase_order_controller::createPurchaseOrder',['filter' => 'auth_filter']);
$routes->get('manage-purchase-orders', '\Modules\Finance\Controllers\Purchase_order_controller::managePurchaseOrders',['filter' => 'auth_filter']);
$routes->get('manage-purchase-order-details/(:num)', '\Modules\Finance\Controllers\Purchase_order_controller::managePurchaseOrderDetails/$1',['filter' => 'auth_filter']);
$routes->get('download-purchase-order/(:num)', '\Modules\Finance\Controllers\Purchase_order_controller::downloadPurchaseOrder/$1',['filter' => 'auth_filter']);
$routes->add('edit-purchase-order-settings', '\Modules\Finance\Controllers\Purchase_order_controller::editPurchaseOrderSettings',['filter' => 'auth_filter']);
$routes->add('create-invoice', '\Modules\Finance\Controllers\Finance_controller::saveInvoice',['filter' => 'auth_filter']);
$routes->get('manage-invoice-details/(:num)', '\Modules\Finance\Controllers\Finance_controller::manageInvoiceDetails/$1',['filter' => 'auth_filter']);
$routes->get('delete-invoice/(:num)', '\Modules\Finance\Controllers\Finance_controller::deleteInvoice/$1',['filter' => 'auth_filter']);
$routes->get('download-invoice/(:num)', '\Modules\Finance\Controllers\Finance_controller::downloadInvoice/$1',['filter' => 'auth_filter']);
$routes->get('manage-invoices', '\Modules\Finance\Controllers\Finance_controller::manageInvoices',['filter' => 'auth_filter']);
$routes->get('manage-receipts/(:num)', '\Modules\Finance\Controllers\Finance_controller::manageReceipts/$1',['filter' => 'auth_filter']);
$routes->add('create-receipt/(:num)', '\Modules\Finance\Controllers\Finance_controller::createReceipt/$1',['filter' => 'auth_filter']);
$routes->get('view-receipt-details/(:num)', '\Modules\Finance\Controllers\Finance_controller::viewReceiptDetails/$1',['filter' => 'auth_filter']);
$routes->get('download-receipt/(:num)', '\Modules\Finance\Controllers\Finance_controller::downloadReceipt/$1',['filter' => 'auth_filter']);
$routes->get('export-excel-invoices', '\Modules\Finance\Controllers\Finance_controller::exportExcelInvoices',['filter' => 'auth_filter']);
$routes->add('invoice-settings', '\Modules\Finance\Controllers\Finance_controller::invoiceSettings',['filter' => 'auth_filter']);
$routes->add('create-credit-note', '\Modules\Finance\Controllers\Credit_note_controller::saveCreditNote',['filter' => 'auth_filter']);
$routes->add('manage-credit-notes', '\Modules\Finance\Controllers\Credit_note_controller::manageCreditNotes',['filter' => 'auth_filter']);
$routes->get('delete-credit-note/(:num)', '\Modules\Finance\Controllers\Credit_note_controller::deleteCreditNote/$1',['filter' => 'auth_filter']);
$routes->get('export-credit-notes', '\Modules\Finance\Controllers\Credit_note_controller::exportCreditNotes',['filter' => 'auth_filter']);
$routes->get('manage-credit-note-details/(:num)', '\Modules\Finance\Controllers\Credit_note_controller::manageCreditNoteDetails/$1',['filter' => 'auth_filter']);
$routes->add('mark-credit-note-paid/(:num)', '\Modules\Finance\Controllers\Credit_note_controller::markCreditNotePaid/$1',['filter' => 'auth_filter']);
$routes->get('download-credit-note/(:num)', '\Modules\Finance\Controllers\Credit_note_controller::downloadCreditNote/$1',['filter' => 'auth_filter']);
$routes->add('add-expense', '\Modules\Finance\Controllers\Expense_controller::saveExpense',['filter' => 'auth_filter']);
$routes->get('view-expenses', '\Modules\Finance\Controllers\Expense_controller::viewExpenses',['filter' => 'auth_filter']);
$routes->get('delete-expense/(:num)', '\Modules\Finance\Controllers\Expense_controller::deleteExpense/$1',['filter' => 'auth_filter']);
$routes->get('export-expenses', '\Modules\Finance\Controllers\Expense_controller::exportExcelExpenses',['filter' => 'auth_filter']);
$routes->add('create-debit-note', '\Modules\Finance\Controllers\Debit_note_controller::saveDebitNote',['filter' => 'auth_filter']);
$routes->get('manage-debit-notes', '\Modules\Finance\Controllers\Debit_note_controller::manageDebitNotes',['filter' => 'auth_filter']);
$routes->get('manage-debit-note-details/(:num)', '\Modules\Finance\Controllers\Debit_note_controller::manageDebitNoteDetails/$1',['filter' => 'auth_filter']);
$routes->get('download-debit-note/(:num)', '\Modules\Finance\Controllers\Debit_note_controller::downloadDebitNote/$1',['filter' => 'auth_filter']);
$routes->get('delete-debit-note/(:num)', '\Modules\Finance\Controllers\Debit_note_controller::deleteDebitNote/$1',['filter' => 'auth_filter']);
$routes->get('mark-debit-note-paid/(:num)', '\Modules\Finance\Controllers\Debit_note_controller::markDebitNotePaid/$1',['filter' => 'auth_filter']);
$routes->get('export-debit-notes', '\Modules\Finance\Controllers\Debit_note_controller::exportDebitNotes',['filter' => 'auth_filter']);
$routes->get('financial-report', '\Modules\Finance\Controllers\Finance_reports_controller::financialReport',['filter' => 'auth_filter']);
$routes->get('gstr', '\Modules\Finance\Controllers\Finance_reports_controller::gstr',['filter' => 'auth_filter']);
$routes->get('tax-saver', '\Modules\Finance\Controllers\Tax_saver_controller::index',['filter' => 'auth_filter']);
$routes->get('export-gstr1-excel', '\Modules\Finance\Controllers\Finance_reports_controller::exportGSTR1Excel',['filter' => 'auth_filter']);
$routes->get('export-gstr3b-excel', '\Modules\Finance\Controllers\Finance_reports_controller::exportGSTR3BExcel',['filter' => 'auth_filter']);
$routes->add('add-asset', '\Modules\Finance\Controllers\Assets_controller::saveAsset',['filter' => 'auth_filter']);
$routes->add('edit-asset/(:num)', '\Modules\Finance\Controllers\Assets_controller::saveAsset/$1',['filter' => 'auth_filter']);
$routes->add('add-linked-asset/(:num)', '\Modules\Finance\Controllers\Assets_controller::saveAsset/0/$1',['filter' => 'auth_filter']);
$routes->add('manage-assets', '\Modules\Finance\Controllers\Assets_controller::manageAssets',['filter' => 'auth_filter']);
$routes->get('asset-depreciation/(:num)', '\Modules\Finance\Controllers\Assets_controller::assetCard/$1',['filter' => 'auth_filter']);
$routes->get('asset/(:num)', '\Modules\Finance\Controllers\Assets_controller::assetCard/$1',['filter' => 'auth_filter']);
$routes->add('add-component/(:num)', '\Modules\Finance\Controllers\Assets_controller::saveAsset/0/0/$1',['filter' => 'auth_filter']);
$routes->post('asset-capitalise/(:num)', '\Modules\Finance\Controllers\Assets_controller::capitaliseAsset/$1',['filter' => 'auth_filter']);
$routes->post('asset-event/(:num)', '\Modules\Finance\Controllers\Assets_controller::saveEvent/$1',['filter' => 'auth_filter']);
$routes->post('delete-asset-event/(:num)', '\Modules\Finance\Controllers\Assets_controller::deleteEvent/$1',['filter' => 'auth_filter']);
$routes->post('asset-verify/(:num)', '\Modules\Finance\Controllers\Assets_controller::saveVerification/$1',['filter' => 'auth_filter']);
$routes->post('delete-asset-verification/(:num)', '\Modules\Finance\Controllers\Assets_controller::deleteVerification/$1',['filter' => 'auth_filter']);
$routes->get('asset-verification', '\Modules\Finance\Controllers\Assets_controller::verificationReport',['filter' => 'auth_filter']);
$routes->add('asset-settings', '\Modules\Finance\Controllers\Assets_controller::assetSettings',['filter' => 'auth_filter']);
$routes->get('fixed-asset-schedule', '\Modules\Finance\Controllers\Assets_controller::fixedAssetSchedule',['filter' => 'auth_filter']);
$routes->post('tax-depreciation-income', '\Modules\Finance\Controllers\Assets_controller::saveTaxYear',['filter' => 'auth_filter']);
$routes->post('tax-depreciation-addback', '\Modules\Finance\Controllers\Assets_controller::saveBlockAddBack',['filter' => 'auth_filter']);
$routes->get('tax-depreciation', '\Modules\Finance\Controllers\Assets_controller::taxDepreciation',['filter' => 'auth_filter']);
$routes->get('depreciation-register', '\Modules\Finance\Controllers\Assets_controller::depreciationRegister',['filter' => 'auth_filter']);
$routes->add('delete-asset/(:num)', '\Modules\Finance\Controllers\Assets_controller::deleteAsset/$1',['filter' => 'auth_filter']);
$routes->add('create-delivery-challan', '\Modules\Finance\Controllers\Delivery_challan_controller::createDeliveryChallan',['filter' => 'auth_filter']);
$routes->get('manage-delivery-challans', '\Modules\Finance\Controllers\Delivery_challan_controller::manageDeliveryChallans',['filter' => 'auth_filter']);
$routes->get('view-challan-details/(:num)', '\Modules\Finance\Controllers\Delivery_challan_controller::viewDeliveryChallanDetails/$1',['filter' => 'auth_filter']);
$routes->get('download-challan/(:num)', '\Modules\Finance\Controllers\Delivery_challan_controller::downloadDeliveryChallan/$1',['filter' => 'auth_filter']);
$routes->get('delete-challan/(:num)', '\Modules\Finance\Controllers\Delivery_challan_controller::deleteDeliveryChallan/$1',['filter' => 'auth_filter']);
/* Finance module routes End */

/* Company module routes Start */
$routes->add('edit-comp-details', '\Modules\Company\Controllers\Company_controller::editCompany',['filter' => 'auth_filter']);
$routes->add('manage-company-documents', '\Modules\Company\Controllers\Company_controller::manageCompanyDocuments',['filter' => 'auth_filter']);
$routes->add('add-company-document', '\Modules\Company\Controllers\Company_controller::saveCompanyDocuments',['filter' => 'auth_filter']);
$routes->get('delete-company-document/(:num)', '\Modules\Company\Controllers\Company_controller::deleteCompanyDocument/$1',['filter' => 'auth_filter']);
$routes->add('manage-company-service-taxes', '\Modules\Company\Controllers\Company_controller::manageCompanyServiceTaxes',['filter' => 'auth_filter']);
$routes->add('add-company-service-tax', '\Modules\Company\Controllers\Company_controller::saveCompanyServiceTax',['filter' => 'auth_filter']);
$routes->add('edit-company-service-tax/(:num)', '\Modules\Company\Controllers\Company_controller::saveCompanyServiceTax/$1',['filter' => 'auth_filter']);
$routes->get('delete-company-service-tax/(:num)', '\Modules\Company\Controllers\Company_controller::deleteCompanyServiceTax/$1',['filter' => 'auth_filter']);
$routes->add('edit-company-bank-details', '\Modules\Company\Controllers\Company_controller::saveCompanyBankDetails',['filter' => 'auth_filter']);
$routes->get('manage-addresses', '\Modules\Company\Controllers\Company_controller::manageAddresses',['filter' => 'auth_filter']);
$routes->add('add-address', '\Modules\Company\Controllers\Company_controller::saveAddress',['filter' => 'auth_filter']);
$routes->add('edit-address/(:num)', '\Modules\Company\Controllers\Company_controller::saveAddress/$1',['filter' => 'auth_filter']);
$routes->get('delete-address/(:num)', '\Modules\Company\Controllers\Company_controller::deleteAddress/$1',['filter' => 'auth_filter']);
/* Company module routes End */


/* Management module routes start */

$routes->add('add-role', '\Modules\Management\Controllers\Roles_controller::saveRole',['filter' => 'auth_filter']);
$routes->add('edit-role/(:num)', '\Modules\Management\Controllers\Roles_controller::saveRole/$1',['filter' => 'auth_filter']);
$routes->get('manage-roles', '\Modules\Management\Controllers\Roles_controller::manageRoles',['filter' => 'auth_filter']);
$routes->get('delete-role/(:num)', '\Modules\Management\Controllers\Roles_controller::deleteRole/$1',['filter' => 'auth_filter']);
$routes->add('add-industry', '\Modules\Management\Controllers\Industries_controller::saveIndustry',['filter' => 'auth_filter']);
$routes->add('edit-industry/(:num)', '\Modules\Management\Controllers\Industries_controller::saveIndustry/$1',['filter' => 'auth_filter']);
$routes->get('manage-industries', '\Modules\Management\Controllers\Industries_controller::manageIndustries',['filter' => 'auth_filter']);
$routes->get('delete-industry/(:num)', '\Modules\Management\Controllers\Industries_controller::deleteIndustry/$1',['filter' => 'auth_filter']);
$routes->add('add-service', '\Modules\Management\Controllers\Services_controller::saveService',['filter' => 'auth_filter']);
$routes->add('edit-service/(:num)', '\Modules\Management\Controllers\Services_controller::saveService/$1',['filter' => 'auth_filter']);
$routes->get('manage-services', '\Modules\Management\Controllers\Services_controller::manageServices',['filter' => 'auth_filter']);
$routes->get('delete-service/(:num)', '\Modules\Management\Controllers\Services_controller::deleteService/$1',['filter' => 'auth_filter']);
$routes->add('add-uom', '\Modules\Management\Controllers\Uom_controller::saveUom',['filter' => 'auth_filter']);
$routes->add('edit-uom/(:num)', '\Modules\Management\Controllers\Uom_controller::saveUom/$1',['filter' => 'auth_filter']);
$routes->get('manage-uoms', '\Modules\Management\Controllers\Uom_controller::manageUOMs',['filter' => 'auth_filter']);
$routes->get('delete-uom/(:num)', '\Modules\Management\Controllers\Uom_controller::deleteUom/$1',['filter' => 'auth_filter']);
/* Management module routes end */

/* Api routes start */
$routes->get('api/basic/(:any)', '\Modules\Webservices\Controllers\Basic::$1');
$routes->add('api/finance/(:any)', '\Modules\Webservices\Controllers\Finance::$1',['filter' => 'api_auth_filter']);
$routes->add('api/finance_reports/(:any)', '\Modules\Webservices\Controllers\Finance_reports::$1',['filter' => 'api_auth_filter']);
$routes->add('api/stock/(:any)', '\Modules\Webservices\Controllers\Stock::$1',['filter' => 'api_auth_filter']);
$routes->add('api/leads/(:any)', '\Modules\Webservices\Controllers\Leads::$1',['filter' => 'api_auth_filter']);
$routes->add('api/registered_users/(:any)', '\Modules\Webservices\Controllers\Registered_users::$1',['filter' => 'api_auth_filter']);
$routes->add('api/tasks/(:any)', '\Modules\Webservices\Controllers\Tasks::$1',['filter' => 'api_auth_filter']);
$routes->add('api/projects/(:any)', '\Modules\Webservices\Controllers\Projects::$1',['filter' => 'api_auth_filter']);
$routes->add('api/clients/(:any)', '\Modules\Webservices\Controllers\Clients::$1',['filter' => 'api_auth_filter']);
$routes->add('api/vendors/(:any)', '\Modules\Webservices\Controllers\Vendors::$1',['filter' => 'api_auth_filter']);
$routes->add('api/item/(:any)', '\Modules\Webservices\Controllers\Item::$1',['filter' => 'api_auth_filter']);
$routes->add('api/company/(:any)', '\Modules\Webservices\Controllers\Company::$1',['filter' => 'api_auth_filter']);
$routes->add('api/management/(:any)', '\Modules\Webservices\Controllers\Management::$1',['filter' => 'api_auth_filter']);
/* Api routes end */

/* Cron routes start */
$routes->cli('cron/stock-expiry-mail', '\Modules\Cron\Controllers\Cron_controller::stockExpiryReminderMail');
$routes->cli('cron/remove-perished-stock', '\Modules\Cron\Controllers\Cron_controller::removePerishedStocks');
/* Cron routes end */

/*
 * --------------------------------------------------------------------
 * Additional Routing
 * --------------------------------------------------------------------
 *
 * There will often be times that you need additional routing and you
 * need it to be able to override any defaults in this file. Environment
 * based routes is one such time. require() additional route files here
 * to make that happen.
 *
 * You will have access to the $routes object within that file without
 * needing to reload it.
 */
if (is_file(APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php')) {
    require APPPATH . 'Config/' . ENVIRONMENT . '/Routes.php';
}