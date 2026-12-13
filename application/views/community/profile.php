<div class="row-fluid">
	<div class="span12">
		<div class="well" style="padding:14px 18px">
			<div class="row-fluid">
				<div class="span2" style="text-align:center">
					<img id="prof_avatar" src="<?=!empty($user->avatar) ? html_escape($user->avatar) : 'images/potato.svg'?>" style="width:64px;height:64px;border-radius:50%;object-fit:cover;border:1px solid #ddd" />
					<?php if (!empty($is_self)): ?>
					<div style="margin-top:6px">
						<input type="file" id="avatar_file" accept="image/png,image/jpeg,image/gif,image/webp" style="display:none" onchange="prof_upload_avatar()" />
						<button class="btn btn-mini" onclick="$('#avatar_file').click()">更换头像</button>
						<?php if (!empty($user->avatar)): ?><button class="btn btn-mini" onclick="prof_reset_avatar()">恢复默认</button><?php endif; ?>
					</div>
					<?php endif; ?>
				</div>
				<div class="span7">
					<h3 style="margin:0"><?=html_escape($user->name)?>
						<?php $__lv=oj_level($user->solvedCount); ?>
						<span class="label" style="background:<?=$__lv['color']?>">Lv.<?=$__lv['lv']?> <?=$__lv['name']?></span>
						<?php if ($user->priviledge === 'admin'): ?><span class="label label-important">管理员</span><?php endif; ?>
					</h3>
					<?php $__pr=oj_level_progress($user->solvedCount); ?>
					<?php if (!$__pr['max']): ?>
					<div style="margin:6px 0 0">
						<div class="progress progress-striped" style="width:180px;height:10px;margin:2px 0 0">
							<div class="bar" style="width:<?=$__pr['pct']?>%"></div>
						</div>
						<span class="muted" style="font-size:11px">再做 <?=max(0,(int)$__pr['next']-(int)$user->solvedCount)?> 题升至 <?=html_escape($__pr['nextName'])?></span>
					</div>
					<?php else: ?>
					<span class="muted" style="font-size:11px">已达最高等级 · 传奇大佬</span>
					<?php endif; ?>
					<p class="muted" style="margin:4px 0 0">
						<?php if (!empty($user->School)): ?>学校：<?=html_escape($user->School)?> · <?php endif; ?>
						<?php if (!empty($user->registrationTime)): ?>注册于 <?=html_escape($user->registrationTime)?><?php endif; ?>
					</p>
					<p class="muted" style="margin:4px 0 0;font-size:12px">关注 <?= (int)$followee_total ?> · 粉丝 <?= (int)$follower_total ?><?php if (!empty($is_self)): ?> · <a href="#community/friends" onclick="return load_page('community/friends')">我的好友</a><?php endif; ?></p>
					<?php if (!empty($user->description)): ?>
					<p style="margin:6px 0 0"><?=nl2br(html_escape($user->description))?></p>
					<?php elseif (!empty($is_self)): ?>
					<p class="muted" style="margin:6px 0 0">还没有个性签名。</p>
					<?php endif; ?>
					<?php if (!empty($is_self)): ?>
					<div id="sig_form" style="display:none;margin-top:8px">
						<textarea id="sig_text" class="input-block-level" rows="2" maxlength="200" placeholder="写一句个性签名（最多 200 字）"><?=html_escape($user->description)?></textarea>
						<button class="btn btn-mini btn-primary" onclick="prof_save_sig()">保存</button>
						<button class="btn btn-mini" onclick="prof_edit_sig()">取消</button>
					</div>
					<?php endif; ?>
				</div>
				<div class="span3" style="text-align:right">
					<?php if (!empty($is_self)): ?><button class="btn btn-mini" onclick="prof_edit_sig()">编辑签名</button><?php endif; ?>
					<a class="btn btn-mini" href="#community/messages" onclick="return load_page('community/messages')">站内信<?= $unread > 0 ? ' <span class="badge badge-important">'.$unread.'</span>' : ''?></a>
					<?php if (!$is_self && (int)$me > 0): ?>
					<button class="btn btn-mini <?= !empty($is_following) ? 'btn-primary' : '' ?>" id="oj_follow_btn" onclick="follow_toggle(<?=(int)$user->uid?>)"><?= !empty($is_following) ? '已关注' : '关注' ?></button>
					<?php if (!empty($is_friend)): ?><span class="label label-success" style="margin-left:4px">互为好友</span><?php endif; ?>
					<?php endif; ?>
					<?php if ($is_admin): ?><a class="btn btn-mini" href="#admin/problemset" onclick="return load_page('admin/problemset')">题目管理</a><?php endif; ?>
				</div>
			</div>
			<hr />
			<div class="row-fluid" style="text-align:center">
				<div class="span2"><h3 style="margin:0;color:#2f6f9f"><?=(int)$user->solvedCount?></h3><small>通过题目</small></div>
				<div class="span2"><h3 style="margin:0;color:#2f6f9f"><?=(int)$user->submitCount?></h3><small>提交次数</small></div>
				<div class="span2"><h3 style="margin:0;color:#6a9a3d"><?=(int)$user->acCount?></h3><small>AC 次数</small></div>
				<div class="span2"><h3 style="margin:0;color:#f0ad4e"><?=(int)(isset($pstat->topics) ? $pstat->topics : 0)?></h3><small>主题</small></div>
				<div class="span2"><h3 style="margin:0;color:#f0ad4e"><?=(int)(isset($pstat->replies) ? $pstat->replies : 0)?></h3><small>回复</small></div>
				<div class="span2"><h3 style="margin:0;color:#c0392b"><?=(int)(isset($pstat->likes) ? $pstat->likes : 0)?></h3><small>获赞</small></div>
				<div class="span2"><h3 class="oj-bookmark-stat" style="margin:0;color:#7b5ec7"><?=count(array_filter($bookmarks, function($x){ return !empty($x->starred); }))?></h3><small>收藏题目</small></div>
				<div class="span2"><h3 class="oj-sol-stat" style="margin:0;color:#2f9f9f"><?=count($sols)?></h3><small>题解</small></div>
			</div>
			<div class="muted" style="text-align:center;font-size:12px;margin-top:6px">
				近 30 天有提交 <?=$active_days?> 天 · 当前连续打卡 <?=$streak?> 天 · 最长连续 <?=isset($max_streak)?(int)$max_streak:0?> 天
			<?php
			$__badges = array();
			if ((int)$user->solvedCount >= 1) $__badges[] = array('初出茅庐', '#2f6f9f');
			if ((int)$user->solvedCount >= 5) $__badges[] = array('五道小题', '#6a9a3d');
			if ((int)$user->solvedCount >= 20) $__badges[] = array('小有成就', '#f0ad4e');
			if ((int)$user->solvedCount >= 50) $__badges[] = array('刷题达人', '#c0392b');
			if ((int)$streak >= 3) $__badges[] = array('连续打卡 3 天', '#7b5ec7');
			if ((int)$user->submitCount >= 50) $__badges[] = array('提交 50 次', '#5bc0de');
			if ((int)$user->acCount >= 20) $__badges[] = array('常胜将军', '#d9534f');
			?>
			<?php if ($__badges): ?>
			<div id="oj-badges" style="text-align:center;margin-top:8px">
				<?php foreach ($__badges as $__bg): ?>
				<span class="label" style="margin:0 4px;padding:4px 10px;background:<?=$__bg[1]?>"><?=$__bg[0]?></span>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			</div>
			<?php if (!empty($visitors)): ?>
			<div style="margin-top:8px;text-align:center">
				<span class="muted oj-visitor-count" style="font-size:12px">最近访客（共 <?=isset($visitor_total)?$visitor_total:count($visitors)?> 位<?=isset($visitor_total)&&$visitor_total>count($visitors)?'，最近显示 '.count($visitors):''?>）：</span>
				<?php foreach ($visitors as $v): ?>
					<a class="label" style="margin:2px 4px 2px 0" href="#community/profile/<?=$v->visitor?>" onclick="return load_page('community/profile/<?=$v->visitor?>')" title="<?=html_escape($v->visitTime)?>"><?=html_escape($v->name)?></a><?php $__lv=oj_level((int)(isset($v->solvedCount)?$v->solvedCount:0)); ?><span class="label" style="background:<?=$__lv['color']?>;font-size:10px;margin-left:3px">Lv.<?=$__lv['lv']?></span><span class="muted oj-visitor-time" style="font-size:10px"> <?=substr((string)$v->visitTime, 5, 5)?></span>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<?php if (!empty($followees) || !empty($followers)): ?>
			<div style="margin-top:8px;text-align:center">
				<?php if (!empty($followees)): ?>
				<span class="muted" style="font-size:12px">关注（共 <?= (int)$followee_total ?>）：</span>
				<?php foreach ($followees as $f): ?>
					<a class="label" style="margin:2px 4px 2px 0" href="#community/profile/<?=$f->uid?>" onclick="return load_page('community/profile/<?=$f->uid?>')"><?=html_escape($f->name)?></a><?php if (!empty($f->is_friend)): ?><span class="label label-success" style="margin:2px 4px 2px 0;font-size:10px">好友</span><?php endif; ?>
				<?php endforeach; ?>
				<?php endif; ?>
				<?php if (!empty($followers)): ?>
				<div style="margin-top:4px">
					<span class="muted" style="font-size:12px">粉丝（共 <?= (int)$follower_total ?>）：</span>
					<?php foreach ($followers as $f): ?>
						<a class="label" style="margin:2px 4px 2px 0" href="#community/profile/<?=$f->uid?>" onclick="return load_page('community/profile/<?=$f->uid?>')"><?=html_escape($f->name)?></a><?php if (!empty($f->is_friend)): ?><span class="label label-success" style="margin:2px 4px 2px 0;font-size:10px">好友</span><?php endif; ?>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
			</div>
			<?php endif; ?>
		</div>

		<div class="well">
			<h5 style="margin:0 0 8px">提交热力图 <span class="muted" style="font-size:12px">（近 12 周，颜色越深当天提交越多）</span></h5>
			<?php
				$__start = strtotime('-83 days');
				$__max = 0;
				foreach ((array)$heat as $__v) if ($__v > $__max) $__max = $__v;
			?>
			<div style="display:flex;gap:4px;align-items:flex-start;overflow-x:auto">
			<?php for ($__w = 0; $__w < 12; $__w++): ?>
				<div style="display:flex;flex-direction:column;gap:3px">
				<?php for ($__d = 0; $__d < 7; $__d++):
					$__ts = strtotime('+' . ($__w * 7 + $__d) . ' days', $__start);
					$__date = date('Y-m-d', $__ts);
					$__c = isset($heat[$__date]) ? (int)$heat[$__date] : 0;
					$__color = $__c == 0 ? '#ebedf0' : ($__c <= 2 ? '#c6e48b' : ($__c <= 5 ? '#7bc96f' : ($__c <= 9 ? '#239a3b' : '#196127')));
				?>
					<div title="<?=$__date?> · <?=$__c?> 次提交" style="width:14px;height:14px;border-radius:3px;background:<?=$__color?>"></div>
				<?php endfor; ?>
				</div>
			<?php endfor; ?>
			</div>
			<div class="muted" style="font-size:12px;margin-top:8px">
				少
				<span style="display:inline-block;width:12px;height:12px;border-radius:2px;background:#ebedf0"></span>
				<span style="display:inline-block;width:12px;height:12px;border-radius:2px;background:#c6e48b"></span>
				<span style="display:inline-block;width:12px;height:12px;border-radius:2px;background:#7bc96f"></span>
				<span style="display:inline-block;width:12px;height:12px;border-radius:2px;background:#239a3b"></span>
				<span style="display:inline-block;width:12px;height:12px;border-radius:2px;background:#196127"></span>
				多 · 单日最多 <?=$__max?> 次提交
			</div>
		</div>

		<div class="well">
			<?php if (!empty($groups)): ?>
			<?php if (!empty($is_self)): ?>
			<h5 style="margin:20px 0 8px">我的关键词订阅 <span class="muted" style="font-size:12px">（讨论区有新帖命中就发站内信）</span></h5>
			<div id="oj_mywatch" style="margin-bottom:4px">
			<?php if (empty($my_watches)): ?>
				<span class="muted" style="font-size:12px">还没有订阅，去<a href="#community/forum" onclick="return load_page('community/forum')">讨论区</a>添加。</span>
			<?php else: foreach ($my_watches as $w): ?>
				<span class="label label-info" id="mywatch_<?=$w->idWatch?>" style="margin:0 6px 6px 0;display:inline-block"><?=html_escape($w->keyword)?>
					<a href="javascript:;" style="color:#fff;margin-left:4px" onclick="oj_mywatch_del(<?=$w->idWatch?>)">×</a></span>
			<?php endforeach; endif; ?>
			</div>
			<?php endif; ?>

			<?php if (!empty($liked_sols)): ?>
			<h5 style="margin:20px 0 8px">赞过的题解</h5>
			<ul class="unstyled" style="margin:0 0 4px;font-size:13px">
			<?php foreach ($liked_sols as $__ls): ?>
				<li style="padding:3px 0">
					<span class="label label-info">题 <?=$__ls->pid?></span>
					<a href="#community/thread/<?=$__ls->idPost?>" onclick="return load_page('community/thread/<?=$__ls->idPost?>')"><?=html_escape($__ls->title)?></a>
					<span class="muted" style="font-size:12px"> · <?=(int)$__ls->likes?> 赞</span>
				</li>
			<?php endforeach; ?>
			</ul>
			<?php endif; ?>

			<?php if (!empty($my_subs)): ?>
			<h5 style="margin:20px 0 8px">我订阅的帖子 <span class="muted" style="font-size:12px">（有新回复会发站内信）</span></h5>
			<ul class="unstyled" style="margin:0 0 4px;font-size:13px">
			<?php foreach ($my_subs as $__sb): ?>
				<li style="padding:3px 0">
					<?=!empty($__sb->isSolved) ? '<span class="label label-success">已解决</span> ' : ''?>
					<a href="#community/thread/<?=$__sb->idPost?>" onclick="return load_page('community/thread/<?=$__sb->idPost?>')"><?=html_escape($__sb->title)?></a>
					<span class="muted" style="font-size:12px"> · <?=html_escape($__sb->postTime)?></span>
				</li>
			<?php endforeach; ?>
			</ul>
			<?php endif; ?>

			<?php if (!empty($liked_posts)): ?>
			<h5 style="margin:20px 0 8px">赞过的帖子</h5>
			<ul class="unstyled" style="margin:0;font-size:13px">
			<?php foreach ($liked_posts as $lp): ?>
				<li style="padding:2px 0"><i class="icon-thumbs-up"></i> <a href="#community/thread/<?=$lp->idPost?>" onclick="return load_page('community/thread/<?=$lp->idPost?>')"><?=html_escape($lp->title)?></a>
				<span class="muted" style="font-size:12px"> · <?=html_escape($lp->postTime)?></span></li>
			<?php endforeach; ?>
			</ul>
			<?php endif; ?>

			<h5 style="margin:20px 0 8px">题单完成度</h5>
			<?php foreach ($groups as $g): $__pct = $g->total > 0 ? round($g->done * 100 / $g->total, 1) : 0; ?>
			<div style="margin-bottom:8px">
				<div style="font-size:12px"><?=html_escape($g->name)?> <span class="muted"><?=$g->done?> / <?=$g->total?> 题（<?=$__pct?>%）</span></div>
				<div class="progress" style="height:8px;margin:3px 0 0"><div class="bar bar-success" style="width:<?=$__pct?>%"></div></div>
			</div>
			<?php endforeach; ?>
			<?php endif; ?>

			<h5 style="margin:0 0 8px">参加过的比赛</h5>
			<?php if (!empty($combat)): ?>
			<div id="oj-combat" class="alert" style="margin:8px 0;padding:8px 12px">
				<?php if ($combat['n'] > 0): ?>
				<strong>比赛战绩：</strong>参加 <?=$combat['n']?> 场 · 提交 <?=$combat['subs']?> 次 · 通过 <?=$combat['solved']?> 题
				<?php else: ?>
				<span class="muted">比赛战绩：还没参加过比赛，去 <a href="#contest/index" onclick="return load_page('contest/index')">比赛列表</a> 看看。</span>
				<?php endif; ?>
				<span class="muted" style="font-size:12px">（平均每场 <?=$combat['n'] > 0 ? round($combat['solved'] / $combat['n'], 1) : 0?> 题）</span>
			</div>
			<?php endif; ?>

			<?php if (empty($my_contests)): ?>
				<p class="muted">还没有参加过比赛。</p>
			<?php else: ?>
			<table class="table table-condensed" style="font-size:12px">
				<thead><tr><th>比赛</th><th>时间</th><th>通过 / 提交</th></tr></thead>
				<tbody>
				<?php foreach ($my_contests as $mc): ?>
					<tr>
						<td><a href="#contest/home/<?=$mc->cid?>" onclick="return load_page('contest/home/<?=$mc->cid?>')"><?=html_escape($mc->title)?></a> <span class="label"><?=html_escape($mc->contestMode)?></span></td>
						<td class="muted"><?=html_escape(substr($mc->startTime, 0, 10))?></td>
						<td><span class="label label-success"><?=(int)$mc->solved?></span> / <?=(int)$mc->subs?></td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php endif; ?>

			<?php $__notes = array(); foreach ($bookmarks as $__b) if (!empty($__b->note)) $__notes[] = $__b; ?>
			<?php if (!empty($__notes)): ?>
			<div id="oj-mynotes" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px">我的笔记 <span class="muted" style="font-size:12px">（<?=count($__notes)?> 条，仅本人可见）</span></h5>
				<ul class="unstyled" style="margin:0;font-size:13px">
				<?php foreach ($__notes as $__n): ?>
					<li style="padding:4px 0;border-bottom:1px solid #f0f0f0">
						<a href="#main/show/<?=$__n->pid?>" onclick="return load_page('main/show/<?=$__n->pid?>')"><?=$__n->pid?>. <?=html_escape($__n->title ? $__n->title : ('题目 '.$__n->pid))?></a>
						<div class="muted" style="font-size:12px;white-space:pre-wrap"><?=html_escape($__n->note)?></div>
					</li>
				<?php endforeach; ?>
				</ul>
			</div>
			<?php endif; ?>

			<?php if (isset($month_ac)): ?>
			<div id="oj-monthcal" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px"><?=date('Y 年 n 月')?> 打卡 <span class="muted" style="font-size:12px">（有 AC 的日子标绿，深色=当天 AC 多）</span></h5>
				<table style="width:100%;table-layout:fixed;text-align:center;font-size:11px">
					<tr class="muted"><td>日</td><td>一</td><td>二</td><td>三</td><td>四</td><td>五</td><td>六</td></tr>
					<?php
					$__first = strtotime(date('Y-m-01'));
					$__daysN = (int)date('t', $__first);
					$__pad = (int)date('w', $__first);
					$__cells = array_fill(0, $__pad, '');
					for ($__d = 1; $__d <= $__daysN; $__d++) $__cells[] = $__d;
					while (count($__cells) % 7 !== 0) $__cells[] = '';
					foreach (array_chunk($__cells, 7) as $__wk): ?>
					<tr>
						<?php foreach ($__wk as $__d): ?>
							<?php if ($__d === ''): ?><td></td><?php else:
								$__key = date('Y-m-') . str_pad($__d, 2, '0', STR_PAD_LEFT);
								$__n = isset($month_ac[$__key]) ? $month_ac[$__key] : 0;
								$__bg = $__n >= 3 ? '#3d7a3d' : ($__n == 2 ? '#5cb85c' : ($__n == 1 ? '#a6d8a6' : 'transparent')); ?>
								<td title="<?=$__key?> · AC <?=$__n?> 次" style="padding:3px 0">
									<span style="display:inline-block;width:22px;height:22px;line-height:22px;border-radius:4px;background:<?=$__bg?>;color:<?=$__n ? '#fff' : '#999'?>"><?=$__d?></span>
								</td>
							<?php endif; ?>
						<?php endforeach; ?>
					</tr>
					<?php endforeach; ?>
				</table>
			</div>
			<?php endif; ?>

			<div class="well" id="oj-recent-viewed" style="padding:10px 14px;margin-bottom:10px">
			<h5 style="margin:0 0 8px">最近浏览 <span class="muted" style="font-size:12px">（本机记录，最近 10 道）</span></h5>
			<div id="oj_recent_problems"></div>
		</div>
