<div class="mb_10">
	<h4 style="margin-top:0">超级管理员控制台</h4>
	<p class="muted">仅超级管理员可见：可创建管理员、重置管理员（及普通用户）密码、调整角色与启停账号。超级管理员账号受保护，不可被改动或删除。</p>
</div>

<div class="well mb_10">
	<h5>新建管理员账号</h5>
	<form action="index.php/superadmin/create_admin" method="post" class="form-inline">
		<input type="text" name="username" placeholder="用户名" required pattern="[A-Za-z0-9_\x{4e00}-\x{9fa5}]{3,20}" />
		<input type="password" name="password" placeholder="初始密码（≥6 位）" required minlength="6" />
		<input type="text" name="email" placeholder="邮箱（可选）" />
		<input type="text" name="school" placeholder="学校（可选）" />
		<select name="role" title="角色">
			<option value="admin">管理员</option>
			<option value="superadmin">超级管理员</option>
		</select>
		<button type="submit" class="btn btn-primary"><i class="icon-plus"></i> 创建账号</button>
	</form>
</div>

<table class="table table-bordered table-condensed table-stripped">
	<thead style="background-color:#89cff0">
		<tr>
			<th>UID</th>
			<th>用户名</th>
			<th>角色</th>
			<th>状态</th>
			<th>上次登录</th>
			<th style="min-width:320px">操作</th>
		</tr>
	</thead>
	<tbody>
	<?php foreach ($data as $row):
		$isSuper = ($row->priviledge === 'superadmin');
		switch ($row->priviledge) {
			case 'superadmin': $roleLabel = '<span class="label label-important">超级管理员</span>'; break;
			case 'admin':      $roleLabel = '<span class="label label-warning">管理员</span>'; break;
			case 'restricted': $roleLabel = '<span class="label label-inverse">受限用户</span>'; break;
			default:           $roleLabel = '<span class="label">普通用户</span>';
		}
	?>
		<tr>
			<td><?=$row->uid?></td>
			<td><span class="label label-info name"><?=html_escape($row->name)?></span></td>
			<td><?=$roleLabel?></td>
			<td>
				<?php if ($row->isEnabled): ?>
					<span class="label label-success">启用</span>
				<?php else: ?>
					<span class="label label-important">停用</span>
				<?php endif; ?>
			</td>
			<td class="lastlogin"><?=$row->lastLogin?></td>
			<td>
			<?php if ($isSuper): ?>
				<span class="muted">受保护账号</span>
			<?php else: ?>
				<div class="dropdown" style="display:inline-block">
					<span class="label label-warning dropdown-toggle" data-toggle="dropdown" role="button">调整角色</span>
					<ul class="dropdown-menu" role="menu">
						<li><a onclick="access_page('superadmin/set_priviledge/<?=$row->uid?>/admin');">设为管理员</a></li>
						<li><a onclick="access_page('superadmin/set_priviledge/<?=$row->uid?>/user');">设为普通用户</a></li>
						<li><a onclick="access_page('superadmin/set_priviledge/<?=$row->uid?>/restricted');">设为受限用户</a></li>
						<li><a onclick="access_page('superadmin/set_priviledge/<?=$row->uid?>/superadmin');">设为超级管理员</a></li>
					</ul>
				</div>
				&nbsp;
				<a class="btn btn-mini" onclick="access_page('superadmin/toggle_status/<?=$row->uid?>');">
					<?=$row->isEnabled ? '停用' : '启用'?>
				</a>
				&nbsp;
				<form action="index.php/superadmin/reset_password/<?=$row->uid?>" method="post" style="display:inline">
					<input type="password" name="new_password" placeholder="新密码" required minlength="6" style="width:110px" />
					<button type="submit" class="btn btn-mini btn-primary">重置密码</button>
				</form>
				<?php if ((int)$row->uid !== $my_uid): ?>
					&nbsp;
					<button class="btn btn-mini btn-danger" onclick="del_user(<?=$row->uid?>, '<?=htmlspecialchars($row->name, ENT_QUOTES)?>')"><i class="icon-trash icon-white"></i> 删除</button>
				<?php endif; ?>
			<?php endif; ?>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>

<div class="modal hide fade" id="modal_confirm">
	<div class="modal-header">
		<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
		<h3>确认删除</h3>
	</div>
	<div class="modal-body">
		<p>确定要删除账号 <h3><div id="info"></div></h3> 吗？此操作不可恢复。</p>
	</div>
	<div class="modal-footer">
		<a class="btn" data-dismiss="modal">取消</a>
		<a class="btn btn-danger" id="do_delete">删除</a>
	</div>
</div>

<script type="text/javascript">
	function del_user(uid, name){
		$('#info').html(uid + '. ' + name);
		$('#do_delete').off('click').on('click', function(){
			$('#modal_confirm').modal('hide');
			access_page('superadmin/delete_user/' + uid);
		});
		$('#modal_confirm').modal({backdrop: 'static'});
	}
</script>
