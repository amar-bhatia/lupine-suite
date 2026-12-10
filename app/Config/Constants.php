<?php

/*
 | --------------------------------------------------------------------
 | App Namespace
 | --------------------------------------------------------------------
 |
 | This defines the default Namespace that is used throughout
 | CodeIgniter to refer to the Application directory. Change
 | this constant to change the namespace that all application
 | classes should use.
 |
 | NOTE: changing this will require manually modifying the
 | existing namespaces of App\* namespaced-classes.
 */
defined('APP_NAMESPACE') || define('APP_NAMESPACE', 'App');

/*
 | --------------------------------------------------------------------------
 | Composer Path
 | --------------------------------------------------------------------------
 |
 | The path that Composer's autoload file is expected to live. By default,
 | the vendor folder is in the Root directory, but you can customize that here.
 */
defined('COMPOSER_PATH') || define('COMPOSER_PATH', ROOTPATH . 'vendor/autoload.php');

/*
 |--------------------------------------------------------------------------
 | Timing Constants
 |--------------------------------------------------------------------------
 |
 | Provide simple ways to work with the myriad of PHP functions that
 | require information to be in seconds.
 */
defined('SECOND') || define('SECOND', 1);
defined('MINUTE') || define('MINUTE', 60);
defined('HOUR')   || define('HOUR', 3600);
defined('DAY')    || define('DAY', 86400);
defined('WEEK')   || define('WEEK', 604800);
defined('MONTH')  || define('MONTH', 2_592_000);
defined('YEAR')   || define('YEAR', 31_536_000);
defined('DECADE') || define('DECADE', 315_360_000);

/*
 | --------------------------------------------------------------------------
 | Exit Status Codes
 | --------------------------------------------------------------------------
 |
 | Used to indicate the conditions under which the script is exit()ing.
 | While there is no universal standard for error codes, there are some
 | broad conventions.  Three such conventions are mentioned below, for
 | those who wish to make use of them.  The CodeIgniter defaults were
 | chosen for the least overlap with these conventions, while still
 | leaving room for others to be defined in future versions and user
 | applications.
 |
 | The three main conventions used for determining exit status codes
 | are as follows:
 |
 |    Standard C/C++ Library (stdlibc):
 |       http://www.gnu.org/software/libc/manual/html_node/Exit-Status.html
 |       (This link also contains other GNU-specific conventions)
 |    BSD sysexits.h:
 |       http://www.gsp.com/cgi-bin/man.cgi?section=3&topic=sysexits
 |    Bash scripting:
 |       http://tldp.org/LDP/abs/html/exitcodes.html
 |
 */
defined('EXIT_SUCCESS')        || define('EXIT_SUCCESS', 0);        // no errors
defined('EXIT_ERROR')          || define('EXIT_ERROR', 1);          // generic error
defined('EXIT_CONFIG')         || define('EXIT_CONFIG', 3);         // configuration error
defined('EXIT_UNKNOWN_FILE')   || define('EXIT_UNKNOWN_FILE', 4);   // file not found
defined('EXIT_UNKNOWN_CLASS')  || define('EXIT_UNKNOWN_CLASS', 5);  // unknown class
defined('EXIT_UNKNOWN_METHOD') || define('EXIT_UNKNOWN_METHOD', 6); // unknown class member
defined('EXIT_USER_INPUT')     || define('EXIT_USER_INPUT', 7);     // invalid user input
defined('EXIT_DATABASE')       || define('EXIT_DATABASE', 8);       // database error
defined('EXIT__AUTO_MIN')      || define('EXIT__AUTO_MIN', 9);      // lowest automatically-assigned error code
defined('EXIT__AUTO_MAX')      || define('EXIT__AUTO_MAX', 125);    // highest automatically-assigned error code


/* Company Name */
defined('APP_NAME') OR define('APP_NAME', 'Lupine Suite');
defined('COMPANY_NAME') OR define('COMPANY_NAME', 'Lupine Suite');
defined('COMPANY_EMAIL') OR define('COMPANY_EMAIL', 'amarbhatia85@gmail.com');
defined('COMPANY_CONTACT_NO') OR define('COMPANY_CONTACT_NO', '');
defined('GSTNO') OR define('GSTNO', '');
defined('RECAPTCHA_SECRET_KEY') OR define('RECAPTCHA_SECRET_KEY', '6LepPBkjAAAAAG0ZUBl4m_QgNhtNOSZb3qY7re3D');
defined('RECAPTCHA_SITE_KEY') OR define('RECAPTCHA_SITE_KEY', '6LepPBkjAAAAAEMX1dWg3UJvh_R6GT9XW0zzWbaz');

