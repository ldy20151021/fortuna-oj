<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class MY_Controller extends CI_Controller {

	const THROTTLE_MAX_FAIL = 5;
	const THROTTLE_LOCK_SECONDS = 600;

	public function __construct() {
		parent::__construct();
		$this->_csrf_origin_check();
	}

	// 轻量 CSRF 缓解：对带 Origin 的跨站 POST 直接拒绝；无 Origin 的服务端回调/CLI 放行（SameSite=Lax 兜底）
	private function _csrf_origin_check() {
		if (strtoupper((string) $_SERVER['REQUEST_METHOD']) !== 'POST') return;

		$origin = (string) $this->input->server('HTTP_ORIGIN');
		if ($origin === '') {
			$origin = (string) $this->input->server('HTTP_REFERER');
		}
		if ($origin === '') return;

		$host = strtolower((string) parse_url($origin, PHP_URL_HOST));
		if ($host === '') return;

		$allowed = array('localhost', 'localhost', '127.0.0.1', '[::1]');
		if (! in_array($host, $allowed, TRUE)) {
			header('HTTP/1.1 403 Forbidden');
			exit('Cross-origin request rejected.');
		}
	}

	function username_check($username){
		return $this->user->username_check($username);
	}

	function password_check($password){
		$saltl = $this->session->userdata('saltl');
		$saltr = $this->session->userdata('saltr');
		$this->session->unset_userdata('saltl');
		$this->session->unset_userdata('saltr');

		$lenfull = strlen($password);
		$lenl = strlen($saltl);
		$lenr = strlen($saltr);

		if (strpos($password, $saltl) !== 0 || strrpos($password, $saltr) + $lenr !== $lenfull) return false;
		$password = substr($password, $lenl, $lenfull - $lenl - $lenr);

		return $this->user->login_check($this->input->post('username', TRUE), $password);
	}

	private function _throttle_keys(){
		$u = strtolower(trim((string) $this->input->post('username', TRUE)));
		$ip = (string) $this->input->ip_address();
		return array(
			hash('sha1', 'u|'.$u.'|'.$ip),
			hash('sha1', 'ip|'.$ip)
		);
	}

	private function _throttle_locked($keys){
		$now = time();
		foreach ($keys as $k){
			$row = $this->db->query("SELECT locked_until FROM login_throttle WHERE th_key=?", array($k))->row();
			if ($row !== NULL && (int) $row->locked_until > $now) return TRUE;
		}
		return FALSE;
	}

	private function _throttle_failure($keys){
		$now = time();
		foreach ($keys as $k){
			$row = $this->db->query("SELECT fail_count FROM login_throttle WHERE th_key=?", array($k))->row();
			$count = ($row !== NULL) ? (int) $row->fail_count + 1 : 1;
			$locked = $count >= self::THROTTLE_MAX_FAIL ? $now + self::THROTTLE_LOCK_SECONDS : 0;
			$this->db->query(
				"REPLACE INTO login_throttle (th_key, fail_count, locked_until, updated_at) VALUES (?,?,?,?)",
				array($k, $count, $locked, $now)
			);
		}
	}

	private function _throttle_clear($keys){
		foreach ($keys as $k){
			$this->db->query("DELETE FROM login_throttle WHERE th_key=?", array($k));
		}
	}

	public function rate_limited($scope, $max = 5, $lock_seconds = 600){
		$ip = (string) $this->input->ip_address();
		$k = hash('sha1', $scope.'|ip|'.$ip);
		$now = time();
		$row = $this->db->query("SELECT fail_count, locked_until FROM login_throttle WHERE th_key=?", array($k))->row();
		if ($row !== NULL && (int) $row->locked_until > $now) return TRUE;
		$count = ($row !== NULL) ? (int) $row->fail_count + 1 : 1;
		$locked = $count >= $max ? $now + $lock_seconds : 0;
		$this->db->query(
			"REPLACE INTO login_throttle (th_key, fail_count, locked_until, updated_at) VALUES (?,?,?,?)",
			array($k, $count, $locked, $now)
		);
		return $count >= $max;
	}

	public function login(){
		$this->load->library('form_validation');

		$this->form_validation->set_error_delimiters('<span class="add-on alert alert-error">', '</span>');

		$keys = $this->_throttle_keys();
		$locked = $this->_throttle_locked($keys);

		$this->form_validation->set_rules('username', 'Username', 'required|callback_username_check');
		$this->form_validation->set_rules('password', 'Password', 'required|callback_password_check');

		$this->form_validation->set_message('required', "%s is required");
		$this->form_validation->set_message('username_check', '用户名或密码错误');
		$this->form_validation->set_message('password_check', '用户名或密码错误');

		if ($locked){
			$this->load->helper('string');
			$saltl = random_string('alnum', rand(5, 10));
			$saltr = random_string('alnum', rand(5, 10));
			$this->session->set_userdata('saltl', $saltl);
			$this->session->set_userdata('saltr', $saltr);
			$this->load->view('login', array('saltl' => $saltl, 'saltr' => $saltr, 'notice' => '登录尝试过于频繁，请稍后再试。'));
			return;
		}

		if ($this->form_validation->run() == FALSE){
			if (trim((string) $this->input->post('username', TRUE)) !== '' && trim((string) $this->input->post('password', TRUE)) !== ''){
				$this->_throttle_failure($keys);
			}
			$this->load->helper('string');
			$saltl = random_string('alnum', rand(5, 10));
			$saltr = random_string('alnum', rand(5, 10));
			$this->session->set_userdata('saltl', $saltl);
			$this->session->set_userdata('saltr', $saltr);

			$this->load->view('login', array('saltl' => $saltl, 'saltr' => $saltr));
		}else{
			$this->_throttle_clear($keys);
			$this->user->login_success($this->input->post(NULL, TRUE));

			$this->load->view('success');
		}
	}

}

// End of file: MY_Controller.php
