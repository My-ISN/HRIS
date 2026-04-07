<?php

use App\Models\DepartmentModel;
use App\Models\DesignationModel;
use App\Models\RolesModel;
use App\Models\ShiftModel;
use App\Models\CompetencyModel;

if (!function_exists('dashboard_profile_completeness')) {
    function dashboard_profile_completeness()
    {
        $DepartmentModel   = new DepartmentModel();
        $DesignationModel  = new DesignationModel();
        $RolesModel        = new RolesModel();
        $ShiftModel        = new ShiftModel();
        $CompetencyModel   = new CompetencyModel();

        $departments   = $DepartmentModel->countAll();
        $designations  = $DesignationModel->countAll();
        $roles         = $RolesModel->countAll();
        $office_shifts = $ShiftModel->countAll();
        $competencies  = $CompetencyModel->countAll();

        $checklist = [
            'departments'    => $departments > 0 ? 1 : 0,
            'designations'   => $designations > 0 ? 1 : 0,
            'roles'          => $roles > 0 ? 1 : 0,
            'office_shifts'  => $office_shifts > 0 ? 1 : 0,
            'competencies'   => $competencies > 0 ? 1 : 0,
        ];

        $total     = count($checklist);
        $completed = array_sum($checklist);
        $percent   = round(($completed / $total) * 100);

        $checklist['percent'] = $percent;

        return $checklist;
    }
}
