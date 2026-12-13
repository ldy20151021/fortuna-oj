<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Contest extends MY_Controller {

	private function _redirect_page($method, $params = array()){
		if (method_exists($this, $method))
			return call_user_func_array(array($this, $method), $params);
		else
			show_404();
	}

	public function _remap($method, $params = array()){
		$this->load->model('user');
		$this->load->model('problems');
		$this->load->model('contests');
		
		if ($method == 'index'){
			$this->_redirect_page('index', $params);
			return;
		}
		if ($this->user->is_logged_in()){
			if (isset($params[0]) && $this->contests->is_valid($params[0])){
				if ($method != 'result' && $method != 'fullresult' && $method != 'reply' && $method != 'start'){
					$declaration_count = $this->contests->declaration_count($params[0]);
					$this->load->view('contest/navigation', array('cid' => $params[0], 'declaration_count' => $declaration_count));
				}
				$this->_redirect_page($method, $params);
			}else
				$this->load->view('error', array('message' => '<h5 class="alert">You are NOT participant of this contest</h5>'));
		}
		else
			$this->login();
	}
	
	public function index($page = 1){
		$contests_per_page = 20;
	
		$count = $this->contests->count();
		if ($count > 0 && ($count + $contests_per_page - 1) / $contests_per_page < $page)
			$page = ($count + $contests_per_page - 1) / $contests_per_page;
		$row_begin = ($page - 1) * $contests_per_page;
		$data = $this->contests->load_contests_list($row_begin, $contests_per_page);
		foreach ($data as $row){
			$startTime = strtotime($row->startTime);
			$endTime = strtotime($row->endTime);
			$now = strtotime('now');
			if ($now > $endTime) $row->status = '<span class="label label-success">Ended</span>';
			else if ($now < $startTime) $row->status = '<span class="label label-info">Scheduled</span>';
			else{
				$row->status = '<span class="label label-important">Running</span>';
				$row->running = TRUE;
			}
			
			$row->count = $this->contests->load_contest_teams_count($row->cid);
			$__uid = (int)$this->user->uid();
			$row->joined = 0;
			if ($__uid > 0 && ($this->db->query('SELECT 1 FROM Contest_has_User WHERE cid = ? AND uid = ? LIMIT 1', array((int)$row->cid, $__uid))->row()
				|| $this->db->query('SELECT 1 FROM Submission WHERE cid = ? AND uid = ? LIMIT 1', array((int)$row->cid, $__uid))->row()))
				$row->joined = 1;
		}

		$this->load->library('pagination');
		$config['base_url'] = '#contest/index/';
		$config['total_rows'] = $count;
		$config['per_page'] = $contests_per_page;
		$config['cur_page'] = $page;
		$config['first_url'] = $config['base_url'] . '1';
		$this->pagination->initialize($config);

		$this->load->view('contest/index', array('data' => $data));
	}

	public function home($cid){
		$data = $this->contests->load_contest_status($cid);
		$uid = $this->user->uid();

		if ($data == FALSE) {
			$this->load->view("error", array('message' => 'Contest NOT exist!'));
		} else {
			$custom = $this->contests->load_template_contest_status($cid, $uid);
			$my_subs = array(); $my_ac = 0;
			if ((int)$uid > 0){
				$my_subs = $this->db->query('SELECT s.sid, s.pid, s.status, s.score, s.language, s.time, s.submitTime, p.title
					FROM Submission s LEFT JOIN ProblemSet p ON p.pid = s.pid
					WHERE s.uid = ? AND s.cid = ? ORDER BY s.sid DESC LIMIT 50', array((int)$uid, (int)$cid))->result();
				$__acp = array();
				foreach ($my_subs as $__ms) if ((int)$__ms->status === 0) $__acp[(int)$__ms->pid] = 1;
				$my_ac = count($__acp);
			}
			$data->cpList = $this->db->query(
				'SELECT cp.id, cp.pid, cp.title, p.title AS ptitle
				 FROM Contest_has_ProblemSet cp LEFT JOIN ProblemSet p ON p.pid = cp.pid
				 WHERE cp.cid = ? ORDER BY cp.id', array((int)$cid))->result();
			$__pd = array();
			foreach ($this->db->query('SELECT pid, COUNT(*) AS c, COALESCE(SUM(status = 0),0) AS ac
				FROM Submission WHERE cid = ? GROUP BY pid', array((int)$cid))->result() as $__p1)
				$__pd[(int)$__p1->pid] = array('c' => (int)$__p1->c, 'ac' => (int)$__p1->ac);
			$__sch = $this->db->query("SELECT COALESCE(NULLIF(TRIM(u.School),''),'未填写') AS sch,
				COUNT(DISTINCT s.uid) AS c FROM Submission s JOIN User u ON u.uid = s.uid
				WHERE s.cid = ? GROUP BY sch ORDER BY c DESC LIMIT 8", array((int)$cid))->result();
			$__dd = array('easy' => array(), 'mid' => array(), 'hard' => array(), 'none' => array());
			foreach ($this->db->query('SELECT p.pid, p.title, p.solvedCount, p.submitCount
				FROM Contest_has_ProblemSet cp JOIN ProblemSet p ON p.pid = cp.pid WHERE cp.cid = ? ORDER BY cp.id',
				array((int)$cid))->result() as $__dpp){
				$__sc = (int)$__dpp->submitCount; $__so = (int)$__dpp->solvedCount;
				if ($__sc == 0) $__k = 'none';
				elseif ($__so / $__sc >= 0.5) $__k = 'easy';
				elseif ($__so / $__sc >= 0.2) $__k = 'mid';
				else $__k = 'hard';
				$__dd[$__k][] = $__dpp;
			}
			$__dist = array();
			foreach ($this->db->query('SELECT status, COUNT(*) AS c FROM Submission WHERE cid = ? GROUP BY status', array((int)$cid))->result() as $__d)
				$__dist[(int)$__d->status] = (int)$__d->c;
			$__part = 0; $__mytot = 0; $__myrank = 0;
			$acCnt = array();
		foreach ($this->db->query('SELECT pid, COUNT(DISTINCT uid) AS c FROM Submission
			WHERE cid = ? AND status = 0 GROUP BY pid', array($cid))->result() as $__ac1)
			$acCnt[(int)$__ac1->pid] = (int)$__ac1->c;
		if ($data->contestMode == 'ACM')
				$__rows = $this->db->query('SELECT uid, COUNT(DISTINCT CASE WHEN status = 0 THEN pid END) AS t
					FROM Submission WHERE cid = ? GROUP BY uid', array((int)$cid))->result();
			else
				$__rows = $this->db->query('SELECT uid, COALESCE(SUM(best),0) AS t FROM
					(SELECT uid, pid, MAX(score) AS best FROM Submission WHERE cid = ? GROUP BY uid, pid) x
					GROUP BY uid', array((int)$cid))->result();
			$__part = count($__rows);
			if ((int)$uid > 0){
				$__mine = 0; $__pos = 1;
				foreach ($__rows as $__r){
					if ((int)$__r->uid === (int)$uid) $__mine = (float)$__r->t;
				}
				if ($__mine > 0){
					foreach ($__rows as $__r) if ((float)$__r->t > $__mine) $__pos++;
					$__mytot = $__mine; $__myrank = $__pos;
				}
			}
			$this->load->view("contest/home", array('data' => $data, 'uid' => $uid, 'custom' => $custom, 'my_subs' => $my_subs, 'diff_dist' => $__dd, 'sch_dist' => $__sch, 'pid_dist' => $__pd, 'my_ac' => $my_ac, 'participants' => $__part, 'my_rank' => $__myrank, 'my_score' => $__mytot, 'status_dist' => $__dist));
		}
	}
	
	public function review($cid){
		$cid = (int)$cid;
		$data = $this->contests->load_contest_status($cid);
		if ($data == FALSE){ $this->load->view('error', array('message' => 'Contest NOT exist!')); return; }
		$uid = (int)$this->user->uid();
		$probs = $this->db->query(
			'SELECT cp.id, cp.pid, cp.title, p.title AS ptitle, p.solvedCount, p.submitCount
			 FROM Contest_has_ProblemSet cp LEFT JOIN ProblemSet p ON p.pid = cp.pid
			 WHERE cp.cid = ? ORDER BY cp.id', array($cid))->result();
		if ($uid > 0 && $this->input->get('export', TRUE)){ /* oj_review_csv */
			$__ex = $this->db->query('SELECT s.sid, s.pid, p.title, s.status, s.score, s.time, s.memory, s.language, s.submitTime
				FROM Submission s LEFT JOIN ProblemSet p ON p.pid = s.pid
				WHERE s.cid = ? AND s.uid = ? ORDER BY s.sid', array($cid, $uid))->result();
			header('Content-Type: text/csv; charset=utf-8');
			header('Content-Disposition: attachment; filename="contest_' . $cid . '_mine.csv"');
			echo "\xEF\xBB\xBF";
			echo "sid,pid,题目,结果,分数,耗时(ms),内存(KB),语言,提交时间\n";
			$__st = array(0 => 'AC', 1 => 'PE', 2 => 'WA', 3 => 'TLE', 4 => 'MLE', 5 => 'OLE', 6 => 'RE', 7 => 'CE', 8 => 'WA');
			foreach ($__ex as $__e){
				echo $__e->sid . ',' . $__e->pid . ',"' . str_replace('"', "'", (string)$__e->title) . '",'
					. (isset($__st[(int)$__e->status]) ? $__st[(int)$__e->status] : 'S' . (int)$__e->status) . ','
					. (int)$__e->score . ',' . (int)$__e->time . ',' . (int)$__e->memory . ','
					. str_replace(',', ' ', (string)$__e->language) . ',' . (string)$__e->submitTime . "\n";
			}
			exit;
		}
		$myBest = array(); $myTimeline = array();
		if ($uid > 0){
			foreach ($this->db->query(
				'SELECT pid, MAX(score) AS best, COUNT(*) AS cnt, SUM(status = 0) AS acs
				 FROM Submission WHERE cid = ? AND uid = ? GROUP BY pid', array($cid, $uid))->result() as $r)
				$myBest[(int)$r->pid] = $r;
			$myTimeline = $this->db->query(
				'SELECT s.sid, s.pid, s.status, s.score, s.time, s.submitTime, p.title
				 FROM Submission s LEFT JOIN ProblemSet p ON p.pid = s.pid
				 WHERE s.cid = ? AND s.uid = ? ORDER BY s.sid DESC LIMIT 20', array($cid, $uid))->result();
		}
		if ($data->contestMode == 'ACM')
			$rows = $this->db->query('SELECT uid, COUNT(DISTINCT CASE WHEN status = 0 THEN pid END) AS t
				FROM Submission WHERE cid = ? GROUP BY uid', array($cid))->result();
		else
			$rows = $this->db->query('SELECT uid, COALESCE(SUM(best),0) AS t FROM
				(SELECT uid, pid, MAX(score) AS best FROM Submission WHERE cid = ? GROUP BY uid, pid) x
				GROUP BY uid', array($cid))->result();
		usort($rows, function($a, $b){ return (float)$b->t - (float)$a->t; });
		$participants = count($rows);
		$acCnt = array();
		foreach ($this->db->query('SELECT pid, COUNT(DISTINCT uid) AS c FROM Submission
			WHERE cid = ? AND status = 0 GROUP BY pid', array($cid))->result() as $__acR)
			$acCnt[(int)$__acR->pid] = (int)$__acR->c;
		$myScore = 0; $myRank = 0;
		$__pos = 0;
		foreach ($rows as $r){
			$__pos++;
			if ((int)$r->uid === $uid){ $myScore = (float)$r->t; $myRank = $__pos; }
		}
		$top = array_slice($rows, 0, 10);
		foreach ($top as $i => $r){
			$u = $this->db->query('SELECT name, solvedCount FROM User WHERE uid = ?', array((int)$r->uid))->row();
			$r->rank = $i + 1;
			$r->name = $u ? $u->name : ('用户' . $r->uid);
			$r->solvedCount = $u ? (int)$u->solvedCount : 0;
		}
		$this->load->view('contest/review', array('data' => $data, 'probs' => $probs, 'my_best' => $myBest,
			'my_timeline' => $myTimeline, 'top' => $top, 'participants' => $participants,
			'my_score' => $myScore, 'my_rank' => $myRank, 'uid' => $uid, 'ac_cnt' => $acCnt));
	}

	public function problems($cid){
		if ($this->contests->is_template_contest($cid))
			$info = $this->contests->load_template_contest_status($cid, $this->user->uid());
		else
			$info = $this->contests->load_contest_status($cid);

		if ($info) {
			$data = $this->contests->load_contest_problemset($cid);
			foreach ($data as $row){
				$row->problem = $this->contests->load_contest_problem_name($row->pid);
				if ($row->title == '') $row->title = $row->problem->title;
				$row->statistic = $this->contests->load_contest_problem_statistic($cid, $row->pid);
				$row->my_status = 0; $row->my_score = NULL;
				$__u = (int)$this->user->uid();
				if ($__u > 0){
					$__q = $this->db->query(
						'SELECT COUNT(*) AS c, COALESCE(SUM(status = 0),0) AS acs, COALESCE(MAX(score),0) AS sc
						 FROM Submission WHERE uid = ? AND pid = ? AND cid = ?', array($__u, $row->pid, $cid))->row();
					if ($__q && (int)$__q->c > 0){
						$row->my_status = (int)$__q->acs > 0 ? 1 : 2;
						$row->my_score = (float)$__q->sc;
						if ($row->my_status == 1) $row->my_score = 100;
					}
				}
			}
		}


		if ($info == FALSE) {
			if ($this->contests->is_template_contest($cid))
				$this->load->view("information", array('data' => 'Contest NOT start!'));
			else
				$this->load->view("error", array('message' => 'Contest NOT exist!'));
		} else {
			if (strtotime($info->startTime) > strtotime('now') && !$this->user->is_admin()) {
				$this->load->view("information", array('data' => 'Contest NOT start!'));
			} else {
				$this->load->view("contest/problems", array('data' => $data, 'info' => $info, 'cid' => $cid));
			}
		}
	}

	public function status($cid, $page = 1){
		$submission_per_page = 20;
		
		$this->load->model('submission');
		$this->load->model('user');

		if ($this->contests->is_template_contest($cid))
			$info = $this->contests->load_template_contest_status($cid, $this->user->uid());
		else
			$info = $this->contests->load_contest_status($cid);

		if ($info != FALSE){
			$row_begin = ($page - 1) * $submission_per_page;
			$count = $this->contests->load_contest_submission_count($cid);
			$data = $this->contests->load_contest_submission($cid, $row_begin, $submission_per_page,
												$info->running, $this->user->username(), $this->user->is_admin());
			$this->submission->format_data($data);
			foreach ($data as $row)
				foreach ($info->problemset as $problem)
					if ($row->pid == $problem->pid){
						$row->id = $problem->id;
						break;
					}

			$this->load->library('pagination');
			$config['base_url'] = "#contest/status/$cid/";
			$config['total_rows'] = $count;
			$config['per_page'] = $submission_per_page;
			$config['uri_segment'] = 4;
			$config['first_url'] = $config['base_url'] . '1';
			$this->pagination->initialize($config);
		}

		if ($info == FALSE){
			$this->load->view("error", array('message' => 'Contest NOT exist!'));
		} else if  (strtotime($info->startTime) > strtotime('now') && ! $this->user->is_admin())
			$this->load->view("information", array('data' => 'Contest NOT start!'));
		else
			$this->load->view('contest/status', array('data' => $data, 'info' => $info, 'is_admin' => $this->user->is_admin()));
	}
	
	public function show($cid, $id = 0){
		$this->load->model('problems');

		if ($this->contests->is_template_contest($cid))
			$info = $this->contests->load_template_contest_status($cid, $this->user->uid());
		else
			$info = $this->contests->load_contest_status($cid);

		if ($info != FALSE){
			$pid = $this->contests->load_contest_pid($cid, $id);
			if ($pid != FALSE){
				$data = null;
				try {	
					$data = $this->problems->load_problem($pid);
				} catch (MyException $e) {
					$this->load->view('error', array('message'=>$e->getMessage()));
					return;
				}	
				if ($data != FALSE){
					// load the title of this problem from contest problemset
					$contest_problemset = $this->contests->load_contest_problemset($cid);
					foreach ($contest_problemset as $row)
						if ($row->pid == $pid){
							$data->title = $row->title;
							break;
						}
					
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
				}
				$data->id = $id;
				if ($info->contestMode == 'ACM') $data->id += 1000;
				if ($info->contestMode == 'OI' || $info->contestMode == 'OI Traditional') $data->id++;
				
				$this->contests->modify_problem($data, $cid);
			}
		}

		if ($info == FALSE || $pid == FALSE || $data == FALSE) {
			$this->load->view('error', array('message' => 'Problem not available!'));
		} else if  (strtotime($info->startTime) > strtotime('now') && ! $this->user->is_admin()) {
			$this->load->view("information", array('data' => 'Contest NOT start!'));
		} else {
			$data->my_stat = null;
			$__cu = (int)$this->user->uid();
			if ($__cu > 0)
				$data->my_stat = $this->db->query(
					'SELECT COUNT(*) AS subs, COALESCE(SUM(status = 0), 0) AS acs FROM Submission WHERE uid = ? AND pid = ? AND cid = ?',
					array($__cu, (int)$pid, (int)$cid))->row();
			$data->my_subs_c = array();
			if ($__cu > 0)
				$data->my_subs_c = $this->db->query(
					'SELECT sid, status, score, time, submitTime FROM Submission WHERE uid = ? AND pid = ? AND cid = ? ORDER BY sid DESC LIMIT 5',
					array($__cu, (int)$pid, (int)$cid))->result();
			$this->load->view('contest/show', array('data' => $data, 'info' => $info, 'cid' => $cid));
		}
	}
	
	public function standing($cid) {
		if ($this->contests->is_template_contest($cid))
			$info = $this->contests->load_template_contest_status($cid, $this->user->uid());
		else
			$info = $this->contests->load_contest_status($cid);

		if ($info != FALSE) {
			if ($info->contestMode == 'ACM')
				$data = $this->contests->load_contest_ranklist_ACM($cid);
			else if ($info->contestMode == 'OI' || $info->contestMode == 'OI Traditional')
				$data = $this->contests->load_contest_ranklist_OI($cid, $info);
		} else {
			$this->load->view("error", array('message' => 'Contest NOT start!'));
			return;
		}

		$est = $this->contests->load_estimate($cid);

		if  (strtotime($info->startTime) > strtotime('now') && !$this->user->is_admin())
			$this->load->view("information", array('data' => 'Contest NOT start!'));
		else $this->load->view('contest/standing', array('data' => $data, 'info' => $info, 'est' => $est, 'me' => $this->user->username()));
	}
	
	public function statistic($cid) {
		if ($this->contests->is_template_contest($cid))
			$info = $this->contests->load_template_contest_status($cid, $this->user->uid());
		else
			$info = $this->contests->load_contest_status($cid);

		if ($info != FALSE) {
			if ($info->contestMode == 'ACM')
				$data = $this->contests->load_contest_statistic_ACM($cid);
			else if ($info->contestMode == 'OI' || $info->contestMode == 'OI Traditional')
				$data = $this->contests->load_contest_statistic_OI($cid, $info);
		} else {
			$this->load->view("error", array('message' => 'Contest NOT start!'));
			return;
		}

		if  (strtotime($info->startTime) > strtotime('now') && !$this->user->is_admin())
			$this->load->view("information", array('data' => 'Contest NOT start!'));
		else $this->load->view('contest/standing', array('data' => $data, 'info' => $info, 'startTime' => $this->contests->load_contest_start_time($cid)));
	}
	
	public function declaration_list($cid){
		$info = $this->contests->load_contest_status($cid);
		$data = $this->contests->load_declaration_list($cid);
		foreach ($data as $row)
			$row->prob = $this->problems->load_title($row->pid);
		if ($info->contestMode == 'ACM'){
			foreach ($data as $row) $row->id += 1000;
		}
		
		if  (strtotime($info->startTime) > strtotime('now') && ! $this->user->is_admin())
			$this->load->view("information", array('data' => 'Contest NOT start!'));
		else
			$this->load->view('contest/declaration_list', array('data' => $data, 'cid' => $cid));
	}
	
	public function declaration($cid = 0, $id = 0){
		if ((int)$cid <= 0 || (int)$id <= 0){ $this->load->view('error', array('message' => 'Declaration NOT found!')); return; }
		$data = $this->contests->load_declaration($cid, $id);
		$this->load->view('contest/declaration', array('data' => $data));
	}

	public function add_declaration($cid)
	{
		$title = trim((string)$this->input->post('title'));
		$prob = $this->input->post('prob');
		$decl = trim((string)$this->input->post('declaration'));
		if ($title === '' || $decl === '') { $this->load->view('error', array('message' => '公告标题和内容不能为空')); return; }
		$pid = $this->contests->id_in_contest_to_pid($cid, $prob);
		$this->contests->add_declaration($cid, $pid, $title, $decl);
	}

	private function merge($a, $b) {
		if ($a == False) return $b;

		$data = array();
		foreach ($a as $row) {
			if (property_exists($row, 'penalty'))
				$row->penalty = '-';
			if (property_exists($row, 'rank'))
				$row->rank = '-';
			$data[$row->name] = $row;
		}

		foreach ($b as $row) {
			if (array_key_exists($row->name, $data)) {
				$data[$row->name]->score += $row->score;
				$data[$row->name]->attempt = $data[$row->name]->attempt + $row->attempt;
				$data[$row->name]->acList = $data[$row->name]->acList + $row->acList;
			} else {
				if (property_exists($row, 'penalty'))
					$row->penalty = '-';
				if (property_exists($row, 'rank'))
					$row->rank = '-';
				$data[$row->name] = $row;
			}
		}

		return $data;
	}
	
	public function result(){
		$cids = func_get_args();
		$infos = array();
		foreach ($cids as $cid) {
			$info = $this->contests->load_contest_status($cid);
			if (! $info) continue;
			if (count($infos) > 0 && $infos[0]->contestMode != $info->contestMode)
				$this->load->view("information", array('data' => 'Contest should be of the same mode!'));
			$infos[] = $info;
		}

		$info_all = (object) array(
						'startTime' => $infos[0]->startTime,
						'contestMode' => $infos[0]->contestMode,
						'problemset' => array());
		$data = False;
		foreach ($infos as $info) {
			if ($info->contestMode == 'ACM')
				$d = $this->contests->load_contest_ranklist_ACM($info->cid);
			else if ($info->contestMode == 'OI' || $info->contestMode == 'OI Traditional'){
				$d = $this->contests->load_contest_ranklist_OI($info->cid, $info);
			}
			$info_all->problemset = array_merge($info_all->problemset, $info->problemset);

			$data = $this->merge($data, $d);
		}
		$info = $info_all;
		
		if  (strtotime($info->startTime) > strtotime('now') && ! $this->user->is_admin())
			$this->load->view("information", array('data' => 'Contest NOT start!'));
		else if ($data == FALSE)
			$this->load->view("information", array('data' => 'No such result!'));
		else {
			header('Content-type:text/csv');
			header('Content-Disposition:attachment;filename=result.csv');
			$csv = $this->load->view('contest/result', array('data' => $data, 'info' => $info), true);
			echo chr(255). chr(254). iconv("UTF-8", "UTF-16LE//IGNORE", $csv);
		}
	}

	public function fullresult(){
		$cids = func_get_args();
		$infos = array();
		foreach ($cids as $cid) {
			$info = $this->contests->load_contest_status($cid);
			if (! $info) continue;
			if (count($infos) > 0 && $infos[0]->contestMode != $info->contestMode)
				$this->load->view("information", array('data' => 'Contest should be of the same mode!'));
			$infos[] = $info;
		}

		$info_all = (object) array(
						'startTime' => $infos[0]->startTime,
						'contestMode' => $infos[0]->contestMode,
						'problemset' => array());
		$data = False;
		foreach ($infos as $info) {
			if ($info->contestMode == 'ACM')
				$d = $this->contests->load_contest_statistic_ACM($info->cid);
			else if ($info->contestMode == 'OI' || $info->contestMode == 'OI Traditional'){
				$d = $this->contests->load_contest_statistic_OI($info->cid, $info);
			}
			$info_all->problemset = array_merge($info_all->problemset, $info->problemset);
			$data = $this->merge($data, $d);
		}
		$info = $info_all;
		
		if  (strtotime($info->startTime) > strtotime('now') && ! $this->user->is_admin())
			$this->load->view("information", array('data' => 'Contest NOT start!'));
		else if ($data == FALSE)
			$this->load->view("information", array('data' => 'No such result!'));
		else {
			header('Content-type:text/csv');
			header('Content-Disposition:attachment;filename=result.csv');
			$csv = $this->load->view('contest/result', array('data' => $data, 'info' => $info), true);
			echo chr(255). chr(254). iconv("UTF-8", "UTF-16LE//IGNORE", $csv);
		}
	}

	public function forum($cid)
	{
		$this->load->model('text');
		if (! $this->config->item('allow_forum'))
		{
			$this->load->view('error', array('message' => 'Forum has been shut off by administrator'));
			return;
		}
		$del = $this->input->get('del');
		$post = $this->input->get('post');
		$mdfy = $this->input->get('mdfy');
		$title = $this->text->bb2html($this->input->post('title'));
		$content = $this->text->bb2html($this->input->post('content'));
		if ($del)
			$this->contests->del_post($del);
		else if ($post)
		{
			if (!$content)
			{
				$this->load->view('error', array('message' => 'Cannot post an empty post'));
				return;
			}
			$this->contests->add_post($cid,$title,$content);
		} else if ($mdfy)
		{
			if (!$content)
			{
				$this->load->view('error', array('message' => 'Cannot post an empty post'));
				return;
			}
			$this->contests->modify_post($mdfy,$title,$content);
		}
		
		$data = $this->contests->load_forum($cid);
		$this->load->view('contest/forum', array('data' => $data));
	}

	public function reply($cid, $id, $to=-1)
	{
		$this->load->model('text');
		if ($to == -1) $to = $id;
		$to = ($to > 0) ? (int)$to : NULL;
		$del = $this->input->get('del');
		$post = $this->input->get('post');
		$mdfy = $this->input->get('mdfy');
		$content = $this->text->bb2html($this->input->post('content'));
		if ($del)
			$this->contests->del_post($del);
		else if ($post)
		{
			if (!$content)
			{
				$this->load->view('error', array('message' => 'Cannot post an empty post'));
				return;
			}
			$this->contests->add_post($cid,'',$content,$to);
		} else if ($mdfy)
		{
			if (!$content)
			{
				$this->load->view('error', array('message' => 'Cannot post an empty post'));
				return;
			}
			$this->contests->modify_post($mdfy,'',$content);
		}
		
		$data = $this->contests->load_reply($id);
		$this->load->view('contest/reply', array('data' => $data, 'id' => $id));
	}
	
	public function estimate($cid = 0, $pid = 0, $score = 0)
	{
		if (! $cid || ! $pid) { $this->load->view('error', array('message' => 'Missing contest or problem.')); return; }
		$this->contests->upd_estimate($cid, $pid, $score);
		$this->load->view('success');
	}

	public function start($cid)
	{
		if ($this->contests->start_contest($cid, $this->user->uid())) {
			$this->load->view('success');
			return;
		}
		$this->load->view('error', array('message' => "Can't start contest!"));
	}
}
