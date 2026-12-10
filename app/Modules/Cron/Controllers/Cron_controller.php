<?php

namespace Modules\Cron\Controllers;

use \App\Libraries\Php_mail;

class Cron_controller extends \CodeIgniter\Controller {
    function __construct()
    {
        $this->stock_model = new \Modules\Inventory\Models\Stock_model();
        $this->php_mail = new Php_mail();
    }

    public function stockExpiryReminderMail(){
        $expiry_reminder_date = date('Y-m-d');

        $expiring_item_reminder_contact_details = $this->stock_model->fetchExpiringItemsRemindersContactDetails($expiry_reminder_date);

        if(!empty($expiring_item_reminder_contact_details)){
            for ($i=0; $i <count($expiring_item_reminder_contact_details) ; $i++) {

                $mailing_comp_id = $expiring_item_reminder_contact_details[$i]['CompID'];

                $data = [
                    'comp_name' => $expiring_item_reminder_contact_details[$i]['CompName'],
                    'comp_email' => $expiring_item_reminder_contact_details[$i]['EmailID'],
                    'stock_details' => $expiring_item_reminder_contact_details[$i]['stocks']
                ];

                $stock_inward_log_data = [
                    'NextReminderDate' => date('Y-m-d', strtotime("+7 day",strtotime($expiry_reminder_date)))
                ];

                $this->stock_model->UpdateInwardLogNextExpiryDate($mailing_comp_id,$stock_inward_log_data,$expiry_reminder_date);

                $mailer_data = [
                    'recipents' => $expiring_item_reminder_contact_details[$i]['EmailID'],
                    'subject' => 'Urgent: Items in Your Inventory Are About to Expire/Perish.',
                    'content' => view('\Modules\Cron\Views\stock_expiry_reminder_mailer',$data)
                ];



                $this->php_mail->php_send_mail($mailer_data);
            }
        }
    }
    
    public function removePerishedStocks(){
        $item_model = new \Modules\Inventory\Models\Item_model();
        
        $perished_items = $this->stock_model->fetchAllPerishedItems();
        
        if(!empty($perished_items)){
            for($i=0;$i<count($perished_items);$i++){
                $perished_items_data[$perished_items[$i]['EmailID']][] = $perished_items[$i];
                
                $item_model->reduceItemQty($perished_items[$i]['CompID'], $perished_items[$i]['Item'], $perished_items[$i]['RemainingQty']);
                
                $this->stock_model->updateStockInwardLogQtyViaBatch($perished_items[$i]['CompID'], $perished_items[$i]['StockInwardHistoryID'], $perished_items[$i]['RemainingQty']);
            }
            
            foreach($perished_items_data as $email => $data){
                $data = [
                    'stock_details' => $data
                ];
            
                $mailer_data = [
                    'recipents' => $email,
                    'subject' => 'Urgent: Items in Your Inventory Have Perished.',
                    'content' => view('\Modules\Cron\Views\stock_perished_mailer',$data)
                ];
    
    
    
                $this->php_mail->php_send_mail($mailer_data);
            }   
        }
    }
}