/* Define tables in constant */
defined('REGISTERED_USERS') OR define('REGISTERED_USERS', 'registered_users');
defined('CLIENTS') OR define('CLIENTS', 'clients');
defined('BRANDS') OR define('BRANDS', 'brands');
defined('STATUS') OR define('STATUS', ['Active', 'Inactive', 'Blocked']);
defined('VENDORS') OR define('VENDORS', 'vendors');
defined('SERVICE_MASTER') OR define('SERVICE_MASTER', 'service_master');
defined('VENDOR_SERVICE_MAPPER') OR define('VENDOR_SERVICE_MAPPER', 'vendor_service_mapper');
defined('COUNTRIES_MASTER') OR define('COUNTRIES_MASTER', 'countries_master');
defined('STATES_MASTER') OR define('STATES_MASTER', 'states_master');
defined('CITIES_MASTER') OR define('CITIES_MASTER', 'cities_master');
defined('VENDOR_DOCUMENTS') OR define('VENDOR_DOCUMENTS', 'vendor_documents');
defined('VENDOR_DOCUMENT_MEDIA') OR define('VENDOR_DOCUMENT_MEDIA', 'vendor_document_media');
defined('VENDOR_USERS') OR define('VENDOR_USERS', 'vendor_users');
defined('VENDOR_USER_GEOGRAPHIC_DATA') OR define('VENDOR_USER_GEOGRAPHIC_DATA', 'vendor_user_geographic_data');
defined('FIRM_TYPE_MASTER') OR define('FIRM_TYPE_MASTER', 'firm_type_master');
defined('ROLES_MASTER') OR define('ROLES_MASTER', 'roles_master');
defined('VENDOR_USER_ROLES_MAPPER') OR define('VENDOR_USER_ROLES_MAPPER', 'vendor_user_roles_mapper');
defined('BANKS_MASTER') OR define('BANKS_MASTER', 'banks_master');
defined('BANK_DETAILS') OR define('BANK_DETAILS', 'bank_details');
defined('VENDOR_GEOGRAPHY') OR define('VENDOR_GEOGRAPHY', 'vendor_geography');
defined('VENDOR_BANKING_DOCUMENTS') OR define('VENDOR_BANKING_DOCUMENTS', 'vendor_banking_documents');
defined('BUSINESS_INDUSTRY_MASTER') OR define('BUSINESS_INDUSTRY_MASTER', 'business_industry_master');
defined('CLIENT_BUSINESS_INDUSTRY_MAPPER_DATA') OR define('CLIENT_BUSINESS_INDUSTRY_MAPPER_DATA', 'client_business_industry_mapper_data');
defined('CLIENT_DOCUMENTS') OR define('CLIENT_DOCUMENTS', 'client_documents');
defined('CLIENT_USERS') OR define('CLIENT_USERS', 'client_users');
defined('CLIENT_USER_ROLES_MAPPER') OR define('CLIENT_USER_ROLES_MAPPER', 'client_user_roles_mapper');
defined('CLIENT_GEOGRAPHY') OR define('CLIENT_GEOGRAPHY', 'client_geography');
defined('CLIENT_DOCUMENT_MEDIA') OR define('CLIENT_DOCUMENT_MEDIA', 'client_document_media');
defined('CLIENT_BANKING_DOCUMENTS') OR define('CLIENT_BANKING_DOCUMENTS', 'client_banking_documents');
defined('CLIENT_USER_GEOGRAPHIC_DATA') OR define('CLIENT_USER_GEOGRAPHIC_DATA', 'client_user_geographic_data');
defined('REGISTERED_USER_ROLE_MAPPER') OR define('REGISTERED_USER_ROLE_MAPPER', 'registered_user_role_mapper');
defined('PRIVILEGES_MASTER') OR define('PRIVILEGES_MASTER', 'privileges_master');
defined('STATUS_MASTER') OR define('STATUS_MASTER', 'status_master');
defined('COMPANY_DOCUMENTS') OR define('COMPANY_DOCUMENTS', 'company_documents');
defined('COMPANY_MASTER') OR define('COMPANY_MASTER', 'company_master');
defined('COMPANY_ADDRESS') OR define('COMPANY_ADDRESS', 'company_address');
defined('SOCIAL_PLATFORMS') OR define('SOCIAL_PLATFORMS', 'social_platforms');
defined('COMPANY_SOCIAL_MEDIA') OR define('COMPANY_SOCIAL_MEDIA', 'company_social_media');
defined('PRIVILEGES_MASTER') OR define('PRIVILEGES_MASTER', 'privileges_master');
defined('COMPANY_BANKING_DETAILS') OR define('COMPANY_BANKING_DETAILS', 'company_banking_details');
defined('REMINDER') OR define('REMINDER', 'reminder');

