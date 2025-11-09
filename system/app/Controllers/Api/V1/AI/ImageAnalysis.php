<?php
namespace App\Controllers;
namespace App\Controllers\Api\V1\AI;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class ImageAnalysis extends BaseController
{
    use ResponseTrait;
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);
        $getData        = $this->request->getVar();
        $user_id        = $getData['user_id'] ?? '';
        $isLoginFirst   = $getData['isLoginFirst'] ?? '';
        $service_id     = 16;
        $service        = 'Image Analysis & Content Suggestions';
        $this->checkAccess($user_id, $service_id, $response, $service,$isLoginFirst);
    }
    public function AiImageAnalysis()
    {
        $postData = $this->request->getVar();
        $user_id = $postData['user_id'] ?? '';
    
        if ($this->request->getMethod() == 'post') {
            $rules = [
                'imageFile' => 'uploaded[imageFile]|mime_in[imageFile,image/png,image/jpeg]|max_size[imageFile,500]',
            ];
            $errors = [
                'imageFile' => [
                    'uploaded' => 'Image is required.',
                    'mime_in'  => 'Invalid Image! Only PNG and JPEG are allowed.',
                    'max_size' => 'Image size should not exceed 500KB.',
                ]
            ];
    
            if (!$this->validate($rules, $errors)) {
                return $this->respond([
                    'message' => 'Bad Request.',
                    'formErrors' => $this->validator->getErrors(),
                    'status' => false
                ], 400);
            }
            $file = $this->request->getFile('imageFile');
            if ($file->isValid() && !$file->hasMoved()) {

                $uploadPath = FCPATH . 'assets/images/uploads/';
                if (!is_dir($uploadPath)) {
                    mkdir($uploadPath, 0777, true); // Create directory if not exists
                }

                $uploadPath = FCPATH . 'assets/images/uploads/'; // Ensure this directory exists
                $newName = $file->getRandomName(); // Generate a unique filename
                $file->move($uploadPath, $newName);
                $imagelocation = "assets/images/uploads"."/".$newName;
                $filePath = FCPATH . $imagelocation;
                $imageTags = $this->analyzeImage($filePath);

                $response = $this->generateAnalyzeImagContent($imageTags);

                $requestData = [];
                $model = new ApplicationModel('ai_image_analysis_content_suggestions', 'id');

                $requestData['request_id']             = hexdec(uniqid());
                $requestData['user_id']                = $user_id;
                $requestData['status']                 = 1;
                $requestData['image']                  = @$imagelocation;
                $requestData['imageTags']              = convertArrayToSring($imageTags);
                $requestData['request_data']           = json_encode($postData);
                $requestData['generated_content']      = ($response['content']) ? convertArrayToSring($response['content'])  : '' ;
                $requestData['remark']                 = @$response['message'] ?? '';
                $requestData['created_at']             = $this->currentDate();
                $x = $model->insert($requestData);
                if($x){
                    $data['status']               = true;
                    $data['generated_content']    = @$response['content'];
                    $data['msg']                  = checkErrorMsg($response['message'],$response['status']);
                }else{
                    $data['status'] = true;
                    $data['msg']    = "Something went wrong !";
                }

                return $this->response->setJSON($data, true);  


                
            } else {
                return $this->respond([
                    'message' => 'File upload failed.',
                    'status' => false
                ], 400);
            }
        }
    
        return $this->respond([
            'message' => 'Invalid request method.',
            'status' => false
        ], 405);
    }
    
    public function report()
    {
        $postData = $this->request->getVar();
        $filter_column_name = array('Request id', 'userId', 'Date', 'Generated Content', 'Image', 'Image Tags','Remark');
        $filter_column_key = array('ai_image_analysis_content_suggestions.request_id', 'users.user_name', 'ai_image_analysis_content_suggestions.created_at', 'ai_image_analysis_content_suggestions.generated_content','ai_image_analysis_content_suggestions.image', 'ai_image_analysis_content_suggestions.imageTags','ai_image_analysis_content_suggestions.remark');
        $column_name = array('Request id', 'userId', 'Date', 'Cenerated Content', 'Image','Image Tags','Remark');
        $column = [
            "ai_image_analysis_content_suggestions.request_id",
            "users.user_name as user_id",
            "DATE_FORMAT(ai_image_analysis_content_suggestions.created_at,'%d-%m-%Y %H:%i') as `date`",
            "ai_image_analysis_content_suggestions.generated_content",
            'ai_image_analysis_content_suggestions.image',
            "ai_image_analysis_content_suggestions.imageTags",
            "ai_image_analysis_content_suggestions.remark"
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
        $model = new ApplicationModel('ai_image_analysis_content_suggestions', 'id');
        $model->select($column)
            ->where('ai_image_analysis_content_suggestions.user_id', $user_id)
            ->where('ai_image_analysis_content_suggestions.status', 1)
            ->join('users', 'ai_image_analysis_content_suggestions.user_id = users.id', 'LEFT')
            ->orderBy('ai_image_analysis_content_suggestions.id', 'DESC');
        if (trim($search_keyword) != "") {
            $model->like($search_column, $search_keyword);
        }
        if ($from != "") {
            $from = date('Y-m-d', strtotime($from));
            $model->where('DATE(ai_image_analysis_content_suggestions.created_at)>=', $from);
        }
        if ($to != "") {
            $to = date('Y-m-d', strtotime($to));
            $model->where('DATE(ai_image_analysis_content_suggestions.created_at)<=', $to);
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
