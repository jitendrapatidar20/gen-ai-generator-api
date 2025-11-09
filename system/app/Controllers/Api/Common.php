<?php
namespace App\Controllers;
namespace App\Controllers\Api;
use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\API\ResponseTrait;
use SimpleXMLElement;
use Psr\Log\LoggerInterface;

class Common extends BaseController
{
    use ResponseTrait;
    private $db;
    protected $serviceId;
  
    public function countries()
    {
        $data = [];
        $countryModel = new ApplicationModel('countries', 'id');
        $countries = $countryModel->where('status', 1)->findAll();
        $data['status'] = true;
        $data['message'] = "Countries";
        $data['countries'] = $countries;
        return $this->response->setJSON($data, true);
    }
    public function getStates()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'country_id' => 'required',
            ];
            $errors = [
                'country_id' => [
                    'required' => 'Country is required.'
                ]
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getPost();
                $country_id = $postData['country_id'];
                $model = new ApplicationModel('states', 'id');
                $stateData = $model->select('*')->where('country_id', $country_id)->orderBy('name', 'ASC')->findAll();
                $data['status'] = true;
                $data['states'] = $stateData;
                $data['message'] = 'Success';
            }
            return $this->response->setJSON($data, true);
        } else {
            return $this->response->setJSON(['message' => 'Maindaitry field are required', 'status' => false], true);
        }
    }
    public function getCities()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'state_id' => 'required',
            ];
            $errors = [
                'state_id' => [
                    'required' => 'State is required.'
                ]
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getPost();
                $state_id = $postData['state_id'];
                $model = new ApplicationModel('cities', 'id');
                $stateData = $model->select('*')->where('state_id', $state_id)->orderBy('name', 'ASC')->findAll();
                $data['status'] = true;
                $data['cities'] = $stateData;
                $data['message'] = 'Success';
            }
            return $this->response->setJSON($data, true);
        } else {
            return $this->response->setJSON(['message' => 'Maindaitry field are required', 'status' => false], true);
        }
    }
    public function getServicesList(){
        if ($this->request->getMethod() == 'get') {
            $data = [];
            $model = new ApplicationModel('services_category', 'id');
            $servicesDetails = $model->select("services_category.id,services_category.service_name,services_category.icon")->where(['status'=>1,'is_deleted'=>0])->findAll();

            if ($servicesDetails) {
                $data['status'] = true;
                $data['data']['services'] = $servicesDetails;
                $data['message'] = "services details are  found";
            }else{ 
                $data['status'] = false;
                $data['message'] = "services details are not found";
            }
           
            return $this->response->setJSON($data, true);
        } else {
            return $this->respond(['message' => 'Invalid Request type.', 'status' => false], 400);
        }
    }
    public function getsubServicesList()
    {
        if ($this->request->getMethod() == 'post') {
            $data = [];
            $data['status'] = false;
            $data['message'] = 'Maindatory feilds are required.';
            $rules = [
                'service_id' => 'required',
            ];
            $errors = [
                'service_id' => [
                    'required' => 'service id is required.'
                ]
            ];
            if (!$this->validate($rules, $errors)) {
                $formErrors = $this->validator->getErrors();
                return $this->respond(['message' => 'Bad Request.', 'formErrors' => $formErrors, 'status' => false], 400);
            } else {
                $postData = $this->request->getPost();
                $service_id = $postData['service_id'];
                $model = new ApplicationModel('sub_services_category', 'id');
                $subservicesData = $model->select('sub_services_category.id,sub_services_category.service_id,sub_services_category.service_name,sub_services_category.icon')->where('service_id', $service_id)->orderBy('service_name', 'ASC')->findAll();

                if ($subservicesData) {
                    $data['status'] = true;
                    $data['data']['subservices'] = $subservicesData;
                    $data['message'] = "services details are  found";
                }else{ 
                    $data['status'] = false;
                    $data['message'] = "services details are not found";
                }
            }
            return $this->response->setJSON($data, true);
        } else {
            return $this->response->setJSON(['message' => 'Maindaitry field are required', 'status' => false], true);
        }
    }
    public function getSubcriptionPlans(){
        if ($this->request->getMethod() == 'get') {
            $data = [];
            $model = new ApplicationModel('subcrption_plans', 'id');
            $subcriptionPlanDetails = $model->select("subcrption_plans.id,subcrption_plans.plan_name,subcrption_plans.plan_details,subcrption_plans.plan_price")->where(['status'=>1,'is_deleted'=>0])->findAll();
            if ($subcriptionPlanDetails) {
                $data['status'] = true;
                $data['data']['plans'] = $subcriptionPlanDetails;
                $data['message'] = "Subcription Plan details are  found";
            }else{ 
                $data['status'] = false;
                $data['message'] = "Subcription Plan details are not found";
            }
           
            return $this->response->setJSON($data, true);
        } else {
            return $this->respond(['message' => 'Invalid Request type.', 'status' => false], 400);
        }
    }


}
