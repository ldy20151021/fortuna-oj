<?php
	function strtrim($str){
		if (mb_strlen($str, 'UTF8') > 18) return (mb_substr($str, 0, 18, 'UTF8') . '..'); else return $str;
	}
?>
<?php $__li = $this->user->is_logged_in(); ?>

<script>
	var option_reverse_order = "<i class='icon-refresh'></i> <?=lang('reverse_order');?>";
	var option_show_in_control = "<i class='icon-user'></i> <?=lang('show_in_control');?>";
	var including_hidden = "<?=lang('including_hidden')?>";
	var option_select_starred = "<i class='icon-star'></i> <?=lang('select_starred')?>";
	var option_select_noted = "<i class='icon-tags'></i> <?=lang('select_noted')?>";
	var option_match_in_note = "<i class='icon-tags'></i> <?=lang('match_in_note')?>";
</script>
<script type="text/javascript" src="js/problemset.js?v=187"></script>
<!--
<style>
	th.spliter, td.spliter, td.uploader, td.chg_status, td.chg_nosubmit, td.btn_edit, td.btn_configure, td.btn_del
	{
		box-shadow: -7px 7px 5px #aaaaaa;
		position: relative;
	}
	th.spliter, td.spliter { z-index: 11 }
	td.uploader { z-index: 10; }
	td.chg_status { z-index: 9; }
	td.chg_nosubmit { z-index: 8; }
	td.btn_edit { z-index: 7; }
	td.btn_configure { z-index: 6; }
	td.btn_del { z-index: 5; }
