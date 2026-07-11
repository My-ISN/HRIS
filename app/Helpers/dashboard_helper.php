<?php

use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\RolesModel;
use App\Models\ShiftModel;
use App\Models\ConstantsModel;

if (!function_exists('dashboard_profile_completeness')) {
    function dashboard_profile_completeness()
    {
        $session = \Config\Services::session();
        $usession = $session->get('sup_username');
        if (!$usession) {
            return [
                'departments'    => 0,
                'designations'   => 0,
                'roles'          => 0,
                'office_shifts'  => 0,
                'competencies'   => 0,
                'percent'        => 0
            ];
        }

        $UsersModel        = new \App\Models\UsersModel();
        $user_info = $UsersModel->where('user_id', $usession['sup_user_id'])->first();
        if (!$user_info) {
            return [
                'departments'    => 0,
                'designations'   => 0,
                'roles'          => 0,
                'office_shifts'  => 0,
                'competencies'   => 0,
                'percent'        => 0
            ];
        }

        if ($user_info['user_type'] == 'company') {
            $company_id = $user_info['user_id'];
        } else {
            $company_id = $user_info['company_id'];
        }

        $DepartmentModel   = new DepartmentModel();
        $DesignationModel  = new DesignationModel();
        $RolesModel        = new RolesModel();
        $ShiftModel        = new ShiftModel();
        $ConstantsModel    = new ConstantsModel();

        $departments   = $DepartmentModel->where('company_id', $company_id)->countAllResults();
        $designations  = $DesignationModel->where('company_id', $company_id)->countAllResults();
        $roles         = $RolesModel->where('company_id', $company_id)->countAllResults();
        $office_shifts = $ShiftModel->where('company_id', $company_id)->countAllResults();
        
        $competencies  = $ConstantsModel->where('company_id', $company_id)->where('type', 'competencies')->countAllResults();
        $competencies2 = $ConstantsModel->where('company_id', $company_id)->where('type', 'competencies2')->countAllResults();
        $total_comp    = $competencies + $competencies2;

        $checklist = [
            'departments'    => $departments > 0 ? 1 : 0,
            'designations'   => $designations > 0 ? 1 : 0,
            'roles'          => $roles > 0 ? 1 : 0,
            'office_shifts'  => $office_shifts > 0 ? 1 : 0,
            'competencies'   => $total_comp > 0 ? 1 : 0,
        ];

        $total     = count($checklist);
        $completed = array_sum($checklist);
        $percent   = round(($completed / $total) * 100);

        $checklist['percent'] = $percent;

        return $checklist;
    }
}