<script>
(function(){
	var box = $('#oj_recent_problems'); if (!box.length) return;
	var arr = []; try { arr = JSON.parse(localStorage.getItem('oj_recent_problems')||'[]'); } catch(e){}
	if (!arr.length){ box.closest('.well').hide(); return; }
	box.html(arr.map(function(x){
		var t = $('<div>').text(x.title || ('题目 ' + x.pid)).text();
		return '<a class="btn btn-mini" style="margin:0 6px 6px 0" href="#main/show/'+x.pid+'" onclick="return load_page(\'main/show/'+x.pid+'\')">'+x.pid+'. '+t+'</a>';
	}).join(''));
})();
</script>
		<?php if (!empty($recent_seq)): ?>
			<div id="oj-recentseq" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px">最近 10 次提交 <span class="muted" style="font-size:12px">（左旧右新，绿=通过）</span></h5>
				<?php foreach (array_reverse($recent_seq) as $__rs): $__okc = ((int)$__rs->status === 0); ?>
				<a href="#main/code/<?=$__rs->sid?>" onclick="return load_page('main/code/<?=$__rs->sid?>')"
					title="<?=$__rs->pid?> · <?=$__okc ? '通过' : '未通过'?> · <?=html_escape($__rs->submitTime)?>"
					style="display:inline-block;width:22px;height:22px;line-height:22px;text-align:center;border-radius:3px;margin-right:4px;font-size:10px;color:#fff;background:<?=$__okc ? '#6a9a3d' : '#c0392b'?>">
					<?=$__okc ? 'A' : 'W'?></a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>

			<?php if (!empty($diff_bands) && array_sum($diff_bands) > 0): $__dbt = max(1, array_sum($diff_bands)); ?>
			<div id="oj-diffbands" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px">通过题目难度分布 <span class="muted" style="font-size:12px">（按全站通过率划分，共 <?=array_sum($diff_bands)?> 道）</span></h5>
				<?php foreach (array('easy' => array('简单', '#6a9a3d'), 'mid' => array('中等', '#e08b3a'), 'hard' => array('困难', '#c0392b')) as $__k => $__meta): ?>
				<div style="display:flex;align-items:center;gap:8px;font-size:12px;padding:2px 0">
					<span style="width:36px;color:#666"><?=$__meta[0]?></span>
					<span style="flex:1;height:10px;background:#eef;border-radius:5px;overflow:hidden">
						<span style="display:block;height:10px;width:<?=round($diff_bands[$__k] / $__dbt * 100)?>%;background:<?=$__meta[1]?>;border-radius:5px"></span>
					</span>
					<span class="muted" style="width:60px;text-align:right"><?=$diff_bands[$__k]?> 道</span>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>

			<?php if (!empty($school_mates)): ?>
			<div id="oj-mates" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px">同校同学 <span class="muted" style="font-size:12px">（<?=html_escape($my_school)?>，按通过题数排序，最多 12 位）</span></h5>
				<?php foreach ($school_mates as $__sm): ?>
				<a class="label" style="margin:2px 6px 2px 0;display:inline-block" href="#community/profile/<?=$__sm->uid?>" onclick="return load_page('community/profile/<?=$__sm->uid?>')" title="通过 <?=(int)$__sm->solvedCount?> 题"><?=html_escape($__sm->name)?> · <?=(int)$__sm->solvedCount?></a>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>

			<?php if (!empty($hour_pref) && array_sum($hour_pref) > 0): $__hm = max(1, max($hour_pref)); $__ht = array_sum($hour_pref); ?>
			<div id="oj-hourpref" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px">提交时段偏好 <span class="muted" style="font-size:12px">（近半年，共 <?=$__ht?> 次，每段 3 小时）</span></h5>
				<div style="display:flex;align-items:flex-end;gap:6px;height:90px">
					<?php foreach ($hour_pref as $__hi => $__hc): ?>
					<div style="flex:1;text-align:center">
						<div title="<?=($__hi*3)?>:00 - <?=($__hi*3+3)?>:00 共 <?=$__hc?> 次" style="height:<?=round($__hc / $__hm * 64)?>px;background:#6b8fbf;border-radius:3px 3px 0 0;margin:0 auto;min-height:<?=($__hc > 0 ? 2 : 1)?>px"></div>
						<div class="muted" style="font-size:10px"><?=($__hi*3)?></div>
					</div>
					<?php endforeach; ?>
				</div>
			</div>
			<?php endif; ?>
			<?php if (!empty($langs)): $__lgT = 0; foreach ($langs as $__lg) $__lgT += (int)$__lg->c; ?>
			<div id="oj-langrow" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px">常用语言 <span class="muted" style="font-size:12px">（按提交次数，共 <?=$__lgT?> 次）</span></h5>
				<?php foreach ($langs as $__lg): ?>
				<span class="label" style="margin:0 6px 4px 0;padding:4px 8px"><?=html_escape($__lg->language)?> <span class="muted" style="font-size:11px"><?=(int)$__lg->c?> 次</span></span>
				<?php endforeach; ?>
				<div class="oj-lang-bar" style="margin-top:8px">
				<?php foreach ($langs as $__lg): $__pc = $__lgT > 0 ? round((int)$__lg->c * 100 / $__lgT) : 0; ?>
				<div style="margin-bottom:4px">
					<span style="display:inline-block;width:110px"><?=html_escape($__lg->language)?></span>
					<span style="display:inline-block;width:55%;background:#eee;border-radius:3px;height:8px;vertical-align:middle"><span style="display:block;height:8px;border-radius:3px;background:#6b8fbf;width:<?=$__pc?>%"></span></span>
					<span class="muted" style="font-size:11px;margin-left:6px"><?=$__pc?>%</span>
				</div>
				<?php endforeach; ?>
				</div>
			</div>
			<?php endif; ?>

			<?php if (!empty($ac30)): $__mx30 = 1; foreach ($ac30 as $__x) $__mx30 = max($__mx30, $__x); ?>
		<div class="well" style="padding:10px 14px;margin-bottom:10px">
			<h5 style="margin:0 0 8px">近 30 天每日通过 <span class="muted" style="font-size:12px">（AC 去重题数）</span></h5>
			<div style="display:flex;gap:2px;align-items:flex-end;height:34px">
			<?php for ($__i = 29; $__i >= 0; $__i--): $__dd = date('Y-m-d', strtotime("-{$__i} day")); $__v = isset($ac30[$__dd]) ? (int)$ac30[$__dd] : 0; ?>
				<div title="<?=$__dd?> · AC <?=$__v?>" style="flex:1;height:<?=round($__v / $__mx30 * 100)?>%;background:#2f9f6f;min-height:2px;border-radius:2px"></div>
			<?php endfor; ?>
			</div>
		</div>
		<?php endif; ?>
		<?php if (!empty($months)): $__mx2 = 1; foreach ($months as $__m0) if ((int)$__m0->c > $__mx2) $__mx2 = (int)$__m0->c; ?>
			<div id="oj-months" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px">按月提交汇总 <span class="muted" style="font-size:12px">（近 6 个月）</span></h5>
				<?php foreach ($months as $__m): ?>
					<div style="display:flex;align-items:center;gap:8px;font-size:12px;padding:2px 0">
						<span style="width:56px;color:#666"><?=html_escape($__m->m)?></span>
						<span style="flex:1;height:10px;background:#eef;border-radius:5px;overflow:hidden">
							<span style="display:block;height:10px;width:<?=round((int)$__m->c / $__mx2 * 100)?>%;background:#6b8fbf;border-radius:5px"></span>
						</span>
						<span class="muted" style="width:96px;text-align:right"><?=(int)$__m->c?> 次 · AC <?=(int)$__m->ac?></span>
					</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>

			<?php if (!empty($topics)): ?>
			<div id="oj-mytopics" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px">我发起的话题 <span class="muted" style="font-size:12px">（<?=count($topics)?> 条）</span></h5>
				<?php foreach ($topics as $__mt): ?>
				<div style="padding:3px 0;border-bottom:1px solid #f0f0f0">
					<a href="#community/thread/<?=$__mt->idPost?>" onclick="return load_page('community/thread/<?=$__mt->idPost?>')"><?=html_escape($__mt->title)?></a>
					<span class="muted" style="font-size:12px"><?=html_escape($__mt->postTime)?></span>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<?php if (!empty($sols)): ?>
			<div id="oj-mysols" class="well" style="padding:10px 14px;margin-bottom:10px">
				<h5 style="margin:0 0 8px">我写的题解 <span class="muted" style="font-size:12px">（<?=count($sols)?> 篇）</span></h5>
				<?php foreach ($sols as $__ms): ?>
				<div style="padding:3px 0;border-bottom:1px solid #f0f0f0">
					<a href="#community/thread/<?=$__ms->idPost?>" onclick="return load_page('community/thread/<?=$__ms->idPost?>')"><?=html_escape($__ms->title)?></a>
					<span class="muted" style="font-size:12px"><?=html_escape($__ms->postTime)?></span>
				</div>
				<?php endforeach; ?>
			</div>
			<?php endif; ?>
			<?php $__stars = array(); foreach ($bookmarks as $__bs) if (!empty($__bs->starred)) $__stars[] = $__bs; ?>
			<h5 style="margin:0 0 8px">我的收藏 <span class="muted" style="font-size:12px">（共 <?=count($__stars)?> 道，收藏后在题库列表里也会标星）</span> <a class="btn btn-mini" href="#community/my_favs" onclick="return load_page('community/my_favs')">我收藏的帖子</a></h5>
			<?php if (empty($bookmarks)): ?>
				<span class="muted">还没有收藏题目。打开任意题目，点标题下方的「收藏」即可。</span>
			<?php else: ?>
				<?php foreach ($__stars as $b): ?>
					<div style="display:flex;align-items:center;gap:8px;padding:4px 0;border-bottom:1px solid #f0f0f0">
						<a href="#main/show/<?=$b->pid?>" onclick="return load_page('main/show/<?=$b->pid?>')" style="flex:1">
							<?=$b->pid?>. <?=html_escape($b->title ? $b->title : ('题目 '.$b->pid))?>
						</a>
						<?php if (!empty($b->list_name) && $b->list_name !== '默认题单'): ?><span class="label" style="font-size:11px"><?=html_escape($b->list_name)?></span><?php endif; ?>
						<?php if (!empty($b->note)): ?><span class="muted" style="font-size:12px"><?=html_escape($b->note)?></span><?php endif; ?>
						<button class="btn btn-mini" onclick="oj_unstar(<?=$b->pid?>, this)">取消收藏</button>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>


