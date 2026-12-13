<div style="text-align:center; padding: 5px">
	<div class="hero-unit">
		<h2 class="text-error"><?=lang('welcome_to')?> <?=$this->config->item('oj_title')?>!</h2>
		<p><?=sprintf(lang('based_on_os'), 'Ubuntu 18.04 LTS amd64')?></p>
		<p><?=sprintf(lang('powered_by'), 'CodeIgniter / Bootstrap')?></p>
	</div>

	<div class="container-fluid">
		<?php if (!empty($stats)): ?>
		<div class="row-fluid mb_10" id="oj-stats">
			<div class="thumbnail" style="padding:12px 16px">
				<div class="row-fluid" style="text-align:center">
					<div class="span2"><h3 style="margin:0;color:#2f6f9f"><?=$stats['problems']?></h3><small>题目</small></div>
					<div class="span2"><h3 style="margin:0;color:#2f6f9f"><?=$stats['users']?></h3><small>用户</small></div>
					<div class="span2"><h3 style="margin:0;color:#2f6f9f"><?=$stats['subs']?></h3><small>总提交</small></div>
					<div class="span2"><h3 style="margin:0;color:#2f6f9f"><?=$stats['today']?></h3><small>今日提交</small></div>
					<div class="span2"><h3 style="margin:0;color:#6a9a3d"><?=$stats['ac']?></h3><small>通过提交</small></div>
					<div class="span2"><h3 style="margin:0;color:#f0ad4e"><?=$stats['active']?></h3><small>24h 活跃</small></div>
				<div class="span2" id="oj-weekac"><h3 style="margin:0;color:#2f9f6f"><?=isset($stats['week_ac'])?$stats['week_ac']:0?></h3><small>本周通过人数</small></div>
					<div class="span2"><h3 style="margin:0;color:#6a9a3d"><?=$stats['today_ac']?></h3><small>今日通过</small></div>
					<div class="span2"><h3 style="margin:0;color:#2f6f9f"><?=$stats['new_users']?></h3><small>今日新人</small></div>
				</div>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($my_progress)): ?>
		<div class="row-fluid mb_10" id="oj-myprogress">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 6px">我的进度 <span class="muted" style="font-size:12px">已通过 <?=$my_progress->solved?> / <?=$my_progress->total?> 题（<?=$my_progress->percent?>%）</span></h5>
				<div class="progress" style="height:10px;margin:0"><div class="bar bar-success" style="width:<?=$my_progress->percent?>%"></div></div>
			</div>
		</div>
		<?php endif; ?>

		<?php if (!empty($new_users)): ?>
		<div class="row-fluid mb_10" id="oj-newusers">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 8px">新来的同学</h5>
				<?php foreach ($new_users as $u): ?>
					<a class="label label-info" style="margin:0 6px 6px 0;display:inline-block" href="#community/profile/<?=$u->uid?>" onclick="return load_page('community/profile/<?=$u->uid?>')"><?=html_escape($u->name)?></a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<div class="row-fluid mb_10" id="oj-home-recent">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 8px">最近浏览 <span class="muted" style="font-size:12px">（本机记录）</span></h5>
				<div id="oj_recent_problems"></div>
			</div>
		</div>
