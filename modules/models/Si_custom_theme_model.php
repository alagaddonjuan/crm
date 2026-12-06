<?php
defined('BASEPATH') or exit('No direct script access allowed');
class Si_custom_theme_model extends App_Model
{
	public function __construct()
	{
		parent::__construct();
	}

	/**
	* get all themes
	*/
	function get_themes($id='')
	{
		$theme_list = [];
		if(is_numeric($id))
			$this->db->where('id',$id);
		$this->db->order_by('theme_type','DESC');
		$result = $this->db->get(db_prefix() . 'si_custom_theme_list');
		if(!empty($result))
		{
			foreach($result->result_array() as $theme)
			{
				$theme_list[$theme['id']] = $theme;
				$theme_list[$theme['id']]['class'] = explode("|",$theme_list[$theme['id']]['class']);
			}
		}
		if(is_numeric($id) && isset($theme_list[$id]))
			return $theme_list[$id];
		else										
			return $theme_list;
	}
	/**
	* Add new theme style
	* @param mixed $data All $_POST data
	* @return mixed
	*/
	public function add($data)
	{
		$this->db->insert(db_prefix() . 'si_custom_theme_list', $data);
		$insert_id = $this->db->insert_id();
		if ($insert_id) {
			log_activity('New Theme Added [Name:' . $data['theme_name'] . ']');
			return $insert_id;
		}
		return false;
	}
	/**
	* Update theme style
	* @param mixed $data All $_POST data
	* @return mixed
	*/
	public function update($data,$theme_id)
	{
		$this->db->where('id',$theme_id);
		$update = $this->db->update(db_prefix() . 'si_custom_theme_list', $data);
		if ($update) {
			$theme = $this->get_themes($theme_id);
			log_activity('Theme Updated [Name:' . $theme['theme_name'] . ']');
			return true;
		}
		return false;
	}
	/**
	* Delete theme style
	* @param  mixed $id theme id
	* @return boolean
	*/
	public function delete($id)
	{
		$this->db->where('id', $id);
		$this->db->delete(db_prefix() . 'si_custom_theme_list');
		if ($this->db->affected_rows() > 0) {
			log_activity('Theme Deleted [ID:' . $id . ']');
			return true;
		}
		return false;
	}
	/**
	* Reset theme style
	* @param  mixed $id theme id
	* @return boolean
	*/
	public function reset_theme()
	{
		$this->db->where('theme_type', 'default');
		$this->db->set('theme_style', 'default_style',false);#copy from default_style
		$this->db->update(db_prefix() . 'si_custom_theme_list');
		if ($this->db->affected_rows() > 0) {
			log_activity('Theme Reset done.');
			return true;
		}
		return false;
	}
	/**
	 * Get the Q4I Theme of the Day based on daily rotation schedule
	 */
	public function get_daily_q4i_theme_id()
	{
		$q4i_themes = $this->db->like('theme_name', 'Q4I', 'after')
		                       ->order_by('id', 'ASC')
		                       ->get(db_prefix() . 'si_custom_theme_list')
		                       ->result_array();
		if (!empty($q4i_themes)) {
			// Rotate predictably every day: day of year % count of themes
			$day_index = ((int)date('z')) % count($q4i_themes);
			return (int)$q4i_themes[$day_index]['id'];
		}
		return (int)get_option(SI_CUSTOM_THEME_MODULE_NAME . '_default_theme');
	}