<script>
function oj_copy_ac(btn){
	var pids = btn.getAttribute('data-pids') || '';
	var ta = document.createElement('textarea'); ta.value = pids; document.body.appendChild(ta); ta.select();
	try { document.execCommand('copy'); btn.innerHTML = '已复制'; } catch(e){}
	document.body.removeChild(ta); setTimeout(function(){ btn.innerHTML = '复制题号'; }, 1200);
}
function oj_mywatch_del(id){
	$.post('index.php/community/board_watch_del/' + id, {}, function(){
		$('#mywatch_' + id).remove();
	});
}
</script>
<script>
function oj_unstar(pid, btn){
	if (!confirm('取消收藏这道题？')) return;
	$.post('index.php/main/upd_bookmark/' + pid, {star: 'false'}, function(){ refresh_page(); })
	 .fail(function(){ alert('操作失败，请重新登录后再试'); });
}
</script>


		<div class="well">
			<h5 style="margin:0 0 8px">最近提交 <span class="muted" style="font-size:12px">（最近 20 条）</span></h5>
			<table class="table table-condensed table-striped" style="margin:0">
				<thead><tr><th>题号</th><th>题目</th><th>结果</th><th>分数</th><th>时间</th></tr></thead>
				<tbody>
				<?php if (empty($subs)): ?>
					<tr><td colspan="5" class="muted">还没有提交记录，去 <a href="#main/problemset" onclick="return load_page('main/problemset')">题库</a> 做一题吧。</td></tr>
				<?php else: foreach ($subs as $s): ?>
					<tr>
						<td><?=$s->pid?></td>
						<td><a href="#main/show/<?=$s->pid?>" onclick="return load_page('main/show/<?=$s->pid?>')"><?=html_escape($s->title ? $s->title : ('题目 '.$s->pid))?></a></td>
						<td><a href="#main/result/<?=$s->sid?>" onclick="return load_page('main/result/<?=$s->sid?>')"><?=$s->verdict?></a></td>
						<td><?=html_escape($s->score)?></td>
						<td><?=html_escape($s->submitTime)?></td>
					</tr>
				<?php endforeach; endif; ?>
				</tbody>
			</table>
		</div>

		<div class="well">
			<h5 style="margin:0 0 8px">最近通过 <span class="muted" style="font-size:12px">（最近 AC 的题目）</span>
			<?php if (!empty($ac_seg)): ?><span class="muted" style="font-weight:normal"> · 洛谷精选 <?=(int)$ac_seg['luogu']?> · 收录真题 <?=(int)$ac_seg['qing']?><?php if ((int)$ac_seg['other'] > 0): ?> · 其他 <?=(int)$ac_seg['other']?><?php endif; ?></span><?php endif; ?><?php if (!empty($recent_ac)): ?><button class="btn btn-mini" style="margin-left:8px" onclick="oj_copy_ac(this)" data-pids="<?=html_escape(implode(',', array_map(function($x){ return $x->pid; }, $recent_ac)))?>">复制题号</button><?php endif; ?></h5>
			<?php if (empty($recent_ac)): ?>
				<span class="muted">还没有通过的题目。</span>
			<?php else: ?>
				<?php foreach ($recent_ac as $p): ?>
					<a class="btn btn-mini btn-success" style="margin:0 6px 6px 0" href="#main/show/<?=$p->pid?>" onclick="return load_page('main/show/<?=$p->pid?>')">
						<?=$p->pid?>. <?=html_escape($p->title ? $p->title : ('题目 '.$p->pid))?>
					</a>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<div class="row-fluid">
			<div class="span6">
				<div class="well">
					<h5 style="margin:0 0 8px">我的主题</h5>
					<ul class="unstyled">
					<?php if (empty($topics)): ?><li class="muted">还没有发过主题。</li><?php endif; ?>
					<?php foreach ($topics as $t): ?>
						<li><a href="#community/thread/<?=$t->idPost?>" onclick="return load_page('community/thread/<?=$t->idPost?>')"><?=html_escape($t->title)?></a>
						<span class="muted" style="font-size:12px"> · <?=html_escape($t->postTime)?></span></li>
					<?php endforeach; ?>
					</ul>
				</div>
			</div>
			<div class="span6">
				<div class="well">
					<h5 style="margin:0 0 8px">TA 的回复</h5>
				<ul class="unstyled" style="margin:0 0 16px">
				<?php if (empty($replies)): ?><li class="muted">还没有回复过。</li><?php endif; ?>
				<?php foreach ($replies as $rp): ?>
					<li style="margin-bottom:8px">
						<a href="#community/thread/<?=$rp->replyTo?>" onclick="return load_page('community/thread/<?=$rp->replyTo?>')"><?=html_escape(isset($rp->topicTitle) ? $rp->topicTitle : '主题 '.$rp->replyTo)?></a>
						<span class="muted" style="font-size:12px"> · <?=html_escape($rp->postTime)?></span>
						<div class="muted" style="font-size:12px;white-space:pre-wrap"><?=html_escape(mb_substr((string)$rp->content, 0, 100))?><?=mb_strlen((string)$rp->content) > 100 ? '…' : ''?></div>
					</li>
				<?php endforeach; ?>
				</ul>

				<h5 style="margin:0 0 8px">我的题解</h5>
					<ul class="unstyled">
					<?php if (empty($sols)): ?><li class="muted">还没有写过题解。</li><?php endif; ?>
					<?php foreach ($sols as $t): ?>
						<li><span class="label label-info">题 <?=$t->pid?></span>
							<a href="#community/thread/<?=$t->idPost?>" onclick="return load_page('community/thread/<?=$t->idPost?>')"><?=html_escape($t->title)?></a>
							<span class="muted" style="font-size:12px"> · <?=html_escape($t->postTime)?></span></li>
					<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
