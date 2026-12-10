<?php 
    use sngrl\PhpFirebaseCloudMessaging\Client;
    use sngrl\PhpFirebaseCloudMessaging\Message;
    use sngrl\PhpFirebaseCloudMessaging\Recipient\Device;
    use sngrl\PhpFirebaseCloudMessaging\Notification;

    function substrwords($text, $maxchar, $end='...') {
        if (strlen($text) > $maxchar || $text == '') {
            $words = preg_split('/\s/', $text);      
            $output = '';
            $i      = 0;
            while (1) {
                $length = strlen($output)+strlen($words[$i]);
                if ($length > $maxchar) {
                    break;
                } 
                else {
                    $output .= " " . $words[$i];
                    ++$i;
                }
            }
            $output .= $end;
        } 
        else {
            $output = $text;
        }
        return $output;
    }

    function common_pagination($base_url,$total_rows,$per_page,$custom_template = array()){
        $CI =& get_instance();

        $config['base_url'] = $base_url;
        $config['total_rows'] = $total_rows;
        $config['per_page'] = $per_page;

        if (empty($custom_template)) {
            /* Pagination Templating Starts */
            $config['full_tag_open'] = "<ul class='pagination pagination-sm no-margin pull-right'>";
            $config['full_tag_close'] ="</ul>";
            $config['num_tag_open'] = '<li>';
            $config['num_tag_close'] = '</li>';
            $config['cur_tag_open'] = "<li class='disabled'><li class='active'><a href='#'>";
            $config['cur_tag_close'] = "<span class='sr-only'></span></a></li>";
            $config['next_tag_open'] = "<li>";
            $config['next_tagl_close'] = "</li>";
            $config['prev_tag_open'] = "<li>";
            $config['prev_tagl_close'] = "</li>";
            $config['first_tag_open'] = "<li>";
            $config['first_tagl_close'] = "</li>";
            $config['last_tag_open'] = "<li>";
            $config['last_tagl_close'] = "</li>";
            /* Pagination Templating Ends */
        }
        else{
            $config = $custom_template;
        }

        $CI->pagination->initialize($config);

        return $CI->pagination->create_links();
    }

    function sortBy($field, &$array, $direction = 'asc')
    {
        if(!empty($array)){
            usort($array, create_function('$a, $b, $direction = "asc"', '
                $a = $a["' . $field . '"];
                $b = $b["' . $field . '"];
    
                if ($a == $b) return 0;
    
                $direction = strtolower(trim($direction));
    
                return ($a ' . ($direction == 'desc' ? '>' : '<') .' $b) ? -1 : 1;
            '));
    
            return true;   
        }
        else{
            return false;
        }
    }

    
    /* Uploads live in assets/uploads/<bucket>/<random>.<ext> inside this project; the DB stores that relative path.
       Returns the full URL of a stored file ('' when there is no path). */
    function file_url($link = ''){
        return empty($link) ? '' : base_url($link);
    }

    /* Adds a ready-to-use URL field to every row (used by DataTables templates, which can't call file_url()). */
    function add_media_url($rows, $path_field, $url_field){
        foreach ($rows as $key => $row) {
            $rows[$key][$url_field] = (!empty($row[$path_field]))?file_url($row[$path_field]):null;
        }

        return $rows;
    }

    /* Saves uploaded file(s) to assets/uploads/<bucket>/ with a random server-made name.
       $files is one $_FILES entry (single or multi). Returns ['status'=>bool,'msg'=>string,'data'=>['bucket_path'=>[relative paths]]];
       on failure nothing is stored and bucket_path is empty, so callers must check 'status'. */
    function upload_file($bucket = '',$files = []){
        $max_size = 5 * 1024 * 1024;
        $allowed_types = [
            'jpg' => ['image/jpeg'], 'jpeg' => ['image/jpeg'], 'jfif' => ['image/jpeg'], 'png' => ['image/png'], 'gif' => ['image/gif'], 'webp' => ['image/webp'],
            'pdf' => ['application/pdf'],
            'doc' => ['application/msword','application/vnd.ms-office','application/CDFV2'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip'],
            'xls' => ['application/vnd.ms-excel','application/vnd.ms-office','application/CDFV2'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/zip'],
            'csv' => ['text/csv','text/plain','application/csv'],
            'txt' => ['text/plain'],
        ];

        $fail = function ($msg) {
            return ['status' => false,'msg' => $msg,'data' => ['bucket_path' => []]];
        };

        if(!preg_match('/^[a-z0-9-]+$/',(string) $bucket)){
            return $fail('Please provide a valid bucket to upload file.');
        }

        if(empty($files) || !isset($files['name'])){
            return $fail('Please provide files to upload.');
        }

        $count = is_array($files['name'])?count($files['name']):1;
        $prepared = [];

        for($i=0;$i<$count;$i++){
            $name = is_array($files['name'])?$files['name'][$i]:$files['name'];
            $tmp_name = is_array($files['name'])?$files['tmp_name'][$i]:$files['tmp_name'];
            $error = is_array($files['name'])?$files['error'][$i]:$files['error'];
            $size = is_array($files['name'])?$files['size'][$i]:$files['size'];

            if($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE){
                return $fail('The file "'.$name.'" is larger than the maximum upload size ('.ini_get('upload_max_filesize').').');
            }

            if($error !== UPLOAD_ERR_OK || !is_uploaded_file($tmp_name)){
                return $fail('The file "'.$name.'" could not be uploaded (upload error '.$error.').');
            }

            if($size > $max_size){
                return $fail('The file "'.$name.'" is larger than 5MB.');
            }

            $ext = strtolower(pathinfo($name,PATHINFO_EXTENSION));
            if(!isset($allowed_types[$ext])){
                return $fail('The file type of "'.$name.'" is not allowed.');
            }

            $finfo = new finfo(FILEINFO_MIME_TYPE);
            if(!in_array($finfo->file($tmp_name),$allowed_types[$ext],true)){
                return $fail('The content of "'.$name.'" does not match its file type.');
            }

            $prepared[] = [$tmp_name,$ext];
        }

        $dir = FCPATH.'assets/uploads/'.$bucket.'/';
        if(!is_dir($dir) && !mkdir($dir,0755,true) && !is_dir($dir)){
            return $fail('The upload folder could not be created.');
        }

        $paths = [];
        foreach ($prepared as $file) {
            $new_name = bin2hex(random_bytes(16)).'.'.$file[1];

            if(!move_uploaded_file($file[0],$dir.$new_name)){
                foreach ($paths as $stored) { @unlink(FCPATH.$stored); }
                return $fail('The file could not be saved on the server.');
            }

            $paths[] = 'assets/uploads/'.$bucket.'/'.$new_name;
        }

        return ['status' => true,'msg' => 'File uploaded successfully.','data' => ['bucket_path' => $paths]];
    }

    /* Deletes a file stored by upload_file(). Paths outside assets/uploads/ are left alone. */
    function delete_media_file($path){
        if(empty($path) || strpos($path,'assets/uploads/') !== 0){
            return false;
        }

        $base = realpath(FCPATH.'assets/uploads');
        $full = realpath(FCPATH.$path);

        if($base === false || $full === false || strpos($full,$base.DIRECTORY_SEPARATOR) !== 0 || !is_file($full)){
            return false;
        }

        return @unlink($full);
    }

    function change_date_format($date,$required_format = 'Y-m-d'){
        if(!empty($date)){
            return date($required_format, strtotime(str_replace('/','-',$date)));
        }
    }

    function curl_request($url, $post_fields = [])
    {
        $ch = curl_init();  

        curl_setopt($ch,CURLOPT_URL,$url);
        curl_setopt($ch,CURLOPT_RETURNTRANSFER,true);
        curl_setopt($ch,CURLOPT_HEADER, false);
        if(!empty($post_fields)){
            curl_setopt($ch,CURLOPT_CUSTOMREQUEST, "POST");
            curl_setopt($ch,CURLOPT_POSTFIELDS, $post_fields);   
        }
        
        $output = curl_exec($ch);

        curl_close($ch);
        return $output;
    }

    function subscription_time_left($subscription_end_date = ''){
        if(empty($subscription_end_date)){
            if(empty(session()->get('user_data')['ID'])){
                header('location:'.base_url().'login');
            }
            $subscription_end_date = date_create(session()->get('user_data')['SubscriptionEndDate']);
        }else{
            $subscription_end_date = $subscription_end_date;
        }

        $current_date = date_create(date('Y-m-d H:i:s'));
        $subscription_time_diff = date_diff($current_date,$subscription_end_date);
        $subscription_time_left = [
            'years' => $subscription_time_diff->format('%r%Y'),
            'months' => $subscription_time_diff->format('%r%m'),
            'days' => $subscription_time_diff->format('%r%d'),
            'hours' => $subscription_time_diff->format('%r%h'),
            'minutes' => $subscription_time_diff->format('%r%i'),
            'seconds' => $subscription_time_diff->format('%r%s'),
        ];

        return $subscription_time_left;
    }

    function numberToWords($number){
        $no = floor($number);
        $point = round($number - $no, 2) * 100;
        $hundred = null;
        $digits_1 = strlen($no);
        $i = 0;
        $str = array();
        $words = array('0' => 'zero', '1' => 'one', '2' => 'two',
        '3' => 'three', '4' => 'four', '5' => 'five', '6' => 'six',
        '7' => 'seven', '8' => 'eight', '9' => 'nine',
        '10' => 'ten', '11' => 'eleven', '12' => 'twelve',
        '13' => 'thirteen', '14' => 'fourteen',
        '15' => 'fifteen', '16' => 'sixteen', '17' => 'seventeen',
        '18' => 'eighteen', '19' =>'nineteen', '20' => 'twenty',
        '30' => 'thirty', '40' => 'forty', '50' => 'fifty',
        '60' => 'sixty', '70' => 'seventy',
        '80' => 'eighty', '90' => 'ninety');
        $digits = array('', 'hundred', 'thousand', 'lakh', 'crore');
        while ($i < $digits_1) {
         $divider = ($i == 2) ? 10 : 100;
         $number = floor($no % $divider);
         $no = floor($no / $divider);
         $i += ($divider == 10) ? 1 : 2;
         if ($number) {
            $plural = (($counter = count($str)) && $number > 9) ? 's' : null;
            $hundred = ($counter == 1 && $str[0]) ? ' and ' : null;
            $str [] = ($number < 21) ? $words[$number] .
                " " . $digits[$counter] . $plural . " " . $hundred
                :
                $words[floor($number / 10) * 10]
                . " " . $words[$number % 10] . " "
                . $digits[$counter] . $plural . " " . $hundred;
         } else $str[] = null;
        }
        $str = array_reverse($str);
        $result = implode('', $str);
        $points = ($point) ?" point " . $words[$point / 10] . " " . $words[$point = $point % 10] : '';
        return $result . $points;
    }
    
    function google_recaptcha(){
        // Storing google recaptcha response
        // in $recaptcha variable
        $recaptcha = $_POST['g-recaptcha-response'];
        $secret_key = RECAPTCHA_SECRET_KEY;
        
        // Hitting request to the URL, Google will
        // respond with success or error scenario
        $url = 'https://www.google.com/recaptcha/api/siteverify?secret='. $secret_key . '&response=' . $recaptcha;
        
        // Making request to verify captcha
        $response = file_get_contents($url);
        
        // Response return by google is in
        // JSON format, so we have to parse
        // that json
        $response = json_decode($response);
        return $response;
    }


    function default_view($view, $data=array())
    {
        $session = \Config\Services::session();
        $user_data = $session->get('user_data');

        if(empty($user_data)){
            return redirect()->to(base_url('login'));
        }
        else{
            $user_model = new \Modules\Layouts\Models\User_model();

            $filter = [
                'NotificationReadDate' => 'null'
            ];
            $subscription_time_left = subscription_time_left();
            $global_data = [
                'view' => $view,
                'user_data' => $user_data,
                'subscription_time_left' => $subscription_time_left
            ];


            $data = array_merge($data,$global_data);

            return view('\Modules\Layouts\Views\default_layout',$data);
        }
    }

    function generateToken($length = 40) {
        return bin2hex(random_bytes($length / 2)); // 40 characters
    }

    // Whitelist a DataTables sort direction before it reaches orderBy(); anything else means "no sort".
    function sort_direction($direction) {
        $direction = strtoupper((string) $direction);
        return in_array($direction, ['ASC', 'DESC'], true) ? $direction : '';
    }

    // Allowlist sanitizer for rich text saved from CKEditor (lead requirement, ...). Use instead of esc() ONLY for such fields:
    // keeps basic formatting, drops scripts/iframes/forms, event handlers, styles and non-http(s)/mailto/tel links.
    function safe_html($html) {
        $html = (string) $html;
        if (trim($html) === '') { return ''; }

        $allowed = ['p','br','b','strong','i','em','u','s','ul','ol','li','a','span','div','h1','h2','h3','h4','h5','h6','blockquote','table','thead','tbody','tr','td','th','pre','code','hr','sub','sup'];
        $dropped = ['script','style','iframe','object','embed','form','input','button','textarea','select','link','meta','base','svg','math','noscript','template','frame','frameset'];

        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"><body><div>'.$html.'</div></body>');
        libxml_clear_errors();
        $root = $doc->getElementsByTagName('div')->item(0);

        $walk = function ($node) use (&$walk, $allowed, $dropped) {
            foreach (iterator_to_array($node->childNodes) as $child) {
                if ($child->nodeType === XML_COMMENT_NODE) { $node->removeChild($child); continue; }
                if ($child->nodeType !== XML_ELEMENT_NODE) { continue; }

                $tag = strtolower($child->nodeName);
                if (in_array($tag, $dropped, true)) { $node->removeChild($child); continue; }

                $walk($child);

                if (!in_array($tag, $allowed, true)) {
                    while ($child->firstChild) { $node->insertBefore($child->firstChild, $child); }
                    $node->removeChild($child);
                    continue;
                }

                foreach (iterator_to_array($child->attributes) as $attr) {
                    $name = strtolower($attr->nodeName);
                    $keep = false;
                    if ($tag === 'a' && $name === 'href' && preg_match('#^(https?://|mailto:|tel:|/|\#)#i', $attr->nodeValue)) { $keep = true; }
                    if (in_array($name, ['colspan','rowspan'], true) && ctype_digit($attr->nodeValue)) { $keep = true; }
                    if (!$keep) { $child->removeAttribute($attr->nodeName); }
                }

                if ($tag === 'a') { $child->setAttribute('rel', 'noopener noreferrer'); }
            }
        };
        $walk($root);

        $out = '';
        foreach ($root->childNodes as $child) { $out .= $doc->saveHTML($child); }
        return $out;
    }

    /* ======================= India GST helpers (single-company India edition) =======================
       GST state code = first two digits of a GSTIN = states_master.StateCode.
       Rule: supplier state == place-of-supply state  -> CGST + SGST (UTGST in UTs without legislature)
             otherwise                                 -> IGST
       Item master stores ONE rate (item_taxes row Tax='GST'); documents expand it with these helpers.   */

    /* All states / UTs of India (states_master rows of country 101), alphabetical. */
    function india_states(){
        return \Config\Database::connect()->table(STATES_MASTER)->where('CountryID',101)->orderBy('StateName')->get()->getResultArray();
    }

    /* Union Territories without a legislature charge UTGST instead of SGST: A&N, Chandigarh, DNH&DD, Lakshadweep, Ladakh. */
    function gst_utgst_state_codes(){
        return ['04','26','31','35','38'];
    }

    function gst_state_code_from_gstin($gstin){
        $gstin = strtoupper(trim((string)$gstin));
        return preg_match('/^\d{2}/',$gstin) ? substr($gstin,0,2) : '';
    }

    function gst_state_code_from_state_id($state_id){
        if(empty($state_id)){ return ''; }
        $row = \Config\Database::connect()->table(STATES_MASTER)->select('StateCode')->getWhere(['StateID' => $state_id])->getRowArray();
        return (!empty($row['StateCode']))?str_pad($row['StateCode'],2,'0',STR_PAD_LEFT):'';
    }

    /* Splits one GST rate into tax rows. Unknown state on either side is treated as intra-state (same as the UI). */
    function gst_split_rate($rate, $supplier_code, $recipient_code){
        $rate = round((float)$rate,2);
        if($rate <= 0){ return []; }

        if($supplier_code !== '' && $recipient_code !== '' && $supplier_code !== $recipient_code){
            return [['Tax' => 'IGST','TaxPercentage' => $rate]];
        }

        $half = round($rate / 2,2);
        $other_half = round($rate - $half,2);
        $second = (in_array($supplier_code,gst_utgst_state_codes(),true))?'UTGST':'SGST';

        return [['Tax' => 'CGST','TaxPercentage' => $half],['Tax' => $second,'TaxPercentage' => $other_half]];
    }

    /* Total GST rate carried by a set of rows: GST / IGST / (CGST+SGST+UTGST). Legacy data may hold both variants; take the larger. */
    function gst_total_rate($names, $percentages){
        $gst = 0; $igst = 0; $local = 0; $has_family = false;

        foreach ($names as $i => $name) {
            $pct = (float)($percentages[$i] ?? 0);
            switch (strtoupper(trim((string)$name))) {
                case 'GST': $gst += $pct; $has_family = true; break;
                case 'IGST': $igst += $pct; $has_family = true; break;
                case 'CGST': case 'SGST': case 'UTGST': $local += $pct; $has_family = true; break;
            }
        }

        return ($has_family)?($gst + max($igst,$local)):null;
    }

    /* Re-writes one set of tax rows so the GST part is split correctly for the two states. Non-GST rows (e.g. Cess) are kept. */
    function gst_normalize_rows($names, $percentages, $supplier_code, $recipient_code){
        $rate = gst_total_rate($names,$percentages);
        if($rate === null){ return [$names,$percentages]; }

        $out_names = []; $out_pcts = [];
        foreach (gst_split_rate($rate,$supplier_code,$recipient_code) as $row) {
            $out_names[] = $row['Tax']; $out_pcts[] = $row['TaxPercentage'];
        }

        foreach ($names as $i => $name) {
            if(!in_array(strtoupper(trim((string)$name)),['GST','IGST','CGST','SGST','UTGST'],true) && trim((string)$name) !== ''){
                $out_names[] = $name; $out_pcts[] = $percentages[$i] ?? 0;
            }
        }

        return [$out_names,$out_pcts];
    }

    /* Works out the supplier/recipient GST state codes from what the document form posts:
       company GSTIN vs. client/vendor GSTIN, falling back to the billing state of an unregistered party. */
    function gst_state_codes_from_post(){
        $company_code = gst_state_code_from_gstin($_POST['CompanyServiceTaxIdentificationNumber'] ?? '');
        $party_code = gst_state_code_from_gstin($_POST['ClientServiceTaxIdentificationNumber'] ?? ($_POST['VendorServiceTaxIdentificationNumber'] ?? ''));

        if($party_code === ''){
            $party_code = gst_state_code_from_state_id($_POST['ClientBillingStateID'] ?? ($_POST['VendorBillingStateID'] ?? ''));
        }

        return [$company_code,$party_code];
    }

    /* Call once at the top of a save action: rewrites $_POST['Tax'] / $_POST['TaxPercentage'] in place.
       Handles both shapes the forms use: keyed per line (Tax[key][]) and flat (Tax[]). Server-side so the UI can never save a wrong split. */
    function india_gst_normalize_post(){
        if(empty($_POST['Tax']) || !is_array($_POST['Tax']) || !isset($_POST['TaxPercentage']) || !is_array($_POST['TaxPercentage'])){
            return;
        }

        list($company_code,$party_code) = gst_state_codes_from_post();

        $first = reset($_POST['Tax']);
        if(is_array($first)){
            foreach ($_POST['Tax'] as $key => $names) {
                list($n,$p) = gst_normalize_rows($names,$_POST['TaxPercentage'][$key] ?? [],$company_code,$party_code);

                /* Per-line forms always post an optional Cess row: drop rows without a name or without a rate. */
                $keep_names = []; $keep_pcts = [];
                foreach ($n as $i => $name) {
                    if(trim((string)$name) !== '' && trim((string)($p[$i] ?? '')) !== ''){
                        $keep_names[] = $name; $keep_pcts[] = $p[$i];
                    }
                }

                $_POST['Tax'][$key] = $keep_names; $_POST['TaxPercentage'][$key] = $keep_pcts;
            }
        }else{
            list($n,$p) = gst_normalize_rows($_POST['Tax'],$_POST['TaxPercentage'],$company_code,$party_code);
            $_POST['Tax'] = $n; $_POST['TaxPercentage'] = $p;
        }
    }

    /* The item master's saved cess rate (item_taxes row Tax='CESS') for an item of this company, or null when it has none. */
    if(!function_exists('india_item_cess_rate')){
        function india_item_cess_rate($comp_id, $item_name){
            $row = \Config\Database::connect()->table(ITEMS.' I')
                       ->select('IT.TaxPercentage')
                       ->join(ITEM_TAXES.' IT','IT.ItemID = I.ItemID')
                       ->where(['I.Item' => $item_name,'I.CompID' => $comp_id,'IT.Tax' => 'CESS'])
                       ->get()->getRowArray();
            return (!empty($row) && (float)$row['TaxPercentage'] > 0) ? $row['TaxPercentage'] : null;
        }
    }

    /* Cess is a property of the item, not something to trust from the browser.
       Per-line forms (Particular[] + ParticularTaxKey[] + Tax[key][]).
       $authoritative = true  (sales documents): any posted Cess row is dropped and the item's cess is applied.
       $authoritative = false (purchase documents: the vendor's bill is the truth): a Cess rate posted by the user is kept; the item's cess is added only when none was posted. */
    function india_apply_item_cess_post($comp_id, $authoritative = true){
        if(empty($_POST['Particular']) || !is_array($_POST['Particular']) || empty($_POST['ParticularTaxKey']) || !isset($_POST['Tax']) || !is_array($_POST['Tax'])){
            return;
        }

        foreach ($_POST['Particular'] as $i => $particular) {
            $key = $_POST['ParticularTaxKey'][$i] ?? null;
            if($key === null || !isset($_POST['Tax'][$key]) || !is_array($_POST['Tax'][$key])){ continue; }

            $names = []; $pcts = []; $posted_cess = null;
            foreach ($_POST['Tax'][$key] as $j => $name) {
                $pct = $_POST['TaxPercentage'][$key][$j] ?? '';
                if(strtoupper(trim((string)$name)) === 'CESS'){
                    if(!$authoritative && is_numeric($pct) && (float)$pct > 0){ $posted_cess = $pct; }
                    continue;
                }
                $names[] = $name; $pcts[] = $pct;
            }

            $cess = $posted_cess ?? india_item_cess_rate($comp_id, $particular);
            if($cess !== null){ $names[] = 'CESS'; $pcts[] = $cess; }

            $_POST['Tax'][$key] = $names; $_POST['TaxPercentage'][$key] = $pcts;
        }
    }

    /* Same for single-item forms with flat Tax[] / TaxPercentage[] (stock inward). Purchase document: a posted Cess rate wins, else the item's. */
    function india_apply_item_cess_flat($comp_id, $item_name){
        if(!isset($_POST['Tax']) || !is_array($_POST['Tax']) || !is_array($_POST['TaxPercentage'] ?? null)){ return; }

        $names = []; $pcts = []; $posted_cess = null;
        foreach ($_POST['Tax'] as $j => $name) {
            $pct = $_POST['TaxPercentage'][$j] ?? '';
            if(strtoupper(trim((string)$name)) === 'CESS'){
                if(is_numeric($pct) && (float)$pct > 0){ $posted_cess = $pct; }
                continue;
            }
            $names[] = $name; $pcts[] = $pct;
        }

        $cess = $posted_cess ?? india_item_cess_rate($comp_id, $item_name);
        if($cess !== null){ $names[] = 'CESS'; $pcts[] = $cess; }

        $_POST['Tax'] = $names; $_POST['TaxPercentage'] = $pcts;
    }

    /* Indian digit grouping: 1234567.5 -> 12,34,567.50 (optionally with the rupee sign). Output-escaped plain text. */
    if(!function_exists('inr_format')){
        function inr_format($amount, $decimals = 2, $symbol = true){
            $amount = round((float)$amount, $decimals);
            $negative = $amount < 0;
            $parts = explode('.', number_format(abs($amount), $decimals, '.', ''));
            $int = $parts[0];
            if(strlen($int) > 3){
                $last3 = substr($int, -3);
                $rest = substr($int, 0, -3);
                $int = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest).','.$last3;
            }
            $out = $int.(($decimals > 0)?'.'.$parts[1]:'');
            return ($negative?'-':'').($symbol?'₹':'').$out;
        }
    }

    /* Whole number -> words in the Indian system (lakh / crore). 125000 -> "One Lakh Twenty Five Thousand". */
    if(!function_exists('inr_number_to_words')){
        function inr_number_to_words($n){
            $n = (int)$n;
            if($n === 0){ return 'Zero'; }
            $ones = ['','One','Two','Three','Four','Five','Six','Seven','Eight','Nine','Ten','Eleven','Twelve','Thirteen','Fourteen','Fifteen','Sixteen','Seventeen','Eighteen','Nineteen'];
            $tens = ['','','Twenty','Thirty','Forty','Fifty','Sixty','Seventy','Eighty','Ninety'];
            $two = function($x) use ($ones,$tens){ return ($x < 20) ? $ones[$x] : trim($tens[intdiv($x,10)].' '.$ones[$x % 10]); };

            $parts = [];
            $crore = intdiv($n, 10000000); $n %= 10000000;
            $lakh = intdiv($n, 100000);    $n %= 100000;
            $thousand = intdiv($n, 1000);  $n %= 1000;
            $hundred = intdiv($n, 100);    $rest = $n % 100;

            if($crore){ $parts[] = inr_number_to_words($crore).' Crore'; }
            if($lakh){ $parts[] = $two($lakh).' Lakh'; }
            if($thousand){ $parts[] = $two($thousand).' Thousand'; }
            if($hundred){ $parts[] = $ones[$hundred].' Hundred'; }
            if($rest){ $parts[] = (($crore || $lakh || $thousand || $hundred) ? 'and ' : '').$two($rest); }
            return implode(' ', $parts);
        }
    }

    /* Amount in words for invoices: 1234.5 -> "Rupees One Thousand Two Hundred and Thirty Four and Fifty Paise Only". */
    if(!function_exists('inr_amount_in_words')){
        function inr_amount_in_words($amount){
            $amount = round((float)$amount, 2);
            $negative = $amount < 0;
            $amount = abs($amount);
            $rupees = (int)floor($amount);
            $paise = (int)round(($amount - $rupees) * 100);
            if($paise === 100){ $rupees++; $paise = 0; }

            $words = 'Rupees '.inr_number_to_words($rupees);
            if($paise > 0){ $words .= ' and '.inr_number_to_words($paise).' Paise'; }
            return ($negative ? 'Minus ' : '').$words.' Only';
        }
    }

    /* "27-Maharashtra" for the invoice's Place of Supply: the customer's GSTIN state, else the billing state. Empty when unknown. */
    if(!function_exists('gst_place_of_supply')){
        function gst_place_of_supply($gstin, $state_id = 0){
            $code = gst_state_code_from_gstin($gstin);
            $db = \Config\Database::connect();
            $row = null;
            if($code !== ''){
                $row = $db->table(STATES_MASTER)->select('StateCode,StateName')->where('CountryID',101)->where('StateCode',$code)->get()->getRowArray();
            }
            if(empty($row) && !empty($state_id)){
                $row = $db->table(STATES_MASTER)->select('StateCode,StateName')->getWhere(['StateID' => $state_id])->getRowArray();
            }
            return (!empty($row['StateName'])) ? str_pad($row['StateCode'],2,'0',STR_PAD_LEFT).'-'.$row['StateName'] : '';
        }
    }

    /* "CGST|9.00,SGST|9.00" or "CGST-9.00%,SGST-9.00%" -> ['CGST' => 9.0, 'SGST' => 9.0] (as GROUP_CONCAT'd by the document queries). */
    if(!function_exists('pdf_parse_tax_string')){
        function pdf_parse_tax_string($taxes){
            $heads = [];
            foreach(explode(',', (string)$taxes) as $part){
                if(preg_match('/^\s*([A-Za-z][A-Za-z ]*?)\s*[|\-:]\s*(-?[\d.]+)\s*%?\s*$/', $part, $m)){
                    $head = strtoupper(trim($m[1]));
                    $heads[$head] = ($heads[$head] ?? 0) + (float)$m[2];
                }
            }
            return $heads;
        }
    }

    /* HSN-wise GST summary table for the PDFs. $lines = [['hsn' => '7214', 'taxable' => 100.0, 'heads' => ['CGST' => 9, 'SGST' => 9]], ...].
       Fills $totals = ['taxable' => , 'tax' => , 'heads' => ['CGST' => amount, ...]] and returns the HTML (empty string when there is nothing to show). */
    if(!function_exists('pdf_hsn_tax_summary')){
        function pdf_hsn_tax_summary(array $lines, &$totals = null){
            $order = ['CGST','SGST','UTGST','IGST','CESS'];
            $totals = ['taxable' => 0, 'tax' => 0, 'heads' => []];
            $groups = [];

            foreach($lines as $line){
                $heads = array_filter($line['heads'] ?? [], function($p){ return $p > 0; });
                $key = ($line['hsn'] ?? '').'|'.array_sum($heads);
                if(!isset($groups[$key])){ $groups[$key] = ['hsn' => $line['hsn'] ?? '', 'taxable' => 0, 'heads' => []]; }
                $groups[$key]['taxable'] += $line['taxable'];
                $totals['taxable'] += $line['taxable'];
                foreach($heads as $head => $pct){
                    $amt = round($line['taxable'] * $pct / 100, 2, PHP_ROUND_HALF_DOWN);
                    if(!isset($groups[$key]['heads'][$head])){ $groups[$key]['heads'][$head] = ['pct' => $pct, 'amt' => 0]; }
                    $groups[$key]['heads'][$head]['amt'] += $amt;
                    $totals['heads'][$head] = ($totals['heads'][$head] ?? 0) + $amt;
                    $totals['tax'] += $amt;
                }
            }

            $present = array_values(array_unique(array_merge(array_intersect($order, array_keys($totals['heads'])), array_diff(array_keys($totals['heads']), $order))));
            $m = function($v){ return inr_format($v, 2, false); };
            $pct_txt = function($p){ return rtrim(rtrim(number_format($p, 2, '.', ''), '0'), '.').'%'; };

            $h = '<b>HSN / SAC wise tax summary</b><table border="1" cellpadding="2" cellspacing="0" style="width:100%; text-align:center; font-size: 8px;"><tr><th rowspan="2"><b>HSN/SAC</b></th><th rowspan="2"><b>Taxable Value</b></th>';
            foreach($present as $head){ $h .= '<th colspan="2"><b>'.esc($head).'</b></th>'; }
            $h .= '<th rowspan="2"><b>Total Tax</b></th></tr><tr>';
            foreach($present as $head){ $h .= '<th><b>Rate</b></th><th><b>Amount</b></th>'; }
            $h .= '</tr>';
            foreach($groups as $g){
                $row_tax = 0;
                $h .= '<tr><td>'.esc($g['hsn']).'</td><td align="right">'.$m($g['taxable']).'</td>';
                foreach($present as $head){
                    $x = $g['heads'][$head] ?? null;
                    if($x){ $row_tax += $x['amt']; }
                    $h .= '<td>'.($x ? $pct_txt($x['pct']) : '-').'</td><td align="right">'.($x ? $m($x['amt']) : '-').'</td>';
                }
                $h .= '<td align="right">'.$m($row_tax).'</td></tr>';
            }
            $h .= '<tr><td align="right"><b>Total</b></td><td align="right"><b>'.$m($totals['taxable']).'</b></td>';
            foreach($present as $head){ $h .= '<td></td><td align="right"><b>'.$m($totals['heads'][$head]).'</b></td>'; }
            $h .= '<td align="right"><b>'.$m($totals['tax']).'</b></td></tr></table>';

            return $h;
        }
    }

    /* Indian financial year label for a date: 2026-12-10 -> "26-27" (FY runs 1 April - 31 March). */
    if(!function_exists('india_fy_label')){
        function india_fy_label($date = null){
            $t = (!empty($date) && strtotime($date) !== false) ? strtotime($date) : time();
            $start = ((int)date('n', $t) >= 4) ? (int)date('Y', $t) : (int)date('Y', $t) - 1;
            return substr((string)$start, 2).'-'.substr((string)($start + 1), 2);
        }
    }

    /* Next consecutive document number for the financial year of $date, e.g. "INV/26-27/00001" (15 characters).
       GST Rule 46: invoice numbers must be consecutive, unique within the financial year, at most 16 characters, letters/digits/hyphen/slash only.
       Takes a database lock (released by release_document_number_lock() AFTER the row is committed) so two people saving at once cannot get the same number.
       $from / $column / $comp_column are internal table names, never request data. */
    if(!function_exists('next_document_number')){
        function next_document_number($from, $column, $comp_column, $comp_id, $prefix, $date = null){
            $db = \Config\Database::connect();
            $head = $prefix.'/'.india_fy_label($date).'/';
            $db->query('SELECT GET_LOCK(?, 10)', ['docno_'.$comp_id.'_'.$prefix]);
            $row = $db->query('SELECT MAX(CAST(SUBSTRING('.$column.', ?) AS UNSIGNED)) AS n FROM '.$from.' WHERE '.$comp_column.' = ? AND '.$column.' LIKE ?',
                              [strlen($head) + 1, $comp_id, $head.'%'])->getRowArray();
            return $head.str_pad((string)(((int)($row['n'] ?? 0)) + 1), 5, '0', STR_PAD_LEFT);
        }
    }

    if(!function_exists('release_document_number_lock')){
        function release_document_number_lock($comp_id, $prefix){
            \Config\Database::connect()->query('SELECT RELEASE_LOCK(?)', ['docno_'.$comp_id.'_'.$prefix]);
        }
    }

    /* Composition-scheme GSTIN: it may not collect GST, so every tax row is removed from the posted lines and the document is a Bill of Supply.
       Returns true when the company GSTIN in the post is a composition registration. Call after india_gst_normalize_post(). */
    if(!function_exists('india_composition_normalize_post')){
        function india_composition_normalize_post($comp_id){
            $gstin = $_POST['CompanyServiceTaxIdentificationNumber'] ?? '';
            if($gstin === ''){ return false; }

            $row = \Config\Database::connect()->table(COMPANY_SERVICE_TAX_MASTER)->select('IsComposition')
                       ->getWhere(['CompID' => $comp_id, 'ServiceTaxIdentificationNumber' => $gstin])->getRowArray();
            if(empty($row['IsComposition'])){ return false; }

            foreach(($_POST['ParticularTaxKey'] ?? []) as $key){
                $_POST['Tax'][$key] = [];
                $_POST['TaxPercentage'][$key] = [];
            }
            return true;
        }
    }

    /* Nature of payment on which a customer deducts TDS from our invoice -> usual rate (%). Rates as known in mid-2026: confirm against the
       current Finance Act / Income-tax Act 2025 rate chart before relying on them. 'Other' leaves the rate for the user to enter. */
    if(!function_exists('india_tds_natures')){
        function india_tds_natures(){
            return [
                'Contractor - Individual/HUF'                       => 1,
                'Contractor - Company/Firm/Others'                  => 2,
                'Professional fees'                                 => 10,
                'Technical services'                                => 2,
                'Commission / brokerage'                            => 2,
                'Rent - land, building, furniture'                  => 10,
                'Rent - plant and machinery'                        => 2,
                'Purchase of goods (buyer turnover above 10 crore)' => 0.1,
                'E-commerce operator payment'                       => 0.1,
                'Interest (other than securities)'                  => 10,
                'Other (enter the rate)'                            => 0,
            ];
        }
    }

?>
