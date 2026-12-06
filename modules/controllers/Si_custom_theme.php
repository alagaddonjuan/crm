<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Si_custom_theme extends AdminController
{
	public function __construct()
	{
		parent::__construct();
		if (!is_admin() && !has_permission('si_custom_theme', '', 'view')) {
			access_denied(_l('si_custom_theme'));
		}
	}
	
	public function index()
	{
		$data['title'] = _l('si_custom_theme_title');
		$data['selected_theme'] = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_theme');
		$data['selected_client_theme'] = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_clients_theme');
		$data['theme_list'] = $this->si_custom_theme_model->get_themes();
		$this->load->view('si_custom_theme_view', $data);
	}
	
	public function reset_theme()
	{
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_style', '[]');
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_theme', 1);
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_clients_theme', 1);
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_daily_rotation', 0);

		$this->session->unset_userdata('si_ct_staff_theme');
		$this->session->unset_userdata('si_ct_staff_dark_mode');
		$this->session->unset_userdata('si_ct_client_theme');
		$this->session->unset_userdata('si_ct_client_dark_mode');

		$staff_id = get_staff_user_id();
		if ($staff_id) {
			$this->db->where('staff_id', $staff_id)->update(db_prefix() . 'si_custom_theme_staff', [
				'theme_id'  => 1,
				'dark_mode' => 0,
			]);
		}

		$success = $this->si_custom_theme_model->reset_theme();
		if ($success)
			set_alert('success', _l('reset', _l('si_custom_theme')));
		redirect(admin_url('si_custom_theme'));
	}
	
	public function get_theme()
	{
		$theme_id = $this->input->post('theme');
		if(is_numeric($theme_id)){
			echo si_custom_theme_render(['general', 'texts','alerts', 'tabs', 'buttons', 'admin', 'modals', 'tags'],$theme_id);
		}	
	}
	
	public function get_copy_theme()
	{
		$theme_id = $this->input->post('theme');
		if(is_numeric($theme_id)){
			echo json_encode(si_custom_theme_get_applied_styling_area($theme_id));
			die();
		}	
	}
	
	public function save()
	{
		hooks()->do_action('before_save_si_custom_theme');
		$admin_area = nl2br(trim($this->input->post('admin_area')));
		$clients_area = nl2br(trim($this->input->post('clients_area')));
		$clients_and_admin = nl2br(trim($this->input->post('clients_and_admin')));
		$default_theme = $this->input->post('default_theme');
		$default_clients_theme = $this->input->post('default_clients_theme');
		$theme_name = nl2br(trim($this->input->post('theme_name')));
		$edit_theme = $this->input->post('edit_theme');
		$new_theme = is_numeric($this->input->post('new_theme'));
		#add new theme
		if($this->input->post('theme_name')!='' && $this->input->post('data') !='[]' && $new_theme){
			$data = array('theme_name'=>$theme_name,
					'theme_style'=>$this->input->post('data'));
			$success = $this->si_custom_theme_model->add($data);
			if ($success)
				set_alert('success', _l('added_successfully', _l('si_custom_theme')));				
		}
		#edit existing theme
		if($edit_theme!='' && is_numeric($edit_theme) && !$new_theme){
			$data = array('theme_style'=>$this->input->post('data'));
			$success = $this->si_custom_theme_model->update($data,$edit_theme);
			if ($success) {
					set_alert('success', _l('updated_successfully', _l('si_custom_theme')));
			}
		}
		$theme = $this->si_custom_theme_model->get_themes($default_theme);
		if($theme)		
			update_option(SI_CUSTOM_THEME_MODULE_NAME.'_style', $theme['theme_style']);
			
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_theme', $default_theme);
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_clients_theme', $default_clients_theme);
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_custom_admin_area', $admin_area);
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_custom_clients_area', $clients_area);
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_custom_clients_and_admin_area', $clients_and_admin);

		// If admin explicitly saves a default theme, disable daily rotation so their selection is respected
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_daily_rotation', 0);

		// Clear cached session themes and dark mode flags
		$this->session->unset_userdata('si_ct_staff_theme');
		$this->session->unset_userdata('si_ct_staff_dark_mode');
		$this->session->unset_userdata('si_ct_client_theme');
		$this->session->unset_userdata('si_ct_client_dark_mode');

		// Sync admin's personal staff record to match new default
		$staff_id = get_staff_user_id();
		if ($staff_id) {
			$dark_theme_id = (int)get_option(SI_CUSTOM_THEME_MODULE_NAME . '_dark_mode_theme');
			$is_dark = ((int)$default_theme > 0 && (int)$default_theme === $dark_theme_id) ? 1 : 0;
			$this->db->where('staff_id', $staff_id);
			$result = $this->db->get(db_prefix() . 'si_custom_theme_staff')->row();
			if ($result) {
				$this->db->where('staff_id', $staff_id);
				$this->db->update(db_prefix() . 'si_custom_theme_staff', [
					'theme_id'  => $default_theme,
					'dark_mode' => $is_dark,
				]);
			} else {
				$this->db->insert(db_prefix() . 'si_custom_theme_staff', [
					'theme_id'  => $default_theme,
					'staff_id'  => $staff_id,
					'dark_mode' => $is_dark,
				]);
			}
		}
	}
	
	public function delete($theme_id='')
	{
		if(is_numeric($theme_id)){
			$success = $this->si_custom_theme_model->delete($theme_id);
			if ($success)
				set_alert('success', _l('deleted', _l('si_custom_theme')));
			else
				set_alert('danger', _l('si_ct_error_in_delete'));	
		}
		redirect(admin_url('si_custom_theme'));	
	}
	
	public function upload_bg()
	{
		//save other options
		$settings = $this->input->post('settings');
		foreach($settings as $key=>$value)
			update_option($key, $value);
		
		//upload image
		handle_si_custom_theme_image_upload();#save if any image is uploaded
		redirect(admin_url('si_custom_theme?tab=tab_settings'));
	}
	
	public function remove_bg_image($type='')
	{
		if($type=='')
			redirect(admin_url('si_custom_theme'));
		$fileName = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_bg_img_'.$type);
		$path = SI_CUSTOM_THEME_UPLOAD_PATH. $fileName;
		if (file_exists($path)) {
			unlink($path);
		}
		update_option(SI_CUSTOM_THEME_MODULE_NAME.'_bg_img_'.$type, '');
		redirect(admin_url('si_custom_theme?tab=tab_settings'));
	}

	//get theme name and thumbnail colors for custom theme
	public function get_theme_name_data_ajax($theme_id)
	{
		if(is_numeric($theme_id)){
			$theme = $this->si_custom_theme_model->get_themes($theme_id);
			if($theme){
				$data['theme'] = $theme;
				echo $this->load->view('includes/_edit_custom_theme_name_modal', $data, true);
			}
		}
	}

	//save theme name and thumbnail colors for custom theme
	public function save_custome_theme_name($theme_id)
	{
		if(is_numeric($theme_id)){
			$theme = $this->si_custom_theme_model->get_themes($theme_id);
			if($theme){
				$data['theme_name'] = $this->input->post('theme_name');
				$data['class'] = implode('|',$this->input->post('color'));
				$success = $this->si_custom_theme_model->update($data, $theme_id);
			}
		}
		redirect(admin_url('si_custom_theme'));
	}
	
}