function prof_edit_sig(){
	$('#sig_form').toggle();
}
function prof_save_sig(){
	$.post('index.php/community/update_profile', {description: $('#sig_text').val()}, function(r){
		if (r.indexOf('alert-error') >= 0) { alert($(r).text()); return; }
		refresh_page();
	}).fail(function(){ alert('保存失败，请重新登录后再试'); });
}
</script>

<script>
function prof_upload_avatar(){
	var f = $('#avatar_file')[0].files[0];
	if (!f) return;
	if (f.size > 2 * 1024 * 1024){ alert('图片不能超过 2MB'); return; }
	var fd = new FormData(); fd.append('avatar', f);
	$.ajax({url:'index.php/community/upload_avatar', type:'POST', data:fd, processData:false, contentType:false, dataType:'json',
		success:function(r){ if (r && r.ok){ load_page('community/profile'); } else alert((r && r.msg) || '上传失败'); },
		error:function(){ alert('上传失败，请稍后再试'); }});
}
function prof_reset_avatar(){
	$.post('index.php/community/reset_avatar', {}, function(r){ load_page('community/profile'); }, 'json');
}
function follow_toggle(uid){
	$.post('index.php/community/follow/' + uid, {}, function(r){
		if (r && r.ok){ refresh_page(); } else alert((r && r.msg) || '操作失败');
	}, 'json').fail(function(){ alert('操作失败，请重新登录'); });
}
</script>
