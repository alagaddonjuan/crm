<?php

defined('BASEPATH') or exit('No direct script access allowed');

$aColumns = [
	'id',
	'templates_name',
	'staff_id_created',
	'date_created',
];
$sIndexColumn = 'id';
$sTable = db_prefix() . 'hrp_payslip_templates';

$where = [];
$join= [];

$array_staffid_by_permission = function_exists('get_array_staffid_by_permission') ? get_array_staffid_by_permission() : [get_staff_user_id()];
if (!is_array($array_staffid_by_permission)) {
    $array_staffid_by_permission = [get_staff_user_id()];
}

$additionalSelect = ['id', 'department_id', 'role_employees', 'staff_employees'];
if (isset($this->ci->db) && $this->ci->db->field_exists('except_staff', db_prefix() . 'hrp_payslip_templates')) {
    $additionalSelect[] = 'except_staff';
}

$result = data_tables_init($aColumns, $sIndexColumn, $sTable, $join, $where, $additionalSelect);

$output = $result['output'];
$rResult = $result['rResult'];

if (is_array($rResult)) {
    foreach ($rResult as $aRow) {
        $row = [];

        //load by staff
        if(!is_admin() && !has_permission('hrp_payslip_template','','view') && $aRow['staff_id_created'] != get_staff_user_id()){
            //View own
            $except_staff_val = isset($aRow['except_staff']) ? $aRow['except_staff'] : '';
            $staffids = $this->ci->hr_payroll_model->payslip_template_get_staffid($aRow['department_id'], $aRow['role_employees'], $aRow['staff_employees'], $except_staff_val);

            if($staffids != false){
                $check_dp=false;

                foreach (new_explode(',', $staffids) as $staffid) {
                    if(in_array($staffid, $array_staffid_by_permission)){
                        $check_dp = true;
                        break;
                    }
                }

                if($check_dp == false){
                    continue;
                }
            }else{
                continue;
            }
        }

        for ($i = 0; $i < count($aColumns); $i++) {

            if($aColumns[$i] == 'id'){
                $_data = $aRow['id'];
            }elseif ($aColumns[$i] == 'templates_name') {
                $code = '<a href="' . admin_url('hr_payroll/view_payslip_templates_detail/' . $aRow['id']) . '">' . $aRow['templates_name'] . '</a>';
                $code .= '<div class="row-options">';

                $code .= '<a href="' . admin_url('hr_payroll/view_payslip_templates_detail/' . $aRow['id']) . '" >' . _l('view_detail') . '</a>';

                if (has_permission('hrp_payslip_template', '', 'edit') || is_admin()) {
                    $code .= ' | <a href="#" onclick="edit_payslip_template(this, '.$aRow['id'] .'); return false;"  >' . _l('edit') . '</a>';
                }
                if (has_permission('hrp_payslip_template', '', 'delete') || is_admin()) {
                    $code .= ' | <a href="' . admin_url('hr_payroll/delete_payslip_template/' . $aRow['id']) . '" class="text-danger _delete">' . _l('delete') . '</a>';
                }
                $code .= '</div>';

                $_data = $code;

            }elseif($aColumns[$i] == 'date_created'){
                $_data = !empty($aRow['date_created']) ? _dt($aRow['date_created']) : '';

            } elseif ($aColumns[$i] == 'staff_id_created') {
                $created_id = !empty($aRow['staff_id_created']) ? $aRow['staff_id_created'] : 0;
                $_data = '<a href="' . admin_url('staff/profile/' . $created_id) . '">' . staff_profile_image($created_id, [
                    'staff-profile-image-small',
                    ]) . '</a>';
                $_data .= ' <a href="' . admin_url('staff/profile/' . $created_id) . '">' . get_staff_full_name($created_id) . '</a>';

            }

            $row[] = $_data;
        }

        $output['aaData'][] = $row;
    }
}