</style>
-->
<div style="margin-left:10px; margin-right:10px">
	<div id="sort_bar" class="btn-group" style="margin-bottom:8px">
		<?php $__sort = isset($_GET['sort']) ? $_GET['sort'] : ''; ?>
		<button type="button" class="btn btn-mini <?=$__sort===''?'active':''?>" onclick="load_page('main/problemset')">默认题号</button>
		<button type="button" class="btn btn-mini <?=$__sort==='subs'?'active':''?>" onclick="load_page('main/problemset?sort=subs')">提交最多</button>
		<button type="button" class="btn btn-mini <?=$__sort==='solved'?'active':''?>" onclick="load_page('main/problemset?sort=solved')">通过最多</button>
		<button type="button" class="btn btn-mini <?=$__sort==='ac'?'active':''?>" onclick="load_page('main/problemset?sort=ac')">通过率最高</button>
		<button type="button" class="btn btn-mini <?=$__sort==='ac_asc'?'active':''?>" onclick="load_page('main/problemset?sort=ac_asc')">通过率最低</button>
		<button type="button" class="btn btn-mini <?=$__sort==='new'?'active':''?>" onclick="load_page('main/problemset?sort=new')">最新加入</button>
		<button type="button" class="btn btn-mini <?=$__sort==='fav'?'active':''?>" onclick="load_page('main/problemset?sort=fav')">收藏最多</button>
		<button type="button" class="btn btn-mini" id="oj_rand_pick" onclick="oj_rand_pick()">随机一题</button>
		<script>
		function oj_rand_pick(){
			var a = [];
			$('a[href^="#main/show/"]').each(function(){
				var m = ($(this).attr('href') || '').match(/#main\/show\/(\d+)/);
				if (m) a.push(m[1]);
			});
			if (!a.length){ load_page('main/problemset'); return; }
			var pid = a[Math.floor(Math.random() * a.length)];
			load_page('main/show/' + pid);
		}
		</script>
	</div>
	<div id="diff_bar" class="btn-group" style="margin-bottom:8px;margin-left:8px">
		<?php $__diff = isset($_GET['diff']) ? $_GET['diff'] : ''; ?>
		<?php $__sp = $__sort !== '' ? 'sort=' . $__sort : ''; ?>
		<button type="button" class="btn btn-mini <?=$__diff===''?'active':''?>" onclick="load_page('main/problemset<?=$__sp!==''?'?'.$__sp:''?>')">全部难度</button>
		<button type="button" class="btn btn-mini <?=$__diff==='easy'?'active':''?>" onclick="load_page('main/problemset<?=$__sp!==''?'?'.$__sp.'&':''?>diff=easy')">简单</button>
		<button type="button" class="btn btn-mini <?=$__diff==='mid'?'active':''?>" onclick="load_page('main/problemset<?=$__sp!==''?'?'.$__sp.'&':''?>diff=mid')">中等</button>
		<button type="button" class="btn btn-mini <?=$__diff==='hard'?'active':''?>" onclick="load_page('main/problemset<?=$__sp!==''?'?'.$__sp.'&':''?>diff=hard')">困难</button>
		<button type="button" class="btn btn-mini <?=$__diff==='none'?'active':''?>" onclick="load_page('main/problemset<?=$__sp!==''?'?'.$__sp.'&':''?>diff=none')">未评级</button>
	</div>
	<?php
		$__un = !empty($_GET['unsolved']);
		$__qa = array();
		if ($__sort !== '') $__qa[] = 'sort=' . $__sort;
		if ($__diff !== '') $__qa[] = 'diff=' . $__diff;
		if (!$__un) $__qa[] = 'unsolved=1';
		$__qs = implode('&', $__qa);
	?>
	<?php if ($__li): ?><div class="btn-group" style="margin-bottom:8px;margin-left:8px">
		<button type="button" class="btn btn-mini <?=$__un?'active btn-inverse':''?>" onclick="load_page('main/problemset<?=$__qs!==''?'?'.$__qs:''?>')"><?=$__un?'显示全部题目':'我未通过的题'?></button>
	</div><?php endif; ?>
	<?php
		$__at = !empty($_GET['attempted']);
		$__qb = array();
		if ($__sort !== '') $__qb[] = 'sort=' . $__sort;
		if ($__diff !== '') $__qb[] = 'diff=' . $__diff;
		if ($__at) $__qb[] = 'attempted=1';
		$__qbs = implode('&', $__qb);
	?>
	<?php if ($__li): ?><div class="btn-group" style="margin-bottom:8px;margin-left:8px">
		<button type="button" class="btn btn-mini <?=$__at?'active btn-danger':''?>" onclick="load_page('main/problemset<?=$__qbs!==''?'?'.$__qbs:''?>')"><?=$__at?'取消「做过没过」筛选':'我做过但没通过'?></button>
	</div><?php endif; ?>
	<?php
		$__sv = !empty($_GET['solved']);
		$__qc = array();
		if ($__sort !== '') $__qc[] = 'sort=' . $__sort;
		if ($__diff !== '') $__qc[] = 'diff=' . $__diff;
		if ($__sv) $__qc[] = 'solved=1';
		$__qcs = implode('&', $__qc);
	?>
	<?php if ($__li): ?><div class="btn-group" style="margin-bottom:8px;margin-left:8px">
		<button type="button" class="btn btn-mini <?=$__sv?'active btn-success':''?>" onclick="load_page('main/problemset<?=$__qcs!==''?'?'.$__qcs:''?>')"><?=$__sv?'取消「已通过」筛选':'我已通过'?></button>
	</div><?php endif; ?>
	<?php if ($__li): ?><div class="btn-group" style="margin-bottom:8px;margin-left:8px">
		<button type="button" class="btn btn-mini" id="oj_star_filter_btn" onclick="oj_filter_star(this)">只看我收藏</button>
	</div><?php endif; ?>
	<?php if ($__li): ?>
	<div class="btn-group" style="margin-bottom:8px;margin-left:8px">
		<select id="oj_list_sel" class="input-mini" onchange="oj_pick_list(this)" title="按题单筛选">
			<option value="">全部题单</option>
			<?php
				$__cur_list = trim((string)(isset($list_name) ? $list_name : ''));
				$__in_list = false;
				foreach ($list_names as $__ln) {
					if ($__ln === $__cur_list) $__in_list = true;
			?>
			<option value="<?=html_escape($__ln)?>" <?=$__ln===$__cur_list?'selected':''?>><?=html_escape($__ln)?></option>
			<?php } if ($__cur_list !== '' && !$__in_list): ?>
			<option value="<?=html_escape($__cur_list)?>" selected>当前：<?=html_escape($__cur_list)?></option>
			<?php endif; ?>
		</select>
	</div>
	<?php endif; ?>
<script>
function oj_filter_star(btn){
	var on = $(btn).toggleClass('btn-warning').hasClass('btn-warning');
	$('tbody tr').each(function(){
		var star = $(this).find('i[id^=star_icon_]');
		if (!star.length) return;
		var filled = star.hasClass('icon-star') && !star.hasClass('icon-white');
		$(this).toggle(!on || filled);
	});
}
function oj_pick_list(sel){
	var q = {};
	var hash = window.location.hash.split('?');
	if (hash.length > 1 && hash[1]) {
		hash[1].split('&').forEach(function(p){
			if (!p) return;
			var kv = p.split('=');
			q[decodeURIComponent(kv[0] || '')] = decodeURIComponent((kv[1] || '').replace(/\+/g, ' '));
		});
	}
	if (sel.value) q['list_name'] = sel.value; else delete q['list_name'];
	load_page('main/problemset' + ($.isEmptyObject(q) ? '' : '?' + $.param(q)));
}
</script>
	<div id="div_goto_pid" class="control-group input-prepend input-append">
		<span class="add-on"><strong><font color="#006652"><?=lang('problem_id')?></font></strong></span>
		<input type="number" min="1000" id="goto_pid" class="input-mini" />
		<div class="btn-group">
			<span id="goto_button" class="btn"><?=lang('go')?></span>
			<span class="btn dropdown-toggle" data-toggle="dropdown">
				<span class="caret"></span>
			</span>
			<ul class="dropdown-menu">
				<li><a id="btn_edit_pid"><?=lang('edit_problem')?></a></li>
				<li><a id="btn_configure_pid"><?=lang('configure_data')?></a></li>
			</ul>
		</div>
	</div>

	<button class="btn btn-primary pull-right" onclick="window.location.hash='admin/addproblem'"><?=lang('add_problem')?></button>
	<button class="btn btn-link pull-right" onclick="window.location.hash='admin/problemset?old_version'"><?=lang('old_version_admin')?></button>
</div>

<form class="form-inline" id="action_form" style="margin-left:10px; margin-right:10px">

	<div id="div_search" class="control-group input-prepend">
		<span class="add-on"><strong><font color="#006652"><?=lang('search_title_and_source')?></font></strong></span>
		<input type="text" id="search_content" class="input-xlarge" placeholder="Use '|' to split multiple keywords" value="<?=$keyword?>"/>
	</div>
	<div id="div_search" class="control-group input-prepend">
		<span class="add-on"><strong><font color="#006652"><?=lang('filter')?></font></strong></span>
	</div>
	<div id="div_search" class="control-group input-prepend">
		<span id="tag_ajax"></span>
		<script>
			var currentFilter = <?=$filter ? $filter : "[]"?>; // json encoded
			$("#tag_ajax").load("index.php/main/tagsearchbar");
		</script>
	</div>
	<span id="search_button" class="btn"><?=lang('search')?></span>
	<span id="random_problem" class="btn btn-inverse" style="margin-left:8px" onclick="oj_random_problem()">随机一题</span>
	<span id="adv_button" class="btn btn-link"><?=lang('p_advanced')?></span>
	
	<div id="div_goto_page" class="control-group input-prepend input-append pull-right">
		<span class="add-on"><strong><font color="#006652"><?=lang('page')?></font></strong></span>
		<input type="number" id="goto_page" min=1 class="input-mini" />
		<span id="btn_goto_page" class="btn"><?=lang('go')?></span>
	</div>
</form>

<?php
	$row_cnt = 0;
	$spanflag = false;
	foreach ($data as $row)
	{
		if (!$row->isShowed && !$this->user->is_admin() && $this->user->uid() != $row->uid) continue;
		$row_cnt++;
	}
?>

<script>
function oj_random_problem(){
	var links = $('.problemset_table a[href^="#main/show/"]');
	if (links.length === 0){ alert('当前页没有可做的题目'); return; }
	var h = $(links[Math.floor(Math.random() * links.length)]).attr('href').replace('#', '');
	window.location.hash = h;
}
</script>

<?php if ($__li): ?><div class="oj-ps-legend muted" style="font-size:12px;margin-bottom:6px">
		<i class="icon-ok" style="color:#2f9f6f"></i> 已通过 · <i class="icon-question-sign" style="color:#f0ad4e"></i> 提交过未通过 · <i class="icon-star"></i> 收藏 / 笔记
	</div><?php endif; ?>
	<div class="problemset_table"><table class="table table-bordered table-striped table-condensed table-hover">
	<thead style="background-color:#89cff0"><tr>
		<th>
			<?php if ($__li): ?>
			<i class="icon-info-sign" title="private bookmarks"></i>
			<i class="icon-resize-full" id="open_all_icon" title="open all notes" onclick="toggle_open_all();"></i>
			<?php endif; ?>
		</th>
		<th class="status"><?=lang('status')?></th>
		<th class="pid"><?=lang('problem_id')?></th>
		<th class="title"><?=lang('title')?></th>
		<th class="source"><?=lang('Problemset_source')?></th>
		<th class="solvedCount"><?=lang('solved')?></th>
		<th class="submitCount"><?=lang('submit')?></th>
		<th class="avg"><?=lang('average')?></th>
		<th class="spliter"></th>
		<th class="uploader"><?=lang('uploader')?></th>
		<th class="chg_status"><?=lang('show_hide')?></th>
		<th class="chg_nosubmit"><?=lang('allow_submit')?></th>
		<th class="btn_edit"><?=lang('edit_problem')?></th>
		<th class="btn_configure"><?=lang('configure_data')?></th>
		<th class="btn_del"></th>
	</tr></thead>
	
	<tbody>
	<?php
		$category = $this->session->userdata('show_category') == 1;
		foreach ($data as $row){
			if (!$row->isShowed && !$this->user->is_admin() && $this->user->uid() != $row->uid) continue;
			$pid = $row->pid;
	?>
			<tr style="height:0px">
				<td style="white-space:nowrap;background-color:#e8e8e8">
					<?php if ($__li): ?>
					<?php if (isset($row->bookmark) && $row->bookmark->note): ?>
						<i class="icon-tags" title="add notes" id="note_icon_<?=$row->pid?>" onclick="open_note(<?=$row->pid?>);"></i>
					<?php else: ?>
						<i class="icon-tags icon-white" title="add notes" id="note_icon_<?=$row->pid?>" onclick="open_note(<?=$row->pid?>);"></i>
					<?php endif ?>

					<?php if (isset($row->bookmark) && $row->bookmark->starred): ?>
						<i class="icon-star" title="unstar it" id="star_icon_<?=$row->pid?>" onclick="upd_star(<?=$row->pid?>);"></i>
					<?php else: ?>
						<i class="icon-star icon-white" title="star it" id="star_icon_<?=$row->pid?>" onclick="upd_star(<?=$row->pid?>);"></i>
					<?php endif ?>
					<?php endif; ?>
				</td>
				<td class="status oj-status-icon"><?php if (!empty($row->ac)): ?><i class="icon-ok" style="color:#2f9f6f" title="已通过"></i> <?php elseif ($row->status !== ''): ?><i class="icon-repeat" style="color:#999" title="尝试过"></i> <?php endif; ?><?=html_escape($row->status)?></td>
				<td class="pid">
					<a href='#main/show/<?=$pid?>'><?=$pid?></a>
				</td>
				<td class="title">
					<a href="#main/show/<?=$pid?>"><?=html_escape($row->title)?></a>
				<?=oj_diff($row->solvedCount, $row->submitCount)?>
				<?php
					if ($category || $row->ac) {
						if (count($row->category) > 3)
							echo "<span class='pull-right'> … </span>";
						$cnt = 0;
						foreach ($row->category as $tag) {
							if (++$cnt > 3) break;
				?>
							<span class='label pull-right' style="cursor:pointer"
								onclick='window.location.href="#main/problemset?filter=<?=$tag->idCategory?>"'>
							<?=html_escape($tag->name)?>
							</span>
				<?php 	
						}
					} 
				?>
				</td>
				<td style="white-space:nowrap" class="source"><?=strtrim($row->source)?></td>
				<td class="solvedCount">
					<a href="#main/statistic/<?=$pid?>">
						<span class="badge badge-info"><?=$row->solvedCount?></span>
					</a>
					<?php $__ratio = (int)$row->submitCount > 0 ? min(100, (int)$row->solvedCount * 100 / (int)$row->submitCount) : 0; ?>
					<div class="progress oj-ratio-bar" style="width:60px;height:6px;margin:2px 0 0"><div class="bar" style="width:<?=$__ratio?>%;background:#2f9f6f"></div></div> <span class="muted oj-ratio-pct" style="font-size:11px"><?=round($__ratio)?>%</span>
				</td>
				<td class="submitCount">
					<a href="#main/statistic/<?=$pid?>">
						<span class="badge badge-info"><?=$row->submitCount?></span>
					</a>
				</td>
				<td class="avg">
					<span class="badge badge-info"><?=$row->average?> pts</span>
				</td>
				<?php
					if (!$spanflag):
				?>
						<td rowspan="<?=$row_cnt*2?>" class="spliter" style="height:100%">
							<button class="spliter btn"><i class="spliter"></i></button>
							<style>
								td.spliter {
									padding-right:0;
									padding-left:0;
									padding-top:0;
									padding-bottom:0;
								}
								button.spliter {
									width:100%;
									height:100%;
									padding-right:0;
									padding-left:0;
									padding-top:0;
									padding-bottom:0;
									margin-right:0;
									margin-left:0;
									margin-top:0;
									margin-bottom:0;
								}
							</style>
						</td>
				<?php if ($spliter == 'right'): ?>
					<script>
						(function(){
							$('i.spliter').addClass('icon-indent-left');
							var query = {};
							Object.assign(query, origin_query);
							query['spliter'] = 'left';
							$('button.spliter').click(function(){load_page(window.location.hash.split('?')[0] + '?' + $.param(query));});
						})();
					</script>
					<style> .solvedCount, .submitCount, .avg { display: none; } </style>
				<?php else: ?>
					<script>
						(function(){
							$('i.spliter').addClass('icon-indent-right');
							var query = {};
							Object.assign(query, origin_query);
							query['spliter'] = 'right';
							$('button.spliter').click(function(){load_page(window.location.hash.split('?')[0] + '?' + $.param(query));});
						})();
					</script>
					<style> .uploader, .chg_status, .chg_nosubmit, .btn_edit, .btn_configure, .btn_del { display: none; } </style>
				<?php endif; ?>
				<?php
						$spanflag = true;
					endif;
				?>
				<?php
					if ($this->user->is_admin() || $this->user->uid() == $row->uid)
					{
						$isShowed=($row->isShowed?	'<span class="label label-success">' . lang('showed') . '</span>':
								  ($row->reviewing?	'<span class="label label-inverse">' . lang('reviewing') . '</span>':
													'<span class="label label-important">' . lang('hidden') . '</span>'));
					} else
					{
						$isShowed=($row->isShowed?	'<span class="label">' . lang('showed') . '</span>':
								  ($row->reviewing?	'<span class="label">' . lang('reviewing') . '</span>':
													'<span class="label">' . lang('hidden') . '</span>'));
					}
					if ($row->hasControl)
					{
						$noSubmit=($row->noSubmit?	'<span class="label label-important">' . lang('disallowed') . '</span>':
													'<span class="label label-success">' . lang('allowed') . '</span>');
					} else
					{
						$noSubmit=($row->noSubmit?	'<span class="label">' . lang('disallowed') . '</span>':
													'<span class="label">' . lang('allowed') . '</span>');
					}
				?>
				<td class="uploader"><span class='label label-info'><?=$row->author?></span></td>
				<td class="chg_status row<?=$row->pid?>">
					<?php if ($this->user->is_admin() && ! $row->isShowed && $row->reviewing): ?>
						<button class="btn btn-small btn-success accept-btn"><?=lang('accept_review')?></button>
						<button class="btn btn-small btn-danger reject-btn"><?=lang('reject_review')?></button>
					<?php else: ?>
						<a><?=$isShowed?></a>
						<?php if ($row->isShowed && $this->user->load_priviledge($row->uid) != 'admin'):?>
							<i class="icon-question-sign" title="<?=lang('switch_back_unreviewed')?>"></i>
						<?php elseif ($this->user->is_admin()): ?>
							<i class="icon-question-sign" title="<?=lang('switch_hide_show')?>"></i>
						<?php elseif ($this->user->uid() == $row->uid): ?>
							<i class="icon-question-sign" title="<?=lang('switch_reviewing')?>"></i>
						<?php endif; ?>
					<?php endif; ?>
				</td>
				<td class="chg_nosubmit row<?=$row->pid?>"><a><?=$noSubmit?></a></td>
				<td class="btn_edit row<?=$row->pid?>"><button class='btn btn-mini'><?=lang('edit')?></button></td>
				<td class="btn_configure row<?=$row->pid?>"><button class='btn btn-mini'><?=lang('configure')?></button></td>
				<td class="btn_del row<?=$row->pid?>"><button class='close'>&times;</button></tr>
				<?php if ($this->user->is_admin() && ! $row->isShowed && $row->reviewing): ?>
					<script>
						(function(){
							var pid = <?=$row->pid?>;
							$("td.chg_status.row"+pid).children('.accept-btn').click(
								function(){access_page('#admin/approve_review/'+pid);}
							);
							$("td.chg_status.row"+pid).children('.reject-btn').click(
								function(){load_page('#admin/decline_review/'+pid);}
							);
						})();
					</script>
				<?php elseif ($this->user->is_admin() || $this->user->uid() == $row->uid): ?>
					<script>
						(function(){
							var pid = <?=$row->pid?>;
							$("td.chg_status.row"+pid).children('a').click(
								function(){access_page('#admin/change_problem_status/'+pid);}
							);
						})();
					</script>
				<?php endif; ?>
				<?php if ($row->hasControl): ?>
					<script>
						(function(){
							var pid = <?=$row->pid?>;
							$("td.chg_nosubmit.row"+pid).children('a').click(
								function(){access_page('#admin/change_problem_nosubmit/'+pid);}
							);
							$("td.btn_edit.row"+pid).children('button').click(
								function(){window.location.href='#admin/addproblem/'+pid;}
							);
							$("td.btn_configure.row"+pid).children('button').click(
								function(){window.location.href='#admin/dataconf/'+pid;}
							);
							$("td.btn_del.row"+pid).children('button').click(
								function(){delete_problem(pid, $(this));}
							);
						})();
					</script>
				<?php else: ?>
					<script>
						(function(){
							var pid = <?=$row->pid?>;
							$("td.btn_edit.row"+pid).children('button').addClass('disabled');
							$("td.btn_configure.row"+pid).children('button').addClass('disabled');
							$("td.btn_del.row"+pid).children('button').hide();
						})();
					</script>
				<?php endif; ?>
			</tr>
			<tr class="note_text_tr note_text_tr_<?=$row->pid?>" style="display:none">
				<td colspan="5">
					<div class="note_text_tr note_text_tr_<?=$row->pid?>" style="display:none">
						<input style="width:98%" \
	placeholder="Put your private note for this problem here." \
	maxlength="255" id="note_textarea_<?=$row->pid?>" \
	onblur="close_note(<?=$row->pid?>);" \
	value='<?php if (isset($row->bookmark) && ($row->bookmark->note)) echo $row->bookmark->note; ?>' \
	></input>
						<?php if (isset($row->bookmark) && ($row->bookmark->note)): ?>
							<script type="text/javascript">
								$(".note_text_tr_<?=$row->pid?>").addClass("note_text_tr_nonempty");
							</script>
						<?php endif ?>
					</div>
				</td>
				<td class="solvedCount" colspan="3"></td>
				<td class="chg_status" colspan="6"></td>
			</tr>
			<script type="text/javascript">
				$("#note_textarea_<?=$row->pid?>").live('keypress', function(event){
					if (event.keyCode == 13) close_note(<?=$row->pid?>);
				});
			</script>
		<?php } ?>
	</tbody>
</table></div>

<em><?=sprintf(lang('total_count'), $count)?></em>

<?=$this->pagination->create_links()?>

<div class="modal hide fade" id="modal_confirm">
	<div class="modal-header">
		<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
		<h3>Confirm</h3>
	</div>
	<div class="modal-body">
		<p>Are you sure to delete problem: </p>
		<h3><div id="info"></div></h3>
	</div>
	<div class="modal-footer">
		<a class="btn" data-dismiss="modal">Close</a>
		<a class="btn btn-danger" id="delete">Delete</a>
	</div>
</div>

<!-- End of file problemset.php -->

<script>
(function(){
	var parts = (location.hash.split('?')[1] || '').split('&');
	var cur = {};
	parts.forEach(function(kv){ var p = kv.split('='); if (p[0]) cur[p[0]] = decodeURIComponent(p[1] || ''); });
	if (cur.sort) localStorage.setItem('oj_ps_sort', cur.sort);
	if (cur.diff) localStorage.setItem('oj_ps_diff', cur.diff);
	if (!cur.sort && !cur.diff){
		var ss = localStorage.getItem('oj_ps_sort'), dd = localStorage.getItem('oj_ps_diff');
		if (ss || dd){
			var q = []; if (ss) q.push('sort=' + ss); if (dd) q.push('diff=' + dd);
			setTimeout(function(){ load_page('main/problemset?' + q.join('&')); }, 60);
		}
	}
})();
</script>
