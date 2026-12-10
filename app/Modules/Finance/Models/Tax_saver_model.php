<?php

namespace Modules\Finance\Models;

use CodeIgniter\Model;

/* Read-only figures for the Tax Saver page, for one Indian financial year (1 April - 31 March).
   Every query is limited to the logged-in company and uses bound parameters. */
class Tax_saver_model extends Model {

    function __construct()
    {
        parent::__construct();
        $this->finance_db = \Config\Database::connect();
    }

    private function one($sql, $binds){
        $row = $this->finance_db->query($sql, $binds)->getRowArray();
        return $row ?: [];
    }

    public function fetchFirmTypeID($comp_id){
        $row = $this->one('SELECT FirmTypeID FROM '.COMPANY_MASTER.' WHERE CompID = ?', [$comp_id]);
        return (int)($row['FirmTypeID'] ?? 0);
    }

    /* Earliest financial year (start year) that has any invoice, so the year picker is not endless. */
    public function fetchFirstInvoiceDate($comp_id){
        $row = $this->one('SELECT MIN(ClientInvoiceDate) AS d FROM '.INVOICE.' WHERE CompID = ? AND COALESCE(IsDeleted,0) != 1', [$comp_id]);
        return $row['d'] ?? null;
    }

    /* Taxable turnover (after line discounts, before GST) with the goods / services / B2C split. */
    public function fetchTurnover($comp_id, $from, $to){
        $row = $this->one(
            'SELECT COALESCE(SUM(line),0) AS total,
                    COALESCE(SUM(CASE WHEN ParticularType = "Good" THEN line ELSE 0 END),0) AS goods,
                    COALESCE(SUM(CASE WHEN InvoiceNo LIKE "POS%" THEN line ELSE 0 END),0) AS b2c
             FROM (SELECT I.InvoiceNo, ID.ParticularType,
                          ID.PricePerUnit * COALESCE(ID.Quantity,1) * (1 - COALESCE(ID.Discount,0)/100) AS line
                   FROM '.INVOICE.' I JOIN '.INVOICE_DETAILS.' ID ON ID.InvoiceID = I.InvoiceID
                   WHERE I.CompID = ? AND COALESCE(I.IsDeleted,0) != 1 AND I.ClientInvoiceDate BETWEEN ? AND ?) t',
            [$comp_id, $from, $to]);
        return [
            'total' => (float)($row['total'] ?? 0),
            'goods' => (float)($row['goods'] ?? 0),
            'b2c'   => (float)($row['b2c'] ?? 0),
        ];
    }

    /* Credit notes issued in the year (taxable value). */
    public function fetchCreditNoteValue($comp_id, $from, $to){
        $row = $this->one(
            'SELECT COALESCE(SUM(CND.PricePerUnit * COALESCE(CND.Qty,1)),0) AS total
             FROM '.CREDIT_NOTES.' CN JOIN '.CREDIT_NOTE_DETAILS.' CND ON CND.CreditNoteID = CN.CreditNoteID
             WHERE CN.CompID = ? AND CN.CreditNoteDate BETWEEN ? AND ?',
            [$comp_id, $from, $to]);
        return (float)($row['total'] ?? 0);
    }

    /* GST charged on sales (CGST+SGST+UTGST+IGST; cess excluded). */
    public function fetchOutputGst($comp_id, $from, $to){
        $row = $this->one(
            'SELECT COALESCE(SUM(ID.PricePerUnit * COALESCE(ID.Quantity,1) * (1 - COALESCE(ID.Discount,0)/100) * T.TaxPercentage / 100),0) AS gst
             FROM '.INVOICE.' I
             JOIN '.INVOICE_DETAILS.' ID ON ID.InvoiceID = I.InvoiceID
             JOIN '.INVOICE_DETAILS_TAX_DATA.' T ON T.InvoiceDetailID = ID.InvoiceDetailID AND T.Tax IN ("CGST","SGST","UTGST","IGST")
             WHERE I.CompID = ? AND COALESCE(I.IsDeleted,0) != 1 AND I.ClientInvoiceDate BETWEEN ? AND ?',
            [$comp_id, $from, $to]);
        return (float)($row['gst'] ?? 0);
    }

    /* A stock inward also writes an expense row under this head (the app does it to feed the expense reports), and the stock itself is
       counted from stock_inward_logs: leave those expense rows out here or every purchase and its GST would be counted twice. */
    const NOT_STOCK_PURCHASE = ' AND ExpenseHeadMasterID NOT IN (SELECT ExpenseHeadMasterID FROM expense_heads_master WHERE ExpenseHead = "Stock Purchase") ';

    /* Expenses booked in the year: pre-tax amount, and the GST on them (not reverse-charge). */
    public function fetchExpenses($comp_id, $from, $to){
        $total = $this->one('SELECT COALESCE(SUM(ExpenseAmount),0) AS t FROM '.EXPENSES.' WHERE CompID = ? AND ExpenseDate BETWEEN ? AND ?'.self::NOT_STOCK_PURCHASE, [$comp_id, $from, $to]);
        $gst = $this->one(
            'SELECT COALESCE(SUM(E.ExpenseAmount * T.TaxPercentage / 100),0) AS g
             FROM '.EXPENSES.' E JOIN '.EXPENSE_TAXES.' T ON T.ExpenseID = E.ExpenseID AND T.Tax IN ("CGST","SGST","UTGST","IGST") AND COALESCE(T.TaxType,"") != "RCM"
             WHERE E.CompID = ? AND E.ExpenseDate BETWEEN ? AND ?'.str_replace('ExpenseHeadMasterID', 'E.ExpenseHeadMasterID', self::NOT_STOCK_PURCHASE),
            [$comp_id, $from, $to]);
        return ['total' => (float)($total['t'] ?? 0), 'gst' => (float)($gst['g'] ?? 0)];
    }

