<?php if ( ! defined('BASEPATH')) exit('No direct script access allowed');

/**
 * 社区模块：讨论区 / 聊天室 / 题解 / 站内信
 * 路由形如 #community/forum、#community/chat、#community/solutions、#community/messages
 */
class Community extends MY_Controller {

	public function __construct(){
		parent::__construct();
		$this->load->model('user');
		$this->load->database();
	}

	private function _uid(){
		return $this->user->is_logged_in() ? (int)$this->user->uid() : 0;
	}

	private function _need_login(){
		if ($this->user->is_logged_in()) return TRUE;
		echo '<div class="well" style="text-align:center"><h4>请先登录</h4>'
			.'<p>讨论区、聊天室和站内信需要登录后才能使用。</p>'
			.'<a class="btn btn-primary" href="#main/login" onclick="return load_page(\'main/login\')">去登录</a></div>';
		return FALSE;
	}

	public function index(){
		$this->forum();
	}

	public function reset_avatar(){
		if (!$this->user->is_logged_in()){ echo json_encode(array('ok'=>0,'msg'=>'请先登录')); return; }
		$this->db->query('UPDATE User SET avatar=NULL WHERE uid=?', array((int)$this->user->uid()));
		echo json_encode(array('ok'=>1));
	}

	/* 未读站内信数量（导航红点轮询用） */
	public function unread_count(){
		$uid = $this->_uid();
		$n = 0;
		if ($uid) $n = (int)$this->db->query('SELECT COUNT(*) AS c FROM Mail WHERE to_uid=? AND isRead=0', array($uid))->row()->c;
		header('Content-Type: application/json');
		echo json_encode(array('n'=>$n));
	}

