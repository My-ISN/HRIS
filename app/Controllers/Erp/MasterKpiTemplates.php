<?php
namespace App\Controllers\Erp;

use App\Controllers\BaseController;
use App\Models\UsersModel;
use App\Models\SystemModel;

class MasterKpiTemplates extends BaseController
{
	public function index()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){ 
			return redirect()->to(site_url('erp/login'));
		}

		$UsersModel = new UsersModel();
		$SystemModel = new SystemModel();
		$user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
		$xin_system = $SystemModel->where('setting_id', 1)->first();

		$default_functions = [
			'Customer',
			'Financial',
			'HRD',
			'Innovation',
			'Internal Process',
			'Learning & Growth',
			'Marketing & Selling',
			'Operasional',
			'Supply Chain',
		];
		$db = \Config\Database::connect();
		$db_functions = $db->table('ci_kpi_template')->select('function_name')->distinct()->get()->getResultArray();
		$existing_functions = array_filter(array_column($db_functions, 'function_name'));
		$all_functions = array_values(array_unique(array_merge($default_functions, $existing_functions)));
		sort($all_functions);
		$data['all_functions'] = $all_functions;

		$data['title'] = 'Master KPI Templates | ' . $xin_system['company_name'];
		$data['path_url'] = 'master_kpi_templates';
		$data['breadcrumbs'] = 'Master KPI Templates';
		$data['subview'] = view('erp/talent/master_kpi_templates', $data);

		return view('erp/layout/layout_main', $data);
	}

	public function list()
	{
		$session = \Config\Services::session();
		$usession = $session->get('sup_username');
		if(!$session->has('sup_username')){
			return redirect()->to(site_url('erp/login'));
		}

		$KpiTemplateModel = new \App\Models\KpiTemplateModel();
		$templates = $KpiTemplateModel->orderBy('function_name', 'ASC')->orderBy('kpi_name', 'ASC')->findAll();

		$data = [];
		foreach($templates as $r) {
			$action = '<span data-toggle="tooltip" data-placement="top" data-state="primary" title="Edit"><button type="button" class="btn icon-btn btn-sm btn-light-primary waves-effect waves-light edit-data" data-toggle="modal" data-target="#editModal" data-id="'. $r['id'] . '"><i class="feather icon-edit"></i></button></span>';
			
			$action .= '<span data-toggle="tooltip" data-placement="top" data-state="danger" title="Delete"><button type="button" class="btn icon-btn btn-sm btn-light-danger waves-effect waves-light delete" data-record-id="'. $r['id'] . '"><i class="feather icon-trash-2"></i></button></span>';
            
			$data[] = [
				$action,
				esc($r['function_name']),
				esc($r['kpi_name']),
				esc($r['suggested_direction']),
				esc($r['suggested_unit'])
			];
		}

		return $this->response->setJSON([
			"draw" => $this->request->getVar('draw'),
			"recordsTotal" => count($templates),
			"recordsFiltered" => count($templates),
			"data" => $data
		]);
	}

	public function add()
	{
		$session = \Config\Services::session();
		if(!$session->has('sup_username')){
			return $this->response->setJSON(['error' => true, 'error_msg' => 'Not logged in']);
		}

		$KpiTemplateModel = new \App\Models\KpiTemplateModel();
		
		$function_name = $this->request->getPost('function_name');
		$kpi_name = $this->request->getPost('kpi_name');
		$suggested_direction = $this->request->getPost('suggested_direction');
		$suggested_unit = $this->request->getPost('suggested_unit');

		if(empty($function_name) || empty($kpi_name)){
			return $this->response->setJSON(['error' => true, 'error_msg' => 'Function Name and KPI Name are required.']);
		}

		$KpiTemplateModel->insert([
			'function_name' => $function_name,
			'kpi_name' => $kpi_name,
			'suggested_direction' => $suggested_direction,
			'suggested_unit' => $suggested_unit
		]);

		return $this->response->setJSON(['error' => false, 'message' => 'Template added successfully.']);
	}

	public function update()
	{
		$session = \Config\Services::session();
		if(!$session->has('sup_username')){
			return $this->response->setJSON(['error' => true, 'error_msg' => 'Not logged in']);
		}

		$KpiTemplateModel = new \App\Models\KpiTemplateModel();
		
		$id = $this->request->getPost('id');
		$function_name = $this->request->getPost('function_name');
		$kpi_name = $this->request->getPost('kpi_name');
		$suggested_direction = $this->request->getPost('suggested_direction');
		$suggested_unit = $this->request->getPost('suggested_unit');

		if(empty($id) || empty($function_name) || empty($kpi_name)){
			return $this->response->setJSON(['error' => true, 'error_msg' => 'Function Name and KPI Name are required.']);
		}

		$KpiTemplateModel->update($id, [
			'function_name' => $function_name,
			'kpi_name' => $kpi_name,
			'suggested_direction' => $suggested_direction,
			'suggested_unit' => $suggested_unit
		]);

		return $this->response->setJSON(['error' => false, 'message' => 'Template updated successfully.']);
	}

	public function delete()
	{
		$session = \Config\Services::session();
		if(!$session->has('sup_username')){
			return $this->response->setJSON(['error' => true, 'error_msg' => 'Not logged in']);
		}

		$KpiTemplateModel = new \App\Models\KpiTemplateModel();
		$id = $this->request->getPost('record_id'); // Match delete button data-record-id

		if($id){
			$KpiTemplateModel->delete($id);
			return $this->response->setJSON(['error' => false, 'message' => 'Template deleted successfully.']);
		}
		return $this->response->setJSON(['error' => true, 'error_msg' => 'Invalid ID']);
	}

	public function read()
	{
		$session = \Config\Services::session();
		if(!$session->has('sup_username')){
			return $this->response->setJSON(['error' => true, 'error_msg' => 'Not logged in']);
		}

		$KpiTemplateModel = new \App\Models\KpiTemplateModel();
		$id = $this->request->getGet('id');
		$data = $KpiTemplateModel->find($id);

		return $this->response->setJSON($data);
	}
}
