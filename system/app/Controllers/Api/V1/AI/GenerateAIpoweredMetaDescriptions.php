<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1\AI;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class GenerateAIpoweredMetaDescriptions extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $getData        = $this->request->getVar();
        $user_id        = $getData['user_id'] ?? '';
        $isLoginFirst   = $getData['isLoginFirst'] ?? '';
        $service_id     = 3;
        $service        = 'Generate AI-Powered Meta Descriptions,alt text, and tags';
        $this->checkAccess($user_id, $service_id, $response, $service,$isLoginFirst);
    }
    public function generateAIMetaDescriptions()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $rules = [
                'content'            => 'required',
                'imageDescription'   => 'required',
            ];
            $errors = [
                'content' => [
                    'required' => 'content is required',
                ],
                'imageDescription' => [
                    'required' => 'image Description is required',
                ],
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $content              = $postData['content'] ?? '';
                $imageDescription     = $postData['imageDescription'] ?? '';;
              
                $metaDescription    = $this->generateMetaDescriptions($content);
                $tags               = $this->generateTags($content);
                $altText            = $imageDescription ? $this->generateAltText($imageDescription) : null;

                // prd($response);
                $requestData = [];
                $model = new ApplicationModel('ai_automated_meta_descriptions', 'id');


                $requestData['request_id']             = hexdec(uniqid());
                $requestData['user_id']                = $user_id;
                $requestData['status']                 = 1;
                $requestData['content']                = $postData['content'] ?? '';
                $requestData['imageDescription']       = $postData['imageDescription'] ?? '';
                $requestData['request_data']           = json_encode($postData);
                $requestData['metaDescription']        = ($metaDescription['content']) ? convertArrayToSring($metaDescription['content'])  : '' ;
                $requestData['altText']                = ($altText['content']) ? convertArrayToSring($altText['content'])  : '' ;
                $requestData['tags']                   = ($tags['content']) ? convertArrayToSring($tags['content'])  : '' ;
                $requestData['remark']                 = @$metaDescription['message'] ?? '';
                $requestData['created_at']             = $this->currentDate();
                $x = $model->insert($requestData);
                if($x){
                    $data['status']     = true;
                    $data['imageDescription']   = @$metaDescription['content'];
                    $data['altText']            = @$altText['content'];
                    $data['tags']               = @$tags['content'];
                    $data['msg']                = checkErrorMsg($metaDescription['message'],$metaDescription['status']);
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
        $filter_column_name = array('Request id', 'userId', 'Date', 'Requested Content', 'Requested image Description', 'Meta Description','Alt Text','Tags','Remark');
        $filter_column_key = array('ai_automated_meta_descriptions.request_id', 'users.user_name', 'ai_automated_meta_descriptions.created_at', 'ai_automated_meta_descriptions.content','ai_automated_meta_descriptions.imageDescription', 'ai_automated_meta_descriptions.metaDescription','ai_automated_meta_descriptions.altText','ai_automated_meta_descriptions.tags','ai_automated_meta_descriptions.remark');
        $column_name = array('Request id', 'userId', 'Date', 'Requested Content', 'Requested image Description', 'Meta Description','Alt Text','Tags','Remark');
        $column = [
            "ai_automated_meta_descriptions.request_id",
            "users.user_name as user_id",
            "DATE_FORMAT(ai_automated_meta_descriptions.created_at,'%d-%m-%Y %H:%i') as `date`",
            "ai_automated_meta_descriptions.content as requestedContent",
            "ai_automated_meta_descriptions.imageDescription as requestedImageDescription",
            "ai_automated_meta_descriptions.metaDescription",
            "ai_automated_meta_descriptions.altText",
            'ai_automated_meta_descriptions.tags',
            "ai_automated_meta_descriptions.remark"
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
        $model = new ApplicationModel('ai_automated_meta_descriptions', 'id');
        $model->select($column)
            ->where('ai_automated_meta_descriptions.user_id', $user_id)
            ->where('ai_automated_meta_descriptions.status', 1)
            ->join('users', 'ai_automated_meta_descriptions.user_id = users.id', 'LEFT')
            ->orderBy('ai_automated_meta_descriptions.id', 'DESC');
        if (trim($search_keyword) != "") {
            $model->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $model->where('DATE(ai_automated_meta_descriptions.created_at)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $model->where('DATE(ai_automated_meta_descriptions.created_at)<=', $to);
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
