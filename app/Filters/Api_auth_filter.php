<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class Api_auth_filter implements FilterInterface
{

    function __construct()
    {
        $this->user_model = new \Modules\Layouts\Models\User_model();
    }

    public function before(RequestInterface $request, $arguments = null)
    {
        // Do something here
        $session = \Config\Services::session();
        $userdata = $session->get('user_data');

        if(empty($userdata['ID'])){
            $api_key = $request->getHeaderLine('Authorization');

            if (empty($api_key)) {
                return service('response')->setJSON(['status' => false,'msg' => 'APIKey is required','data' => []])->setStatusCode(501);
            }else{
                $user_data =  $this->user_model->fetchUserDataViaApiKey($api_key);

                if (empty($user_data)) {
                    return service('response')->setJSON(['status' => false,'msg' => 'Invalid User!','data' => []])->setStatusCode(401);
                }
            }

        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        // Do something here
    }
}