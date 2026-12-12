<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

class Task extends MY_Controller {

	private function _redirect_page($method, $params = array()){
		if (method_exists($this, $method)){
			call_user_func_array(array($this, $method), $params);
		}else
			show_404();
	}

	public function _remap($method, $params = array()){
		$this->load->model('user');
		$this->load->model('misc');
		
		if ($this->user->is_logged_in())
			$this->_redirect_page($method, $params);
		else
			$this->login();
	}

	public function task_list(){
		$uid = $this->user->uid();
		
		$groups = $this->misc->load_groups($uid);
		$data = $this->user->load_user_groups($uid, $groups);
		$submissions = $this->misc->load_tasks_submissions($uid);
		$acSet = array();
		foreach ($this->db->query('SELECT DISTINCT pid FROM Submission WHERE uid = ? AND status = 0', array($uid))->result() as $__ac)
			$acSet[(int)$__ac->pid] = 1;
		foreach ($data as $group){
			$group->tasks = $this->misc->load_group_tasks($group->gid);
			foreach ($group->tasks as $task)
				foreach ($task->problems as $problem)
					if (isset($submissions[$task->tid][$problem->pid])) $problem->status = $submissions[$task->tid][$problem->pid];
			$group->probTotal = 0; $group->probSolved = 0;
			$group->taskTotal = count($group->tasks); $group->taskDone = 0;
			foreach ($group->tasks as $task){
				$__allok = count($task->problems) > 0;
				foreach ($task->problems as $problem){
					$group->probTotal++;
					if (isset($acSet[(int)$problem->pid])){
						$group->probSolved++;
					} else {
						$__allok = false;
					}
				}
				if ($__allok) $group->taskDone++;
			}
			$group->percent = $group->probTotal > 0 ? round($group->probSolved * 100 / $group->probTotal) : 0;
		}
		
		$this->load->view('task/task_list', array('data' => $data));
	}
	
	public function show($pid = 0, $gid = 0, $tid = 0){
		$this->load->model('problems');
		$this->load->model('misc');

		if (! $this->misc->is_in_group($this->user->uid(), $gid)) {
			$this->load->view('error', array('message' => 'You are not in this group!'));
			return;
		}
		
		$data = null;
		try { 	
			$data = $this->problems->load_problem($pid);
		} catch (MyException $e) {
			$this->load->view('error', array('message'=>$e->getMessage()));
			return;
		}	
		if ($data != FALSE) {
			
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
		$data->tid = $tid;
		$data->gid = $gid;

		$endTime = $this->misc->load_task_info($gid, $tid)->endTime;
		$data->timeout = strtotime($endTime) < time();

		if ($data == FALSE)
			$this->load->view('error', array('message' => 'Problem not available!'));
		else
			$this->load->view('task/show', array(
				'data' => $data,
				'noSubmit' => $this->problems->no_submit($pid)
			));
	}

	function statistic($gid = null, $tid = null) {
		if ($gid === null || $tid === null || (string)$gid === '' || (string)$tid === '') { show_404(); return; }
		$data = $this->misc->load_task_statistic($gid, $tid);
		$problems = $this->misc->load_task_problems($tid);
		$info = $this->misc->load_task_info($gid, $tid);
		
		$this->load->view('task/statistic', array('data' => $data, 'info' => $info, 'problems' => $problems));
	}
}