<script>
(function(){
	var box = $('#oj_recent_problems'); if (!box.length) return;
	var arr = []; try { arr = JSON.parse(localStorage.getItem('oj_recent_problems')||'[]'); } catch(e){}
	if (!arr.length){ var __r = box.closest('#oj-home-recent'); if (__r.length) __r.hide(); return; }
	box.html(arr.map(function(x){
		var t = $('<div>').text(x.title || ('题目 ' + x.pid)).text();
		return '<a class="btn btn-mini" style="margin:0 6px 6px 0" href="#main/show/'+x.pid+'" onclick="return load_page(\'main/show/'+x.pid+'\')">'+x.pid+'. '+t+'</a>';
	}).join(''));
})();
</script>
		<?php if (!empty($recommend)): ?>
		<div class="row-fluid mb_10" id="oj-recommend">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 8px">随便做几题</h5>
				<?php foreach ($recommend as $p): ?>
					<a class="btn btn-mini" href="#main/show/<?=$p->pid?>" onclick="return load_page('main/show/<?=$p->pid?>')">
						<?=$p->pid?>. <?=html_escape($p->title)?>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($pinned)): ?>
		<div class="row-fluid mb_10" id="oj-pinned">
			<div class="thumbnail" style="padding:12px 16px; border-left:4px solid #c0a030">
				<h5 style="margin:0 0 6px"><i class="icon-pin"></i> 置顶讨论</h5>
				<?php foreach ($pinned as $__pn): ?>
				<div style="padding:2px 0;font-size:13px">
					<a href="#community/thread/<?=$__pn->idPost?>" onclick="return load_page('community/thread/<?=$__pn->idPost?>')"><?=html_escape($__pn->title)?></a>
					<?php if (!empty($__pn->pid)): ?><span class="muted" style="font-size:11px">（题 <?=$__pn->pid?>）</span><?php endif; ?>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($beginner)): ?>
		<div class="row-fluid mb_10" id="oj-beginner">
			<div class="thumbnail" style="padding:12px 16px; border-left:4px solid #6a9a3d">
				<h5 style="margin:0 0 6px"><i class="icon-legal"></i> 新手推荐 <span class="muted" style="font-size:12px">（通过率高、适合入门，最近 5 道）</span></h5>
				<?php foreach ($beginner as $__bg): ?>
				<div style="padding:2px 0;font-size:12px">
					<a href="#main/show/<?=$__bg->pid?>" onclick="return load_page('main/show/<?=$__bg->pid?>')"><?=$__bg->pid?>. <?=html_escape($__bg->title)?></a>
					<span class="muted"> · 通过 <?=(int)$__bg->solvedCount?> / 提交 <?=(int)$__bg->submitCount?></span>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($top_users)): ?>
		<div class="row-fluid mb_10" id="oj-topusers">
			<div class="thumbnail" style="padding:12px 16px; border-left:4px solid #2f6f9f">
				<h5 style="margin:0 0 6px"><i class="icon-star"></i> 活跃用户 <span class="muted" style="font-size:12px">（按通过题数 Top3）</span></h5>
				<?php $__ti = 0; foreach ($top_users as $__tu): $__ti++; ?>
				<div style="padding:2px 0;font-size:12px">
					<span class="muted">#<?=$__ti?></span> <a href="#community/profile/<?=$__tu->uid?>" onclick="return load_page('community/profile/<?=$__tu->uid?>')"><?=html_escape($__tu->name)?></a> <?php $__lv=oj_level((int)(isset($__tu->solvedCount)?$__tu->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:2px">Lv.<?=$__lv['lv']?></span>
					<span class="muted"> · 通过 <?=(int)$__tu->solvedCount?> 题</span>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($backlog)): ?>
		<div class="row-fluid mb_10" id="oj-backlog">
			<div class="thumbnail" style="padding:12px 16px; border-left:4px solid #d9534f">
				<h5 style="margin:0 0 6px"><i class="icon-time"></i> 待补题 <span class="muted" style="font-size:12px">（已收藏但还没通过，最近 5 道）</span></h5>
				<?php foreach ($backlog as $__bl): ?>
				<div style="padding:2px 0;font-size:12px">
					<a href="#main/show/<?=$__bl->pid?>" onclick="return load_page('main/show/<?=$__bl->pid?>')"><?=$__bl->pid?>. <?=html_escape($__bl->title)?></a>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($weekly)): ?>
		<div class="row-fluid mb_10" id="oj-weekly">
			<div class="thumbnail" style="padding:12px 16px; border-left:4px solid #7b5ec7">
				<h5 style="margin:0 0 6px"><i class="icon-fire"></i> 本周一题 <span class="muted" style="font-size:12px">（每周一 0 点更新，本周内做完算打卡）</span></h5>
				<a class="btn btn-warning" href="#main/show/<?=$weekly->pid?>" onclick="return load_page('main/show/<?=$weekly->pid?>')">
					<?=$weekly->pid?>. <?=html_escape($weekly->title)?>
				</a>
				<span class="muted" style="font-size:12px;margin-left:8px">通过 <?=(int)$weekly->solvedCount?> · 提交 <?=(int)$weekly->submitCount?></span>
			</div>
		</div>
		<?php endif; ?>

		<?php if (!empty($daily)): ?>
		<div class="row-fluid mb_10" id="oj-daily">
			<div class="thumbnail" style="padding:12px 16px; border-left:4px solid #6a9a3d">
				<h5 style="margin:0 0 6px"><i class="icon-book"></i> 每日一题 <span class="muted" style="font-size:12px">（每天 0 点自动更换）</span></h5>
				<a class="btn btn-success" href="#main/show/<?=$daily->pid?>" onclick="return load_page('main/show/<?=$daily->pid?>')">
					<?=$daily->pid?>. <?=html_escape($daily->title)?>
				</a>
				<span class="muted" style="font-size:12px;margin-left:8px">通过 <?=(int)$daily->solvedCount?> · 提交 <?=(int)$daily->submitCount?></span>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($recent_acs)): ?>
		<div class="row-fluid mb_10" id="oj-recentacs">
			<div class="thumbnail" style="padding:12px 16px; border-left:4px solid #2f9f6f">
				<h5 style="margin:0 0 6px"><i class="icon-ok-circle"></i> 刚刚通过 <span class="muted" style="font-size:12px">（最近 5 条 AC）</span></h5>
				<?php foreach ($recent_acs as $__ra): ?>
				<div style="font-size:12px;padding:2px 0">
					<a href="#community/profile/<?=$__ra->uid?>" onclick="return load_page('community/profile/<?=$__ra->uid?>')"><?=html_escape($__ra->name ? $__ra->name : ('uid'.$__ra->uid))?></a> <?php $__lv=oj_level((int)(isset($__ra->solvedCount)?$__ra->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span>
					通过了 <a href="#main/show/<?=$__ra->pid?>" onclick="return load_page('main/show/<?=$__ra->pid?>')"><?=$__ra->pid?>. <?=html_escape($__ra->title)?></a>
					<span class="muted">· <?=html_escape($__ra->submitTime)?></span>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($next_contest)): ?>
		<div class="row-fluid mb_10" id="oj-countdown">
			<div class="thumbnail" style="padding:12px 16px; border-left:4px solid #2f6f9f">
				<h5 style="margin:0 0 6px"><i class="icon-time"></i> 下一场比赛：
					<a href="#contest/home/<?=$next_contest->cid?>" onclick="return load_page('contest/home/<?=$next_contest->cid?>')"><?=html_escape($next_contest->title)?></a>
				</h5>
				<div id="cd_text" class="muted" style="margin:0">计算中…</div>
				<div class="muted" style="font-size:12px; margin-top:4px"><?=html_escape($next_contest->startTime)?> 开赛 · <?=html_escape($next_contest->endTime)?> 结束</div>
			</div>
		</div>
		<script>
		(function(){
			var start = <?=(int)$next_start?> * 1000, end = <?=(int)$next_end?> * 1000;
			function fmt(ms){
				var s = Math.floor(ms / 1000), d = Math.floor(s / 86400), h = Math.floor((s % 86400) / 3600), m = Math.floor((s % 3600) / 60), sec = s % 60;
				return d + ' 天 ' + h + ' 时 ' + m + ' 分 ' + sec + ' 秒';
			}
			function tick(){
				var el = document.getElementById('cd_text');
				if (!el) return;
				var now = Date.now();
				if (now < start) el.innerHTML = '距离开赛还有 <strong>' + fmt(start - now) + '</strong>';
				else if (now < end) el.innerHTML = '<span class="label label-important">进行中</span> 剩余 ' + fmt(end - now);
				else el.innerHTML = '已结束';
			}
			tick();
			setInterval(tick, 1000);
		})();
		</script>
		<?php endif; ?>
		<?php if (!empty($feed)): ?>
		<div class="row-fluid mb_10" id="oj-feed">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 8px">全站动态 <span class="muted" style="font-size:12px">最近发生的事</span></h5>
				<ul class="unstyled" style="margin:0;font-size:13px">
				<?php foreach ($feed as $f): ?>
					<li style="padding:4px 0;border-bottom:1px dashed #eee">
						<?php if ($f->kind == 'ac'): ?>
							<span class="label label-success">AC</span>
							<?php if ($f->uid): ?><a href="#community/profile/<?=$f->uid?>" onclick="return load_page('community/profile/<?=$f->uid?>')"><?=html_escape($f->uname)?></a><?php if ((int)$f->uid > 0){ $__lv=oj_level((int)(isset($f->solved)?$f->solved:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span><?php } ?><?php else: ?>某同学<?php endif; ?>
							通过了 <a href="#main/show/<?=$f->pid?>" onclick="return load_page('main/show/<?=$f->pid?>')"><?=html_escape($f->title)?></a>
						<?php elseif ($f->kind == 'solution'): ?>
							<span class="label label-info">题解</span>
							<?php if ($f->uid): ?><a href="#community/profile/<?=$f->uid?>" onclick="return load_page('community/profile/<?=$f->uid?>')"><?=html_escape($f->uname)?></a><?php if ((int)$f->uid > 0){ $__lv=oj_level((int)(isset($f->solved)?$f->solved:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span><?php } ?><?php endif; ?>
							为 <a href="#main/show/<?=$f->pid?>" onclick="return load_page('main/show/<?=$f->pid?>')"><?=html_escape($f->title)?></a> 写了题解
							<a class="muted" href="#community/thread/<?=$f->idPost?>" onclick="return load_page('community/thread/<?=$f->idPost?>')">查看</a>
						<?php elseif ($f->kind == 'user'): ?>
							<span class="label">新同学</span>
							<a href="#community/profile/<?=$f->uid?>" onclick="return load_page('community/profile/<?=$f->uid?>')"><?=html_escape($f->uname)?></a><?php if ((int)$f->uid > 0){ $__lv=oj_level((int)(isset($f->solved)?$f->solved:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span><?php } ?> 加入了土豆思维
						<?php elseif ($f->kind == 'contest'): ?>
							<span class="label label-warning">比赛</span>
							<a href="#contest/home/<?=$f->cid?>" onclick="return load_page('contest/home/<?=$f->cid?>')"><?=html_escape($f->title)?></a>
							将于 <?=html_escape($f->time)?> 开赛
						<?php endif; ?>
						<span class="muted" style="float:right;font-size:12px"><?=html_escape($f->time)?></span>
					</li>
				<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<?php endif; ?>

		<?php if (!empty($hot)): ?>
		<?php if (!empty($hours)): $__hm = array(); foreach ($hours as $__hh) $__hm[(int)$__hh->seg] = (int)$__hh->c;
		$__hmax = 1; foreach ($__hm as $__v) if ($__v > $__hmax) $__hmax = $__v; ?>
		<div class="row-fluid mb_10" id="oj-hours">
			<div class="thumbnail" style="padding:10px 14px">
				<h5 style="margin:0 0 8px">今日提交时段分布 <span class="muted" style="font-size:12px">（每 3 小时一段，共 <?=array_sum($__hm)?> 次）</span></h5>
				<?php for ($__s = 0; $__s < 8; $__s++): $__c2 = isset($__hm[$__s]) ? $__hm[$__s] : 0; ?>
					<div style="display:inline-block;width:12%;text-align:center;vertical-align:bottom">
						<div style="font-size:11px;color:#888"><?=$__c2?></div>
						<div title="<?=$__s*3?>–<?=$__s*3+3?> 点 · <?=$__c2?> 次" style="height:<?=max(2, round($__c2 / $__hmax * 30))?>px;margin:0 5px;background:#6b8fbf;border-radius:2px"></div>
						<div style="font-size:10px;color:#999"><?=$__s*3?>-<?=$__s*3+3?></div>
					</div>
				<?php endfor; ?>
			</div>
		</div>
		<?php endif; ?>

		<div class="row-fluid mb_10" id="oj-hot">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 8px">近 7 天最热题目 <span class="muted" style="font-size:12px">（按提交量）</span></h5>
				<ul class="unstyled" style="margin:0;font-size:13px">
				<?php $__hi = 0; foreach ($hot as $h): $__hi++; ?>
					<li style="padding:3px 0">
						<span class="label <?=$__hi == 1 ? 'label-important' : ''?>"><?=$__hi?></span>
						<a href="#main/show/<?=$h->pid?>" onclick="return load_page('main/show/<?=$h->pid?>')"><?=html_escape($h->title)?></a>
						<span class="muted" style="font-size:12px"> · <?=(int)$h->c?> 次提交</span>
					</li>
				<?php endforeach; ?>
				</ul>
			</div>
		</div>
		<?php endif; ?>

		<?php if (!empty($latest)): ?>
		<div class="row-fluid mb_10" id="oj-latest">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 8px">最新提交 <span class="muted" style="font-size:12px">实时战况</span></h5>
				<table class="table table-condensed" style="margin:0">
					<thead><tr><th style="width:80px">结果</th><th>题目</th><th style="width:20%">提交者</th><th style="width:22%">时间</th></tr></thead>
					<tbody>
					<?php foreach ($latest as $s): ?>
					<tr>
						<td><?=Main::_convert_status((int)$s->status)?></td>
						<td><a href="#main/show/<?=$s->pid?>" onclick="return load_page('main/show/<?=$s->pid?>')"><?=html_escape($s->title)?></a></td>
						<td><?=html_escape(isset($s->name) ? $s->name : '——')?> <?php $__lv=oj_level((int)(isset($s->solvedCount)?$s->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px">Lv.<?=$__lv['lv']?></span></td>
						<td class="muted"><?=html_escape($s->submitTime)?></td>
					</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($latest_problems)): ?>
		<div class="row-fluid mb_10" id="oj-latest-problems">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 8px"><i class="icon-plus-sign"></i> 最新加入题目 <span class="muted" style="font-size:12px">（最近收录 5 道）</span></h5>
				<?php foreach ($latest_problems as $__lp): ?>
				<div style="padding:2px 0;font-size:12px">
					<a href="#main/show/<?=$__lp->pid?>" onclick="return load_page('main/show/<?=$__lp->pid?>')"><?=$__lp->pid?>. <?=html_escape($__lp->title)?></a>
					<span class="muted"> · 通过 <?=(int)$__lp->solvedCount?> / 提交 <?=(int)$__lp->submitCount?></span>
				</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($notice)): ?>
		<div class="row-fluid mb_10">
			<div class="thumbnail" style="padding:12px 16px; border-left:4px solid #f0ad4e">
				<h5 style="margin:0 0 6px"><i class="icon-bullhorn"></i> 公告
					<a href="javascript:void(0)" id="oj_notice_fold" style="font-size:12px;margin-left:8px;font-weight:normal" onclick="oj_notice_toggle()">收起</a>
				</h5>
				<div id="oj_notice_body">
				<?php if (mb_strlen($notice) > 40): ?>
				<style>@keyframes oj_ticker{0%{transform:translateX(100%)}100%{transform:translateX(-100%)}}</style>
				<div class="oj-ticker" style="overflow:hidden;white-space:nowrap;margin:0" onmouseover="this.firstChild.style.animationPlayState='paused'" onmouseout="this.firstChild.style.animationPlayState='running'">
					<span style="display:inline-block;animation:oj_ticker 22s linear infinite"><?=html_escape(str_replace(array("\r","\n"), ' ', $notice))?></span>
				</div>
				<?php else: ?>
				<div class="text-left" style="margin:0"><?=nl2br(html_escape($notice))?></div>
				<?php endif; ?>
				</div>
				<script>
				if (localStorage.getItem('oj_notice_fold') === '1'){ $('#oj_notice_body').hide(); $('#oj_notice_fold').text('展开'); }
				function oj_notice_toggle(){
					var b = $('#oj_notice_body');
					if (b.is(':visible')){ b.slideUp(120); $('#oj_notice_fold').text('展开'); localStorage.setItem('oj_notice_fold','1'); }
					else { b.slideDown(120); $('#oj_notice_fold').text('收起'); localStorage.setItem('oj_notice_fold','0'); }
				}
				</script>
			</div>
		</div>
		<?php endif; ?>
		<div class="row-fluid mb_10" id="quick-entry">
			<div class="thumbnail" style="padding:12px 16px">
				<h5 style="margin:0 0 10px">快捷入口</h5>
				<div style="text-align:center">
					<a class="btn btn-primary" href="#main/problemset" onclick="return load_page('main/problemset')">题库</a>
					<?php if ($this->user->is_logged_in()): ?><a class="btn" href="#main/status" onclick="return load_page('main/status')">提交记录</a><?php endif; ?>
					<a class="btn" href="#contest" onclick="return load_page('contest')">比赛</a>
					<a class="btn" href="#community/forum" onclick="return load_page('community/forum')">讨论区</a>
					<a class="btn" href="#community/chat" onclick="return load_page('community/chat')">聊天室</a>
					<a class="btn" href="#community/solutions" onclick="return load_page('community/solutions')">题解</a>
					<?php if ($this->user->is_logged_in()): ?><a class="btn" href="#community/messages" onclick="return load_page('community/messages')">站内信</a><?php endif; ?>
					<a class="btn" href="#main/ranklist" onclick="return load_page('main/ranklist')">排行榜</a>
				</div>
			</div>
		</div>
		<?php if (!empty($expiration) && strtotime($expiration) - time() > 0): ?>
		<?php
			$available = strtotime($expiration) - time();
			$day = (int)($available / 24 / 60 / 60);
			$available -= $day * 24 * 60 * 60;
			$hour = (int)($available / 60 / 60);
			$available -= $hour * 60 * 60;
			$minute = (int)($available / 60);
			$available = rtrim(($day > 0 ? "$day ".lang('day').' ' : '').($hour > 0 ? "$hour ".lang('hour').' ' : '').(($minute > 0 || $day + $hour == 0) ? "$minute ".lang('minute').' ' : ''));
		?>
		<div class="row-fluid mb_10">
			<div class="thumbnail">
				<?php if (time() + $expire_notify_day_num * 24 * 60 * 60 > strtotime($expiration)): ?>
					<legend><h4 style="color:red"><?=lang('account_available').$available?></h4></legend>
					<h5 style="color:red">
						<?=lang('expiration_warning')?>
						<a href="javascript:void(0)" onclick="load_page('main/pay')" style="text-decoration:none; color:red"><?=lang('goto_pay')?></a>
					</h5>
				<?php else: ?>
					<h4><?=lang('account_available').$available?></h4>
				<?php endif; ?>
			</div>
		</div>
		<?php endif; ?>

		<div class="row-fluid mb_10">
			<div class="thumbnail">
				<legend><h4>FAQ: 为什么我的程序在本地跑没事，交到你的 OJ 上就挂了(ノ=Д=)ノ┻━┻</h4></legend>
				<ul class="text-left">
					<li><b>你的数组越界了，你的数组越界了，你的数组越界了！</b>一些隐藏的数组越界可能在本地不会报错，而到了 OJ 上由于运行环境发生了变化，才发生错误。数组越界不仅可能导致运行错误，也可能导致答案错误或超时等，这是由于数组越界干扰了其他内存导致的。</li>
					<li>不要使用 gets 等读取一行，因为这些函数使用换行符来判断行结束（当然也不要手动判断换行符）。Windows 下换行符是 \r\n，而 Linux 下换行符是 \n。假设此题的数据是在 Windows 下生成的，那么他的换行符是 \r\n，而 OJ 上的程序是在 Linux 下编译的，读取的换行符是 \n，这样就错了。</li>
					<li>请记得使用 %lld 而非 %I64d。</li>
					<li>如果出现了编译错误，记得旧版 g++ 可能不需要 #include&lt;cstring&gt;，而 OJ 上的 g++ 需要。</li>
					<li>如果你内存超限了，记住 OJ 是 64 位机器，指针占 8 字节内存。</li>
					<li>你的程序可能有精度等其他问题。</li>
					<li>如果很多人都挂了，也可能是 SPJ 由于上述原因挂了。</li>
				</ul>
			</div>
		</div>

		<div class="row-fluid mb_10">
			<div class="thumbnail">
				<legend><h4 style="margin:10px"><?=lang('users_online') . count($online)?></h4></legend>
				<p class="text-left" style="margin:10px">
					<?php foreach ($online as $name): ?>
						<a href="#users/<?=$name?>"><span class="label label-info"><?=$name?></span></a>
					<?php endforeach; ?>
				</p>
			</div>
		</div>
		
		<div class="row-fluid">
			<div class="thumbnail span3">
				<legend><h4><?=lang('language_available')?></h4></legend>
				<ul class="unstyled text-success">
					<li><strong>C</strong></li>
					<li><strong>C++ including C++11(0x)</strong></li>
					<li><strong>Pascal</strong></li>
				</ul>
			</div>
			<div id='extra-info' class="span9">
				<script> $('#extra-info').load('index.php/main/recentcontest'); </script>
				<!--
				OJ现已迁移至新版本YAUJ，主要改进了后端数据同步的稳定性和题目配置的灵活性。<br />
				鉴于某些SPJ使用了中文输出导致传输过程中乱码，迁移过程中没有处理，请找管理员重测<br />
				由于数据量较大，题目采用懒惰迁移，初次点开某题时可能卡顿不超过一分钟，请耐心等待。<br />
				原有的提交并未重测，鉴于机器配置不同，重测后得分可能发生变化。<br />
				某些题目SPJ编写不规范，评测机编译器版本较新，SPJ可能编译错误。如怀疑有此情况发生，请联系管理员。<br />
				鉴于代码相似度判断表现不佳，目前暂时取消。<br />
				如遇代码提交框行号显示混乱，请清除浏览器缓存后刷新<br />
				-->
				<!--
				<h4>Changelog</h4>
					<dl style="text-align: left" class="dl-horizontal">
						<dt>Oct.17 2014</dt>
						<dd>现在可以通过邮件重置密码，没有填写邮箱地址的可以在用户设置中填写，地址不被公开</dd>
						<dt>Aug.23 2014</dt>
						<dd>支持添加书签</dd>
						<dd>支持在statistic选择是否加载比赛前的提交（题目相当多时动画会相当卡）</dd>
						<dt>Aug.19 2014</dt>
						<dd>支持修改Description</dd>
						<dt>Aug.15 2014</dt>
						<dd>Custom Test新增输入文件上传</dd>
						<dt>Jul.12 2013</dt>
						<dd>Mail功能完成. 支持实时拉取数据.</dd>
						<dt>Apr.25  2013</dt>
						<dd>支持上传头像</dd>
						<dt>Apr.24  2013</dt>
						<dd>现在可以通过CustomTest自行在服务器上测试程序</dd>
						<dt>Apr.3  2013</dt>
						<dd>用户信息页面中新增各种统计.</dd>
						<dt>Apr.3  2013</dt>
						<dd>设置中可调ProblemSet中每页题数和Status中每页提交数</dd>
						<dt>Mar.17 2013</dt>
						<dd>现在未通过提交可以下载第一个未通过的数据。</dd>
					</dl>
				-->
				<!--
					Jan.13 2013:	现在管理员可以在Group页面看到Task的统计信息。 
				-->
			</div>
		</div>
	</div>
</div>