	/* 头像上传（仅本人） */
	public function upload_avatar(){
		if (!$this->user->is_logged_in()){ echo json_encode(array('ok'=>0,'msg'=>'请先登录')); return; }
		$uid = (int)$this->user->uid();
		if (empty($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK){
			echo json_encode(array('ok'=>0,'msg'=>'没有收到文件或上传失败')); return;
		}
		$f = $_FILES['avatar'];
		if ($f['size'] > 2 * 1024 * 1024){ echo json_encode(array('ok'=>0,'msg'=>'图片不能超过 2MB')); return; }
		$info = @getimagesize($f['tmp_name']);
		if (!$info){ echo json_encode(array('ok'=>0,'msg'=>'不是有效的图片')); return; }
		$map = array(IMAGETYPE_PNG=>'png', IMAGETYPE_JPEG=>'jpg', IMAGETYPE_GIF=>'gif', IMAGETYPE_WEBP=>'webp');
		if (!isset($map[$info[2]])){ echo json_encode(array('ok'=>0,'msg'=>'仅支持 PNG/JPG/GIF/WEBP')); return; }
		$dir = FCPATH . 'uploads/avatars';
		if (!is_dir($dir)) @mkdir($dir, 0775, true);
		$name = $uid . '_' . time() . '.' . $map[$info[2]];
		if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $name)){
			echo json_encode(array('ok'=>0,'msg'=>'保存失败，请检查目录权限')); return;
		}
		$this->db->query('UPDATE User SET avatar=? WHERE uid=?', array('uploads/avatars/' . $name, $uid));
		echo json_encode(array('ok'=>1,'url'=>'uploads/avatars/' . $name));
	}

	/* ---------------- 个人中心 ---------------- */

	private static function _verdict($status){
		$map = array(-4 => 'Output Not Found', -3 => 'PAC', -2 => 'Running', -1 => 'Pending',
			0 => 'AC', 1 => 'PE', 2 => 'WA', 3 => 'Checker Error', 4 => 'OLE',
			5 => 'MLE', 6 => 'TLE', 7 => 'RE', 8 => 'CE', 9 => 'Internal Error');
		$s = (int)$status;
		return isset($map[$s]) ? $map[$s] : ('Status '.$s);
	}

	public function profile($uid = 0){
		if (!$this->_need_login()) return;
		$uid = (int)$uid;
		if ($uid <= 0) $uid = $this->_uid();
		$user = $this->db->query(
			'SELECT uid, name, `School`, email, description, submitCount, solvedCount, acCount,
			        registrationTime, priviledge, avatar FROM User WHERE uid = ?', array($uid))->row();
		if (!$user){ echo '<div class="alert alert-error">用户不存在。</div>'; return; }

		$subs = $this->db->query(
			'SELECT s.sid, s.pid, s.status, s.score, s.submitTime, p.title
			 FROM Submission s LEFT JOIN ProblemSet p ON p.pid = s.pid
			 WHERE s.uid = ? ORDER BY s.sid DESC LIMIT 20', array($uid))->result();
		foreach ($subs as $s) $s->verdict = self::_verdict($s->status);

		$topics = $this->db->query(
			'SELECT idPost, title, pid, postTime FROM Board
			 WHERE uid = ? AND replyTo = 0 ORDER BY idPost DESC LIMIT 20', array($uid))->result();
		$sols = $this->db->query(
			'SELECT idPost, title, pid, postTime FROM Board
			 WHERE uid = ? AND pid > 0 AND replyTo = 0 ORDER BY idPost DESC LIMIT 20', array($uid))->result();
		$unread = (int)$this->db->query('SELECT COUNT(*) AS c FROM Mail WHERE to_uid = ? AND isRead = 0', array($uid))->row()->c;
		$agg = $this->db->query(
			'SELECT COUNT(*) AS subs, SUM(status = 0) AS acs, COUNT(DISTINCT CASE WHEN status = 0 THEN pid END) AS solved
			 FROM Submission WHERE uid = ?', array($uid))->row();
		$user->submitCount = (int)$agg->subs;
		$user->acCount = (int)$agg->acs;
		$user->solvedCount = (int)$agg->solved;

		$activeDays = $this->db->query(
			'SELECT DATE(submitTime) AS d FROM Submission
			 WHERE uid = ? AND submitTime >= DATE_SUB(NOW(), INTERVAL 30 DAY)
			 GROUP BY DATE(submitTime) ORDER BY d DESC', array($uid))->result();
		$streak = 0; $expect = date('Y-m-d');
		foreach ($activeDays as $d){
			if ($d->d == $expect || ($streak == 0 && $d->d == date('Y-m-d', strtotime('-1 day')))){
				$streak++; $expect = date('Y-m-d', strtotime($d->d . ' -1 day'));
			} else break;
		}

		$ac30 = array();
		foreach ($this->db->query('SELECT DATE(submitTime) AS d, COUNT(DISTINCT pid) AS c FROM Submission WHERE uid = ? AND status = 0 AND submitTime >= DATE_SUB(NOW(), INTERVAL 30 DAY) GROUP BY DATE(submitTime)', array($uid))->result() as $__r){
			$ac30[$__r->d] = (int)$__r->c;
		}
		$__maxStreak = 0; $__cur = 0; $__prev = null;
		foreach (array_reverse($activeDays) as $__ad){
			$__dd = $__ad->d;
			if ($__prev !== null && strtotime($__prev . ' +1 day') === strtotime($__dd)) $__cur++;
			else $__cur = 1;
			if ($__cur > $__maxStreak) $__maxStreak = $__cur;
			$__prev = $__dd;
		}

		$recentAC = $this->db->query(
			'SELECT s.pid, p.title, MAX(s.submitTime) AS acTime
			 FROM Submission s LEFT JOIN ProblemSet p ON p.pid = s.pid
			 WHERE s.uid = ? AND s.status = 0 GROUP BY s.pid, p.title
			 ORDER BY acTime DESC LIMIT 12', array($uid))->result();
		$acSeg = array('luogu' => 0, 'qing' => 0, 'other' => 0);
		foreach ($this->db->query('SELECT DISTINCT pid FROM Submission WHERE uid = ? AND status = 0', array($uid))->result() as $__sp){
			$__p70 = (int)$__sp->pid;
			if ($__p70 >= 1001 && $__p70 <= 1200) $acSeg['luogu']++;
			elseif ($__p70 >= 5001) $acSeg['qing']++;
			else $acSeg['other']++;
		}

		$my_contests = $this->db->query(
			'SELECT c.cid, c.title, c.contestMode, c.startTime, c.endTime,
			        (SELECT COUNT(*) FROM Submission s2 WHERE s2.uid = ? AND s2.cid = c.cid) AS subs,
			        (SELECT COUNT(DISTINCT s3.pid) FROM Submission s3 WHERE s3.uid = ? AND s3.cid = c.cid AND s3.status = 0) AS solved
			 FROM Contest c
			 WHERE c.cid IN (SELECT cid FROM Submission WHERE uid = ? AND cid IS NOT NULL
			                 UNION SELECT cid FROM Contest_has_User WHERE uid = ?)
			 ORDER BY c.startTime DESC LIMIT 10', array($uid, $uid, $uid, $uid))->result();

		$replies = $this->db->query(
			'SELECT b.idPost, b.replyTo, b.content, b.postTime, t.title AS topicTitle
			 FROM Board b LEFT JOIN Board t ON t.idPost = b.replyTo
			 WHERE b.uid = ? AND b.replyTo > 0 ORDER BY b.idPost DESC LIMIT 20', array($uid))->result();
		$pstat = $this->db->query(
			'SELECT (SELECT COUNT(*) FROM Board WHERE uid = ? AND replyTo = 0) AS topics,
			        (SELECT COUNT(*) FROM Board WHERE uid = ? AND replyTo > 0) AS replies,
			        (SELECT COALESCE(SUM(likes), 0) FROM Board WHERE uid = ?) AS likes',
			array($uid, $uid, $uid))->row();

		$bookmarks = $this->db->query(
			'SELECT b.pid, b.note, b.starred, b.list_name, p.title FROM Bookmark b JOIN ProblemSet p ON p.pid = b.pid
			 WHERE b.uid = ? AND (b.starred = 1 OR (b.note IS NOT NULL AND b.note <> \'\')) ORDER BY b.pid DESC LIMIT 60', array($uid))->result();

		$monthAC = array();
		foreach ($this->db->query("SELECT DATE(submitTime) AS d, COUNT(*) AS c FROM Submission
			WHERE uid = ? AND status = 0 AND DATE_FORMAT(submitTime, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')
			GROUP BY d", array($uid))->result() as $__ma)
			$monthAC[$__ma->d] = (int)$__ma->c;
		$months = $this->db->query("SELECT DATE_FORMAT(submitTime, '%Y-%m') AS m, COUNT(*) AS c,
			COALESCE(SUM(status = 0),0) AS ac FROM Submission
			WHERE uid = ? AND submitTime >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
			GROUP BY m ORDER BY m", array($uid))->result();
		$recentSeq = $this->db->query('SELECT sid, pid, status, submitTime FROM Submission WHERE uid = ? ORDER BY sid DESC LIMIT 10',
			array($uid))->result(); /* recent_seq */
		$langRows = $this->db->query('SELECT language, COUNT(*) AS c FROM Submission WHERE uid = ? AND language IS NOT NULL AND LENGTH(language) > 0 GROUP BY language ORDER BY c DESC LIMIT 6', array($uid))->result();
		$__school = $this->db->query('SELECT School FROM User WHERE uid = ?', array($uid))->row();
		$schoolMates = array();
		if ($__school && trim((string)$__school->School) !== ''){
			$__rawMates = $this->db->query('SELECT uid, name, solvedCount FROM User WHERE School = ? AND uid <> ? ORDER BY solvedCount DESC LIMIT 12',
				array($__school->School, $uid))->result();
			foreach ($__rawMates as $__rm) $schoolMates[] = $__rm; /* schoolMates */
		}
		$diffBands = array('easy' => 0, 'mid' => 0, 'hard' => 0);
		foreach ($this->db->query('SELECT CASE WHEN p.submitCount = 0 THEN 0
				WHEN p.solvedCount / p.submitCount >= 0.5 THEN 1
				WHEN p.solvedCount / p.submitCount >= 0.2 THEN 2 ELSE 3 END AS b, COUNT(DISTINCT s.pid) AS c
			 FROM Submission s JOIN ProblemSet p ON p.pid = s.pid
			 WHERE s.uid = ? AND s.status = 0 GROUP BY b', array($uid))->result() as $__db){
			if ((int)$__db->b === 1) $diffBands['easy'] = (int)$__db->c;
			else if ((int)$__db->b === 2) $diffBands['mid'] = (int)$__db->c;
			else if ((int)$__db->b === 3) $diffBands['hard'] = (int)$__db->c;
		}
		$hourPref = array_fill(0, 8, 0);
		foreach ($this->db->query('SELECT HOUR(submitTime) AS h, COUNT(*) AS c FROM Submission
			WHERE uid = ? AND submitTime >= DATE_SUB(NOW(), INTERVAL 180 DAY) GROUP BY h', array($uid))->result() as $__hp)
			$hourPref[(int)floor((int)$__hp->h / 3)] += (int)$__hp->c; /* hourPref */
		$heat = array();
		$heatRows = $this->db->query(
			'SELECT DATE(submitTime) AS d, COUNT(*) AS c FROM Submission
			 WHERE uid = ? AND submitTime >= DATE_SUB(CURDATE(), INTERVAL 83 DAY)
			 GROUP BY DATE(submitTime)', array($uid))->result();
		foreach ($heatRows as $hrow) $heat[$hrow->d] = (int)$hrow->c;

		$__me = (int)$this->_uid();
		if ($__me > 0 && $__me !== $uid)
			$this->db->query('INSERT INTO ProfileVisit (uid, visitor, visitTime) VALUES (?, ?, NOW())
				ON DUPLICATE KEY UPDATE visitTime = NOW()', array($uid, $__me));
		$visitors = $this->db->query(
			'SELECT v.visitor, v.visitTime, u.name, u.solvedCount FROM ProfileVisit v LEFT JOIN User u ON u.uid = v.visitor
			 WHERE v.uid = ? ORDER BY v.visitTime DESC LIMIT 8', array($uid))->result();
		$visitorTotal = (int)$this->db->query('SELECT COUNT(*) AS c FROM ProfileVisit WHERE uid = ?', array($uid))->row()->c;

		$is_following = false;
		if ($__me > 0 && $__me !== $uid)
			$is_following = (bool)$this->db->query('SELECT 1 FROM Follow WHERE follower = ? AND followee = ?', array($__me, $uid))->row();
		$is_friend = false;
		if ($is_following)
			$is_friend = (bool)$this->db->query('SELECT 1 FROM Follow WHERE follower = ? AND followee = ?', array($uid, $__me))->row();
		$followees = $this->db->query(
			'SELECT f.followee AS uid, u.name, u.solvedCount FROM Follow f LEFT JOIN User u ON u.uid = f.followee
			 WHERE f.follower = ? ORDER BY f.createTime DESC LIMIT 30', array($uid))->result();
		$followers = $this->db->query(
			'SELECT f.follower AS uid, u.name, u.solvedCount FROM Follow f LEFT JOIN User u ON u.uid = f.follower
			 WHERE f.followee = ? ORDER BY f.createTime DESC LIMIT 30', array($uid))->result();
		$followeeTotal = (int)$this->db->query('SELECT COUNT(*) AS c FROM Follow WHERE follower = ?', array($uid))->row()->c;
		$followerTotal = (int)$this->db->query('SELECT COUNT(*) AS c FROM Follow WHERE followee = ?', array($uid))->row()->c;
		$__followeeIds = array();
		foreach ($followees as $__fe) $__followeeIds[(int)$__fe->uid] = 1;
		$__followerIds = array();
		foreach ($followers as $__fr) $__followerIds[(int)$__fr->uid] = 1;
		foreach ($followees as $__fe) $__fe->is_friend = isset($__followerIds[(int)$__fe->uid]);
		foreach ($followers as $__fr) $__fr->is_friend = isset($__followeeIds[(int)$__fr->uid]);

		$likedPosts = $this->db->query(
			'SELECT b.idPost, b.title, b.postTime FROM BoardLike l JOIN Board b ON b.idPost = l.idPost
			 WHERE l.uid = ? ORDER BY b.idPost DESC LIMIT 6', array($uid))->result();
		$mySubs = array();
		if ($uid === (int)$this->_uid() && $uid > 0)
			$mySubs = $this->db->query('SELECT b.idPost, b.title, b.postTime, b.isSolved FROM BoardSub bs
				JOIN Board b ON b.idPost = bs.idPost WHERE bs.uid = ? ORDER BY bs.createTime DESC LIMIT 8',
				array($uid))->result();
		$combat = array('n' => 0, 'subs' => 0, 'solved' => 0);
		foreach ($my_contests as $__mc){
			$combat['n']++;
			$combat['subs'] += (int)$__mc->subs;
			$combat['solved'] += (int)$__mc->solved;
		}
		$likedSols = $this->db->query('SELECT b.idPost, b.title, b.pid, b.likes FROM BoardLike l
			JOIN Board b ON b.idPost = l.idPost WHERE l.uid = ? AND b.pid > 0 ORDER BY b.idPost DESC LIMIT 6',
			array($uid))->result();
		$__myWatches = array();
		if ($uid === (int)$this->_uid() && $uid > 0)
			$__myWatches = $this->db->query('SELECT idWatch, keyword FROM BoardWatch WHERE uid = ? ORDER BY idWatch DESC',
				array($uid))->result();
		$__groups = array();
		foreach ($this->db->query('SELECT gid, name FROM `Group` ORDER BY gid')->result() as $__g){
			$__g->total = (int)$this->db->query(
				'SELECT COUNT(*) AS c FROM Group_has_Task gt JOIN Task_has_ProblemSet tp ON tp.tid = gt.tid
				 WHERE gt.gid = ?', array((int)$__g->gid))->row()->c;
			$__g->done = (int)$this->db->query(
				'SELECT COUNT(DISTINCT tp.pid) AS c FROM Group_has_Task gt
				 JOIN Task_has_ProblemSet tp ON tp.tid = gt.tid
				 JOIN Submission s ON s.pid = tp.pid AND s.status = 0 AND s.uid = ?
				 WHERE gt.gid = ?', array($uid, (int)$__g->gid))->row()->c;
			if ($__g->total > 0) $__groups[] = $__g;
		}
		$this->load->view('community/profile', array(
			'user' => $user, 'subs' => $subs, 'topics' => $topics, 'sols' => $sols,
			'recent_ac' => $recentAC, 'ac_seg' => $acSeg, 'bookmarks' => $bookmarks, 'heat' => $heat, 'months' => $months, 'month_ac' => $monthAC, 'hour_pref' => $hourPref, 'recent_seq' => $recentSeq, 'school_mates' => $schoolMates, 'langs' => $langRows, 'diff_bands' => $diffBands, 'my_school' => ($__school ? $__school->School : ''),
			'active_days' => count($activeDays), 'ac30' => $ac30, 'streak' => $streak, 'max_streak' => $__maxStreak,
			'unread' => $unread, 'is_admin' => $this->user->is_admin(), 'is_self' => ($uid === (int)$this->_uid()),
			'replies' => $replies, 'pstat' => $pstat, 'my_contests' => $my_contests, 'visitors' => $visitors, 'visitor_total' => $visitorTotal,
			'groups' => $__groups,
			'my_watches' => $__myWatches,
			'liked_posts' => $likedPosts, 'my_subs' => $mySubs, 'liked_sols' => $likedSols, 'combat' => $combat,
			'is_following' => $is_following, 'is_friend' => $is_friend, 'followees' => $followees, 'followers' => $followers,
			'followee_total' => $followeeTotal, 'follower_total' => $followerTotal, 'me' => $__me,
		));
	}

	public function follow($followee = 0)
	{
		if (!$this->_need_login()) return;
		$me = (int)$this->_uid();
		$followee = (int)$followee;
		if ($followee <= 0 || $followee === $me){ echo json_encode(array('ok' => 0, 'msg' => '参数错误')); return; }
		$exists = $this->db->query('SELECT uid FROM User WHERE uid = ?', array($followee))->row();
		if (!$exists){ echo json_encode(array('ok' => 0, 'msg' => '用户不存在')); return; }
		$row = $this->db->query('SELECT 1 FROM Follow WHERE follower = ? AND followee = ?', array($me, $followee))->row();
		if ($row){
			$this->db->query('DELETE FROM Follow WHERE follower = ? AND followee = ?', array($me, $followee));
			$following = false;
		} else {
			$this->db->query('INSERT INTO Follow (follower, followee, createTime) VALUES (?, ?, NOW())', array($me, $followee));
			$following = true;
		}
		echo json_encode(array('ok' => 1, 'following' => $following));
	}

	/* 我的好友：双向互相关注的用户，由现有 Follow 派生，不单独建表；$gid>0 时按好友分组过滤（#218） */
	public function friends($gid = 0)
	{
		if (!$this->_need_login()) return;
		$me = (int)$this->_uid();
		$gid = max(0, (int)$gid);
		$rows = $this->db->query(
			'SELECT u.uid, u.name, u.solvedCount, u.description,
			        (SELECT 1 FROM Chat c WHERE c.uid = u.uid AND c.postTime >= DATE_SUB(NOW(), INTERVAL 10 MINUTE) LIMIT 1) AS online
			 FROM Follow f1
			 JOIN Follow f2 ON f2.follower = f1.followee AND f2.followee = f1.follower
			 JOIN User u ON u.uid = f1.followee
			 WHERE f1.follower = ?
			 ORDER BY u.solvedCount DESC, u.uid ASC LIMIT 100', array($me))->result();

		$groups = $this->db->query('SELECT fid, name FROM FriendGroup WHERE owner = ? ORDER BY fid ASC', array($me))->result();
		$groupMembers = array();
		foreach ($groups as $__g){
			$groupMembers[(int)$__g->fid] = array();
			foreach ($this->db->query('SELECT member FROM FriendGroupMember WHERE fid = ?', array((int)$__g->fid))->result() as $__m)
				$groupMembers[(int)$__g->fid][] = (int)$__m->member;
		}
		$friendGroups = array();
		foreach ($groupMembers as $__fid => $__ms){
			foreach ($__ms as $__u) $friendGroups[(int)$__u][] = (int)$__fid;
		}
		foreach ($rows as $__r)
			$__r->group_ids = isset($friendGroups[(int)$__r->uid]) ? $friendGroups[(int)$__r->uid] : array();

		if ($gid > 0){
			$rows = array_values(array_filter($rows, function($__r) use ($gid){
				return in_array($gid, array_map('intval', (array)$__r->group_ids), true);
			}));
		}

		$this->load->view('community/friends', array('rows' => $rows, 'total' => count($rows), 'groups' => $groups, 'group_members' => $groupMembers, 'active_gid' => $gid));
	}

	/* 关注动态：聚合我关注用户的最近 AC 提交、题解、讨论帖与比赛事件（#210/#211/#212/#215/#216/#217/#219） */
	public function feed($page = 1, $type = '', $range = ''){
		if (!$this->_need_login()) return;
		$me = (int)$this->_uid();
		$page = max(1, (int)$page);
		$per = 20;
		$__typeAllowed = array('', 'ac', 'solution', 'topic', 'contest');
		$type = in_array($type, $__typeAllowed, true) ? $type : '';
		$__rangeAllowed = array('', '7', '30');
		$range = in_array($range, $__rangeAllowed, true) ? $range : '';
		$uid = max(0, (int)$this->input->get('uid', TRUE));
		$followees = $this->db->query('SELECT followee AS uid FROM Follow WHERE follower = ?', array($me))->result();
		$ids = array();
		foreach ($followees as $f) $ids[] = (int)$f->uid;
		$rows = array();
		if (!empty($ids)){
			$in = implode(',', array_fill(0, count($ids), '?'));
			foreach ($this->db->query(
				"SELECT s.pid, s.submitTime, p.title, u.uid, u.name, u.solvedCount
				 FROM Submission s LEFT JOIN ProblemSet p ON p.pid = s.pid LEFT JOIN User u ON u.uid = s.uid
				 WHERE s.status = 0 AND s.uid IN ($in) ORDER BY s.sid DESC LIMIT 50", $ids)->result() as $r)
				$rows[] = (object)array('kind' => 'ac', 'time' => $r->submitTime, 'uid' => (int)$r->uid,
					'uname' => $r->name, 'pid' => (int)$r->pid, 'title' => $r->title, 'solved' => (int)$r->solvedCount, 'idPost' => 0);
			foreach ($this->db->query(
				"SELECT b.idPost, b.pid, b.title, b.postTime, u.uid, u.name, u.solvedCount
				 FROM Board b LEFT JOIN User u ON u.uid = b.uid
				 WHERE b.pid > 0 AND b.replyTo = 0 AND b.uid IN ($in) ORDER BY b.idPost DESC LIMIT 30", $ids)->result() as $r)
				$rows[] = (object)array('kind' => 'solution', 'time' => $r->postTime, 'uid' => (int)$r->uid,
					'uname' => $r->name, 'pid' => (int)$r->pid, 'title' => $r->title, 'solved' => (int)$r->solvedCount, 'idPost' => (int)$r->idPost);
			foreach ($this->db->query(
				"SELECT b.idPost, b.title, b.postTime, u.uid, u.name, u.solvedCount
				 FROM Board b LEFT JOIN User u ON u.uid = b.uid
				 WHERE b.replyTo = 0 AND (b.pid IS NULL OR b.pid = 0) AND b.uid IN ($in) ORDER BY b.idPost DESC LIMIT 30", $ids)->result() as $r)
				$rows[] = (object)array('kind' => 'topic', 'time' => $r->postTime, 'uid' => (int)$r->uid,
					'uname' => $r->name, 'pid' => 0, 'title' => $r->title, 'solved' => (int)$r->solvedCount, 'idPost' => (int)$r->idPost);
			foreach ($this->db->query(
				"SELECT c.cid, c.title, s.uid, u.name, u.solvedCount,
				        MAX(s.submitTime) AS lastTime,
				        COUNT(DISTINCT CASE WHEN s.status = 0 THEN s.pid END) AS contestSolved
				 FROM Submission s JOIN Contest c ON c.cid = s.cid
				 LEFT JOIN User u ON u.uid = s.uid
				 WHERE s.cid IS NOT NULL AND c.isShowed = 1 AND COALESCE(c.private, 0) = 0
				   AND s.uid IN ($in)
				 GROUP BY c.cid, c.title, s.uid, u.uid, u.name, u.solvedCount
				 ORDER BY lastTime DESC LIMIT 30", $ids)->result() as $r)
				$rows[] = (object)array('kind' => 'contest', 'time' => $r->lastTime, 'uid' => (int)$r->uid,
					'uname' => $r->name, 'pid' => 0, 'title' => $r->title, 'solved' => (int)$r->solvedCount,
					'idPost' => (int)$r->cid, 'extra' => (int)$r->contestSolved);
			usort($rows, function($a, $b){ return strtotime($b->time) - strtotime($a->time); });
		}
		$total = count($rows);
		if ($range !== ''){
			$__cut = strtotime('-' . $range . ' days');
			$rows = array_values(array_filter($rows, function($r) use ($__cut){ return strtotime((string)$r->time) >= $__cut; }));
		}
		if ($type !== ''){
			$rows = array_values(array_filter($rows, function($r) use ($type){ return $r->kind === $type; }));
			$total = count($rows);
		}
		if ($uid > 0){
			$rows = array_values(array_filter($rows, function($r) use ($uid){ return (int)$r->uid === $uid; }));
			$total = count($rows);
		}
		$pages = max(1, (int)ceil($total / $per));
		if ($page > $pages) $page = $pages;
		$rows = array_slice($rows, ($page - 1) * $per, $per);
		$authorName = '';
		if ($uid > 0){
			$__au = $this->db->query('SELECT name FROM User WHERE uid = ?', array($uid))->row();
			$authorName = $__au ? (string)$__au->name : ('uid' . $uid);
		}
		$this->load->view('community/feed', array('rows' => $rows, 'total' => $total, 'followed' => count($ids), 'page' => $page, 'per' => $per, 'pages' => $pages, 'type' => $type, 'range' => $range, 'author_uid' => $uid, 'author_name' => $authorName));
	}

	/* ---------------- 好友分组（#207） ---------------- */

	public function friend_groups(){
		if (!$this->_need_login()) return;
		$me = (int)$this->_uid();
		$rows = $this->db->query(
			'SELECT g.fid, g.name, g.createTime, COUNT(m.member) AS members
			 FROM FriendGroup g LEFT JOIN FriendGroupMember m ON m.fid = g.fid
			 WHERE g.owner = ? GROUP BY g.fid, g.name, g.createTime ORDER BY g.fid ASC', array($me))->result();
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array('ok' => 1, 'groups' => $rows));
	}

	public function friend_group_create(){
		if (!$this->_need_login()) return;
		$me = (int)$this->_uid();
		$name = trim((string)$this->input->post('name', TRUE));
		if ($name === ''){ echo json_encode(array('ok' => 0, 'msg' => '分组名称不能为空')); return; }
		if (mb_strlen($name) > 32) $name = mb_substr($name, 0, 32);
		$n = (int)$this->db->query('SELECT COUNT(*) AS c FROM FriendGroup WHERE owner = ?', array($me))->row()->c;
		if ($n >= 10){ echo json_encode(array('ok' => 0, 'msg' => '最多创建 10 个分组')); return; }
		$this->db->query('INSERT INTO FriendGroup (owner, name, createTime) VALUES (?, ?, NOW())', array($me, $name));
		echo json_encode(array('ok' => 1, 'fid' => (int)$this->db->insert_id(), 'name' => $name));
	}

	public function friend_group_delete($fid = 0){
		if (!$this->_need_login()) return;
		$me = (int)$this->_uid(); $fid = (int)$fid;
		$row = $this->db->query('SELECT fid FROM FriendGroup WHERE fid = ? AND owner = ?', array($fid, $me))->row();
		if (!$row){ echo json_encode(array('ok' => 0, 'msg' => '分组不存在')); return; }
		$this->db->query('DELETE FROM FriendGroupMember WHERE fid = ?', array($fid));
		$this->db->query('DELETE FROM FriendGroup WHERE fid = ?', array($fid));
		echo json_encode(array('ok' => 1));
	}

	public function friend_group_member_add($fid = 0){
		if (!$this->_need_login()) return;
		$me = (int)$this->_uid(); $fid = (int)$fid; $member = (int)$this->input->post('member', TRUE);
		if ($member <= 0){ echo json_encode(array('ok' => 0, 'msg' => '参数错误')); return; }
		$grp = $this->db->query('SELECT fid FROM FriendGroup WHERE fid = ? AND owner = ?', array($fid, $me))->row();
		if (!$grp){ echo json_encode(array('ok' => 0, 'msg' => '分组不存在')); return; }
		$u = $this->db->query('SELECT uid FROM User WHERE uid = ?', array($member))->row();
		if (!$u){ echo json_encode(array('ok' => 0, 'msg' => '用户不存在')); return; }
		$followed = $this->db->query('SELECT 1 FROM Follow WHERE follower = ? AND followee = ?', array($me, $member))->row();
		if (!$followed){ echo json_encode(array('ok' => 0, 'msg' => '只能添加已关注的用户')); return; }
		$this->db->query('INSERT IGNORE INTO FriendGroupMember (fid, member, createTime) VALUES (?, ?, NOW())', array($fid, $member));
		echo json_encode(array('ok' => 1));
	}

	public function friend_group_member_remove($fid = 0){
		if (!$this->_need_login()) return;
		$me = (int)$this->_uid(); $fid = (int)$fid; $member = (int)$this->input->post('member', TRUE);
		$grp = $this->db->query('SELECT fid FROM FriendGroup WHERE fid = ? AND owner = ?', array($fid, $me))->row();
		if (!$grp){ echo json_encode(array('ok' => 0, 'msg' => '分组不存在')); return; }
		$this->db->query('DELETE FROM FriendGroupMember WHERE fid = ? AND member = ?', array($fid, $member));
		echo json_encode(array('ok' => 1));
	}

	public function friend_group_rename($fid = 0){
		if (!$this->_need_login()) return;
		$me = (int)$this->_uid(); $fid = (int)$fid;
		$grp = $this->db->query('SELECT fid FROM FriendGroup WHERE fid = ? AND owner = ?', array($fid, $me))->row();
		if (!$grp){ echo json_encode(array('ok' => 0, 'msg' => '分组不存在')); return; }
		$name = trim((string)$this->input->post('name', TRUE));
		if ($name === ''){ echo json_encode(array('ok' => 0, 'msg' => '分组名称不能为空')); return; }
		if (mb_strlen($name) > 32) $name = mb_substr($name, 0, 32);
		$this->db->query('UPDATE FriendGroup SET name = ? WHERE fid = ?', array($name, $fid));
		echo json_encode(array('ok' => 1));
	}


	/* ---------------- 全站搜索 ---------------- */

	public function searchall($q = ''){
		$q = trim(rawurldecode($q));
		$problems = array(); $threads = array(); $sols = array(); $users = array(); $contestHits = array();
		if ($q !== ''){
			$like = $this->db->escape_like_str($q);
			$problems = $this->db->query(
				"SELECT pid, title, solvedCount, submitCount FROM ProblemSet
				 WHERE isShowed = 1 AND title LIKE '%$like%' ORDER BY pid LIMIT 30")->result();
			$threads = $this->db->query(
				"SELECT idPost, title, pid, uid, postTime, (SELECT COUNT(*) FROM Board r WHERE r.replyTo = b.idPost) AS replies
				 FROM Board b WHERE replyTo = 0 AND pid IS NULL AND (title LIKE '%$like%' OR content LIKE '%$like%')
				 ORDER BY idPost DESC LIMIT 30")->result();
			$sols = $this->db->query(
				"SELECT idPost, title, pid, uid, postTime FROM Board
				 WHERE replyTo = 0 AND pid > 0 AND (title LIKE '%$like%' OR content LIKE '%$like%')
				 ORDER BY idPost DESC LIMIT 30")->result();
			$contestHits = $this->db->query(
				"SELECT cid, title, startTime, endTime, contestMode FROM Contest
				 WHERE title LIKE '%$like%' ORDER BY startTime DESC LIMIT 10")->result();
			$users = $this->db->query(
				"SELECT uid, name, `School`, solvedCount, submitCount FROM User
				 WHERE name LIKE '%$like%' OR `School` LIKE '%$like%' ORDER BY solvedCount DESC LIMIT 20")->result();
		}
		$this->load->view('community/search', array(
			'q' => $q, 'problems' => $problems, 'threads' => $threads, 'sols' => $sols, 'users' => $users, 'contest_hits' => $contestHits,
		));
	}

	/* ---------------- 个性签名 ---------------- */

	public function update_profile(){
		if (!$this->_need_login()) return;
		$desc = trim((string)$this->input->post('description', TRUE));
		if (mb_strlen($desc) > 200) $desc = mb_substr($desc, 0, 200);
		$this->db->query('UPDATE User SET description = ? WHERE uid = ?', array($desc, $this->_uid()));
		echo '<div class="alert alert-success">签名已保存。</div>';
		echo '<script>setTimeout(function(){ load_page(\'community/profile\') }, 500)</script>';
	}

	/* ---------------- 点赞 ---------------- */

	public function like_post($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id; $uid = $this->_uid();
		$post = $this->db->query('SELECT idPost FROM Board WHERE idPost = ?', array($id))->row();
		if (!$post){ echo '0'; return; }
		$has = $this->db->query('SELECT 1 FROM BoardLike WHERE idPost = ? AND uid = ?', array($id, $uid))->row();
		if ($has){
			$this->db->query('DELETE FROM BoardLike WHERE idPost = ? AND uid = ?', array($id, $uid));
			$this->db->query('UPDATE Board SET likes = GREATEST(likes - 1, 0) WHERE idPost = ?', array($id));
		} else {
			$this->db->query('INSERT IGNORE INTO BoardLike (idPost, uid) VALUES (?, ?)', array($id, $uid));
			$this->db->query('UPDATE Board SET likes = likes + 1 WHERE idPost = ?', array($id));
		}
		$row = $this->db->query('SELECT likes FROM Board WHERE idPost = ?', array($id))->row();
		echo (int)$row->likes;
	}

	public function board_close($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id;
		$t = $this->db->query('SELECT uid, isClosed FROM Board WHERE idPost = ?', array($id))->row();
		if (!$t){ echo json_encode(array('ok' => 0)); return; }
		if ((int)$t->uid !== (int)$this->_uid() && (int)$this->_uid() !== 1){
			echo json_encode(array('ok' => 0, 'msg' => '只有作者或管理员能关闭回复')); return;
		}
		$nv = (int)$t->isClosed ? 0 : 1;
		$this->db->query('UPDATE Board SET isClosed = ? WHERE idPost = ?', array($nv, $id));
		echo json_encode(array('ok' => 1, 'closed' => $nv));
	}

	public function board_move($id = 0){
		if (!$this->_need_login()) return;
		if ((int)$this->_uid() !== 1){ echo json_encode(array('ok' => 0, 'msg' => '只有管理员能修改关联题目')); return; }
		$id = (int)$id;
		$pid = (int)$this->input->post('pid', TRUE);
		if ($pid > 0){
			$p = $this->db->query('SELECT title FROM ProblemSet WHERE pid = ?', array($pid))->row();
			if (!$p){ echo json_encode(array('ok' => 0, 'msg' => '题目 ' . $pid . ' 不存在')); return; }
			$this->db->query('UPDATE Board SET pid = ? WHERE idPost = ?', array($pid, $id));
			echo json_encode(array('ok' => 1, 'pid' => $pid, 'title' => $p->title));
		} else {
			$this->db->query('UPDATE Board SET pid = NULL WHERE idPost = ?', array($id));
			echo json_encode(array('ok' => 1, 'pid' => 0, 'title' => ''));
		}
	}

	public function board_elite($id = 0){
		if (!$this->_need_login()) return;
		if ((int)$this->_uid() !== 1){ echo json_encode(array('ok' => 0, 'msg' => '只有管理员能加精')); return; }
		$id = (int)$id;
		$cur = $this->db->query('SELECT isElite FROM Board WHERE idPost = ?', array($id))->row();
		if (!$cur){ echo json_encode(array('ok' => 0)); return; }
		$nv = (int)$cur->isElite ? 0 : 1;
		$this->db->query('UPDATE Board SET isElite = ? WHERE idPost = ?', array($nv, $id));
		echo json_encode(array('ok' => 1, 'elite' => $nv));
	}

	public function mail_trash_empty(){
		if (!$this->_need_login()) return;
		$this->db->query('DELETE FROM Mail WHERE to_uid = ? AND deleted = 1', array((int)$this->_uid()));
		echo 'ok';
	}

	public function mail_restore($id = 0){
		if (!$this->_need_login()) return;
		$this->db->query('UPDATE Mail SET deleted = 0 WHERE idMail = ? AND to_uid = ?', array((int)$id, (int)$this->_uid()));
		echo 'ok';
	}

	public function mail_star($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id;
		$r = $this->db->query('SELECT starred FROM Mail WHERE idMail = ? AND to_uid = ?', array($id, (int)$this->_uid()))->row();
		if (!$r){ echo json_encode(array('ok' => 0)); return; }
		$nv = (int)$r->starred ? 0 : 1;
		$this->db->query('UPDATE Mail SET starred = ? WHERE idMail = ?', array($nv, $id));
		echo json_encode(array('ok' => 1, 'starred' => $nv));
	}

	public function mail_read($id = 0){
		if (!$this->_need_login()) return;
		$this->db->query('UPDATE Mail SET isRead = 1, readTime = NOW() WHERE idMail = ? AND to_uid = ?',
			array((int)$id, (int)$this->_uid()));
		echo 'ok';
	}

	public function mail_readall(){
		if (!$this->_need_login()) return;
		$this->db->query('UPDATE Mail SET isRead = 1, readTime = NOW() WHERE to_uid = ? AND isRead = 0', array($this->_uid()));
		echo json_encode(array('ok' => 1));
	}

	public function board_sub($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id;
		$exists = $this->db->query('SELECT idPost FROM Board WHERE idPost = ?', array($id))->row();
		if (!$exists){ echo json_encode(array('ok'=>0,'msg'=>'帖子不存在')); return; }
		$has = $this->db->query('SELECT 1 FROM BoardSub WHERE idPost = ? AND uid = ?', array($id, $this->_uid()))->row();
		if ($has){
			$this->db->query('DELETE FROM BoardSub WHERE idPost = ? AND uid = ?', array($id, $this->_uid()));
			echo json_encode(array('ok'=>1, 'sub'=>0));
		} else {
			$this->db->query('INSERT IGNORE INTO BoardSub (idPost, uid, createTime) VALUES (?, ?, NOW())', array($id, $this->_uid()));
			echo json_encode(array('ok'=>1, 'sub'=>1));
		}
	}

	public function board_solve($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id; $uid = $this->_uid();
		$post = $this->db->query('SELECT idPost, uid, isSolved FROM Board WHERE idPost = ?', array($id))->row();
		if (!$post){ echo json_encode(array('ok'=>0,'msg'=>'帖子不存在')); return; }
		if ((int)$post->uid !== $uid && !$this->user->is_admin()){ echo json_encode(array('ok'=>0,'msg'=>'只有作者或管理员可标记')); return; }
		$new = ((int)$post->isSolved === 1) ? 0 : 1;
		$this->db->query('UPDATE Board SET isSolved = ? WHERE idPost = ?', array($new, $id));
		echo json_encode(array('ok'=>1, 'solved'=>$new));
	}

	public function board_fav($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id; $uid = $this->_uid();
		$post = $this->db->query('SELECT idPost FROM Board WHERE idPost = ?', array($id))->row();
		if (!$post){ echo json_encode(array('ok'=>0,'msg'=>'帖子不存在')); return; }
		$has = $this->db->query('SELECT 1 FROM BoardFav WHERE idPost = ? AND uid = ?', array($id, $uid))->row();
		if ($has){
			$this->db->query('DELETE FROM BoardFav WHERE idPost = ? AND uid = ?', array($id, $uid));
			$fav = 0;
		} else {
			$this->db->query('INSERT IGNORE INTO BoardFav (idPost, uid) VALUES (?, ?)', array($id, $uid));
			$fav = 1;
		}
		$__fc = (int)$this->db->query('SELECT COUNT(*) AS c FROM BoardFav WHERE idPost = ?', array($id))->row()->c;
		echo json_encode(array('ok'=>1,'fav'=>$fav,'count'=>$__fc));
	}

	public function my_favs(){
		if (!$this->_need_login()) return;
		$uid = $this->_uid();
		$rows = $this->db->query(
			'SELECT b.*, u.name, p.title AS ptitle, (SELECT COUNT(*) FROM Board r WHERE r.replyTo = b.idPost) AS replies
			 FROM BoardFav f JOIN Board b ON b.idPost = f.idPost
			 LEFT JOIN User u ON u.uid = b.uid LEFT JOIN ProblemSet p ON p.pid = b.pid
			 WHERE f.uid = ? ORDER BY b.idPost DESC LIMIT 100', array($uid))->result();
		$this->load->view('community/my_favs', array('rows' => $rows));
	}

	/* ---------------- 讨论区 ---------------- */

	public function forum($page = 1, $order = 'new'){
		$page = max(1, (int)$page);
		$__orders = array('new' => 'b.isPinned DESC, b.idPost DESC', 'replies' => 'b.isPinned DESC, replies DESC, b.idPost DESC', 'views' => 'b.isPinned DESC, b.views DESC, b.idPost DESC');
		$__orders['hot'] = 'b.isPinned DESC, (b.views + 3 * (SELECT COUNT(*) FROM Board rh WHERE rh.replyTo = b.idPost) + 2 * b.likes) DESC, b.idPost DESC'; /* oj_hotorder */
		$__orders['fav'] = 'b.isPinned DESC, (SELECT COUNT(*) FROM BoardFav f2 WHERE f2.idPost = b.idPost) DESC, b.idPost DESC'; /* oj_favorder */
		$__orders['like'] = 'b.isPinned DESC, b.likes DESC, b.idPost DESC'; /* oj_likeorder */
		$__orders['last'] = 'b.isPinned DESC, COALESCE((SELECT MAX(rh2.postTime) FROM Board rh2 WHERE rh2.replyTo = b.idPost), b.postTime) DESC, b.idPost DESC'; /* oj_lastorder */
		$order = isset($__orders[$order]) ? $order : 'new';
		$__ob = $__orders[$order];
		$per = 20;
		$off = ($page - 1) * $per;
		$__mine_only = $this->input->get('mine', TRUE);
		$__w = 'b.replyTo = 0';
		$__params = array();
		$__pid = (int)$this->input->get('pid', TRUE);
		$__tag = trim((string)$this->input->get('tag', TRUE));
		if ($__tag !== '')
			$__w .= ' AND b.idPost IN (SELECT idPost FROM BoardTag WHERE tag = ' . $this->db->escape($__tag) . ')';
		if ($__pid > 0)
			$__w .= ' AND b.pid = ' . $__pid;
		$__author = trim((string)$this->input->get('author', TRUE));
		if ($__author !== '')
			$__w .= ' AND b.uid IN (SELECT au.uid FROM User au WHERE au.name = ' . $this->db->escape($__author) . ')'; /* oj_author */
		if ($this->input->get('closed', TRUE)) /* oj_closed */
			$__w .= ' AND b.isClosed = 1';
		if ($this->input->get('elite', TRUE)) /* oj_elite */
			$__w .= ' AND b.isElite = 1';
		if ($this->input->get('solved', TRUE)) /* oj_solved */
			$__w .= ' AND b.isSolved = 1';
		if ($this->input->get('none', TRUE)) /* oj_none */
			$__w .= ' AND (SELECT COUNT(*) FROM Board r4 WHERE r4.replyTo = b.idPost) = 0';
		if ($__mine_only && $this->_uid() > 0)
		{
			$__w .= ' AND (b.uid = ? OR EXISTS (SELECT 1 FROM Board r2 WHERE r2.replyTo = b.idPost AND r2.uid = ?))';
			$__params[] = $this->_uid();
			$__params[] = $this->_uid();
		}
		$notice = $this->db->query('SELECT noticeBoard FROM Miscellaneousness LIMIT 1')->row();
		$topics = $this->db->query(
			'SELECT b.idPost, b.title, b.postTime, b.pid, b.views, b.isPinned, b.isSolved, b.isElite, b.isClosed, u.uid, u.name, u.solvedCount,
			        (SELECT COUNT(*) FROM Board r WHERE r.replyTo = b.idPost) AS replies,
			        (SELECT COUNT(*) FROM BoardFav f WHERE f.idPost = b.idPost) AS favs, /* oj_favs */
		        (SELECT ru.name FROM Board rr LEFT JOIN User ru ON ru.uid = rr.uid WHERE rr.replyTo = b.idPost ORDER BY rr.idPost DESC LIMIT 1) AS last_name
			 FROM Board b LEFT JOIN User u ON u.uid = b.uid
			 WHERE ' . $__w . ' ORDER BY ' . $__ob . ' LIMIT ? OFFSET ?',
			array_merge($__params, array($per, $off))
		)->result();
		$cnt = $this->db->query('SELECT COUNT(*) AS c FROM Board b WHERE ' . $__w, $__params)->row()->c;
		$__mine = array(); $__mineCnt = 0;
		if ($this->_uid() > 0){
			$__u = $this->_uid();
			foreach ($this->db->query('SELECT idPost FROM Board WHERE uid = ? AND replyTo = 0 UNION SELECT replyTo AS idPost FROM Board WHERE uid = ? AND replyTo > 0', array($__u, $__u))->result() as $__m)
				$__mine[(int)$__m->idPost] = 1;
			$__mineCnt = (int)$this->db->query('SELECT COUNT(*) AS c FROM Board b WHERE b.replyTo = 0 AND (b.uid = ? OR EXISTS (SELECT 1 FROM Board r WHERE r.replyTo = b.idPost AND r.uid = ?))', array($__u, $__u))->row()->c;
		}
		$__tags = array();
		$__tp = array();
		foreach ($topics as $__t) $__tp[] = (int)$__t->idPost;
		if (!empty($__tp))
			foreach ($this->db->query('SELECT idPost, tag FROM BoardTag WHERE idPost IN (' . implode(',', $__tp) . ')')->result() as $__tr)
				$__tags[(int)$__tr->idPost][] = $__tr->tag;
		$tagCloud = $this->db->query('SELECT tag, COUNT(*) AS c FROM BoardTag GROUP BY tag ORDER BY c DESC LIMIT 20')->result();
		$weekHot = $this->db->query('SELECT b.idPost, b.title, b.views, b.postTime
			FROM Board b WHERE b.replyTo = 0 AND b.postTime >= DATE_SUB(NOW(), INTERVAL 7 DAY)
			ORDER BY b.views DESC LIMIT 5')->result();
		$latestReplies = $this->db->query(
			'SELECT r.idPost, r.replyTo, r.postTime, u.name, t.title AS topicTitle
			 FROM Board r LEFT JOIN User u ON u.uid = r.uid LEFT JOIN Board t ON t.idPost = r.replyTo
			 WHERE r.replyTo > 0 ORDER BY r.idPost DESC LIMIT 8')->result();
		$activeUsers = $this->db->query('SELECT u.uid, u.name, COUNT(*) AS c FROM Board b
			JOIN User u ON u.uid = b.uid WHERE b.postTime >= DATE_SUB(NOW(), INTERVAL 7 DAY)
			GROUP BY u.uid, u.name ORDER BY c DESC LIMIT 8')->result();
		$__watches = array();
		if ($this->_uid() > 0)
			$__watches = $this->db->query('SELECT idWatch, keyword FROM BoardWatch WHERE uid = ? ORDER BY idWatch DESC LIMIT 10',
				array($this->_uid()))->result();
		$this->load->view('community/forum', array(
			'watches' => $__watches,
			'active_users' => $activeUsers,
			'mine' => $__mine, 'mineCnt' => $__mineCnt, 'mine_only' => (int)$__mine_only, 'filter_pid' => $__pid, 'tags' => $__tags, 'filter_tag' => $__tag, 'tag_cloud' => $tagCloud, 'week_hot' => $weekHot, 'filter_author' => $__author, 'latest_replies' => $latestReplies,
			'topics' => $topics, 'page' => $page, 'total' => (int)$cnt, 'per' => $per, 'order' => $order,
			'notice' => isset($notice->noticeBoard) ? $notice->noticeBoard : '',
			'logged_in' => $this->user->is_logged_in(),
			'is_admin' => $this->user->is_admin(),
		));
	}

	public function search(){
		$q = trim((string)$this->input->post('q', TRUE));
		if ($q === ''){
			echo '<div class="alert">请输入关键词。</div>';
			return;
		}
		$like = '%' . $q . '%';
		$rows = $this->db->query(
			'SELECT b.idPost, b.title, b.postTime, b.pid, u.uid, u.name,
			        (SELECT COUNT(*) FROM Board r WHERE r.replyTo = b.idPost) AS replies
			 FROM Board b LEFT JOIN User u ON u.uid = b.uid
			 WHERE b.replyTo = 0 AND (b.title LIKE ? OR b.content LIKE ?)
			 ORDER BY b.idPost DESC LIMIT 30',
			array($like, $like)
		)->result();
		if (empty($rows)){
			echo '<div class="alert">没有找到包含「' . html_escape($q) . '」的主题。</div>';
			return;
		}
		echo '<table class="table table-striped table-condensed"><thead><tr><th style="width:60%">主题</th><th>作者</th><th>回复</th><th>时间</th></tr></thead><tbody>';
		foreach ($rows as $t){
			echo '<tr><td><a href="#community/thread/' . $t->idPost . '" onclick="return load_page(\'community/thread/' . $t->idPost . '\')">' . html_escape($t->title) . '</a>';
			if (!empty($t->pid)) echo ' <span class="label label-info">题 ' . (int)$t->pid . '</span>';
			echo '</td><td><a href="#community/profile/' . (int)$t->uid . '" onclick="return load_page(\'community/profile/' . (int)$t->uid . '\')">' . html_escape(isset($t->name) ? $t->name : '——') . '</a></td><td>' . (int)$t->replies . '</td><td class="muted">' . html_escape($t->postTime) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	public function set_notice(){
		if (!$this->user->is_admin()){ echo '<div class="alert alert-error">只有管理员可以修改公告。</div>'; return; }
		$notice = trim((string)$this->input->post('notice', TRUE));
		$row = $this->db->query('SELECT COUNT(*) AS c FROM Miscellaneousness')->row();
		if ((int)$row->c === 0)
			$this->db->query('INSERT INTO Miscellaneousness (noticeBoard) VALUES (?)', array($notice));
		else
			$this->db->query('UPDATE Miscellaneousness SET noticeBoard = ?', array($notice));
		echo '<div class="alert alert-success">公告已更新。</div>'
			.'<script>setTimeout(function(){load_page(\'community/forum\')}, 700)</script>';
	}

	public function update_post($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id;
		$row = $this->db->query('SELECT uid, replyTo FROM Board WHERE idPost = ?', array($id))->row();
		if (!$row){ echo json_encode(array('ok'=>0,'msg'=>'帖子不存在')); return; }
		if ((int)$row->uid !== $this->_uid() && !$this->user->is_admin()){ echo json_encode(array('ok'=>0,'msg'=>'无权编辑')); return; }
		$content = trim((string)$this->input->post('content'));
		if ($content === ''){ echo json_encode(array('ok'=>0,'msg'=>'内容不能为空')); return; }
		$old = $this->db->query('SELECT title, content FROM Board WHERE idPost = ?', array($id))->row();
		if ($old){
			$this->db->query('INSERT INTO BoardEdit (idPost, uid, oldTitle, oldContent, editTime) VALUES (?, ?, ?, ?, NOW())',
				array($id, $this->_uid(), (string)$old->title, (string)$old->content));
		}
		if ((int)$row->replyTo === 0){
			$title = trim((string)$this->input->post('title'));
			if ($title === ''){ echo json_encode(array('ok'=>0,'msg'=>'标题不能为空')); return; }
			$this->db->query('UPDATE Board SET title = ?, content = ?, lastEditTime = NOW() WHERE idPost = ?', array($title, $content, $id));
		} else {
			$this->db->query('UPDATE Board SET content = ?, lastEditTime = NOW() WHERE idPost = ?', array($content, $id));
		}
		echo json_encode(array('ok'=>1));
	}

	public function delete_post($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id;
		$row = $this->db->query('SELECT uid, replyTo FROM Board WHERE idPost = ?', array($id))->row();
		if (!$row){ echo json_encode(array('ok'=>0,'msg'=>'帖子不存在')); return; }
		if ((int)$row->uid !== $this->_uid() && !$this->user->is_admin()){ echo json_encode(array('ok'=>0,'msg'=>'无权删除')); return; }
		if ((int)$row->replyTo === 0){
			$reps = $this->db->query('SELECT idPost FROM Board WHERE replyTo = ?', array($id))->result();
			foreach ($reps as $rp){
				$this->db->query('DELETE FROM BoardLike WHERE idPost = ?', array((int)$rp->idPost));
				$this->db->query('DELETE FROM Board WHERE idPost = ?', array((int)$rp->idPost));
			}
		}
		$this->db->query('DELETE FROM BoardLike WHERE idPost = ?', array($id));
		$this->db->query('DELETE FROM Board WHERE idPost = ?', array($id));
		echo json_encode(array('ok'=>1, 'topic' => ((int)$row->replyTo === 0 ? 1 : 0)));
	}

	public function pin_post($id = 0){
		if (!$this->user->is_admin()){ echo 'no'; return; }
		$id = (int)$id;
		$row = $this->db->query('SELECT isPinned FROM Board WHERE idPost = ?', array($id))->row();
		if (!$row){ echo 'no'; return; }
		$new = $row->isPinned ? 0 : 1;
		$this->db->query('UPDATE Board SET isPinned = ? WHERE idPost = ?', array($new, $id));
		echo $new ? '1' : '0';
	}

	public function thread($id = 0){
		$id = (int)$id;
		$topic = $this->db->query(
			'SELECT b.*, u.name, u.solvedCount FROM Board b LEFT JOIN User u ON u.uid = b.uid WHERE b.idPost = ?',
			array($id)
		)->row();
		if (!$topic){ echo '<div class="alert alert-error">帖子不存在或已被删除。</div>'; return; }
		$this->db->query('UPDATE Board SET views = views + 1 WHERE idPost = ?', array($id));
		$topic->views = (int)$topic->views + 1;
		$replies = $this->db->query(
			'SELECT b.*, u.name, u.solvedCount FROM Board b LEFT JOIN User u ON u.uid = b.uid
			 WHERE b.replyTo = ? ORDER BY b.idPost ASC', array($id))->result();
		$liked_topic = $this->user->is_logged_in() && $this->db->query(
			'SELECT 1 FROM BoardLike WHERE idPost = ? AND uid = ?', array($id, $this->_uid()))->row();
		$fav_topic = $this->user->is_logged_in() && $this->db->query(
			'SELECT 1 FROM BoardFav WHERE idPost = ? AND uid = ?', array($id, $this->_uid()))->row();
		$topic->favCount = (int)$this->db->query('SELECT COUNT(*) AS c FROM BoardFav WHERE idPost = ?', array($id))->row()->c;
		$topicTags = $this->db->query('SELECT tag FROM BoardTag WHERE idPost = ? ORDER BY idPost', array($id))->result();
		$__ids = array((int)$id);
		foreach ($replies as $__r) $__ids[] = (int)$__r->idPost;
		$topic->contentHtml = $this->_render_mentions($topic->content);
		foreach ($replies as $__rr) $__rr->contentHtml = $this->_render_mentions($__rr->content);
		$edits = array();
		$__rows = $this->db->query('SELECT e.*, u.name FROM BoardEdit e LEFT JOIN User u ON u.uid = e.uid
			WHERE e.idPost IN ('.implode(',', array_map('intval', $__ids)).') ORDER BY e.editTime DESC')->result();
		foreach ($__rows as $__e){
			$k = (int)$__e->idPost;
			if (!isset($edits[$k])) $edits[$k] = array();
			if (count($edits[$k]) < 5) $edits[$k][] = $__e;
		}
		$problem = null;
		if (!empty($topic->pid)){
			$problem = $this->db->query('SELECT pid, title, submitCount, solvedCount FROM ProblemSet WHERE pid = ?',
				array((int)$topic->pid))->row();
			if ($problem){
				$problem->rate = ((int)$problem->submitCount > 0)
					? round((int)$problem->solvedCount * 100 / (int)$problem->submitCount, 1) : 0;
			}
		}
		$authorTopics = $this->db->query('SELECT idPost, title, postTime FROM Board
			WHERE uid = ? AND replyTo = 0 AND idPost <> ? ORDER BY idPost DESC LIMIT 6',
			array((int)$topic->uid, (int)$id))->result();
		$subscribed = ($this->_uid() > 0) && $this->db->query(
			'SELECT 1 FROM BoardSub WHERE idPost = ? AND uid = ?', array($id, $this->_uid()))->row();
		$this->load->view('community/thread', array(
			'subscribed' => $subscribed,
			'is_admin' => ((int)$this->_uid() === 1),
			'topic' => $topic, 'replies' => $replies, 'edits' => $edits, 'topic_tags' => $topicTags,
			'problem' => $problem, 'author_topics' => $authorTopics, 'logged_in' => $this->user->is_logged_in(), 'liked_topic' => $liked_topic, 'fav_topic' => $fav_topic, 'is_admin' => $this->user->is_admin(),
		));
	}

	public function board_watch_add(){
		if (!$this->_need_login()) return;
		$kw = trim((string)$this->input->post('keyword', TRUE));
		if ($kw === ''){ echo json_encode(array('ok'=>0,'msg'=>'关键词不能为空')); return; }
		if (mb_strlen($kw) > 32) $kw = mb_substr($kw, 0, 32);
		$n = (int)$this->db->query('SELECT COUNT(*) AS c FROM BoardWatch WHERE uid = ?', array($this->_uid()))->row()->c;
		if ($n >= 10){ echo json_encode(array('ok'=>0,'msg'=>'最多订阅 10 个关键词')); return; }
		$this->db->query('INSERT IGNORE INTO BoardWatch (uid, keyword, createTime) VALUES (?, ?, NOW())',
			array($this->_uid(), $kw));
		echo json_encode(array('ok'=>1, 'keyword'=>$kw));
	}

	public function board_watch_del($id = 0){
		if (!$this->_need_login()) return;
		$this->db->query('DELETE FROM BoardWatch WHERE idWatch = ? AND uid = ?', array((int)$id, $this->_uid()));
		echo json_encode(array('ok'=>1));
	}

	private function _render_mentions($text){
		$esc = html_escape($text);
		if (!preg_match_all('/@([\w\x{4e00}-\x{9fa5}]{1,20})/u', (string)$text, $mm)) return $esc;
		$names = array_values(array_unique($mm[1]));
		$map = array();
		$rows = $this->db->query('SELECT uid, name FROM User WHERE name IN ('
			. implode(',', array_fill(0, count($names), '?')) . ')', $names)->result();
		foreach ($rows as $r) $map[$r->name] = (int)$r->uid;
		if (empty($map)) return $esc;
		return preg_replace_callback('/@([\w\x{4e00}-\x{9fa5}]{1,20})/u', function($m) use ($map){
			if (!isset($map[$m[1]])) return '@' . $m[1];
			$u = $map[$m[1]];
			return '<a href="#community/profile/' . $u . '" class="oj-mention" onclick="return load_page(\'community/profile/' . $u . '\')">@' . $m[1] . '</a>';
		}, $esc);
	}

	private function _notify_mentions($text, $title, $link){
		if (!preg_match_all('/@([\w\x{4e00}-\x{9fa5}]{1,20})/u', (string)$text, $mm)) return;
		$done = array();
		foreach ($mm[1] as $name){
			if (isset($done[$name])) continue;
			$done[$name] = 1;
			$u = $this->db->query('SELECT uid, name FROM User WHERE name = ?', array($name))->row();
			if (!$u) continue;
			if ((int)$u->uid === (int)$this->_uid()) continue;
			$this->db->query('INSERT INTO Mail (from_uid, to_uid, title, content, sendTime, isRead, from_user, to_user)
				VALUES (?, ?, ?, ?, NOW(), 0, ?, ?)',
				array((int)$this->_uid(), (int)$u->uid, '有人@了你：' . mb_substr($title, 0, 30),
					$this->user->username() . ' 在讨论区提到了你：' . mb_substr($title, 0, 50) . "\n" . $link,
					$this->user->username(), $u->name));
		}
	}

	public function new_topic(){
		if (!$this->_need_login()) return;
		$title = trim((string)$this->input->post('title', TRUE));
		$content = trim((string)$this->input->post('content', TRUE));
		$pid = (int)$this->input->post('pid', TRUE);
		if ($title === '' || $content === ''){ echo '<div class="alert alert-error">标题和内容不能为空。</div>'; return; }
		if (mb_strlen($title) > 60) $title = mb_substr($title, 0, 60);
		$dbpid = ($pid > 0) ? $pid : NULL;
		$this->db->query('INSERT INTO Board (uid, pid, title, content, replyTo, postTime) VALUES (?, ?, ?, ?, 0, NOW())',
			array($this->_uid(), $dbpid, $title, $content));
		$__newid = (int)$this->db->insert_id();
		$__tags = trim((string)$this->input->post('tags', TRUE));
		if ($__newid > 0 && $__tags !== ''){
			$__list = preg_split('/[,，\s]+/u', $__tags);
			$__seen = array(); $__n = 0;
			foreach ($__list as $__tg){
				$__tg = trim($__tg);
				if ($__tg === '' || isset($__seen[$__tg])) continue;
				if (mb_strlen($__tg) > 10) $__tg = mb_substr($__tg, 0, 10);
				$__seen[$__tg] = 1;
				$this->db->query('INSERT IGNORE INTO BoardTag (idPost, tag) VALUES (?, ?)', array($__newid, $__tg));
				if (++$__n >= 3) break;
			}
		}
		$this->_notify_mentions($title . " " . $content, $title, base_url() . '#community/thread/' . $__newid);
		/* 关键词订阅提醒 */
		$__subj = $title . "\n" . mb_substr($content, 0, 200);
		foreach ($this->db->query('SELECT DISTINCT w.uid, w.keyword, u.name FROM BoardWatch w
			LEFT JOIN User u ON u.uid = w.uid WHERE w.uid <> ?', array($this->_uid()))->result() as $__w){
			if (mb_stripos($__subj, $__w->keyword) === FALSE) continue;
			$this->db->query('INSERT INTO Mail (from_uid, to_uid, title, content, sendTime, isRead, from_user, to_user)
				VALUES (?, ?, ?, ?, NOW(), 0, ?, ?)',
				array(1, (int)$__w->uid, '讨论区关键词提醒：' . $__w->keyword,
					'你订阅的关键词「' . $__w->keyword . '」在一条新帖中出现：' . $title . "\n" . base_url() . '#community/thread/' . $__newid,
					'系统提醒', $__w->name));
		}
		$__back = $this->input->post('from', TRUE);
		if ($__back === 'show' && (int)$dbpid > 0){
			echo '<div class="alert alert-success">发布成功。</div>'
				.'<script>setTimeout(function(){load_page(\'main/show/' . (int)$dbpid . '\')}, 600)</script>';
		} else {
			echo '<div class="alert alert-success">发布成功，正在返回列表…</div>'
				.'<script>setTimeout(function(){load_page(\'community/forum\')}, 800)</script>';
		}
	}

	public function reply($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id;
		$content = trim((string)$this->input->post('content', TRUE));
		if ($content === ''){ echo '<div class="alert alert-error">回复内容不能为空。</div>'; return; }
		$__topic0 = $this->db->query('SELECT idPost FROM Board WHERE idPost = ?', array($id))->row();
		if (!$__topic0){ echo '<div class="alert alert-error">帖子不存在或已被删除。</div>'; return; }
		$__cl = $this->db->query('SELECT isClosed FROM Board WHERE idPost = ?', array($id))->row();
		if ($__cl && (int)$__cl->isClosed){ echo '<div class="alert alert-error">该主题已关闭回复。</div>'; return; }
		$this->db->query('INSERT INTO Board (uid, pid, title, content, replyTo, postTime) VALUES (?, NULL, ?, ?, ?, NOW())',
			array($this->_uid(), 'Re: #'.$id, $content, $id));
		$__rid = (int)$this->db->insert_id();
		$__topic = $this->db->query('SELECT title, uid FROM Board WHERE idPost = ?', array($id))->row();
		if ($__rid > 0)
			$this->_notify_mentions($content, $__topic ? $__topic->title : ('回复 #' . $id),
				base_url() . '#community/thread/' . $id . '/floor' . $__rid);
		if ($__topic){
			$__to = array((int)$__topic->uid);
			foreach ($this->db->query('SELECT uid FROM BoardSub WHERE idPost = ?', array($id))->result() as $__sb)
				$__to[] = (int)$__sb->uid;
			$__seen = array((int)$this->_uid());
			foreach (array_unique($__to) as $__tu){
				if ($__tu <= 0 || in_array($__tu, $__seen)) continue;
				$__seen[] = $__tu;
				$__un = $this->db->query('SELECT name FROM User WHERE uid = ?', array($__tu))->row();
				if (!$__un) continue;
				$this->db->query('INSERT INTO Mail (from_uid, to_uid, title, content, sendTime, isRead, from_user, to_user)
					VALUES (?, ?, ?, ?, NOW(), 0, ?, ?)',
					array((int)$this->_uid(), $__tu, '帖子有新回复：' . mb_substr($__topic->title, 0, 30),
						$this->user->username() . " 回复了你关注的帖子：\n" . mb_substr($__topic->title, 0, 50)
							. "\n" . base_url() . '#community/thread/' . $id,
						$this->user->username(), $__un->name));
			}
		}
		echo '<div class="alert alert-success">回复成功。</div>'
			.'<script>setTimeout(function(){load_page(\'community/thread/' . $id . '\')}, 600)</script>';
	}

	/* ---------------- 题解 ---------------- */

	public function solutions($pid = 0, $order = 'likes'){
		$pid = (int)$pid;
		$__so = array('likes' => 'b.likes DESC, b.idPost DESC', 'new' => 'b.idPost DESC',
			'replies' => '(SELECT COUNT(*) FROM Board cr WHERE cr.replyTo = b.idPost) DESC, b.idPost DESC');
		$order = isset($__so[$order]) ? $order : 'likes';
		$__ob = $__so[$order];
		$__ob = 'b.isPinned DESC, ' . $__ob;
		if ($pid > 0){
			$rows = $this->db->query(
				'SELECT b.*, u.name, u.solvedCount FROM Board b LEFT JOIN User u ON u.uid = b.uid
				 WHERE b.pid = ? AND b.replyTo = 0 ORDER BY ' . $__ob, array($pid))->result();
			$title = $this->db->query('SELECT title FROM ProblemSet WHERE pid = ?', array($pid))->row();
		} else {
			$__sq = trim((string)$this->input->get('q', TRUE));
			if ($__sq !== ''){
				$__like = '%' . $__sq . '%';
				$rows = $this->db->query(
					'SELECT b.*, u.name, u.solvedCount, p.title AS ptitle FROM Board b LEFT JOIN User u ON u.uid = b.uid
					 LEFT JOIN ProblemSet p ON p.pid = b.pid
					 WHERE b.pid > 0 AND b.replyTo = 0 AND (b.title LIKE ? OR b.content LIKE ? OR p.title LIKE ?)
					 ORDER BY ' . $__ob . ' LIMIT 50', array($__like, $__like, $__like))->result();
			} else {
				$rows = $this->db->query(
					'SELECT b.*, u.name, u.solvedCount, p.title AS ptitle FROM Board b LEFT JOIN User u ON u.uid = b.uid
					 LEFT JOIN ProblemSet p ON p.pid = b.pid
					 WHERE b.pid > 0 AND b.replyTo = 0 ORDER BY ' . $__ob . ' LIMIT 50')->result();
			}
			$title = NULL;
		}
		$replyCounts = array();
		foreach ($this->db->query('SELECT replyTo, COUNT(*) AS c FROM Board WHERE replyTo > 0 GROUP BY replyTo')->result() as $rc)
			$replyCounts[(int)$rc->replyTo] = (int)$rc->c;

		$__acUids = array();
		if ($pid > 0)
			foreach ($this->db->query('SELECT DISTINCT uid FROM Submission WHERE pid = ? AND status = 0', array($pid))->result() as $__au)
				$__acUids[(int)$__au->uid] = 1;
		$liked = array();
		if ($this->user->is_logged_in())
			foreach ($this->db->query('SELECT idPost FROM BoardLike WHERE uid = ?', array($this->_uid()))->result() as $lr)
				$liked[] = (int)$lr->idPost;
		$this->load->view('community/solutions', array('order' => $order, 'q' => isset($__sq) ? $__sq : '', 'ac_uids' => $__acUids, 
			'rows' => $rows, 'pid' => $pid, 'ptitle' => isset($title->title) ? $title->title : '',
			'logged_in' => $this->user->is_logged_in(), 'liked' => $liked, 'replyCounts' => $replyCounts,
		));
	}

	/* ---------------- 聊天室 ---------------- */

	public function chat_history($before = 0){
		if (!$this->user->is_logged_in()){ header('Content-Type: application/json'); echo '[]'; return; }
		$before = (int)$before;
		if ($before <= 0) $before = 999999999;
		$rows = $this->db->query(
			'SELECT c.idChat, c.content, c.postTime, u.name, u.solvedCount FROM Chat c LEFT JOIN User u ON u.uid = c.uid
			 WHERE c.idChat < ? ORDER BY c.idChat DESC LIMIT 50', array($before))->result();
		foreach ($rows as $__cv){ $__lv=oj_level((int)$__cv->solvedCount); $__cv->lv=$__lv['lv']; $__cv->lvName=$__lv['name']; $__cv->lvColor=$__lv['color']; }
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode(array_reverse($rows));
	}

	public function chat(){
		if (!$this->_need_login()) return;
		$last = $this->db->query('SELECT MAX(idChat) AS m FROM Chat')->row();
		$online = (int)$this->db->query('SELECT COUNT(DISTINCT uid) AS c FROM Chat WHERE postTime >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)')->row()->c;
		$total = (int)$this->db->query('SELECT COUNT(*) AS c FROM Chat')->row()->c;
		$onlineUsers = $this->db->query(
			'SELECT u.uid, u.name, u.solvedCount, MAX(c.postTime) AS lastTime FROM Chat c JOIN User u ON u.uid = c.uid
			 WHERE c.postTime >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
			 GROUP BY u.uid, u.name, u.solvedCount ORDER BY lastTime DESC LIMIT 30')->result();
		foreach ($onlineUsers as $__ou){ $__lv=oj_level((int)$__ou->solvedCount); $__ou->lv=$__lv['lv']; $__ou->lvName=$__lv['name']; $__ou->lvColor=$__lv['color']; }
		$this->load->view('community/chat', array(
			'last' => isset($last->m) ? (int)$last->m : 0, 'me' => $this->user->username(),
			'online' => $online, 'total_msgs' => $total, 'online_users' => $onlineUsers,
		));
	}

	public function chat_fetch($after = 0){
		if (!$this->user->is_logged_in()){ header('Content-Type: application/json'); echo '[]'; return; }
		$after = (int)$after;
		$rows = $this->db->query(
			'SELECT c.idChat, c.content, c.postTime, u.name, u.solvedCount FROM Chat c LEFT JOIN User u ON u.uid = c.uid
			 WHERE c.idChat > ? ORDER BY c.idChat ASC LIMIT 100', array($after))->result();
		foreach ($rows as $__cv){ $__lv=oj_level((int)$__cv->solvedCount); $__cv->lv=$__lv['lv']; $__cv->lvName=$__lv['name']; $__cv->lvColor=$__lv['color']; }
		header('Content-Type: application/json; charset=utf-8');
		echo json_encode($rows);
	}

	public function chat_send(){
		if (!$this->user->is_logged_in()){ header('Content-Type: application/json'); echo '{"ok":false}'; return; }
		$content = trim((string)$this->input->post('content', TRUE));
		if ($content === ''){ header('Content-Type: application/json'); echo '{"ok":false}'; return; }
		if (mb_strlen($content) > 300) $content = mb_substr($content, 0, 300);
		$this->db->query('INSERT INTO Chat (uid, content, postTime) VALUES (?, ?, NOW())',
			array($this->_uid(), $content));
		header('Content-Type: application/json; charset=utf-8');
		echo '{"ok":true}';
	}

	/* ---------------- 站内信 ---------------- */

	public function messages(){
		if (!$this->_need_login()) return;
		$uid = $this->_uid();
		$__mentionOnly = $this->input->get('mention', TRUE); /* __mentionOnly */
		$__unreadOnly = $this->input->get('unread', TRUE); /* oj_unread_moved */
		$__since = trim((string)$this->input->get('since', TRUE));
		$__until = trim((string)$this->input->get('until', TRUE));
		$__with = (int)$this->input->get('with', TRUE);
		$__mq = trim((string)$this->input->get('q', TRUE));
		if ($__with > 0){
			$inbox = $this->db->query(
				'SELECT * FROM Mail WHERE to_uid = ? AND from_uid = ? ORDER BY idMail DESC LIMIT 50', array($uid, $__with))->result();
			$sent = $this->db->query(
				'SELECT * FROM Mail WHERE from_uid = ? AND to_uid = ? ORDER BY idMail DESC LIMIT 50', array($uid, $__with))->result();
		} else if ($__mq !== ''){
			$__like = '%' . $__mq . '%';
			$inbox = $this->db->query(
				'SELECT * FROM Mail WHERE to_uid = ? AND (title LIKE ? OR content LIKE ?) ORDER BY idMail DESC LIMIT 50',
				array($uid, $__like, $__like))->result();
			$sent = $this->db->query(
				'SELECT * FROM Mail WHERE from_uid = ? AND (title LIKE ? OR content LIKE ?) ORDER BY idMail DESC LIMIT 50',
				array($uid, $__like, $__like))->result();
		} else {
			$inbox = $this->db->query(
				'SELECT * FROM Mail WHERE to_uid = ? ORDER BY idMail DESC LIMIT 50', array($uid))->result();
			$sent = $this->db->query(
				'SELECT * FROM Mail WHERE from_uid = ? ORDER BY idMail DESC LIMIT 50', array($uid))->result();
		}
		$__in7 = array();
		foreach ($inbox as $__m7){ if (!empty($__m7->deleted)) continue; $__in7[] = $__m7; }
		$inbox = $__in7;
		$trash = $this->db->query('SELECT * FROM Mail WHERE to_uid = ? AND deleted = 1 ORDER BY idMail DESC LIMIT 50', array($uid))->result();
		$__convos = $this->db->query(
			'SELECT IF(m.from_uid = ?, m.to_uid, m.from_uid) AS other,
			        MAX(m.idMail) AS lastId, COUNT(*) AS cnt,
			        SUM(CASE WHEN m.to_uid = ? AND m.isRead = 0 THEN 1 ELSE 0 END) AS unread
			 FROM Mail m WHERE m.from_uid = ? OR m.to_uid = ?
			 GROUP BY other ORDER BY lastId DESC LIMIT 20',
			array($uid, $uid, $uid, $uid))->result();
		foreach ($__convos as $__c){
			$__u2 = $this->db->query('SELECT name, solvedCount FROM User WHERE uid = ?', array((int)$__c->other))->row();
			$__c->name = $__u2 ? $__u2->name : ('用户' . $__c->other);
			$__lv = oj_level((int)($__u2 ? $__u2->solvedCount : 0));
			$__c->lv = $__lv['lv']; $__c->lvName = $__lv['name']; $__c->lvColor = $__lv['color'];
			$__on = $this->db->query('SELECT 1 FROM Chat WHERE uid = ? AND postTime >= DATE_SUB(NOW(), INTERVAL 10 MINUTE)', array((int)$__c->other))->row();
			$__c->online = $__on ? 1 : 0;
			$__last = $this->db->query('SELECT title, sendTime, from_uid FROM Mail WHERE idMail = ?', array((int)$__c->lastId))->row();
			$__c->lastTitle = $__last ? $__last->title : '';
			$__c->lastTime = $__last ? $__last->sendTime : '';
			$__c->outgoing = $__last ? ((int)$__last->from_uid === (int)$uid) : 0;
		}
		$__withName = '';
		if ($__with > 0){
			$__wu = $this->db->query('SELECT name FROM User WHERE uid = ?', array($__with))->row();
			$__withName = $__wu ? $__wu->name : ('用户' . $__with);
		}
		if ($__since !== '' || $__until !== ''){
			$__in3 = array();
			foreach ($inbox as $__m3){
				$__d3 = substr((string)$__m3->sendTime, 0, 10);
				if ($__since !== '' && $__d3 < $__since) continue;
				if ($__until !== '' && $__d3 > $__until) continue;
				$__in3[] = $__m3;
			}
			$inbox = $__in3;
		}
		if ($this->input->get('star', TRUE)){ /* oj_star_filter */
			$__in6 = array();
			foreach ($inbox as $__m6){ if (!(int)$__m6->starred) continue; $__in6[] = $__m6; }
			$inbox = $__in6;
		}
		$__fromUid = (int)$this->input->get('from', TRUE);
		if ($__fromUid > 0){ /* from_uid_filter */
			$__in5 = array();
			foreach ($inbox as $__m5){ if ((int)$__m5->from_uid === $__fromUid) $__in5[] = $__m5; }
			$inbox = $__in5;
		}
		if ($__unreadOnly){ /* oj_unread_moved */
			$__in4 = array();
			foreach ($inbox as $__m4){ if ((int)$__m4->isRead) continue; $__in4[] = $__m4; }
			$inbox = $__in4;
		}
		if ($__mentionOnly){
			$__in2 = array();
			foreach ($inbox as $__m) if (mb_strpos((string)$__m->title, '有人@了你') === 0) $__in2[] = $__m;
			$inbox = $__in2;
		}
		$unreadCnt = (int)$this->db->query('SELECT COUNT(*) AS c FROM Mail WHERE to_uid = ? AND deleted = 0 AND isRead = 0', array($uid))->row()->c;
		$starCnt = (int)$this->db->query('SELECT COUNT(*) AS c FROM Mail WHERE to_uid = ? AND deleted = 0 AND starred = 1', array($uid))->row()->c;
		$this->load->view('community/messages', array('inbox' => $inbox, 'sent' => $sent,
			'me' => $this->user->username(), 'q' => $__mq, 'convos' => $__convos,
			'with' => $__with, 'with_name' => $__withName, 'mention' => $__mentionOnly, 'since' => $__since, 'until' => $__until, 'unread_only' => $__unreadOnly, 'from_uid' => $__fromUid, 'trash' => $trash, 'unread_cnt' => $unreadCnt, 'star_cnt' => $starCnt));
	}

	public function message_unread($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id;
		$this->db->query('UPDATE Mail SET isRead = 0, readTime = NULL WHERE idMail = ? AND to_uid = ?', array($id, $this->_uid()));
		echo json_encode(array('ok'=>1));
	}

	public function message_delete_many(){
		if (!$this->_need_login()) return;
		$uid = $this->_uid();
		$ids = json_decode($this->input->post('ids'), true);
		if (!is_array($ids) || empty($ids)){ echo json_encode(array('ok'=>0,'msg'=>'没有选中任何消息')); return; }
		$clean = array();
		foreach ($ids as $i){ $i = (int)$i; if ($i > 0) $clean[] = $i; }
		if (empty($clean)){ echo json_encode(array('ok'=>0,'msg'=>'参数无效')); return; }
		$__in = implode(',', $clean);
		$this->db->query("UPDATE Mail SET deleted = 1 WHERE idMail IN ($__in) AND to_uid = ?", array($uid)); /* oj_trash */
		echo json_encode(array('ok'=>1,'n'=>count($clean)));
	}

	public function message_delete($id = 0){
		if (!$this->_need_login()) return;
		$id = (int)$id;
		$uid = $this->_uid();
		$row = $this->db->query('SELECT idMail FROM Mail WHERE idMail = ? AND (to_uid = ? OR from_uid = ?)',
			array($id, $uid, $uid))->row();
		if (!$row){ echo '<div class="alert alert-error">无权删除该消息。</div>'; return; }
		$this->db->query('UPDATE Mail SET deleted = 1 WHERE idMail = ? AND to_uid = ?', array($id, $uid));
		echo '<div class="alert alert-success">已删除。</div>'
			.'<script>setTimeout(function(){load_page(\'community/messages\')}, 600)</script>';
	}

	public function send_message(){
		if (!$this->_need_login()) return;
		$to = trim((string)$this->input->post('to', TRUE));
		$title = trim((string)$this->input->post('title', TRUE));
		$content = trim((string)$this->input->post('content', TRUE));
		$target = $this->db->query('SELECT uid, name FROM User WHERE name = ?', array($to))->row();
		if (!isset($target->uid)){ echo '<div class="alert alert-error">收件人不存在。</div>'; return; }
		if ($title === '' || $content === ''){ echo '<div class="alert alert-error">标题和内容不能为空。</div>'; return; }
		$this->db->query(
			'INSERT INTO Mail (from_uid, to_uid, title, content, sendTime, isRead, from_user, to_user)
			 VALUES (?, ?, ?, ?, NOW(), 0, ?, ?)',
			array($this->_uid(), (int)$target->uid, $title, $content, $this->user->username(), $target->name));
		echo '<div class="alert alert-success">已发送。</div>'
			.'<script>setTimeout(function(){load_page(\'community/messages\')}, 700)</script>';
	}
}
