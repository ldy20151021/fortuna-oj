<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Superadmin extends MY_Controller {

	private function _redirect_page($method, $params = array()){
		if (method_exists($this, $method))
			return call_user_func_array(array($this, $method), $params);
		else
			show_404();
	}

	public function _remap($method, $params = array()){
		$this->load->model('user');

		if (! $this->user->is_logged_in()){
			$this->login();
			return;
		}
		if (! $this->user->is_superadmin()){
			$this->load->view('error', array('message' => '<h5 class="alert">此页面仅超级管理员可访问！</h5>'));
			return;
		}
		$this->_redirect_page($method, $params);
	}

	private function _guard_target($uid){
		$uid = (int)$uid;
		if ($uid <= 0) return false;
		$query = $this->db->query("SELECT priviledge FROM User WHERE uid=?", array($uid));
		if ($query->num_rows() == 0) return false;
		return $query->row()->priviledge !== 'superadmin';
	}

	public function index(){
		$data = $this->user->load_users_list();
		$this->load->view('superadmin/index', array(
			'data'    => $data,
			'my_uid'  => (int)$this->user->uid()
		));
	}

	public function create_admin(){
		$username = trim($this->input->post('username', TRUE));
		$password = $this->input->post('password', TRUE);
		$email    = trim($this->input->post('email', TRUE));
		$school   = trim($this->input->post('school', TRUE));
		$role_raw = $this->input->post('role', TRUE);

		if (! preg_match('/^[A-Za-z0-9_\x{4e00}-\x{9fa5}]{3,20}$/u', $username)){
			$this->load->view('error', array('message' => '<h5 class="alert">用户名须为 3–20 位字母、数字、下划线或中文。</h5>'));
			return;
		}
		if (strlen($password) < 6){
			$this->load->view('error', array('message' => '<h5 class="alert">密码长度至少 6 位。</h5>'));
			return;
		}
		if ($this->user->username_exist($username)){
			$this->load->view('error', array('message' => '<h5 class="alert">该用户名已存在，请更换。</h5>'));
			return;
		}

		$role = in_array($role_raw, array('admin', 'superadmin')) ? $role_raw : 'admin';

		$record = array(
			'name'       => $username,
			'password'   => $password,
			'priviledge' => $role,
			'isEnabled'  => 1
		);
		if ($email !== '')  $record['email']  = $email;
		if ($school !== '') $record['school'] = $school;

		$this->user->create_account($record);
		$this->load->view('success');
	}

	public function reset_password($uid = null){
		if (! $this->_guard_target($uid)){
			$this->load->view('error', array('message' => '<h5 class="alert">无权重置该账号密码。</h5>'));
			return;
		}
		$password = $this->input->post('new_password', TRUE);
		if (strlen($password) < 6){
			$this->load->view('error', array('message' => '<h5 class="alert">密码长度至少 6 位。</h5>'));
			return;
		}
		$this->user->reset_raw_password($uid, $password);
		redirect('superadmin/index');
	}

	public function set_priviledge($uid = null, $priv = null){
		if (! $this->_guard_target($uid)){ exit('forbidden'); }
		if ((int)$uid === (int)$this->user->uid()){ exit('forbidden'); }
		if (! in_array($priv, array('admin', 'user', 'restricted', 'superadmin'))) exit('forbidden');
		$this->user->change_priviledge($uid, $priv);
	}

	public function toggle_status($uid = null){
		if (! $this->_guard_target($uid)){ exit('forbidden'); }
		$this->user->change_status($uid);
	}

	public function delete_user($uid = null){
		if (! $this->_guard_target($uid)){ exit('forbidden'); }
		if ((int)$uid === (int)$this->user->uid()){ exit('forbidden'); }
		$this->user->delete($uid);
	}
}