	/*
		get staff theme if set, if not set return default theme (or daily rotated theme)
	*/
	public function get_staff_theme_id()
	{
		// Invalidate cached theme when calendar day changes
		$today = date('Y-m-d');
		if ($this->session->userdata('si_ct_theme_cached_date') !== $today) {
			$this->session->unset_userdata('si_ct_staff_theme');
			$this->session->unset_userdata('si_ct_client_theme');
			$this->session->set_userdata('si_ct_theme_cached_date', $today);
		}

		$theme_id = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_theme');

		// Apply daily rotation if enabled
		if ((int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_daily_rotation')) {
			$daily_theme = $this->get_daily_q4i_theme_id();
			if ($daily_theme) {
				$theme_id = $daily_theme;
			}
		}

		$enabled_staff_theme = is_admin() || (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_enable_staff_theme');
		if(is_staff_logged_in() && $enabled_staff_theme)
		{
			if(!$this->session->has_userdata('si_ct_staff_theme')){
				$this->db->where('staff_id',get_staff_user_id());
				$result = $this->db->get(db_prefix() . 'si_custom_theme_staff')->row();
				if($result)
				{
					// If staff member specifically chose a theme (> 0), honor their personal choice!
					if (isset($result->theme_id) && (int)$result->theme_id > 0) {
						$theme_id = $result->theme_id;
					}
					
					// If dark mode is enabled, load dark theme instead of staff specific theme
					if(isset($result->dark_mode) && $result->dark_mode == 1)
						$theme_id = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_dark_mode_theme');

					$this->session->set_userdata('si_ct_staff_theme',$theme_id);
				}
			}
			else
				$theme_id = $this->session->userdata('si_ct_staff_theme');	
		}
		return $theme_id;
	}
	
	/*
		get client theme if set, if not set return default client theme (or daily rotated theme)
	*/
	public function get_client_theme_id()
	{
		$today = date('Y-m-d');
		if ($this->session->userdata('si_ct_theme_cached_date') !== $today) {
			$this->session->unset_userdata('si_ct_staff_theme');
			$this->session->unset_userdata('si_ct_client_theme');
			$this->session->set_userdata('si_ct_theme_cached_date', $today);
		}

		$theme_id = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_clients_theme');

		// Apply daily rotation if enabled
		if ((int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_daily_rotation')) {
			$daily_theme = $this->get_daily_q4i_theme_id();
			if ($daily_theme) {
				$theme_id = $daily_theme;
			}
		}

		$enabled_client_theme = (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_enable_client_theme');
		if(is_client_logged_in() && $enabled_client_theme)
		{
			if(!$this->session->has_userdata('si_ct_client_theme')){
				$this->db->where('contact_id',get_contact_user_id());
				$result = $this->db->get(db_prefix() . 'si_custom_theme_client')->row();
				if(!empty($result))
				{
					// If client chose a personal theme, honor it
					if (isset($result->theme_id) && (int)$result->theme_id > 0) {
						$theme_id = $result->theme_id;
					}

					// If dark mode is enabled, load dark theme instead of client specific theme
					if(isset($result->dark_mode) && $result->dark_mode == 1)
						$theme_id = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_dark_mode_theme');

					$this->session->set_userdata('si_ct_client_theme',$theme_id);
				}
			}
			else
				$theme_id = $this->session->userdata('si_ct_client_theme');
		}
		return $theme_id;
	}
	/*
		save staff/client theme
	*/
	public function save_user_theme($theme_id,$type='staff')
	{
		$dark_theme_id = (int)get_option(SI_CUSTOM_THEME_MODULE_NAME.'_dark_mode_theme');
		// If user selected the designated dark theme, set dark_mode = 1; otherwise disable dark mode (0)
		$dark_mode = ((int)$theme_id > 0 && (int)$theme_id === $dark_theme_id) ? 1 : 0;
		
		if($type=='staff'){
			$this->session->unset_userdata('si_ct_staff_theme');
			$this->session->unset_userdata('si_ct_staff_dark_mode');
			$this->session->set_userdata('si_ct_staff_dark_mode', $dark_mode);
			$staff_id = get_staff_user_id();
			$this->db->where('staff_id',$staff_id);
			$result = $this->db->get(db_prefix() . 'si_custom_theme_staff')->row();
			if($result){
				$this->db->where('staff_id',$staff_id);
				$this->db->set('theme_id',$theme_id);
				$this->db->set('dark_mode',$dark_mode);
				return $this->db->update(db_prefix() . 'si_custom_theme_staff');
			}
			else{
				return $this->db->insert(db_prefix() . 'si_custom_theme_staff',['theme_id'=>$theme_id,'staff_id'=>$staff_id,'dark_mode'=>$dark_mode]);
			}	
		}
		if($type=='client'){
			$this->session->unset_userdata('si_ct_client_theme');
			$this->session->unset_userdata('si_ct_client_dark_mode');
			$this->session->set_userdata('si_ct_client_dark_mode', $dark_mode);
			$contact_id = get_contact_user_id();
			$this->db->where('contact_id',$contact_id);
			$result = $this->db->get(db_prefix() . 'si_custom_theme_client')->row();
			if($result){
				$this->db->where('contact_id',$contact_id);
				$this->db->set('theme_id',$theme_id);
				$this->db->set('dark_mode',$dark_mode);
				return $this->db->update(db_prefix() . 'si_custom_theme_client');
			}
			else{
				return $this->db->insert(db_prefix() . 'si_custom_theme_client',['theme_id'=>$theme_id,'contact_id'=>$contact_id,'dark_mode'=>$dark_mode]);
			}	
		}
		return false;
	}

	public function toggle_datk_theme($dark_mode = 0,$type='staff')
	{
		if($type=='staff'){
			$this->session->unset_userdata('si_ct_staff_theme');
			$this->session->unset_userdata('si_ct_staff_dark_mode');
			$staff_id = get_staff_user_id();
			$this->db->where('staff_id',$staff_id);
			$result = $this->db->get(db_prefix() . 'si_custom_theme_staff')->row();
			if($result){
				$this->db->where('staff_id',$staff_id);
				$this->db->set('dark_mode',$dark_mode);
				return $this->db->update(db_prefix() . 'si_custom_theme_staff');
			}
			else{
				$theme_id = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_theme');
				return $this->db->insert(db_prefix() . 'si_custom_theme_staff',['theme_id'=>$theme_id,'staff_id'=>$staff_id,'dark_mode'=>$dark_mode]);
			}
		}
		if($type=='client'){
			$this->session->unset_userdata('si_ct_client_theme');
			$this->session->unset_userdata('si_ct_client_dark_mode');
			$contact_id = get_contact_user_id();
			$this->db->where('contact_id',$contact_id);
			$result = $this->db->get(db_prefix() . 'si_custom_theme_client')->row();
			if($result){
				$this->db->where('contact_id',$contact_id);
				$this->db->set('dark_mode',$dark_mode);
				return $this->db->update(db_prefix() . 'si_custom_theme_client');
			}
			else{
				$theme_id = get_option(SI_CUSTOM_THEME_MODULE_NAME.'_default_clients_theme');
				return $this->db->insert(db_prefix() . 'si_custom_theme_client',['theme_id'=>$theme_id,'contact_id'=>$contact_id,'dark_mode'=>$dark_mode]);
			}
		}
	}

	/**
	 * Get raw staff personal theme selection (0 if following daily rotation / default)
	 */
	public function get_staff_personal_theme_id()
	{
		if (is_staff_logged_in()) {
			$this->db->where('staff_id', get_staff_user_id());
			$result = $this->db->get(db_prefix() . 'si_custom_theme_staff')->row();
			if ($result && isset($result->theme_id)) {
				return (int)$result->theme_id;
			}
		}
		return 0;
	}

	/**
	 * Get raw client personal theme selection (0 if following daily rotation / default)
	 */
	public function get_client_personal_theme_id()
	{
		if (is_client_logged_in()) {
			$this->db->where('contact_id', get_contact_user_id());
			$result = $this->db->get(db_prefix() . 'si_custom_theme_client')->row();
			if ($result && isset($result->theme_id)) {
				return (int)$result->theme_id;
			}
		}
		return 0;
	}
}

