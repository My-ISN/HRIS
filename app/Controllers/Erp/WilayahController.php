<?php

namespace App\Controllers\Erp;

use CodeIgniter\I18n\Time;
use App\Controllers\BaseController;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use CodeIgniter\HTTP\Files\UploadedFile;

use App\Models\SystemModel;
use App\Models\RolesModel;
use App\Models\UsersModel;
use App\Models\MainModel;
use App\Models\TasksModel;
use App\Models\ActivityModel;
use App\Models\ProjectsModel;
use App\Models\ProjectbugsModel;
use App\Models\SmstemplatesModel;
use App\Models\ProjectnotesModel;
use App\Models\ProjectfilesModel;
use App\Models\EmailtemplatesModel;
use App\Models\ProjecttimelogsModel;
use App\Models\ProjectdiscussionModel;
use App\Models\ConstantsModel;
use App\Models\ProductsModel;
use App\Models\WilayahModel;

use App\Models\RentalModel;
use App\Models\RentalItemModel;
use CodeIgniter\Controller;

class WilayahController extends BaseController
{
    public function getRegencies($province_id)
    {
        $model = new WilayahModel();
        $data = $model->getRegencies($province_id);
        return $this->response->setJSON($data);
    }

    public function getDistricts($regency_id)
    {
        $model = new WilayahModel();
        $data = $model->getDistricts($regency_id);
        return $this->response->setJSON($data);
    }

    public function getVillages($district_id)
    {
        $model = new WilayahModel();
        $data = $model->getVillages($district_id);
        return $this->response->setJSON($data);
    }
}