/* Lead management constants */
defined('LEADS') OR define('LEADS', 'leads');
defined('SOURCE_MASTER') OR define('SOURCE_MASTER', 'source_master');
defined('LEAD_STATUS_MASTER') OR define('LEAD_STATUS_MASTER', 'lead_status_master');
defined('LEAD_LOGS') OR define('LEAD_LOGS', 'lead_logs');
defined('CALL_LOGS') OR define('CALL_LOGS', 'call_logs');
defined('CALL_STATUS_MASTER') OR define('CALL_STATUS_MASTER', 'call_status_master');
defined('MEETING_STATUS_MASTER') OR define('MEETING_STATUS_MASTER', 'meeting_status_master');
defined('MEETING_LOCATION_MASTER') OR define('MEETING_LOCATION_MASTER', 'meeting_location_master');
defined('MEETING_LOGS') OR define('MEETING_LOGS', 'meeting_logs');
defined('REGISTERED_USER_NOTIFICATIONS') OR define('REGISTERED_USER_NOTIFICATIONS', 'registered_user_notifications');
defined('VENDOR_NOTIFICATIONS') OR define('VENDOR_NOTIFICATIONS', 'vendor_notifications');
defined('LEAD_ASSIGNED_LOGS') OR define('LEAD_ASSIGNED_LOGS', 'lead_assigned_logs');
defined('LEAD_FORM_QUESTIONS') OR define('LEAD_FORM_QUESTIONS', 'lead_form_questions');
defined('LEAD_FORM_DATA') OR define('LEAD_FORM_DATA', 'lead_form_data');


