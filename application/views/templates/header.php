<!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<title>土豆思维在线评测平台</title>
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
		<meta name="description" content="" />
		<meta name="author" content="" />
		<meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
		<link rel="icon" type="image/svg+xml" href="/images/potato.svg" />

		<link href="/css/bootstrap.min.css" rel="stylesheet">
		<link href="/css/bootstrap-responsive.min.css" rel="stylesheet">
		<link href="/css/style.css" rel="stylesheet">

		<script src="/js/jquery.js"></script>
		<script src="/js/bootstrap.min.js"></script>
		<?php if (isset($head)) echo $head;?>
		
	</head>

<body>


	<div class="container-fluid nav nav-list">
		<div class="row-fluid">
		
			<div class="span2">
				<div class="well sidebar-nav">
				
					<img src="/images/potato.svg" style="width:100%;max-width:120px;height:auto" alt="土豆思维吉祥物" />
					<div class="nav-collapse">
						<?php
							$name = $this->session->userdata('username'); 
							if ($name){
								echo anchor(base_url('index.php/main/logout'), 'Logout', 'id="logout"');
								$name = $this->session->userdata('username');
								$uid = (int)$this->session->userdata('uid');
							echo anchor(base_url("index.php/community/profile/$uid"), $name, 'id="username"');
							} else {
							}
						?>
						<div class="clearfix"></div>
						
						<ul id="navigation" class="nav nav-pills nav-stacked">
							<li id="home" class="active"><?=anchor('main/home', 'Home'); ?></li>
							<li id="problemset"><?=anchor('main/problemset', 'Problemset');?></li>
							<li id="status"><?=anchor('main/status', 'Status');?></li>
							<li id="task"><?=anchor('main/task', 'Task');?></li>
							<li id="contest"><?=anchor('contest', 'Contest');?></li>
							<li id="ranklist"><?=anchor('main/ranklist', 'Ranklist');?></li>
							<?php
								$nav_priv = $this->session->userdata('priviledge');
								if ($nav_priv == 'admin' || $nav_priv == 'superadmin')
									echo '<li id="admin">' . anchor('admin', 'Administer') . '</li>';
								if ($nav_priv == 'superadmin')
									echo '<li id="superadmin">' . anchor('superadmin', 'Super Admin') . '</li>';
							?>
						</ul>
					</div>
					
				</div>
			</div>
			
			<div class="span10">
				<div id="page_content" class="well sidebar-nav">
