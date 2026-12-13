<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

require_once 'application/myjob.php';

class Main extends MY_Controller {

	private function _redirect_page($method, $params = array()){
		if (method_exists($this, $method))
			return call_user_func_array(array($this, $method), $params);
		else
			show_404();
	}

	public function _remap($method, $params = array()){
		$this->load->model('user');
		
		$allowed_methods = array('index', 'register', 'userinfo', 'logout', 'reset_password', 'problemset', 'show', 'ranklist', 'tags', 'home');
		$payment_methods = array('pay', 'pay_notify', 'pay_check', 'pay_status');

		if ($this->user->is_logged_in() || in_array($method, $allowed_methods))
			$this->_redirect_page($method, $params);
		else if (in_array($method, $payment_methods)){
			if ($this->config->item('enable_payment'))
				$this->_redirect_page($method, $params);
			else
				$this->load->view('error', array('message' => lang('function_turned_off')));
		}
		else
			$this->login();
	}
	
	public function logout(){
		$this->user->logout();
		$this->login();
	}
	
	public function userinfo(){
		$user = $this->user->username();
		$avatar = $this->user->load_avatar($this->user->uid());
		$me = $user ? $this->user->load_user($user) : null;
		$this->load->view('userinfo', array('user' => $user, 'avatar' => $avatar, 'me' => $me));
	}
	
	public function register(){
		$this->load->library('form_validation');
		$this->load->model('user');
		if ($this->input->post() !== NULL && $this->rate_limited('register', 5, 600)){
			$this->load->view('error', array('message' => '注册请求过于频繁，请稍后再试。'));
			return;
		}

		$this->form_validation->set_error_delimiters('<span class="alert add-on alert-error">', '</span>');
		
		$this->form_validation->set_rules('username', 'Username', 'required|is_unique[User.name]');
		$this->form_validation->set_rules('password', 'Password', 'required|min_length[6]');
		$this->form_validation->set_rules('confirm_password', 'Confirm Password', 'required|matches[password]');
		$this->form_validation->set_rules('email', 'Email', 'required|valid_email|is_unique[User.email]');

		$this->form_validation->set_message('is_unique', '%s not available!');
		$this->form_validation->set_message('required', '%s is required!');
		
		if ($this->form_validation->run() == FALSE)
			$this->load->view('register');
		else {
			$this->user->registion_success($this->input->post(NULL, TRUE));
			
			$this->load->view('success');
		}
	}

	public function reset_password($name = '', $key = '') {
		if ($this->user->is_logged_in()) $this->user->logout();
		$this->load->library('form_validation');
		$this->load->model('user');

		$user = $this->user->load_user($name);
		$valid = FALSE;
		if (isset($user->uid)) {
			$uid = $user->uid;
			$email = $user->email;
			$school = $user->school;
			$description = $user->description;
			$verification_key = $user->verificationKey;
			if ( ! empty($verification_key) && hash_equals((string)$verification_key, hash('sha256', (string)$key))) {
				$vtime = isset($user->verificationKeyTime) ? (int)$user->verificationKeyTime : 0;
				if ($vtime > 0 && time() - $vtime <= 1800) $valid = TRUE;
			}
		}
		if ( ! $valid) {
			$this->load->view('error', array('message' => '重置链接无效或已过期，请重新申请找回密码。'));
			return;
		}

		$this->form_validation->set_error_delimiters('<span class="alert add-on alert-error">', '</span>');

		$this->form_validation->set_rules('password', 'New Password', 'required|min_length[6]');
		$this->form_validation->set_rules('confirm_password', 'Confirm Password', 'required|matches[password]');

		$this->form_validation->set_message('required', '%s is required!');

		if ($this->form_validation->run() == FALSE) {
			$this->load->view('reset_password', array(
				'name' => $name,
				'email' => $email,
				'key' => $verification_key,
			));
		} else {
			$data = $this->input->post(NULL, TRUE);
			$this->user->set_verification_key($uid, NULL);
			$this->user->save_password($uid, $this->user->hash_password($data['password']));
			$this->load->view('success');
		}
	}

	function username_exist($username = ''){
		if ($username === '') return false;
		return $this->user->username_exist($username);
	}

	public function pay(){
		$this->load->library('form_validation');
		$this->load->model('user');
		$this->load->model('payment');

		$this->form_validation->set_error_delimiters('<span class="add-on alert alert-error">', '</span>');

		$this->form_validation->set_rules('username', 'lang:username', 'required|callback_username_exist');
		$this->form_validation->set_rules('itemid', 'lang:pay_item', 'required');

		$this->form_validation->set_message('required', '%s is required!');
		$this->form_validation->set_message('username_exist', lang('form_user_not_exist'));

		if ($this->form_validation->run() == FALSE) {
			$this->load->view('pay', array(
				'pay_item' => $this->payment->get_items_list(),
				'pay_method' => $this->config->item('pay_method')
			));
		}
		else {
			$name = $this->input->post('username');
			$uid = $this->user->load_uid($name);
			$pay_uid = $this->config->item('pay_uid');
			$istype = $this->input->post('istype');

			$itemid = $this->input->post('itemid');
			$item = $this->payment->get_item($itemid);
			$price = $item->price;

			$notify_url = base_url('index.php/main/pay_notify');
			$return_url = base_url('#main/pay_check');

			// $orderid = 1;
			$orderid = $this->payment->new_order($uid, $name, $item, ($price > 0) ? $istype : 0);

			if ($price == 0){
				$this->load->model('payment');
				$this->payment->finish_order('', $orderid, 0);
				$this->load->view('success');
				return;
			}

			$key = md5($istype.$notify_url.$orderid.$uid.$price.$return_url.$this->config->item('pay_token').$pay_uid);
			$this->output
				->set_content_type('application/json')
				->set_output(json_encode(array(
					'uid' => $pay_uid,
					'price' => $price,
					'istype' => intval($istype),
					'notify_url' => $notify_url,
					'return_url' => $return_url,
					'orderid' => $orderid,
					'orderuid' => $uid,
					'key' => $key
				)));
		}
	}

	public function pay_notify(){
		$paysapi_id = $this->input->post('paysapi_id');
		$orderid = $this->input->post('orderid');
		$price = $this->input->post('price');
		$realprice = $this->input->post('realprice');
		$orderuid = $this->input->post('orderuid');
		$key = $this->input->post('key');
		
		if ( ! hash_equals(md5($orderid.$orderuid.$paysapi_id.$price.$realprice.$this->config->item('pay_token')), (string)$key)){
			set_status_header(401);
			return;
		}

		$this->load->model('user');
		$this->load->model('payment');
		$this->payment->finish_order($paysapi_id, $orderid, $realprice);
		$this->user->set_expiration(intval($orderuid), $this->payment->get_order($orderid)->expiration);
	}

	public function pay_check(){
		$this->load->view('pay_check', array('orderid' => $this->input->get('orderid')));
	}

	public function pay_status(){
		$this->load->model('payment');
		$order = $this->payment->get_order($this->input->post('orderid'));
		$this->output->set_content_type('text/html');
		if (! $order) { $this->output->set_output(''); return; }
		$this->output->set_output($order->status);
	}

	public function index(){
		$theme = $this->input->cookie('theme');
		if ( ! $theme) $theme = 'default';
		$this->load->view("$theme/framework", array('logged_in' => $this->user->is_logged_in()));
	}
	