/* Finance table Constants */
defined('INVOICE') OR define('INVOICE', 'invoice');
defined('INVOICE_DETAILS') OR define('INVOICE_DETAILS', 'invoice_details');
defined('INVOICE_DETAILS_TAX_DATA') OR define('INVOICE_DETAILS_TAX_DATA', 'invoice_details_tax_data');
defined('INVOICE_SETTINGS') OR define('INVOICE_SETTINGS', 'invoice_settings');
defined('SERVICE_TAX_TYPES_MASTER') OR define('SERVICE_TAX_TYPES_MASTER', 'service_tax_types_master');
defined('RECEIPTS') OR define('RECEIPTS', 'receipts');
defined('PAYMENT_MODE_MASTER') OR define('PAYMENT_MODE_MASTER', 'payment_mode_master');
defined('LEAD_QUOTATION') OR define('LEAD_QUOTATION', 'lead_quotation');
defined('LEAD_QUOTATION_DETAILS') OR define('LEAD_QUOTATION_DETAILS', 'lead_quotation_details');
defined('LEAD_QUOTATION_DETAILS_TAX_DATA') OR define('LEAD_QUOTATION_DETAILS_TAX_DATA', 'lead_quotation_details_tax_data');
defined('LEAD_QUOTATION_ADDITIONAL_CHARGES') OR define('LEAD_QUOTATION_ADDITIONAL_CHARGES', 'lead_quotation_additional_charges');
defined('INVOICE_DEDUCTIBLES') OR define('INVOICE_DEDUCTIBLES', 'invoice_deductibles');
defined('INVOICE_ADDITIONAL_CHARGES') OR define('INVOICE_ADDITIONAL_CHARGES', 'invoice_additional_charges');
defined('EXPENSE_HEADS_MASTER') OR define('EXPENSE_HEADS_MASTER', 'expense_heads_master');
defined('EXPENSES') OR define('EXPENSES', 'expenses');
defined('COMPANY_SERVICE_TAX_MASTER') OR define('COMPANY_SERVICE_TAX_MASTER', 'company_service_tax_master');
defined('TAX_IDENTIFICATION_TYPE_MASTER') OR define('TAX_IDENTIFICATION_TYPE_MASTER', 'tax_identification_type_master');
defined('CLIENT_SERVICE_TAX_TYPE_MAPPER') OR define('CLIENT_SERVICE_TAX_TYPE_MAPPER', 'client_service_tax_type_mapper');
defined('VENDOR_SERVICE_TAX_TYPE_MAPPER') OR define('VENDOR_SERVICE_TAX_TYPE_MAPPER', 'vendor_service_tax_type_mapper');
defined('PURCHASE_ORDER') OR define('PURCHASE_ORDER', 'purchase_order');
defined('PURCHASE_ORDER_DETAILS') OR define('PURCHASE_ORDER_DETAILS', 'purchase_order_details');
defined('PURCHASE_ORDER_STATUS_MASTER') OR define('PURCHASE_ORDER_STATUS_MASTER', 'purchase_order_status_master');
defined('PURCHASE_ORDER_SETTINGS') OR define('PURCHASE_ORDER_SETTINGS', 'purchase_order_settings');
defined('CREDIT_NOTES') OR define('CREDIT_NOTES', 'credit_notes');
defined('CREDIT_NOTE_DETAILS') OR define('CREDIT_NOTE_DETAILS', 'credit_note_details');
defined('CREDIT_NOTE_DETAILS_TAX_DATA') OR define('CREDIT_NOTE_DETAILS_TAX_DATA', 'credit_note_details_tax_data');
defined('EXPENSE_TAXES') OR define('EXPENSE_TAXES', 'expense_taxes');
defined('DEBIT_NOTES') OR define('DEBIT_NOTES', ' debit_notes');
defined('DEBIT_NOTE_DETAILS') OR define('DEBIT_NOTE_DETAILS', ' debit_note_details');
defined('DEBIT_NOTE_DETAILS_TAX_DATA') OR define('DEBIT_NOTE_DETAILS_TAX_DATA', ' debit_note_details_tax_data');
defined('ASSET_CLASS_MASTER') OR define('ASSET_CLASS_MASTER', 'asset_class_master');
defined('ASSET_DEPRECIATION_ACTS_MASTER') OR define('ASSET_DEPRECIATION_ACTS_MASTER', 'asset_depreciation_acts_master');
defined('ASSET_TYPE') OR define('ASSET_TYPE', 'asset_type');
defined('ASSETS') OR define('ASSETS', 'assets');
defined('ASSET_TAXES') OR define('ASSET_TAXES', 'asset_taxes');
defined('DELIVERY_CHALLAN') OR define('DELIVERY_CHALLAN', 'delivery_challan');
defined('DELIVERY_CHALLAN_DETAILS') OR define('DELIVERY_CHALLAN_DETAILS', 'delivery_challan_details');
defined('DELIVERY_CHALLAN_DETAILS_TAX_DATA') OR define('DELIVERY_CHALLAN_DETAILS_TAX_DATA', 'delivery_challan_details_tax_data');
defined('DELIVERY_CHALLAN_ADDITIONAL_CHARGES') OR define('DELIVERY_CHALLAN_ADDITIONAL_CHARGES', 'delivery_challan_additional_charges');
defined('ASSET_DEPRECIATION_METHODS_MASTER') OR define('ASSET_DEPRECIATION_METHODS_MASTER', 'asset_depreciation_methods_master');
defined('ASSET_TYPE_DEPRECIATION_METHOD_RATES') OR define('ASSET_TYPE_DEPRECIATION_METHOD_RATES', 'asset_type_depreciation_method_rates');
defined('ASSET_EVENTS') OR define('ASSET_EVENTS', 'asset_events');
defined('ASSET_VERIFICATIONS') OR define('ASSET_VERIFICATIONS', 'asset_verifications');
defined('ASSET_SETTINGS') OR define('ASSET_SETTINGS', 'asset_settings');
defined('ASSET_TAX_YEARS') OR define('ASSET_TAX_YEARS', 'asset_tax_years');
defined('ASSET_BLOCK_ADJUSTMENTS') OR define('ASSET_BLOCK_ADJUSTMENTS', 'asset_block_adjustments');

/* Inventory Table Constants */
defined('ITEMS') OR define('ITEMS', 'items');
defined('ITEM_TAXES') OR define('ITEM_TAXES', 'item_taxes');
defined('STOCK_INWARD_LOGS') OR define('STOCK_INWARD_LOGS', 'stock_inward_logs');
defined('INWARD_OUTWARD_REPORTS') OR define('INWARD_OUTWARD_REPORTS', 'inward_outward_reports');
defined('ITEM_CATEGORY_MASTER') OR define('ITEM_CATEGORY_MASTER', 'item_category_master');
defined('RETURNED_EXPIRING_STOCKS') OR define('RETURNED_EXPIRING_STOCKS', 'returned_expiring_stocks');
defined('STOCK_INWARD_TAXES') OR define('STOCK_INWARD_TAXES', 'stock_inward_taxes');
defined('UOM_MASTER') OR define('UOM_MASTER', 'uom_master');
defined('LEAD_FORM') OR define('LEAD_FORM', 'lead_form');
defined('PROJECTS') OR define('PROJECTS', 'projects');

/* Single-company edition: nothing expires. Used as SubscriptionEndDate in the session so existing date-cap queries keep working. */
defined('NO_EXPIRY_DATE') OR define('NO_EXPIRY_DATE', '2099-12-31 23:59:59');

/* Single-company edition: the one and only company (company_master.CompID). */
defined('SINGLE_COMP_ID') OR define('SINGLE_COMP_ID', 1);