    /* Stock bought in the year (pre-tax) and the GST on it. */
    public function fetchPurchases($comp_id, $from, $to){
        $total = $this->one('SELECT COALESCE(SUM(BuyingPricePerUnit * Qty),0) AS t FROM '.STOCK_INWARD_LOGS.' WHERE CompID = ? AND InwardDate BETWEEN ? AND ?', [$comp_id, $from, $to]);
        $gst = $this->one(
            'SELECT COALESCE(SUM(S.BuyingPricePerUnit * S.Qty * T.TaxPercentage / 100),0) AS g
             FROM '.STOCK_INWARD_LOGS.' S JOIN '.STOCK_INWARD_TAXES.' T ON T.StockInwardHistoryID = S.StockInwardHistoryID AND T.Tax IN ("CGST","SGST","UTGST","IGST")
             WHERE S.CompID = ? AND S.InwardDate BETWEEN ? AND ?',
            [$comp_id, $from, $to]);
        return ['total' => (float)($total['t'] ?? 0), 'gst' => (float)($gst['g'] ?? 0)];
    }

    /* TDS that customers deducted from our invoices (percentage of the invoice's taxable value). */
    public function fetchTdsCredit($comp_id, $from, $to){
        $row = $this->one(
            'SELECT COALESCE(SUM(X.taxable * D.DeductiblePercentage / 100),0) AS tds
             FROM '.INVOICE.' I
             JOIN '.INVOICE_DEDUCTIBLES.' D ON D.InvoiceID = I.InvoiceID AND D.DeductibleType = "TDS"
             JOIN (SELECT InvoiceID, SUM(PricePerUnit * COALESCE(Quantity,1) * (1 - COALESCE(Discount,0)/100)) AS taxable FROM '.INVOICE_DETAILS.' GROUP BY InvoiceID) X ON X.InvoiceID = I.InvoiceID
             WHERE I.CompID = ? AND COALESCE(I.IsDeleted,0) != 1 AND I.ClientInvoiceDate BETWEEN ? AND ?',
            [$comp_id, $from, $to]);
        return (float)($row['tds'] ?? 0);
    }

    /* Money received in the year, and how much of it was cash. */
    public function fetchReceipts($comp_id, $from, $to){
        $row = $this->one(
            'SELECT COALESCE(SUM(R.PaidAmount),0) AS total,
                    COALESCE(SUM(CASE WHEN PM.PaymentMode = "Cash" THEN R.PaidAmount ELSE 0 END),0) AS cash
             FROM '.RECEIPTS.' R
             JOIN '.INVOICE.' I ON I.InvoiceID = R.InvoiceID
             LEFT JOIN '.PAYMENT_MODE_MASTER.' PM ON PM.PaymentModeID = R.PaymentModeID
             WHERE I.CompID = ? AND R.ReceiptDate BETWEEN ? AND ?',
            [$comp_id, $from, $to]);
        return ['total' => (float)($row['total'] ?? 0), 'cash' => (float)($row['cash'] ?? 0)];
    }

    /* Purchases and expenses booked against vendors marked as Micro or Small enterprises (Udyam): these must be paid within 45 days. */
    public function fetchMsmeSpend($comp_id, $from, $to){
        $exp = $this->one(
            'SELECT COALESCE(SUM(E.ExpenseAmount),0) AS t, COUNT(DISTINCT E.VendorID) AS vendors
             FROM '.EXPENSES.' E JOIN '.VENDORS.' V ON V.VendorID = E.VendorID
             WHERE E.CompID = ? AND E.ExpenseDate BETWEEN ? AND ? AND V.MSMEType IN ("Micro","Small")'.str_replace('ExpenseHeadMasterID', 'E.ExpenseHeadMasterID', self::NOT_STOCK_PURCHASE),
            [$comp_id, $from, $to]);
        $stock = $this->one(
            'SELECT COALESCE(SUM(S.BuyingPricePerUnit * S.Qty),0) AS t, COUNT(DISTINCT S.VendorID) AS vendors
             FROM '.STOCK_INWARD_LOGS.' S JOIN '.VENDORS.' V ON V.VendorID = S.VendorID
             WHERE S.CompID = ? AND S.InwardDate BETWEEN ? AND ? AND V.MSMEType IN ("Micro","Small")',
            [$comp_id, $from, $to]);
        return ['total' => (float)($exp['t'] ?? 0) + (float)($stock['t'] ?? 0), 'vendors' => (int)($exp['vendors'] ?? 0) + (int)($stock['vendors'] ?? 0)];
    }

    /* Fixed assets bought in the year. */
    public function fetchAssetPurchases($comp_id, $from, $to){
        $row = $this->one('SELECT COALESCE(SUM(TotalInvoiceAmt),0) AS t FROM '.ASSETS.' WHERE CompID = ? AND InvoiceDate BETWEEN ? AND ?', [$comp_id, $from, $to]);
        return (float)($row['t'] ?? 0);
    }
}
