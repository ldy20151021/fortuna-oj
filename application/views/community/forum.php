<div class="row-fluid">
	<div class="span12">
		<?php if (!empty($notice)): ?>
		<div class="alert alert-block alert-info"><strong>公告：</strong><?=html_escape($notice)?></div>
		<?php endif; ?>

		<div class="well" style="padding:12px 16px">
			<h4 style="margin:0">讨论区 <span class="muted" style="font-size:12px">共 <?=$total?> 个主题</span></h4>
			<p class="muted" style="margin:6px 0 0">交流解题思路、提问、分享经验。发帖请遵守学校规定，禁止灌水与人身攻击。</p>
		</div>

		<?php if (!empty($logged_in)): ?>
		<div class="well" id="oj_watch" style="padding:10px 16px">
			<h5 style="margin:0 0 6px"><i class="icon-bell"></i> 关键词订阅 <span class="muted" style="font-size:12px">（有新帖命中关键词时发站内信提醒，最多 10 个）</span></h5>
			<div class="input-append" style="margin:0 0 6px">
				<input id="watch_kw" class="input-medium" placeholder="比如：动态规划" onkeydown="if(event.keyCode===13){oj_watch_add();}" />
				<button class="btn" onclick="oj_watch_add()">订阅</button>
			</div>
			<div id="watch_list">
			<?php if (!empty($watches)): foreach ($watches as $w): ?>
				<span class="label label-info" id="watch_<?=$w->idWatch?>" style="margin:0 6px 6px 0;display:inline-block">
					<?=html_escape($w->keyword)?>
					<a href="javascript:;" style="color:#fff;margin-left:4px" onclick="oj_watch_del(<?=$w->idWatch?>)">×</a>
				</span>
			<?php endforeach; else: ?>
				<span class="muted" style="font-size:12px">还没有订阅关键词。</span>
			<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>

		<?php if (!empty($active_users)): ?>
		<div class="well" style="padding:10px 16px">
			<h5 style="margin:0 0 6px">近 7 天最活跃 <span class="muted" style="font-size:12px">（按发帖+回复数）</span></h5>
			<?php foreach ($active_users as $au): ?>
				<a class="label label-success oj-au" style="margin:0 6px 4px 0;display:inline-block" href="#community/profile/<?=$au->uid?>" onclick="return load_page('community/profile/<?=$au->uid?>')"><?=html_escape($au->name)?> · <?=(int)$au->c?></a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<div class="well" style="padding:10px 16px">
			<div class="input-append" style="margin:0">
				<input id="forum_q" class="input-xxlarge" placeholder="搜索主题标题或内容，回车即可" onkeydown="if(event.keyCode===13){forum_search();}" />
				<button class="btn" onclick="forum_search()">搜索</button>
				<button class="btn" onclick="$('#forum_q').val('');$('#search_result').html('')">清空</button>
			</div>
			<div id="search_result" style="margin-top:10px"></div>
		<div id="oj-recent-visited" style="margin:8px 0;display:none"></div>
			<div style="margin-top:6px">
				<input id="forum_pid" class="input-mini" placeholder="题号" value="<?=!empty($filter_pid)?(int)$filter_pid:''?>" onkeydown="if(event.keyCode===13){forum_pid_go();}" />
				<button class="btn btn-mini" onclick="forum_pid_go()">只看该题讨论</button>
				<?php if (!empty($filter_pid)): ?><a class="btn btn-mini" href="#community/forum/1/new" onclick="return load_page('community/forum/1/new')">取消题目筛选</a><?php endif; ?>
				<?php if (!empty($logged_in)): ?>
				<?php if (!empty($mine_only)): ?>
					<a class="btn btn-mini btn-inverse" href="#community/forum/1/new" onclick="return load_page('community/forum/1/new')">查看全部帖子</a>
				<?php else: ?>
					<a class="btn btn-mini" href="#community/forum/1/new?mine=1" onclick="return load_page('community/forum/1/new?mine=1')">只看我参与的</a>
				<?php endif; ?>
				<?php endif; ?>
			</div>
		</div>

		<?php if (!empty($is_admin)): ?>
		<div class="well">
			<h5>管理公告</h5>
			<textarea id="notice_text" class="input-block-level" rows="2" placeholder="首页 / 讨论区公告，留空则清除"><?=html_escape($notice)?></textarea>
			<button class="btn btn-inverse" onclick="notice_save()">保存公告</button>
			<span id="notice_msg" class="muted" style="margin-left:8px"></span>
		</div>
		<?php endif; ?>

		<?php if ($logged_in): ?>
		<div class="well">
			<h5>发表新主题</h5>
			<input id="nt_title" class="input-block-level" placeholder="标题（不超过 60 字）" maxlength="60" />
			<textarea id="nt_content" class="input-block-level" rows="4" placeholder="内容，支持纯文本"></textarea>
			<input id="nt_pid" class="input-small" placeholder="关联题号(可选)" />
			<input id="nt_tags" class="input-medium" placeholder="标签(可选，逗号分隔，最多3个)" />
			<button class="btn btn-primary" onclick="community_post()">发布</button>
			<span id="nt_msg" class="muted" style="margin-left:8px"></span>
		</div>
		<?php else: ?>
		<div class="alert">登录后可以发帖和回复。<a href="#main/login" onclick="return load_page('main/login')">去登录</a></div>
		<?php endif; ?>

		<?php if (!empty($filter_tag)): ?>
		<div class="alert" style="margin-bottom:8px">当前标签：<span class="label label-success"><?=html_escape($filter_tag)?></span>
			<a class="btn btn-mini" style="margin-left:8px" href="#community/forum/1/new" onclick="return load_page('community/forum/1/new')">取消筛选</a></div>
		<?php endif; ?>

		<?php if (!empty($latest_replies)): ?>
		<div class="well" style="padding:8px 14px;margin-bottom:8px">
			<span class="muted" style="font-size:12px">最新回复：</span>
			<?php foreach ($latest_replies as $lr): ?>
				<a style="font-size:12px;margin-right:10px" href="#community/thread/<?=$lr->replyTo?>" onclick="return load_page('community/thread/<?=$lr->replyTo?>')" title="<?=html_escape($lr->topicTitle)?>"><?=html_escape($lr->name)?> 回复《<?=html_escape(mb_substr($lr->topicTitle, 0, 14))?>》</a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<div class="form-inline" style="margin-bottom:8px" id="oj-author">
			<input id="forum_author" class="input-medium" placeholder="按作者昵称筛选" value="<?=html_escape(isset($filter_author) ? $filter_author : '')?>" onkeydown="if(event.keyCode===13){forum_author_go()}" />
			<button class="btn btn-mini" onclick="forum_author_go()">筛选作者</button>
			<?php if (!empty($filter_author)): ?>
				<span class="label label-info">作者：<?=html_escape($filter_author)?></span>
				<a class="btn btn-mini" href="#community/forum" onclick="return load_page('community/forum')">清除</a>
			<?php endif; ?>
		</div>

		<?php if (!empty($tag_cloud) || !empty($week_hot)): ?>
		<div class="row-fluid" style="margin-bottom:8px">
			<?php if (!empty($tag_cloud)): ?>
			<div class="span7 thumbnail" style="padding:8px 12px" id="oj-tagcloud">
				<span class="muted" style="font-size:12px">标签云：</span>
				<?php $__tcMax = 1; foreach ($tag_cloud as $__tc0) if ((int)$__tc0->c > $__tcMax) $__tcMax = (int)$__tc0->c; ?>
				<?php foreach ($tag_cloud as $__tc): $__sz = 11 + round((int)$__tc->c / $__tcMax * 5); ?>
					<a href="#community/forum/1/new?tag=<?=urlencode($__tc->tag)?>" onclick="return load_page('community/forum/1/new?tag=<?=urlencode($__tc->tag)?>')"
					   class="label label-success" style="margin:0 5px 5px 0;display:inline-block;font-size:<?=$__sz?>px"><?=html_escape($__tc->tag)?> <?=(int)$__tc->c?></a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<?php if (!empty($week_hot)): ?>
			<div class="span5 thumbnail" style="padding:8px 12px" id="oj-weekhot">
				<span class="muted" style="font-size:12px">本周热门帖：</span>
				<ul class="unstyled" style="margin:4px 0 0;font-size:12px">
				<?php $__wh = 0; foreach ($week_hot as $__w1): $__wh++; ?>
					<li style="padding:2px 0;overflow:hidden;white-space:nowrap;text-overflow:ellipsis"><span class="label"><?=$__wh?></span>
						<a href="#community/thread/<?=$__w1->idPost?>" onclick="return load_page('community/thread/<?=$__w1->idPost?>')"><?=html_escape($__w1->title)?></a>
						<span class="muted">· <?=(int)$__w1->views?></span></li>
				<?php endforeach; ?>
				</ul>
			</div>
			<?php endif; ?>
		</div>
		<?php endif; ?>

		<input id="forum_kw" class="input-medium" placeholder="过滤标题 / 作者…" oninput="forum_filter()" style="margin-bottom:8px;margin-right:8px" />
		<div id="forum_order" class="btn-group" style="margin-bottom:8px">
			<a class="btn btn-mini <?=isset($order) && $order=='hot' ? 'active' : ''?>" href="#community/forum/1/hot" onclick="return load_page('community/forum/1/hot')">🔥 热度</a>
			<a class="btn btn-mini <?=!isset($order) || $order=='new' ? 'active' : ''?>" href="#community/forum/1/new" onclick="return load_page('community/forum/1/new')">最新</a>
			<a class="btn btn-mini <?=isset($order) && $order=='replies' ? 'active' : ''?>" href="#community/forum/1/replies" onclick="return load_page('community/forum/1/replies')">回复最多</a>
			<a class="btn btn-mini <?=isset($order) && $order=='views' ? 'active' : ''?>" href="#community/forum/1/views" onclick="return load_page('community/forum/1/views')">浏览最多</a>
		<a class="btn btn-mini <?=isset($order) && $order=='like' ? 'active' : ''?>" href="#community/forum/1/like" onclick="return load_page('community/forum/1/like')">点赞最多</a>
			<a class="btn btn-mini" href="#community/forum/1/new?none=1" onclick="return load_page('community/forum/1/new?none=1')">待回复</a>
		</div>
		<?php if (!empty($logged_in)): ?>
		<div id="forum_mine" class="btn-group" style="margin:0 0 8px 6px">
			<button type="button" class="btn btn-mini active" onclick="forum_mine(0, this)">全部主题</button>
			<button type="button" class="btn btn-mini" onclick="forum_mine(1, this)">我参与的</button>
		<a class="btn btn-mini" id="oj_last_btn" href="#community/forum/1/last" onclick="return load_page('community/forum/1/last')">最后回复</a>
		<a class="btn btn-mini" href="#community/forum/1/fav" onclick="return load_page('community/forum/1/fav')">收藏最多</a>
		<a class="btn btn-mini" href="#community/forum/1/new?elite=1" onclick="return load_page('community/forum/1/new?elite=1')">只看精华</a>
		<a class="btn btn-mini" href="#community/forum/1/new?closed=1" onclick="return load_page('community/forum/1/new?closed=1')">只看已关闭</a>
		<a class="btn btn-mini" href="#community/forum/1/new?solved=1" onclick="return load_page('community/forum/1/new?solved=1')">只看已解决</a>
			<span class="muted" style="margin-left:8px;font-size:12px" id="forum_mine_cnt">共 <?=$mineCnt?> 个我参与的主题</span>
		</div>
		<?php endif; ?>
		<table class="table table-striped table-condensed">
			<thead><tr><th style="width:60%">主题</th><th>作者</th><th>回复</th><th>时间</th></tr></thead>
			<tbody>
			<?php if (empty($topics)): ?>
				<tr><td colspan="4" class="muted">还没有主题，来发第一帖吧。</td></tr>
			<?php else: foreach ($topics as $t): ?>
				<tr data-mine="<?=(isset($mine[(int)$t->idPost]) ? 1 : 0)?>">
					<td>
						<?php if (!empty($t->isPinned)): ?><span class="label label-important">置顶</span> <?php endif; ?><?php if (!empty($t->isSolved)): ?><span class="label label-success">已解决</span> <?php endif; ?><a href="#community/thread/<?=$t->idPost?>" onclick="return load_page('community/thread/<?=$t->idPost?>')"><?=html_escape($t->title)?></a>
						<?php if (!empty($t->isElite)): ?><span class="label label-warning">精华</span> <?php endif; ?>
						<?php if (!empty($t->isClosed)): ?><span class="label">已关闭</span> <?php endif; ?>
						<?php if (!empty($t->pid)): ?><span class="label label-info">题 <?=$t->pid?></span><?php endif; ?>
						<?php if (!empty($tags[(int)$t->idPost])): $__tcPal = array('label-success','label-info','label-warning','label-important','label-inverse'); foreach ($tags[(int)$t->idPost] as $__tg): $__tc = $__tcPal[abs(crc32($__tg)) % count($__tcPal)]; ?><a class="label oj_tag_color <?=$__tc?>" style="margin-left:4px" href="#community/forum/1/new?tag=<?=urlencode($__tg)?>" onclick="return load_page('community/forum/1/new?tag=<?=urlencode($__tg)?>')"><?=html_escape($__tg)?></a><?php endforeach; endif; ?>
						<span class="muted" style="font-size:11px;margin-left:6px">浏览 <?=(int)(isset($t->views)?$t->views:0)?></span>
				<span class="muted" style="font-size:11px;margin-left:6px" id="oj-favs">★ <?=(int)(isset($t->favs)?$t->favs:0)?></span>
					</td>
					<td><a href="#community/profile/<?=$t->uid?>" onclick="return load_page('community/profile/<?=$t->uid?>')"><?=html_escape(isset($t->name) ? $t->name : '——')?></a> <a class="muted oj-author-filter" style="font-size:11px" href="#community/forum/1/new?author=<?=urlencode(isset($t->name) ? $t->name : '')?>" onclick="return load_page('community/forum/1/new?author=<?=urlencode(isset($t->name) ? $t->name : '')?>')" title="只看该作者">🔍</a><?php /* oj_list_badge */ ?><?php if ((int)$t->uid === 1): ?> <span class="label label-info" style="font-size:10px">管理员</span><?php endif; ?><?php $__lv=oj_level((int)(isset($t->solvedCount)?$t->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:4px">Lv.<?=$__lv['lv']?> <?=$__lv['name']?></span></td>
					<td><?=(int)$t->replies?><?php if (!empty($t->last_name)): ?><div class="muted" style="font-size:11px">最后：<?=html_escape($t->last_name)?></div><?php endif; ?></td>
					<td class="muted"><?=html_escape($t->postTime)?></td>
				</tr>
			<?php endforeach; endif; ?>
			</tbody>
		</table>

		<?php $pages = max(1, (int)ceil($total / $per)); if ($pages > 1): ?>
		<div class="pagination"><ul>
			<?php for ($i = max(1, $page - 4); $i <= min($pages, $page + 4); $i++): ?>
			<li class="<?=$i == $page ? 'active' : ''?>"><a href="#community/forum/<?=$i?>/<?=isset($order)?$order:'new'?>" onclick="return load_page('community/forum/<?=$i?>/<?=isset($order)?$order:'new'?>')"><?=$i?></a></li>
			<?php endfor; ?>
		</ul></div>
		<?php endif; ?>
	</div>
</div>

<script>
function forum_pid_go(){
	var p = parseInt($('#forum_pid').val(), 10);
	load_page('community/forum/1/new' + (p > 0 ? '?pid=' + p : ''));
}

function forum_search(){
	var q = $('#forum_q').val().trim();
	if (!q) { $('#search_result').html(''); return; }
	$('#search_result').html('<span class="muted">搜索中…</span>');
	$.post('index.php/community/search', {q: q}, function(r){ $('#search_result').html(r); });
}
function notice_save(){
	$('#notice_msg').text('保存中…');
	$.post('index.php/community/set_notice', {notice: $('#notice_text').val()}, function(){
		load_page('community/forum');
	});
}
(function(){
	var t = $('#nt_title'), c = $('#nt_content'); if (!c.length) return;
	if (localStorage.getItem('oj_draft_title')) t.val(localStorage.getItem('oj_draft_title'));
	if (localStorage.getItem('oj_draft_content')) c.val(localStorage.getItem('oj_draft_content'));
	t.on('input', function(){ localStorage.setItem('oj_draft_title', t.val()); });
	c.on('input', function(){ localStorage.setItem('oj_draft_content', c.val()); });
})();
function community_post(){
	var t = $('#nt_title').val().trim(), c = $('#nt_content').val().trim();
	if (!t || !c) { $('#nt_msg').text('标题和内容不能为空'); return; }
	$('#nt_msg').text('发布中…');
	$.post('index.php/community/new_topic', {title: t, content: c, pid: $('#nt_pid').val() || 0, tags: $('#nt_tags').val() || ''}, function(r){
		$('#nt_msg').html('');
		if (r.indexOf('alert-error') >= 0) { $('#nt_msg').text('发布失败'); }
		else { localStorage.removeItem('oj_draft_title'); localStorage.removeItem('oj_draft_content'); load_page('community/forum'); }
	});
}
</script>

<script>
function oj_watch_add(){
	var kw = $('#watch_kw').val().trim();
	if (!kw) return;
	$.post('index.php/community/board_watch_add', {keyword: kw}, function(c){
		try { var r = JSON.parse(c); } catch(e) { return; }
		if (!r.ok){ alert(r.msg || '订阅失败'); return; }
		$('#watch_kw').val('');
		load_page('community/forum');
	});
}
function oj_watch_del(id){
	$.post('index.php/community/board_watch_del/' + id, {}, function(){
		$('#watch_' + id).remove();
	});
}

function renderRecentVisited(){
	var box = $('#oj-recent-visited'); if (!box.length) return;
	var arr = [];
	try{ arr = JSON.parse(localStorage.getItem('oj_recent_threads') || '[]'); }catch(e){}
	if (!arr.length){ box.hide(); return; }
	box.show().html('<span class="muted" style="font-size:12px">最近浏览：</span>' + arr.map(function(x){
		var safe = $('<div>').text(x.title || ('#' + x.id)).text();
		return '<a class="label" style="margin:0 4px" href="#community/thread/' + x.id + '" onclick="return load_page(\'community/thread/' + x.id + '\')">' + safe + '</a>';
	}).join(' '));
}
$(function(){ renderRecentVisited(); });

function forum_author_go(){
	var a = $('#forum_author').val().trim();
	load_page(a ? ('community/forum/1/new?author=' + encodeURIComponent(a)) : 'community/forum');
}

function forum_mine(st, btn){
function forum_filter(){
	var kw = ($('#forum_kw').val() || '').trim().toLowerCase();
	$('table.table-striped tbody tr').each(function(){
		if ($(this).find('td').length < 4) return;
		var t = $(this).text().toLowerCase();
		$(this).toggle(!kw || t.indexOf(kw) >= 0);
	});
}
	$('#forum_mine button').removeClass('active');
	$(btn).addClass('active');
	var total = 0, shown = 0;
	$('table.table-striped tbody tr').each(function(){
		if ($(this).find('td').length < 4) return;
		total++;
		var m = parseInt($(this).attr('data-mine'), 10) || 0;
		var show = (st === 0 || m === 1);
		$(this).toggle(show);
		if (show) shown++;
	});
	$('#forum_mine_cnt').text('本页显示 ' + shown + ' / ' + total + '（共 <?=$mineCnt?> 个我参与的）');
}
</script>
