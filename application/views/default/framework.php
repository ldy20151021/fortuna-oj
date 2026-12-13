<!DOCTYPE html>
<html lang="<?=$this->config->item('language')=='english'?"en":"zh"?>">
	<head>
		<meta charset="utf-8">
		<title><?=$this->config->item('oj_title')?></title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<base href="/" />
		<meta name="description" content="土豆思维在线评测平台" />
		<meta name="author" content="moreD" />
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />

		<link href="css/bootstrap.min.css" rel="stylesheet">
		<link href="css/bootstrap-responsive.min.css" rel="stylesheet">
		<link href="css/style.css" rel="stylesheet">
		<link rel="icon" type="image/svg+xml" href="images/potato.svg">

		<script> OJTitle = "<?=$this->config->item('oj_title')?>"; </script>
		<script src="js/jquery.js"></script>
		
		<script src="js/jquery.form.js"></script>
		<script src="js/bootstrap.min.js"></script>
		<script src="js/framework.js?v=177"></script>
		<script src="js/login.js"></script>
		<script src="js/jquery.hashchange.min.js"></script>

		<script type="text/javascript" src="js/angular.min.js" defer></script>

		<style id="oj_night_css">
body.oj-night{background:#161a1f;color:#cfd6dd}
body.oj-night .well{background:#1f242b;border-color:#2c333c}
body.oj-night .nav-tabs{border-color:#2c333c}
body.oj-night .nav-tabs>li>a{color:#cfd6dd;background:#1c222a;border-color:#2c333c}
body.oj-night .nav-tabs>li.active>a,body.oj-night .nav-tabs>li.active>a:hover{background:#2a3140;color:#fff;border-color:#2c333c}
body.oj-night .table{color:#cfd6dd}
body.oj-night .table-striped tbody>tr:nth-child(odd)>td{background:#232a33}
body.oj-night .table th,body.oj-night .table td{border-color:#2c333c}
body.oj-night a{color:#6cb6ff}
body.oj-night .hero-unit{background:#1c222a;color:#cfd6dd}
body.oj-night .alert{background:#232a33;border-color:#2c333c;color:#cfd6dd}
body.oj-night .muted{color:#8a939d}
body.oj-night input,body.oj-night textarea,body.oj-night select{background:#151a20;color:#dfe6ee;border-color:#2c333c}
body.oj-night .dropdown-menu{background:#1f242b;border-color:#2c333c}
body.oj-night .dropdown-menu>li>a{color:#cfd6dd}
body.oj-night .dropdown-menu>li>a:hover{background:#2a3140}
body.oj-night .btn{background:#2a3140;color:#dfe6ee;border-color:#39414d;text-shadow:none}
body.oj-night .btn-primary{background:#2d6fb0;border-color:#2d6fb0}
body.oj-night pre,body.oj-night code{background:#111519;color:#dfe6ee;border-color:#2c333c}
body.oj-night .progress{background:#232a33}
</style>
		<script>
function oj_apply_theme(t){
	document.body.classList.toggle('oj-night', t === 'night');
	var l = document.getElementById('theme_label');
	if (l) l.innerHTML = (t === 'night' ? '☀️ 日间模式' : '🌙 夜间模式');
}
function oj_open_login(){
	set_page_content('#page_content','index.php/main/login', function(){
		var m=$('#login_field');
		if(m.length){ m.modal({backdrop:'static',keyboard:false}); m.modal('show'); }
	});
}
function oj_toggle_theme(){
	var t = (localStorage.getItem('oj_theme') === 'night') ? 'day' : 'night';
	localStorage.setItem('oj_theme', t);
	oj_apply_theme(t);
}
</script>
		<?php if (isset($head)) echo $head?>
		
	</head>

<body onload="init_framework();oj_apply_theme(localStorage.getItem('oj_theme')||'day')">
	<div id="nav_toggle" class="well" style="padding: 2px; position:fixed; top: 35px; left:0px">
		<i id="icon_nav_toggle" class="icon-arrow-left"></i>
	</div>
	<div id="scroll_tip" class="well" style="padding: 2px; position:fixed; right:0px; bottom:120px" onclick="javascript:scroll(0,0)">
		<i class="icon-arrow-up"></i>
	</div>
	
	<div class="container-fluid">
		<div class="row-fluid">
		
			<!-- Header -->
			<div class="span12">
				<div class="well" style="padding: 7px; min-height:560px">
					<div class="tabbable tabs-left">
						<ul id="navigation" class="nav nav-tabs pull-left">
					<?php
						$__li = (bool)$this->session->userdata('uid');
						$__priv = (string)$this->session->userdata('priviledge');
						$__admin = in_array($__priv, array('admin','superadmin'));
					?>
							<li style="border:none; text-align:center; padding:2px 0 6px">
								<img src="images/potato.svg" alt="土豆思维" style="height:52px">
								<div style="font-weight:600;margin-top:2px;font-size:13px;color:#333">土豆思维在线评测平台</div>
							</li>
							<li>
								<label id="countdown"></label>
							</li>
							<li>
								<div id="userinfo"></div>
								<div class="clearfix"></div>
							</li>
							<li class="nav_bar" id="nav_home"><a href="#main/home"><?=lang('home')?></a></li>
							<li class="nav_bar" id="nav_problemset"><a href="#main/problemset"><?=lang('problemset')?></a></li>
							<li class="nav_bar" id="nav_status" <?php if(!$__li) echo 'style="display:none"'; ?>><a href="#main/status"><?=lang('status')?></a></li>
							<li class="nav_bar" id="nav_contest">
								<a href="#contest"><?=lang('contest')?>
									<span class="badge badge-important" id="running_contest_count" style="padding: 1px 4px"></span>
								</a>
							</li>
							<li class="nav_bar" id="nav_task" <?php if(!$__li) echo 'style="display:none"'; ?>><a href="#task/task_list"><?=lang('task')?></a></li>
							<li class="nav_bar" id="nav_group" <?php if(!$__li) echo 'style="display:none"'; ?>><a href="#group/group_list"><?=lang('groups')?></a></li>
							<li class="nav_bar" id="nav_ranklist"><a href="#main/ranklist"><?=lang('ranklist')?></a></li>
							<li class="nav_bar" id="nav_forum"><a href="#community/forum">讨论区</a></li>
							<li class="nav_bar" id="nav_chat"><a href="#community/chat">聊天室</a></li>
							<li class="nav_bar" id="nav_solution"><a href="#community/solutions">题解</a></li>
							<li class="nav_bar" id="nav_profile" <?php if(!$__li) echo 'style="display:none"'; ?>><a href="#community/profile"><?php echo $this->session->userdata('username') ? $this->session->userdata('username') : '我的'; ?></a></li>
							<li class="nav_bar" id="nav_message" <?php if(!$__li) echo 'style="display:none"'; ?>><a href="#community/messages">站内信<?php
								$__uid = $this->session->userdata('uid');
								$__c = $__uid ? (int)$this->db->query('SELECT COUNT(*) AS c FROM Mail WHERE to_uid=? AND isRead=0', array($__uid))->row()->c : 0;
								echo '<span id="nav_mail_badge" class="badge badge-important" style="'.($__c > 0 ? '' : 'display:none').'">'.$__c.'</span>';
							?></a></li>
							<li class="nav_bar" id="nav_search" style="padding:4px 2px">
					<?php if (!$__li): ?>
					<li class="nav_bar" id="nav_login"><a href="javascript:void(0)" onclick="oj_open_login()">登录 / 注册</a></li>
					<?php endif; ?>
								<form style="margin:0" onsubmit="return oj_nav_search(this)">
									<input type="text" name="q" placeholder="搜索" style="width:110px;margin:0" />
								</form>
							</li>
							<li class="nav_bar" id="nav_theme" style="padding:4px 2px"><a href="javascript:void(0)" onclick="oj_toggle_theme()" id="theme_label">🌙 夜间模式</a></li>
							<li class="nav_bar" id="nav_custom_test" <?php if(!$__li) echo 'style="display:none"'; ?>><a href="#customtest/run"><?=lang('customtest')?></a></li>
							<li id="nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?> class="dropdown">
								<a href="#" class="dropdown-toggle" data-toggle="dropdown"><?=lang('administer')?><b class="caret"></b></a>
								<ul class="dropdown-menu" style="top:auto; bottom:100%">
									<li class="nav_bar"><a href="#admin/problemset"><?=lang('problemset')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/contestlist"><?=lang('contest')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/task_list"><?=lang('task')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/users"><?=lang('user')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/setallowings"><?=lang('manage_viewing_permissions')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/statistic"><?=lang('statistic')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/rejudge"><?=lang('rejudge')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/manage_tags"><?=lang('manage_tags')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/items"><?=lang('manage_items')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/orders"><?=lang('manage_orders')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/functions"><?=lang('misc')?></a></li>
									<li class="nav_bar nav_admin" <?php if(!$__admin) echo 'style="display:none"'; ?>><a href="#admin/global_settings"><?=lang('global_settings')?></a></li>
								</ul>
							</li>
						<li class="nav_bar nav_super" style="display:<?=$__priv=='superadmin'?"block":"none"?>"><a href="#superadmin">超级管理员</a></li>
						</ul>
						
						<div id="page_content" class="tab-content" style="float:none"></div>
						
						<div class="clearfix"></div>
					</div>
					
					<div class="clearfix"></div>
				</div>
			</div>
		</div>
		
		<div class="clearfix"></div>
		
		<!-- footer -->
		<div class="row-fluid">
			<div class="span12" id="copyleft">
				<label id="server_time"></label>
				<span>土豆思维在线评测平台</span><br />
				<?=lang('author')?>: <a href="https://github.com/moreD" target="_blank">moreD</a>, <a href="https://github.com/roastduck" target="_blank">RD</a>;
				<?=lang('collaborator')?>: <a href="https://github.com/tarawa" target="_blank">twilight</a>, <a href="https://github.com/mchobbylong" target="_blank">McHobby</a><br />
				<?=sprintf(lang('powered_by'), 'CodeIgniter / Bootstrap')?><br />
				<?=sprintf(lang('icon_by'), '<a href="http://glyphicons.com/">Glyphicons</a>')?><br />
				<?php if ($this->config->item('miitbeian')): ?>
					<?=$this->config->item('miitbeian')?>
				<?php endif; ?>
			</div>
		</div>
		
		<script type="text/javascript">
			delta = 1000 * <?=time()?> - $.now();

			setInterval("$('#server_time').html('<?=lang('server_time')?>: ' + (new Date($.now() + delta).toString()));", 1000);

			//var remain = (new Date("2013/5/18,8:00:00").getTime() - new Date(timer).getTime());
			//setInterval("$('#countdown').html('Time to GDOI:<br/><p style=\"text-align:center\">' + Math.floor(remain / (1000 * 86400)) + ' Days</p>'); remain += 1000;", 1000);
			
			var browser = navigator.userAgent;
			$('#scroll_tip').affix();
			<?php
				if ( ! $logged_in) echo 'var logged_in = false;';
				else echo 'load_userinfo(); var logged_in = true;';
			?>
			
			var hash = window.location.hash;
			if (hash.indexOf('main/problemset') != -1) $('#nav_problemset').addClass('active');
			else if (hash.indexOf('main/status') != -1) $('#nav_status').addClass('active');
			else if (hash.indexOf('task') != -1) $('#nav_task').addClass('active');
			else if (hash.indexOf('group') != -1) $('#nav_group').addClass('active');
			else if (hash.indexOf('contest') != -1) $('#nav_contest').addClass('active');
			else if (hash.indexOf('main/ranklist') != -1) $('#nav_ranklist').addClass('active');
			else if (hash.indexOf('community/forum') != -1) $('#nav_forum').addClass('active');
			else if (hash.indexOf('community/chat') != -1) $('#nav_chat').addClass('active');
			else if (hash.indexOf('community/solutions') != -1) $('#nav_solution').addClass('active');
			else if (hash.indexOf('community/profile') != -1 || hash.indexOf('community/friends') != -1 || hash.indexOf('community/feed') != -1) $('#nav_profile').addClass('active');
					else if (hash.indexOf('community/messages') != -1) $('#nav_message').addClass('active');
			else if (hash.indexOf('main/customtest') != -1) $('#nav_custom_test').addClass('active');
			else if (hash.indexOf('main/home') != -1) $('#nav_home').addClass('active');
			else if (hash.indexOf('admin') != -1) $('#nav_admin').addClass('active');
		</script>
	</div>
	
	<div class="overlay"></div>
<a href="javascript:;" id="oj_backtop" style="display:none;position:fixed;right:18px;bottom:60px;z-index:1000;padding:8px 10px;background:#2f6f9f;color:#fff;border-radius:6px;text-decoration:none">↑ 顶部</a>
<script>
(function(){
	var b=document.getElementById('oj_backtop'); if(!b) return;
	function t(){ b.style.display=(window.scrollY>200)?'':'none'; }
	window.addEventListener('scroll',t);
	b.addEventListener('click',function(){ window.scrollTo({top:0,behavior:'smooth'}); });
	t();
})();
</script>
</body>

</html>

<script>
function oj_nav_search(f){
	var q = f.q.value.trim();
	if (!q) return false;
	if (typeof load_page === 'function') load_page('community/searchall/' + encodeURIComponent(q));
	else window.location.hash = 'community/searchall/' + encodeURIComponent(q);
	return false;
}
</script>

<script>
function oj_poll_unread(){
	if (!window.$ || !$.getJSON) return;
	$.getJSON('index.php/community/unread_count', function(r){
		var el = document.getElementById('nav_mail_badge');
		if (!el || !r) return;
		if ((r.n || 0) > 0){ el.textContent = r.n; el.style.display = ''; }
		else { el.style.display = 'none'; }
	});
}
$(document).ready(function(){ setTimeout(oj_poll_unread, 1000); setInterval(oj_poll_unread, 60000); });
</script>