	public function home(){
		$this->load->model('user');
		$online = $this->user->load_online_users();
		$notice = $this->db->query('SELECT noticeBoard FROM Miscellaneousness LIMIT 1')->row();
		$recommend = $this->db->query('SELECT pid, title FROM ProblemSet WHERE isShowed=1 ORDER BY RAND() LIMIT 3')->result();
		$latestProblems = $this->db->query('SELECT pid, title, solvedCount, submitCount FROM ProblemSet WHERE isShowed=1 ORDER BY pid DESC LIMIT 5')->result();
		$beginner = $this->db->query('SELECT pid, title, solvedCount, submitCount FROM ProblemSet WHERE isShowed=1 AND submitCount > 0
			 ORDER BY (solvedCount / submitCount) DESC, pid ASC LIMIT 5')->result();
		$topUsers = $this->db->query('SELECT uid, name, solvedCount FROM User ORDER BY solvedCount DESC, uid ASC LIMIT 3')->result();
		$pinned = $this->db->query('SELECT idPost, title, pid FROM Board WHERE replyTo = 0 AND isPinned = 1 ORDER BY idPost DESC LIMIT 5')->result();
		$stats = array(
			'problems' => (int)$this->db->query('SELECT COUNT(*) AS c FROM ProblemSet')->row()->c,
			'users'    => (int)$this->db->query('SELECT COUNT(*) AS c FROM User')->row()->c,
			'subs'     => (int)$this->db->query('SELECT COUNT(*) AS c FROM Submission')->row()->c,
			'today'    => (int)$this->db->query('SELECT COUNT(*) AS c FROM Submission WHERE DATE(submitTime)=CURDATE()')->row()->c,
			'ac'       => (int)$this->db->query('SELECT COUNT(*) AS c FROM Submission WHERE status=0')->row()->c,
			'today_ac' => (int)$this->db->query('SELECT COUNT(*) AS c FROM Submission WHERE status=0 AND DATE(submitTime)=CURDATE()')->row()->c,
			'new_users'=> (int)$this->db->query('SELECT COUNT(*) AS c FROM User WHERE DATE(registrationTime)=CURDATE()')->row()->c,
			'week_ac'  => (int)$this->db->query('SELECT COUNT(DISTINCT uid) AS c FROM Submission WHERE status=0 AND submitTime >= DATE_SUB(NOW(), INTERVAL 7 DAY)')->row()->c,
			'active'   => (int)$this->db->query('SELECT COUNT(DISTINCT uid) AS c FROM (
				SELECT uid FROM Submission WHERE submitTime >= DATE_SUB(NOW(), INTERVAL 1 DAY)
				UNION SELECT uid FROM Chat WHERE postTime >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
			) t')->row()->c,
		);
		$nextContest = $this->db->query('SELECT cid, title, startTime, endTime FROM Contest
			WHERE isShowed = 1 AND endTime > NOW() ORDER BY startTime ASC LIMIT 1')->row();
		$nextStart = $nextContest ? strtotime($nextContest->startTime) : 0;
		$nextEnd = $nextContest ? strtotime($nextContest->endTime) : 0;

		$weekly = $this->db->query('SELECT pid, title, solvedCount, submitCount FROM ProblemSet
			WHERE isShowed = 1 ORDER BY MD5(CONCAT(pid, \'-\', YEARWEEK(CURDATE(), 3))) LIMIT 1')->row();

		$__recentACs = $this->db->query('SELECT s.sid, s.pid, s.uid, s.submitTime, p.title, u.name, u.solvedCount
			 FROM Submission s LEFT JOIN ProblemSet p ON p.pid = s.pid LEFT JOIN User u ON u.uid = s.uid
			 WHERE s.status = 0 ORDER BY s.sid DESC LIMIT 5')->result(); /* recent_acs */
		$daily = $this->db->query('SELECT pid, title, solvedCount, submitCount FROM ProblemSet
			WHERE isShowed = 1 ORDER BY MD5(CONCAT(pid, \'-\', CURDATE())) LIMIT 1')->row();

		$myProgress = null;
		$backlog = array();
		$__homeuid = (int)$this->user->uid();
		if ($__homeuid > 0){
			$__psolved = (int)$this->db->query('SELECT COUNT(DISTINCT pid) AS c FROM Submission WHERE uid = ? AND status = 0', array($__homeuid))->row()->c;
			$__ptotal = (int)$this->db->query('SELECT COUNT(*) AS c FROM ProblemSet WHERE isShowed = 1')->row()->c;
			$myProgress = (object)array('solved' => $__psolved, 'total' => $__ptotal,
				'percent' => $__ptotal > 0 ? round($__psolved * 100 / $__ptotal, 1) : 0);
			$backlog = $this->db->query('SELECT b.pid, p.title FROM Bookmark b JOIN ProblemSet p ON p.pid = b.pid
				 WHERE b.starred = 1 AND b.uid = ? AND p.pid NOT IN (SELECT pid FROM Submission WHERE uid = ? AND status = 0)
				 ORDER BY b.pid DESC LIMIT 5', array($__homeuid, $__homeuid))->result();
		}
		$hourDist = $this->db->query('SELECT FLOOR(HOUR(submitTime) / 3) AS seg, COUNT(*) AS c
			FROM Submission WHERE submitTime >= CURDATE() GROUP BY seg ORDER BY seg')->result();
		$hotProblems = $this->db->query('SELECT p.pid, p.title, COUNT(*) AS c FROM Submission s
			JOIN ProblemSet p ON p.pid = s.pid WHERE s.submitTime >= DATE_SUB(NOW(), INTERVAL 7 DAY)
			GROUP BY p.pid, p.title ORDER BY c DESC LIMIT 5')->result();
		$ojFeed = array(); /* ojFeed */
		foreach ($this->db->query('SELECT s.pid, s.submitTime, p.title, u.uid, u.name, u.solvedCount FROM Submission s
			LEFT JOIN ProblemSet p ON p.pid = s.pid LEFT JOIN User u ON u.uid = s.uid
			WHERE s.status = 0 ORDER BY s.sid DESC LIMIT 4')->result() as $r)
			$ojFeed[] = (object)array('kind' => 'ac', 'time' => $r->submitTime, 'uid' => (int)$r->uid,
				'uname' => $r->name, 'pid' => (int)$r->pid, 'title' => $r->title, 'solved' => (int)$r->solvedCount);
		foreach ($this->db->query('SELECT b.idPost, b.pid, b.title, b.postTime, u.uid, u.name, u.solvedCount FROM Board b
			LEFT JOIN User u ON u.uid = b.uid WHERE b.pid > 0 AND b.replyTo = 0 ORDER BY b.idPost DESC LIMIT 3')->result() as $r)
			$ojFeed[] = (object)array('kind' => 'solution', 'time' => $r->postTime, 'uid' => (int)$r->uid,
				'uname' => $r->name, 'pid' => (int)$r->pid, 'title' => $r->title, 'idPost' => (int)$r->idPost, 'solved' => (int)$r->solvedCount);
		foreach ($this->db->query('SELECT uid, name, registrationTime, solvedCount FROM User ORDER BY uid DESC LIMIT 3')->result() as $r)
			$ojFeed[] = (object)array('kind' => 'user', 'time' => $r->registrationTime, 'uid' => (int)$r->uid,
				'uname' => $r->name, 'pid' => 0, 'title' => '', 'solved' => (int)$r->solvedCount);
		foreach ($this->db->query('SELECT cid, title, startTime FROM Contest WHERE isShowed = 1 AND endTime > NOW() ORDER BY startTime ASC LIMIT 1')->result() as $r)
			$ojFeed[] = (object)array('kind' => 'contest', 'time' => $r->startTime, 'uid' => 0,
				'uname' => '', 'pid' => 0, 'title' => $r->title, 'cid' => (int)$r->cid);
		usort($ojFeed, function($a, $b){ return strtotime($b->time) - strtotime($a->time); });
		$ojFeed = array_slice($ojFeed, 0, 8);
		$newUsers = $this->db->query('SELECT uid, name, avatar FROM User ORDER BY uid DESC LIMIT 8')->result();
		$latest = $this->db->query('SELECT s.sid, s.pid, s.status, s.score, s.submitTime, p.title, u.name, u.solvedCount
			FROM Submission s LEFT JOIN ProblemSet p ON p.pid = s.pid LEFT JOIN User u ON u.uid = s.uid
			ORDER BY s.sid DESC LIMIT 8')->result();
		$this->load->view('main/home', array(
			"notice" => isset($notice->noticeBoard) ? $notice->noticeBoard : '',
			"stats" => $stats,
			"recommend" => $recommend, "latest_problems" => $latestProblems, "backlog" => $backlog, "beginner" => $beginner, "top_users" => $topUsers, "pinned" => $pinned,
			"daily" => $daily, 'recent_acs' => $__recentACs,
			"weekly" => $weekly,
			"latest" => $latest,
			"new_users" => $newUsers,
			"my_progress" => $myProgress,
			"feed" => $ojFeed,
			"hot" => $hotProblems,
			'hours' => $hourDist,
			"next_contest" => $nextContest,
			"next_start" => $nextStart,
			"next_end" => $nextEnd,
			"online" => $online,
			"expiration" => $this->user->load_expiration($this->user->uid()),
			"expire_notify_day_num" => $this->config->item('expire_notify_day_num')
		));
	}
	
	static function _convert_status($status){
		switch ($status){
			case -3: return '<span class="label label-success">PAC</span>';
			case -2: return '<i class="icon-time"></i>';
			case -1: return '<i class="icon-time"></i>';
			case 0: return '<span class="label label-success">AC</span>';
			case 1: return '<span class="label label-important">PE</span>';
			case 2: return '<span class="label label-important">WA</span>';
			case 3: return '<span class="label">Err</span>';
			case 4: return '<span class="label label-warning">OLE</span>';
			case 5: return '<span class="label label-warning">MLE</span>';
			case 6: return '<span class="label label-warning">TLE</span>';
			case 7: return '<span class="label label-important">RE</span>';
			case 8: return '<span class="label">CE</span>';
			case 9: return '<span class="label">Err</span>';
			default: return $status;
		}
	}

	public function problemset($page = 0){
		$problems_per_page = (int)$this->session->userdata('problems_per_page');
		session_write_close();
		if ( ! $problems_per_page) $problems_per_page = 20;
		
		$uid = $this->user->uid();
		
		$this->load->model('user');
		$this->load->model('problems');
		$this->load->model('misc');

		$admin_only = $this->input->get('admin_only', TRUE);
		$user_only = $this->input->get('user_only', TRUE); // these two are used with copyright
		$keyword = $this->input->get('search',TRUE);
		$filter = $this->input->get('filter',TRUE);
		$show_starred = $this->input->get('show_starred',TRUE);
		$show_note = $this->input->get('show_note',TRUE);
		$search_note = $this->input->get('search_note',TRUE);
		$list_name = $this->input->get('list_name',TRUE);
		$spliter = $this->input->get('spliter',TRUE);
		$reverse = $this->input->get('reverse_order',TRUE);
		$show_in_control = $this->input->get('show_in_control',TRUE);

		if ($uid > 0) {
			if (count($this->input->get(NULL,TRUE))==1)
				if ($page == 0)
					$page = $this->user->load_last_page($uid);
				else
					$this->user->save_last_page($uid, $page);
			else if ($page == 0)
				$page = 1;
		} else {
			$page = 1;
		}
		$page = (int)$page;
		if ($page < 1) $page = 1;

		$sort = $this->input->get('sort', TRUE);
		$diff = $this->input->get('diff', TRUE);
		$unsolved = $this->input->get('unsolved', TRUE);
		$attempted = $this->input->get('attempted', TRUE);
		$solved = $this->input->get('solved', TRUE);
		$query = (object)array(
			'sort' => $sort,
			'diff' => $diff,
			'unsolved' => $unsolved,
			'attempted' => $attempted,
			'solved' => $solved,
			'uid' => $uid,
			'rev' => $reverse,
			'admin_only' => $admin_only,
			'user_only' => $user_only,
			'admin' => $show_in_control,
			'keyword' => $keyword,
			'filter' => $filter,
			'show_starred' => $show_starred,
			'show_note' => $show_note,
			'search_note' => $search_note,
			'list_name' => $list_name
		);

		$count = $this->problems->count($query);
		if ($count > 0 && ceil($count / $problems_per_page) < $page)
			$page = ceil($count / $problems_per_page);
		$row_begin = ($page - 1) * $problems_per_page;

		$data = $this->problems->load_problemset($row_begin, $problems_per_page, $query);

		foreach ($data as $row)
			$row->hasControl = $this->problems->has_control($row->pid);
		
		$pids='';
		foreach ($data as $row)
			$pids.=(int)$row->pid.',';
		$pids=rtrim($pids,',');
		$pids="($pids)";
		
		$status_result=$this->problems->load_status($uid,$pids);
		$bookmark_result=$this->problems->load_bookmark($uid,$pids);

		$list_names = array();
		if ($uid > 0) {
			foreach ($this->problems->load_list_names($uid) as $__ln)
				$list_names[] = $__ln['list_name'];
		}
		
		if (isset($status_result)) {
			foreach ($status_result as $row)
				$status["$row->pid"] = $row->status;
		}

		if (isset($bookmark_result)) {
			foreach ($bookmark_result as $row)
				$bookmark["$row->pid"] = (object) array('starred'=>$row->starred, 'note'=>$row->note);
		}

		$tagMap = $this->problems->load_tags_map($pids);
		$acPids = $this->misc->accepted_pids($uid, $pids);

		foreach ($data as $row){
			if ($row->submitCount > 0) $row->average = $row->average / $row->submitCount;
			
			$row->category = isset($tagMap[$row->pid]) ? $tagMap[$row->pid] : array();
			$row->average = number_format($row->average, 2);
			$row->status = '';
			$row->ac = FALSE;
			
			if (isset($status["$row->pid"])){
				if (in_array((int)$row->pid, $acPids)) $status["$row->pid"] = 0;
				$row->status = self::_convert_status($status["$row->pid"]);
				if ($status["$row->pid"] == 0) $row->ac = TRUE;
			}

			if (isset($bookmark["$row->pid"]))
				$row->bookmark=$bookmark["$row->pid"];
		}

		$this->load->library('pagination');
		$config['base_url'] = '#main/problemset/';
		$config['total_rows'] = $count;
		$config['per_page'] = $problems_per_page;
		$config['cur_page'] = $page;
		$config['suffix'] = '?' . http_build_query($this->input->get());
		$config['first_url'] = $config['base_url'] . '1' . $config['suffix'];
		$this->pagination->initialize($config);

		$this->load->view('main/problemset', array(
			'data' => $data,
			'keyword' => $keyword,
			'filter' => $filter,
			'spliter' => $spliter,
			'count' => $count,
			'list_name' => $list_name,
			'list_names' => $list_names
		));
	}

	public function show($pid = 0){
		$this->load->model('problems');
		$this->load->model('user');
		$this->load->model('misc');

		$data = null;
		try {	
			$data = $this->problems->load_problem($pid);
		} catch (MyException $e) {
			$this->load->view('error', array('message'=>$e->getMessage()));
			return;
		}	
		if ($data != FALSE && $this->problems->allow($pid)) {
			
			$data->filemode = json_decode($data->confCache);
			unset($data->confCache);

			$noTime = $noMemory = false;
			if (isset($data->filemode[4]))
				foreach ($data->filemode[4] as $executable => $conf)
				{
					if (!$noTime && isset($conf->time))
						foreach ($conf->time as $time)
							if (!isset($data->timeLimit) || $data->timeLimit == $time)
								$data->timeLimit = $time;
							else
							{
								unset($data->timeLimit);
								$noTime = true;
								break;
							}
					if (!$noMemory && isset($conf->memory))
						foreach ($conf->memory as $memory)
							if (!isset($data->memoryLimit) || $data->memoryLimit == $memory)
								$data->memoryLimit = $memory;
							else
							{
								unset($data->memoryLimit);
								$noMemory = true;
								break;
							}
				}
			
			$data->related = $this->db->query(
				'SELECT pid, title, solvedCount, submitCount FROM ProblemSet WHERE isShowed = 1 AND pid <> ?
				 ORDER BY ABS(pid - ?) ASC LIMIT 4', array($pid, $pid))->result();
			$data->similar = $this->db->query(
				'SELECT pid, title, solvedCount, submitCount FROM ProblemSet WHERE isShowed = 1 AND pid <> ? AND submitCount > 0
				 ORDER BY ABS(COALESCE(solvedCount / submitCount, 0) - COALESCE((SELECT solvedCount / submitCount FROM ProblemSet WHERE pid = ? AND submitCount > 0), 0)) ASC LIMIT 3',
				 array($pid, $pid))->result();
			$data->solutionCount = (int)$this->db->query(
				'SELECT COUNT(*) AS c FROM Board WHERE pid = ? AND replyTo = 0', array($pid))->row()->c;
			$__auRow = $this->db->query('SELECT name FROM User WHERE uid = ?', array((int)$data->uid))->row();
			$data->authorName = $__auRow ? $__auRow->name : '';
			$data->prevProblem = $this->db->query('SELECT pid, title FROM ProblemSet WHERE pid < ? ORDER BY pid DESC LIMIT 1', array($pid))->row();
			$data->nextProblem = $this->db->query('SELECT pid, title FROM ProblemSet WHERE pid > ? ORDER BY pid ASC LIMIT 1', array($pid))->row();
			$data->relGroups = $this->db->query(
				'SELECT g.gid, g.name, t.tid, t.title AS ttitle, gt.title AS gtitle
				 FROM Task_has_ProblemSet tp
				 JOIN Task t ON t.tid = tp.tid
				 JOIN Group_has_Task gt ON gt.tid = t.tid
				 JOIN `Group` g ON g.gid = gt.gid
				 WHERE tp.pid = ? LIMIT 5', array($pid))->result();
			$data->solutions = $this->problems->load_solutions($pid);
			$data->oj_stats = $this->db->query(
				'SELECT COUNT(*) AS subs, COALESCE(SUM(status = 0), 0) AS acs,
				        COUNT(DISTINCT CASE WHEN status = 0 THEN uid END) AS users,
				        AVG(CASE WHEN status = 0 AND time > 0 THEN time END) AS avg_time,
				        AVG(codeLength) AS avg_len
				 FROM Submission WHERE pid = ?', array($pid))->row();
		$data->myRecentSeq = array();
		$__myUid = (int)$this->user->uid();
		if ($__myUid > 0){
			$data->myRecentSeq = $this->db->query('SELECT sid, status, time, language, submitTime FROM Submission
				WHERE uid = ? AND pid = ? ORDER BY sid DESC LIMIT 10', array($__myUid, $pid))->result();
		} /* myRecentSeq */
		$data->langPass = $this->db->query(
			'SELECT language, COUNT(*) AS c, COALESCE(SUM(status = 0), 0) AS ac FROM Submission
			 WHERE pid = ? GROUP BY language ORDER BY c DESC LIMIT 6', array($pid))->result();
		$data->schoolDist = $this->db->query(
			'SELECT u.School AS school, COUNT(DISTINCT s.uid) AS c FROM Submission s
			 LEFT JOIN User u ON u.uid = s.uid
			 WHERE s.pid = ? AND s.status = 0 AND u.School IS NOT NULL AND LENGTH(u.School) > 0
			 GROUP BY u.School ORDER BY c DESC LIMIT 8', array($pid))->result();
		$data->recentACs = $this->db->query(
			'SELECT s.uid, s.time, s.codeLength, s.language, s.submitTime, u.name, u.solvedCount FROM Submission s
			 LEFT JOIN User u ON u.uid = s.uid
			 WHERE s.pid = ? AND s.status = 0 ORDER BY s.sid DESC LIMIT 5', array($pid))->result();
		$data->acLangRank = $this->db->query(
			'SELECT language, COUNT(*) AS c FROM Submission WHERE pid = ? AND status = 0 GROUP BY language ORDER BY c DESC LIMIT 6',
			array($pid))->result();
		$__dist = array();
		foreach ($this->db->query('SELECT status, COUNT(*) AS c FROM Submission WHERE pid = ? GROUP BY status', array($pid))->result() as $__d)
			$__dist[(int)$__d->status] = (int)$__d->c;
		$data->status_dist = $__dist;
			$data->my_stat = null;
			$__msuid = (int)$this->user->uid();
			if ($__msuid > 0)
				$data->my_stat = $this->db->query(
					'SELECT COUNT(*) AS subs, COALESCE(SUM(status = 0), 0) AS acs FROM Submission WHERE uid = ? AND pid = ?',
					array($__msuid, $pid))->row();
			$data->solvers = $this->db->query(
				'SELECT u.uid, u.name, u.avatar, u.solvedCount, MIN(s.submitTime) AS firstAC
				 FROM Submission s LEFT JOIN User u ON u.uid = s.uid
				 WHERE s.pid = ? AND s.status = 0
				 GROUP BY u.uid, u.name, u.avatar, u.solvedCount
				 ORDER BY firstAC DESC LIMIT 12', array($pid))->result();
			$data->solverAvatars = $this->db->query('SELECT u.uid, u.name, u.avatar, u.solvedCount, MIN(s.submitTime) AS acTime
				FROM Submission s JOIN User u ON u.uid = s.uid
				WHERE s.pid = ? AND s.status = 0 GROUP BY u.uid, u.name, u.avatar, u.solvedCount
				ORDER BY acTime DESC LIMIT 18', array($pid))->result();
			$data->solverCount = (int)$this->db->query(
				'SELECT COUNT(DISTINCT uid) AS c FROM Submission WHERE pid = ? AND status = 0', array($pid))->row()->c;
			$data->prevProb = $this->db->query(
				'SELECT pid, title FROM ProblemSet WHERE isShowed = 1 AND pid < ? ORDER BY pid DESC LIMIT 1', array($pid))->row();
			$data->nextProb = $this->db->query(
				'SELECT pid, title FROM ProblemSet WHERE isShowed = 1 AND pid > ? ORDER BY pid ASC LIMIT 1', array($pid))->row();
			$data->sameDiff = array();
			$data->sameDiffBand = '';
			$data->sameDiffName = array('easy' => '简单', 'mid' => '中等', 'hard' => '困难');
			if (!empty($data->oj_stats) && (int)$data->oj_stats->subs > 0){
				$__dr = (int)$data->oj_stats->acs * 100 / (int)$data->oj_stats->subs;
				$__band = ($__dr >= 50) ? 'easy' : (($__dr >= 20) ? 'mid' : 'hard');
				$__cond = ($__band === 'easy') ? '(solvedCount / submitCount >= 0.5)'
					: (($__band === 'mid') ? '(solvedCount / submitCount >= 0.2 AND solvedCount / submitCount < 0.5)'
					: '(solvedCount / submitCount < 0.2)');
				$data->sameDiff = $this->db->query(
					'SELECT pid, title FROM ProblemSet WHERE isShowed = 1 AND submitCount > 0 AND pid <> ? AND ' . $__cond . '
					 ORDER BY submitCount DESC LIMIT 4', array($pid))->result();
				$data->sameDiffBand = $__band;
			}
			$data->records = $this->db->query(
			'SELECT MIN(CASE WHEN time > 0 THEN time END) AS fastest, MIN(CASE WHEN codeLength > 0 THEN codeLength END) AS shortest
			 FROM Submission WHERE pid = ? AND status = 0', array($pid))->row();

			$data->recent_subs = $this->db->query(
				'SELECT s.uid, u.name, u.solvedCount, s.status, s.score, s.time, s.submitTime
				 FROM Submission s LEFT JOIN User u ON u.uid = s.uid
				 WHERE s.pid = ? ORDER BY s.submitTime DESC LIMIT 6', array($pid))->result();

			$data->submitCalendar = $this->db->query(
				'SELECT DATE(submitTime) AS d, COUNT(*) AS c, COALESCE(SUM(status = 0),0) AS ac
				 FROM Submission WHERE pid = ? AND submitTime >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
				 GROUP BY DATE(submitTime)', array($pid))->result();
			$data->noteCount = (int)$this->db->query('SELECT COUNT(*) AS c FROM Bookmark WHERE pid = ? AND note IS NOT NULL AND note <> ?',
				array($pid, ''))->row()->c;
			$data->favCount = (int)$this->db->query('SELECT COUNT(*) AS c FROM Bookmark WHERE pid = ? AND starred = 1',
				array($pid))->row()->c;
			$data->favUsers = $this->db->query('SELECT u.uid, u.name, u.avatar, u.solvedCount FROM Bookmark b JOIN User u ON u.uid = b.uid
				WHERE b.pid = ? AND b.starred = 1 ORDER BY b.uid DESC LIMIT 10', array($pid))->result();
			$data->topSubs = $this->db->query(
				'SELECT s.uid, u.name, u.solvedCount, COUNT(*) AS c, COALESCE(SUM(s.status = 0),0) AS ac
				 FROM Submission s LEFT JOIN User u ON u.uid = s.uid
				 WHERE s.pid = ? GROUP BY s.uid, u.name, u.solvedCount ORDER BY c DESC, ac DESC LIMIT 10', array($pid))->result();
			$data->acUsers = $this->db->query(
				'SELECT s.uid, u.name, u.solvedCount, MAX(s.submitTime) AS at FROM Submission s JOIN User u ON u.uid = s.uid
				 WHERE s.pid = ? AND s.status = 0 GROUP BY s.uid, u.name, u.solvedCount ORDER BY at DESC LIMIT 8', array($pid))->result();
			$data->last7 = $this->db->query(
				'SELECT DATE(submitTime) AS d, COUNT(*) AS c, COALESCE(SUM(status = 0),0) AS ac
				 FROM Submission WHERE pid = ? AND submitTime >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
				 GROUP BY DATE(submitTime)', array($pid))->result();
			$data->langDist = $this->db->query(
				'SELECT language, COUNT(*) AS c FROM Submission WHERE pid = ? GROUP BY language ORDER BY c DESC LIMIT 6',
				array($pid))->result();
			$data->fastestACs = $this->db->query(
				'SELECT s.sid, s.uid, s.time, s.memory, s.codeLength, s.submitTime, u.name, u.solvedCount
				 FROM Submission s LEFT JOIN User u ON u.uid = s.uid
				 WHERE s.pid = ? AND s.status = 0 AND s.time > 0
				 ORDER BY s.time ASC, s.memory ASC LIMIT 5', array($pid))->result();
			$data->shortestACs = $this->db->query(
				'SELECT s.sid, s.uid, s.codeLength, s.submitTime, u.name, u.solvedCount
				 FROM Submission s LEFT JOIN User u ON u.uid = s.uid
				 WHERE s.pid = ? AND s.status = 0 AND s.codeLength > 0
				 ORDER BY s.codeLength ASC, s.sid ASC LIMIT 5', array($pid))->result();

			$data->discussions = $this->db->query(
				'SELECT idPost, title, postTime, (SELECT COUNT(*) FROM Board r WHERE r.replyTo = Board.idPost) AS disc_replies
				 FROM Board WHERE pid = ? AND replyTo = 0 ORDER BY idPost DESC LIMIT 5', array($pid))->result();
			$data->disc_count = (int)$this->db->query('SELECT COUNT(*) AS c FROM Board WHERE pid = ? AND replyTo = 0', array($pid))->row()->c;

			$data->my_subs = array();
			$__muid = (int)$this->user->uid();
			if ($__muid > 0)
				$data->my_subs = $this->db->query(
					'SELECT sid, status, score, time, submitTime, langDetail FROM Submission
					 WHERE uid = ? AND pid = ? ORDER BY sid DESC LIMIT 10', array($__muid, $pid))->result();

			$data->bookmarked = 0;
			$data->bookmarkNote = '';
			$__bmuid = (int)$this->user->uid();
			if ($__bmuid > 0)
			{
				$__bmrow = $this->db->query('SELECT starred, note, list_name FROM Bookmark WHERE pid = ? AND uid = ?', array($pid, $__bmuid))->row();
				if ($__bmrow){
					$data->bookmarked = (int)$__bmrow->starred;
					$data->bookmarkNote = (string)$__bmrow->note;
					$data->bookmarkList = (string)$__bmrow->list_name;
				}
			}

			$copyright = null;
			if ($this->config->item('show_copyright'))
				$copyright = ($this->user->load_priviledge($data->uid) == 'admin' ? 'admin' : 'user');
		} else $data = FALSE;
	
		if ($data == FALSE)
			$this->load->view('error', array('message' => 'Problem not available!'));
		else
			$this->load->view('main/show', array(
				'data' => $data,
				'noSubmit' => $this->problems->no_submit($pid),
				'copyright' => $copyright
			));
	}

	public function showdownload($pid = 0)
	{
		$this->load->model('problems');
		
		if (! $this->problems->is_allowed($pid))
		{
			$this->load->view('error', array('message' => 'Problem not available!'));
			return;
		}

		$data = null;	
		try {
			$data = $this->problems->load_dataconf($pid,true);
		} catch (MyException $e) {
			$this->load->view('error', array('message'=>$e->getMessage()));
			return;
		}
		if (! $data) { $this->load->view('error', array('message' => 'Problem not available!')); return; }
		$data->filemode = json_decode($data->confCache);
		unset($data->confCache);
		$files = array();
		foreach ($data->filemode[3] as $name => $property)
			if (isset($property->download) && $property->download)
				$files[] = $name;
		natsort($files);
		$this->session->set_userdata('download',implode('|',$files));
		session_write_close();
		$this->load->view('main/showdownload', array('pid' => $pid, 'files' => $files));
	}
	
	public function download($pid = 0, $filename = 'data.zip', $filetypeflag = 0, $path = 'data_path') {
		//filetypeflag: 0 -> auto detect, 1 -> application/octet-stream
		$filename = rawurldecode(urldecode($filename));

		$allowed_paths = array('data_path', 'solution_path', 'code_path', 'problem_path');
		if (! in_array($path, $allowed_paths, TRUE))
		{
			$this->load->view('error', array('message' => 'Invalid download directory!'));
			return;
		}

		if (strpos($filename, '..') !== FALSE || $filename === '' || $filename[0] === '/')
		{
			$this->load->view('error', array('message' => 'The file name has disallowed charaters'));
			return;
		}

		if ($filename != $this->security->sanitize_filename($filename, true))
		{
			$this->load->view('error', array('message' => 'The file name has disallowed charaters'));
			return;
		}

		$pid = (int)$pid;
		$file = $this->config->item($path) . $pid . "/$filename";

		if (! strstr($this->session->userdata('download'), $filename))
			$this->load->view('error', array('message' => 'You are not allowed to download this file!'));
		else if ( ! is_file($file))
			$this->load->view('error', array('message' => 'File Not Found!'));
		else {
			$filetype = mime_content_type($file);
			if ($filetype == 'image/x-portable-bitmap') $filetype = 'text/plain';
			if ($filetypeflag == 1) $filetype = 'application/octet-stream';
			$this->load->view('main/download', array('file' => $file, 'filename' => $filename, 'filetype' => $filetype));
		}
	}

	public function codedownload($sid = 0, $file = '')
	{
		if (! $sid || $file === '') { $this->load->view('error', array('message' => 'Missing submission or file.')); return; }
		if (strpos($file, '..') !== FALSE || strpos($file, '/') !== FALSE)
		{
			$this->load->view('error', array('message' => 'The file name has disallowed charaters'));
			return;
		}
		if ($file != $this->security->sanitize_filename($file, true))
		{
			$this->load->view('error', array('message' => 'The file name has disallowed charaters'));
			return;
		}

		$this->load->model('submission');
		$front = intval($sid/10000);
		$back = $sid%10000;
		$path = $this->config->item('code_path') . "$front/$back";
		if (!$this->submission->allow_view_code($sid))
			$this->load->view('error', array('message' => 'You are not allowed to download this file!'));
		else if (!is_file("$path/$file"))
			$this->load->view('error', array('message' => 'File Not Found!'));
		else
			$this->load->view('main/download', array(
				'file' => "$path/$file",
				'filename' => $file.($this->input->get('ext')?'.'.$this->input->get('ext'):''),
				'filetype' => 'application/octet-strem'
			));	
	}
	
	public function datadownload($pid = 0) {
		$this->load->library('form_validation');

		$this->form_validation->set_error_delimiters('<div class="alert alert-error">', '</div>');

		$this->form_validation->set_rules('pid', 'Problem ID', 'required');
		$this->form_validation->set_rules('authcode', 'Authentication Code', 'required');

		
	}
	
	public function limits($pid = 0){
		$this->load->model('problems');

		if (! $this->problems->is_allowed($pid))
		{
			$this->load->view('error', array('message' => 'Problem not available!'));
			return;
		}

		$simple = false;
		if (isset($_GET['simple'])) $simple = true;
		$data = null;
		try {
			$data = $this->problems->load_dataconf($pid,true);
		} catch (MyException $e) {
			$this->load->view('error', array('message'=>$e->getMessage()));
			return;
		}	
		if (! $data) { $this->load->view('error', array('message' => 'Problem not available!')); return; }
		$data->filemode = json_decode($data->confCache);
		$data->dataGroup = json_decode($data->dataGroup);
		unset($data->confCache);

		$TIME = array(); $MEMORY = array();
		$src = (array)$data->filemode[2];
		if (isset($data->filemode[4]))
			foreach ($data->filemode[4] as $property) if (isset($property->source))
				foreach ((array)($property->source) as $source)
					if (isset($source) && isset($src[$source]))
					{
						foreach ((array)$property->time as $id => $time) if ($time!==NULL)
							$TIME[$id][$source]=$time;
						foreach ((array)$property->memory as $id => $memory) if ($memory!==NULL)
							$MEMORY[$id][$source]=$memory;
					}
		$this->load->view('main/limits',array(
			'time' => (array)$TIME,
			'memory' => (array)$MEMORY,
			'group' => $data->dataGroup,
			'simple' => $simple,
			'showName' => count($src)>1
		));
	}

	public function tags($pid = 0)
	{
		$this->load->model("problems");
		$this->load->model("user");
		if (! $this->problems->allow($pid))
		{
			$this->load->view('error', array('message' => 'Problem not available!'));
			return;
		}

		$readonly = ($this->input->get("readonly") == "true");

		$flatTags = $this->problems->load_tags($readonly ? $pid : null);
		$chosen = $this->problems->load_tags($pid);
		$groupedTags = array();
		foreach ($flatTags as $tag)
		{
			$group = isset($tag->properties->group) ? $tag->properties->group : '';
			if (! isset($groupedTags[$group])) $groupedTags[$group] = array();
			$groupedTags[$group][] = $tag;
		}

		$ret = array();
		foreach ($groupedTags as $group => $tags)
		{
			$byId = array();
			foreach ($tags as $tag)
			{
				$byId[$tag->idCategory] = $tag;
				$byId[$tag->idCategory]->subtags = array();
				$byId[$tag->idCategory]->chosen = false;
			}
			foreach ($tags as $tag)
				if ($tag->prototype !== null)
					$byId[$tag->prototype]->subtags[] = $tag->idCategory;
			foreach ($chosen as $tag)
				if (isset($byId[$tag->idCategory]))
					$byId[$tag->idCategory]->chosen = true;

			$ret[$group] = array();
			$sortTags = function($id, $depth, &$ret) use ($byId, &$sortTags) { // function must be passed in as reference to recurse
				$byId[$id]->depth = $depth;
				$ret[] = $byId[$id];
				foreach ($byId[$id]->subtags as $subtag)
					$sortTags($subtag, $depth + 1, $ret);
			};
			foreach ($tags as $tag)
				if ($tag->prototype === null)
					$sortTags($tag->idCategory, 0, $ret[$group]);
		}
		$isAdmin = $this->user->is_admin();
		$this->load->view("main/tags", array("list" => $ret, "readonly" => $readonly, "pid" => $pid, "isAdmin" => $isAdmin));
	}

	function tagsearchbar()
	{
		$this->load->model("problems");

		$tags = $this->problems->load_tags();
		$byId = array();
		foreach ($tags as $tag)
		{
			$byId[$tag->idCategory] = $tag;
			$byId[$tag->idCategory]->subtags = array();
		}
		foreach ($tags as $tag)
			if ($tag->prototype !== null)
				$byId[$tag->prototype]->subtags[] = $tag->idCategory;

		$sorted = array();
		$sortTags = function($id, $prefix) use ($byId, &$sorted, &$sortTags) {
			$byId[$id]->fullname = $prefix . ($prefix == '' ? '' : '/') . $byId[$id]->name;
			$sorted[] = $byId[$id];
			foreach ($byId[$id]->subtags as $subtag)
				$sortTags($subtag, $byId[$id]->fullname);
		};
		foreach ($tags as $tag)
			if ($tag->prototype === null)
				$sortTags($tag->idCategory, '');

		$this->load->view("main/tagsearchbar", array("tags" => $sorted));
	}

	public function addtag($pid = 0){
		$id = $this->input->get('tag', TRUE);
		if (!$id) return;
		
		$this->load->model('misc');
		$this->load->model('problems');
		if ($this->problems->has_control($pid))
			$this->misc->add_categorization($pid, $id);
	}
	
	public function deltag($pid = 0, $id = 0){
		$this->load->model('misc');
		$this->load->model('problems');
		if ($this->problems->has_control($pid))
			$this->misc->delete_categorization($pid, $id);		
	}

	public function submit($pid = 0, $cid = 0, $gid = 0, $tid = 0){
		$this->load->library('form_validation');
		$this->load->helper('cookie');
		$this->load->model('problems');

		if ($this->problems->no_submit($pid))
		{
			$this->load->view('error', array('message'=>'This problem is set to NO SUBMISSION'));
			return;
		}
		
		$this->form_validation->set_error_delimiters('<div class="alert alert-error">', '</div>');
		$this->form_validation->set_rules('pid', 'Problem ID', 'required');
		
		$filemode = null;
		try {
			$conf = $this->problems->load_dataconf($pid,true);
			if (! $conf) { $this->load->view('error', array('message' => 'Problem not available!')); return; }
			$filemode = json_decode($conf->confCache);
		} catch (MyException $e) {
			$this->load->view('error', array('message'=>$e->getMessage()));
			return;
		}	

		$toSubmit = (array)$filemode[2];
		uksort($toSubmit, 'strnatcmp');
		foreach ($toSubmit as $name => &$property)
		{
			$langArr = array();
			foreach ($property->language as $lang => $choose)
				if ($choose) $langArr[] = $lang;
			$property->language = array_change_key_case($langArr);
			$property->fileIO = false;
			foreach (array_merge((array)$filemode[0],(array)$filemode[1]) as $io)
				foreach ((array)($io->by) as $s) if ($s == $name)
				{
					$property->fileIO = true;
					break;
				}
		}
		if ($cid > 0)
		{
			$this->load->model('contests');
			$cstat = $this->contests->load_contest_status($cid);
			$lang = explode(',',strtolower($cstat->language));
			$lang[] = 'txt';
			foreach ($toSubmit as $file => &$property)
				$property->language = array_intersect($property->language,$lang);
		}
		if ($tid > 0)
		{
			$this->load->model('misc');
			$tstat = $this->misc->load_task_info($gid, $tid);
			$lang = explode(',',strtolower($tstat->language));
			$lang[] = 'txt';
			foreach ($toSubmit as $file => &$property)
				$property->language = array_intersect($property->language,$lang);
		}

		if ($this->form_validation->run() == FALSE){
			$data = array(
				'pid' => $pid,
				'language' => $this->input->cookie('language'),
				'toSubmit' => $toSubmit
			);
			if ($cid > 0) $data['cid'] = $cid;
			if ($tid > 0) $data['tid'] = $tid;
			if ($gid > 0) $data['gid'] = $gid;
			$this->load->view('main/submit', $data);
			
		} else {
			$language = $this->input->post('cookie-language');
			$uid = $this->user->uid();
			if ($language && $language!='txt')
			{
				$this->input->set_cookie(array('name' => 'language', 'value' => $language, 'expire' => '10000000'));
				$this->user->save_language($uid, $language);
			}

			$data = array(
				'uid'	=>	$uid,
				'name'	=>	$this->user->username(),
				'pid'	=>	$this->input->post('pid', TRUE),
				'submitTime'	=>	date("Y-m-d H:i:s"),
				'pushTime' => date("Y-m-d H:i:s")
			);
			
			if ($this->input->post('cid') != '') $data['cid'] = $this->input->post('cid');
			if ($this->input->post('gid') != '') $data['gid'] = $this->input->post('gid');
			if ($this->input->post('tid') != '') $data['tid'] = $this->input->post('tid');			
			
			if (isset($data['tid'])) {
				$this->load->model('misc');
				if (!$this->misc->is_in_group($data['uid'],$data['gid'])) exit('you are not team member');
				$info = $this->misc->load_task_info($data['gid'], $data['tid']);
				if (strtotime($info->startTime) > time() || strtotime($info->endTime) < time()) exit('not yet');
				//unset($data['gid']);
			} elseif (isset($data['cid'])) {
				$this->load->model('contests');
				if (! $this->contests->is_valid($data['cid'])) exit('not valid');
				$info = $this->contests->load_contest_status($data['cid']);
				if (max(strtotime($info->startTime), strtotime($info->submitTime)) > time() || strtotime($info->endTime) < time()) exit('not yet');
				if ($info->isTemplate) {
					$info = $this->contests->load_template_contest_status($data['cid'], $data['uid']);
					if (!$info || max(strtotime($info->startTime), strtotime($info->submitTime)) > time() || strtotime($info->endTime) < time()) exit('not yet');
				}
			} else {
				$this->load->model('problems');
				if (! $this->problems->allow($data['pid'])) exit('hidden');
				$showed = $this->problems->is_showed($data['pid']);
				if ($showed == 0) $data['isShowed'] = 0;
			}

			$language = $this->input->post('language');
			$editor = (array)$this->input->post('texteditor',FALSE);
			foreach ($editor as &$code) $code = base64_decode($code);
			$upload = array('name'=>array());
			if (isset($_FILES['file'])) $upload = $_FILES['file'];
			$arg_lang = array();
			$toSubmitArr = (array)$toSubmit;
			foreach ($language as $file => $lang)
			{
				$file = basename($file);
				if (!preg_match('/^[A-Za-z0-9_.-]+$/', $file)) exit('bad filename');
				if (! in_array($lang, $toSubmitArr[$file]->language))
					exit('lang');
				$arg_lang[] = array('source' => $file, 'language' => $lang);
			}
			$data['langDetail'] = json_encode($arg_lang);
			
			$this->load->model('submission');
			$sid = $this->submission->save_submission($data);
			$front = intval($sid/10000);
			$back = $sid%10000;
			if (!mkdir($this->config->item('code_path')."$front/$back",0777,true))
				exit('error when mkdir');
			foreach ($language as $file => $lang)
			{
				$file = basename($file);
				if (!preg_match('/^[A-Za-z0-9_.-]+$/', $file)) exit('bad filename');
				$saveto = $this->config->item('code_path') . "$front/$back";
				if (isset($upload['name'][$file]))
				{
					if ($upload['error'][$file]>0) exit('upload error');
					if ($upload['size'][$file]>67108864) exit('too large');
					move_uploaded_file($upload['tmp_name'][$file], "$saveto/$file");
				}
				else
				{
					$handle = fopen("$saveto/$file", 'w');
					if (isset($editor[$file])) fwrite($handle, $editor[$file]);
					fclose($handle);
				}
				if ($lang == 'pascal')
				{
					$ret_code = 0;
					passthru("yast_gen_pas < $saveto/$file > $saveto/.ast", $ret_code);
					if ($ret_code) exec("rm $saveto/.ast");
				}
			}

			Resque::setBackend('127.0.0.1:6379');
			Resque::enqueue('default', 'myjob', array(
				'passwd' => $this->config->item('local_passwd'),
				'oj_name' => $this->config->item('oj_name'),
				'pid' => $pid,
				'sid' => $sid,
				'lang' => $data['langDetail'],
				'servers' => $this->config->item('servers'),
				'pushTime' => $data['pushTime']
			));
			
			$this->load->view('success');
		}
	}
	
	public function statistic($pid = 0, $page = 1){
		$this->load->model('problems');
		if ( ! $this->problems->is_showed($pid) && ! $this->user->is_admin() || ! $this->problems->allow($pid)) {
			$this->load->view('error', array('message' => 'You have NO priviledge to see the statistic.'));
			return;
		}
	
		$users_per_page = 20;
		
		$this->load->model('submission');
		$row_begin = ($page - 1) * $users_per_page;
		$count = $this->submission->statistic_count($pid);
		$data = $this->submission->load_statistic($pid, $row_begin, $users_per_page);
		foreach ($data as &$row) $this->submission->format_data($row);
		
		$this->load->library('pagination');
		$config['base_url'] = "#main/statistic/$pid/";
		$config['total_rows'] = $count;
		$config['per_page'] = $users_per_page;
		$config['cur_page'] = $page;
		$config['uri_segment'] = 4;
		$config['first_url'] = $config['base_url'] . '1';
		$this->pagination->initialize($config);
		
		$this->load->view('main/statistic', array('data' => $data, 'pid' => $pid));
	}

	public function status($page = 1){
		$submission_per_page = (int)$this->session->userdata('submission_per_page');
		session_write_close();
		if ( ! $submission_per_page) $submission_per_page = 20;
		
		$filter = (array)$this->input->get(NULL, TRUE);
		
		if ($this->input->get('export', TRUE) && (int)$this->user->uid() > 0){ /* oj_export_csv */
			$__me = $this->user->username();
			$__rows = $this->db->query('SELECT s.sid, s.pid, p.title, s.status, s.score, s.time, s.memory, s.language, s.codeLength, s.submitTime
				FROM Submission s LEFT JOIN ProblemSet p ON p.pid = s.pid
				WHERE s.uid = (SELECT uid FROM User WHERE name = ? LIMIT 1) ORDER BY s.sid DESC LIMIT 5000', array($__me))->result();
			header('Content-Type: text/csv; charset=utf-8');
			header('Content-Disposition: attachment; filename="my_submissions.csv"');
			echo "\xEF\xBB\xBF";
			echo "sid,pid,题目,结果,得分,耗时(ms),内存(KB),语言,代码长度,提交时间\n";
			foreach ($__rows as $__r){
				$__st = array(0 => 'AC', 1 => 'PE', 2 => 'WA', 3 => 'TLE', 4 => 'MLE', 5 => 'OLE', 6 => 'RE', 7 => 'CE', 8 => 'WA');
				echo $__r->sid . ',' . $__r->pid . ',"' . str_replace('"', "'", (string)$__r->title) . '",'
					. (isset($__st[(int)$__r->status]) ? $__st[(int)$__r->status] : 'S' . (int)$__r->status) . ','
					. (int)$__r->score . ',' . (int)$__r->time . ',' . (int)$__r->memory . ','
					. str_replace(',', ' ', (string)$__r->language) . ',' . (int)$__r->codeLength . ','
					. (string)$__r->submitTime . "\n";
			}
			return;
		}

		$this->load->model('problems');
		$this->load->model('submission');
		$row_begin = ($page - 1) * $submission_per_page;
		$count = $this->submission->count($filter);
		$data = $this->submission->load_status($row_begin, $submission_per_page, $filter);
		$this->submission->format_data($data);
		$__scMap = array(); $__uids = array();
		foreach ($data as $__r) $__uids[(int)$__r->uid] = (int)$__r->uid;
		if ($__uids){
			$__inq = implode(',', array_map('intval', array_keys($__uids)));
			foreach ($this->db->query("SELECT uid, solvedCount FROM User WHERE uid IN ($__inq)")->result() as $__u)
				$__scMap[(int)$__u->uid] = (int)$__u->solvedCount;
		}
		foreach ($data as $__r) $__r->solvedCount = isset($__scMap[(int)$__r->uid]) ? $__scMap[(int)$__r->uid] : 0;
		
		$this->load->library('pagination');
		$config['base_url'] = '#main/status/';
		$config['total_rows'] = $count;
		$config['per_page'] = $submission_per_page;
		$config['first_link'] = 'Top';
		$config['last_link'] = FALSE;
		$config['first_url'] = $config['base_url'] . '1';
		$this->pagination->initialize($config);

		$url = uri_string() . ($_SERVER['QUERY_STRING'] == '' ? '' : ('?' . $_SERVER['QUERY_STRING']));
		$filter = array_merge(array('status' => array(), 'languages' => array(), 'url' => $url), $filter);
		$__scRows = $this->db->query('SELECT status, COUNT(*) AS c FROM Submission GROUP BY status')->result();
		$statCounts = array('total' => 0, 'ac' => 0, 'wa' => 0, 'tle' => 0);
		foreach ($__scRows as $__sr){
			$statCounts['total'] += (int)$__sr->c;
			if ((int)$__sr->status === 0) $statCounts['ac'] += (int)$__sr->c;
			if ((int)$__sr->status === 2) $statCounts['wa'] += (int)$__sr->c;
			if ((int)$__sr->status === 6) $statCounts['tle'] += (int)$__sr->c;
		}
		$langCounts = array();
		foreach ($this->db->query('SELECT language, COUNT(*) AS c FROM Submission WHERE language IS NOT NULL AND LENGTH(language) > 0 GROUP BY language')->result() as $__lr)
			$langCounts[$__lr->language] = (int)$__lr->c;
		$this->load->view('main/status', array('data' => $data, 'filter' => $filter, 'me' => $this->user->username(), 'stat_counts' => $statCounts, 'lang_counts' => $langCounts));
	}
	
	public function submission_change_access($sid = 0){
		$this->load->model('submission');
		$this->load->model('user');
		
		if ($this->user->uid() == $this->submission->load_uid($sid) && $this->config->item('allow_normal_user_public') === true ||
			$this->user->is_admin() && $this->config->item('allow_normal_user_public') !== 'default_public')
			$this->submission->change_access($sid);
	}

	public function code($sid = 0){
		$this->load->model('submission');
		$data = $this->submission->load_code($sid);
		
		if ($data === FALSE)
			$this->load->view('error', array('message' => 'You have NO priviledge to see this code.'));
		else
		{
			$__r = $this->db->query('SELECT pid FROM Submission WHERE sid = ?', array((int)$sid))->row();
			$pid = $__r ? (int)$__r->pid : 0;
			$this->load->view('main/code', array("sid" => $sid, "data" => $data, "pid" => $pid));
		}
	}

	public function compare($sidA = 0, $sidB = 0){
		$this->load->model('submission');
		$a = $this->submission->load_code($sidA);
		$b = $this->submission->load_code($sidB);
		if ($a === FALSE || $b === FALSE){
			$this->load->view('error', array('message' => 'You have NO priviledge to see this code.'));
			return;
		}
		$ra = $this->db->query('SELECT sid, pid, status, submitTime FROM Submission WHERE sid = ?', array((int)$sidA))->row();
		$rb = $this->db->query('SELECT sid, pid, status, submitTime FROM Submission WHERE sid = ?', array((int)$sidB))->row();
		if (!$ra || !$rb || (int)$ra->pid !== (int)$rb->pid){
			$this->load->view('error', array('message' => '两次提交不属于同一道题，无法对比。'));
			return;
		}
		$nameA = ''; $contentA = '';
		foreach ($a as $k => $v){ $nameA = $k; $contentA = $v === null ? '' : (string)$v; break; }
		$nameB = ''; $contentB = '';
		foreach ($b as $k => $v){ $nameB = $k; $contentB = $v === null ? '' : (string)$v; break; }
		$linesA = explode("\n", str_replace("\r\n", "\n", $contentA));
		$linesB = explode("\n", str_replace("\r\n", "\n", $contentB));
		$rows = $this->_line_diff($linesA, $linesB);
		$this->load->view('main/compare', array(
			'ra' => $ra, 'rb' => $rb, 'pid' => (int)$ra->pid,
			'nameA' => $nameA, 'nameB' => $nameB, 'rows' => $rows
		));
	}

	private function _line_diff($a, $b){
		$n = count($a); $m = count($b);
		$dp = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
		for ($i = $n - 1; $i >= 0; $i--)
			for ($j = $m - 1; $j >= 0; $j--)
				$dp[$i][$j] = ($a[$i] === $b[$j])
					? $dp[$i + 1][$j + 1] + 1
					: max($dp[$i + 1][$j], $dp[$i][$j + 1]);
		$rows = array(); $i = 0; $j = 0;
		while ($i < $n && $j < $m){
			if ($a[$i] === $b[$j]){
				$rows[] = array('t' => 'eq', 'a' => $a[$i], 'b' => $b[$j]); $i++; $j++;
			} elseif ($dp[$i + 1][$j] >= $dp[$i][$j + 1]){
				$rows[] = array('t' => 'del', 'a' => $a[$i], 'b' => ''); $i++;
			} else {
				$rows[] = array('t' => 'add', 'a' => '', 'b' => $b[$j]); $j++;
			}
		}
		while ($i < $n){ $rows[] = array('t' => 'del', 'a' => $a[$i], 'b' => ''); $i++; }
		while ($j < $m){ $rows[] = array('t' => 'add', 'a' => '', 'b' => $b[$j]); $j++; }
		return $rows;
	}
	
	public function result($sid = 0){
		$this->load->model('submission');
		$this->load->model('problems');
		
		$data = $this->submission->load_result($sid);

		if ($data === FALSE)
			$this->load->view('error', array('message' => 'You have NO priviledge to see this result.'));
		else
		{
			$result = json_decode($data->result);

			if (!isset($result))
				$this->load->view('error', array('message' => 'No result avalible'));
			else
			if (isset($result->error))
				$this->load->view('error', array('message' => $result->error));
			else
			{
				$got = null;
				try {
					$got = $this->problems->load_dataconf($data->pid,true);
				} catch (MyException $e) {
					$this->load->view('error', array('message'=>$e->getMessage()));
					return;
				}	
				if (! $got) { $this->load->view('error', array('message' => 'No result available!')); return; }
				$group = json_decode($got->dataGroup);
				$filemode = json_decode($got->confCache);

				$this->load->view('main/result', array(
					'result' => $result,
					'pid' => $data->pid,
					'group' => $group,
					'filemode' => $filemode
				));
			}
		}
	}
	
	public function ranklist($page = 1, $order = 'ac'){
		$order = in_array($order, array('ac','solved','submit')) ? $order : 'ac';
		$__school = $this->input->get('school', TRUE);
		$__period = (int)$this->input->get('period', TRUE);
		$__name = trim((string)$this->input->get('name', TRUE));
		if (in_array($__period, array(1, 7, 30))){
			$__rows = $this->db->query(
				'SELECT s.uid, u.name, u.description,
				        COUNT(*) AS submitCount, COALESCE(SUM(s.status = 0), 0) AS acCount,
				        COUNT(DISTINCT CASE WHEN s.status = 0 THEN s.pid END) AS solvedCount
				 FROM Submission s LEFT JOIN User u ON u.uid = s.uid
				 WHERE s.submitTime >= DATE_SUB(NOW(), INTERVAL ' . $__period . ' DAY)
				 GROUP BY s.uid, u.name, u.description
				 ORDER BY acCount DESC, solvedCount DESC, submitCount DESC LIMIT 50')->result();
			$__i = 0;
			foreach ($__rows as $__r){
				$__r->rank = ++$__i;
				$__r->rate = ((int)$__r->submitCount > 0) ? number_format((int)$__r->solvedCount * 100 / (int)$__r->submitCount, 2) : '0.00';
			}
			$this->load->library('pagination');
			$config['base_url'] = '#main/ranklist/';
			$config['total_rows'] = count($__rows);
			$config['per_page'] = 50;
			$this->pagination->initialize($config);
			if ($__name !== ''){ $__rows = array_values(array_filter($__rows, function($r) use ($__name){ return stripos((string)$r->name, $__name) !== false; })); }
			$this->load->view('main/ranklist', array('data' => $__rows, 'checkin' => array(), 'order' => $order, 'my_uid' => (int)$this->user->uid(),
				'school' => '', 'schools' => array(), 'period' => $__period, 'name' => $__name));
			return;
		}
		$this->load->model('user');
		$checkinRows = $this->db->query(
			'SELECT s.uid, u.name, COUNT(DISTINCT DATE(s.submitTime)) AS days
			 FROM Submission s JOIN User u ON u.uid = s.uid
			 WHERE s.submitTime >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
			 GROUP BY s.uid, u.name ORDER BY days DESC, u.name ASC LIMIT 10')->result();
		$checkin = array();
		foreach ($checkinRows as $cr){
			$__dates = $this->db->query(
				'SELECT DISTINCT DATE(submitTime) AS d FROM Submission
				 WHERE uid = ? AND submitTime >= DATE_SUB(CURDATE(), INTERVAL 29 DAY)
				 ORDER BY d DESC', array($cr->uid))->result();
			$__set = array(); foreach ($__dates as $dv) $__set[$dv->d] = true;
			$__streak = 0; $__expect = date('Y-m-d');
			foreach ($__set as $__d => $__v){
				if ($__d == $__expect || ($__streak == 0 && $__d == date('Y-m-d', strtotime('-1 day')))){
					$__streak++; $__expect = date('Y-m-d', strtotime($__d . ' -1 day'));
				} else break;
			}
			$checkin[] = (object)array('uid' => (int)$cr->uid, 'name' => $cr->name, 'days' => (int)$cr->days, 'streak' => $__streak);
		}

		$users_per_page = 20;
		
		$this->load->model('user');
		$this->load->model('misc');
		
		$count = $this->user->count($__school);
		if ($count > 0 && ($count + $users_per_page - 1) / $users_per_page < $page)
			$page = ($count + $users_per_page - 1) / $users_per_page;
			
		$row_begin = ($page - 1) * $users_per_page;
		$data = $this->misc->load_ranklist($row_begin, $users_per_page, $order, $__school);
		if ($__name !== ''){ $data = array_values(array_filter($data, function($r) use ($__name){ return stripos((string)$r->name, $__name) !== false; })); }
		$rank = $row_begin;

		$aggMap = array();
		$aggRows = $this->db->query(
			'SELECT uid, COUNT(*) AS subs, COALESCE(SUM(status = 0), 0) AS acs,
			        COUNT(DISTINCT CASE WHEN status = 0 THEN pid END) AS solved
			 FROM Submission GROUP BY uid')->result();
		foreach ($aggRows as $a) $aggMap[(int)$a->uid] = $a;

		foreach ($data as $row){
			if (isset($aggMap[(int)$row->uid])){
				$row->submitCount = (int)$aggMap[(int)$row->uid]->subs;
				$row->solvedCount = (int)$aggMap[(int)$row->uid]->solved;
				$row->acCount = (int)$aggMap[(int)$row->uid]->acs;
			}
			$row->rank = ++$rank;
			$row->rate = 0.00;
			if ($row->submitCount > 0) $row->rate = $row->solvedCount / $row->submitCount * 100;
			$row->rate = number_format($row->rate, 2);
		}
		
		$this->load->library('pagination');
		$config['base_url'] = '#main/ranklist/';
		$config['total_rows'] = $count;
		$config['per_page'] = $users_per_page;
		$config['suffix'] = '/' . $order . ($__school ? '?school=' . urlencode($__school) : '');
		$config['first_url'] = $config['base_url'] . '1/' . $order;
		$this->pagination->initialize($config);

		$__schools = $this->db->query("SELECT School AS s, COUNT(*) AS c FROM User
			WHERE School IS NOT NULL AND School <> '' GROUP BY School ORDER BY c DESC LIMIT 50")->result();
		$this->load->view('main/ranklist', array('data' => $data, 'checkin' => $checkin, 'order' => $order, 'school' => $__school, 'schools' => $__schools, 'name' => $__name, 'my_uid' => (int)$this->user->uid()));
	}
	
	function addsolution($pid = 0) {
		if (! $pid) { $this->load->view('error', array('message' => 'Problem not available!')); return; }
		$this->load->model('misc');
		$this->load->model('problems');
		
		$is_accepted = $this->misc->is_accepted($this->user->uid(), $pid);

		if ($this->config->item('solution_upload_priviledge') === false) {
			$this->load->view('error', array('message' => lang('function_turned_off')));
			return;
		}

		if ($this->config->item('solution_upload_priviledge') === 'admin' && ! $this->user->is_admin()) {
			$this->load->view('error', array('message' => lang('error_admin_only')));
			return;
		}
		
		if ( !isset($_FILES['solution'])) return;
		if ($_FILES['solution']['error'] !== UPLOAD_ERR_OK) return;
		if ($_FILES['solution']['size'] > 16777216) return;
		
		$temp_file = $_FILES['solution']['tmp_name'];
		$target_path = $this->config->item('solution_path') . $pid . '/';
		if (! is_dir($target_path)) mkdir($target_path, 0777, true);
		$sanitized_filename = basename($this->security->sanitize_filename($_FILES['solution']['name']));
		if ($sanitized_filename === '') return;
		$target_file = $target_path . $sanitized_filename;
		
		if (file_exists($target_file)) return;
		
		if (! is_executable($temp_file)) {
			move_uploaded_file($temp_file, $target_file);
			$this->problems->add_solution($pid, $sanitized_filename);
			
			$this->load->view('success');
		}
	}
	
	function deletesolution($idSolution = null) {
		if ($idSolution === null || (string)$idSolution === '') { return; }
		$this->load->model('problems');
		
		if ($this->user->is_admin() || $this->problems->load_solution_uid($idSolution) == $this->user->uid()) {
			$this->problems->delete_solution($idSolution);
		}
	}

	function upd_bookmark($pid = null)
	{
		if ($pid === null || (string)$pid === '') { return; }
		$this->load->model('problems');
		$this->problems->update_bookmark($pid);
	}

	function all_tags()
	{
		$this->load->model('problems');
		echo json_encode($this->problems->load_tags());
	}

	function recentcontest() // don't move this to misc controller, because it calls misc model.
	{
		if ($this->config->item('fetch_contest_list') !== true)
			exit('');
		$this->load->model('misc');
		$data = $this->misc->load_recent_contest();
		if (!$data) return;
		$data = json_decode($data, true);
		foreach ($data as &$row)
			if (strpos($row['countDown'], ':') !== false)
				$row['countDown'] = gmdate('z \D\a\y\(\s\) H:i:s', strtotime($row['startTime'])-time());

		$this->load->view('main/recentcontest', array('data'=>$data));
	}
}

// End of file main.php
