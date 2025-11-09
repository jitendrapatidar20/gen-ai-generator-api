<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1\AI;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;


class DomainAvailableCheck extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $getData        = $this->request->getVar();
        $user_id        = $getData['user_id'] ?? '';
        $isLoginFirst   = $getData['isLoginFirst'] ?? '';
        $service_id     = 14;
        $service        = 'Domain Name Availability Checker';
        $this->checkAccess($user_id, $service_id, $response, $service,$isLoginFirst);
    }
    public function checkDomainAvailable()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $rules = [
                'domain' => 'required',
            ];
            $errors = [
                'domain' => [
                    'required' => 'Domain is required.',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $domain   = $postData['domain'] ?? '';

                if (!is_valid_domain($domain)) {
                    return $this->response->setJSON([
                        'status' => 'false',
                        'message' => "Pleas enter correct doamin name. this domain '{$domain}' is invalid"
                    ]);
                } 

                if ($this->isDomainAvailable($domain)) {
                    $responseMessage = "The domain '{$domain}' is available!";
                    $available_status = true;
                } else {
                    $responseMessage = "The domain '{$domain}' is already registered.";
                    $available_status = false;
                }
                $suggestions          = $this->generateDomainSuggestions(explode('.', $domain)[0]);
              
                $requestData = [];
                $model = new ApplicationModel('ai_domain_name_availability_checker', 'id');

                

                $requestData['request_id']             = hexdec(uniqid());
                $requestData['user_id']                = $user_id;
                $requestData['status']                 = 1;
                $requestData['domain']                 = $postData['domain'] ?? '';
                $requestData['available_status']       = @$available_status ?? '';
                $requestData['suggested_domains']      =($suggestions['content']) ? convertArrayToSring($suggestions['content'])  : '' ;
                $requestData['request_data']           = json_encode($postData);
                $requestData['remark']                 = $responseMessage ?? '';
                $requestData['created_at']             = $this->currentDate();
                $x = $model->insert($requestData);
                if($x){
                    $data['status']                     = true;
                    $data['domain_ available_status']   = $responseMessage  ;
                    $data['suggested_domains']          = @$suggestions['content'] ?? '';
                }else{
                    $data['status'] = true;
                    $data['msg']    = "Something went wrong !";
                }
                return $this->response->setJSON($data, true);  
            }
        }
    }
    public function report()
    {
        $postData = $this->request->getVar();
        $filter_column_name = array('Request id', 'userId', 'Date', 'Domain', 'Domain Available Status', 'Suggested Domains','Remark');
        $filter_column_key = array('ai_domain_name_availability_checker.request_id', 'users.user_name', 'ai_domain_name_availability_checker.created_at', 'ai_domain_name_availability_checker.domain','ai_domain_name_availability_checker.available_status','ai_domain_name_availability_checker.suggested_domains','ai_domain_name_availability_checker.remark');
        $column_name = array('Request id', 'userId', 'Date', 'Domain', 'Domain Available Status', 'Suggested Domains','Remark');
        $column = [
            "ai_domain_name_availability_checker.request_id",
            "users.user_name as user_id",
            "DATE_FORMAT(ai_domain_name_availability_checker.created_at,'%d-%m-%Y %H:%i') as `date`",
            "ai_domain_name_availability_checker.domain",
            "ai_domain_name_availability_checker.available_status",
            "ai_domain_name_availability_checker.suggested_domains",
            "ai_domain_name_availability_checker.remark"
        ];
        $user_id = $postData['user_id'];
        $per_page = $postData['per_page'] ?? 10;
        $page_no = $postData['page_no'] ?? 1;
        $search_column = $postData['search_column'] ?? '';
        $search_keyword = $postData['search_keyword'] ?? '';
        $startfrom = $per_page * ($page_no - 1);
        $data['status'] = true;
        $data['per_page'] = $per_page;
        $data['page_no'] = $page_no;
        $from = $postData['from_date'] ?? '';
        $to = $postData['to_date'] ?? '';
        $model = new ApplicationModel('ai_domain_name_availability_checker', 'id');
        $model->select($column)
            ->where('ai_domain_name_availability_checker.user_id', $user_id)
            ->where('ai_domain_name_availability_checker.status', 1)
            ->join('users', 'ai_domain_name_availability_checker.user_id = users.id', 'LEFT')
            ->orderBy('ai_domain_name_availability_checker.id', 'DESC');
        if (trim($search_keyword) != "") {
            $model->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $model->where('DATE(ai_domain_name_availability_checker.created_at)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $model->where('DATE(ai_domain_name_availability_checker.created_at)<=', $to);
        }
        $count = $model->countAllResults(false);
        $data['total'] = $count;
        $report_data = $model->findAll($per_page, $startfrom);

        $data['filter_column_name'] = $filter_column_name;
        $data['filter_column_key']  = $filter_column_key;
        $data['column']             = $column_name;
        $data['data']               = $report_data;

        return $this->response->setJSON($data, true);
    }
}
