<?php
	if ($user) {
?>
	<div class="mb_10">
		<a href="#users/<?=$user?>" id="username">
			<div style="text-align:center; padding:3px; margin: 0 auto" class="well">
				<img src='<?=$avatar?>' />
			</div>
			<div style='text-align:center; margin: 3px auto 0'>
				<span class="label label-info"><?=$user?></span>
			</div>
			<?php if (!empty($me)):
				$__lv = oj_level((int)$me->solvedCount);
				$__pr = oj_level_progress((int)$me->solvedCount);
			?>
			<div style='text-align:center; margin:3px auto 0'>
				<span class="label" style="background:<?=$__lv['color']?>">Lv.<?=$__lv['lv']?> <?=$__lv['name']?></span>
			</div>
			<div style='text-align:center; margin-top:2px;font-size:11px;color:#777'>
				通过 <?=(int)$me->solvedCount?> · 提交 <?=(int)$me->submitCount?>
			</div>
			<?php if (!$__pr['max']): ?>
			<div style='margin:4px 12px 0'>
				<div class="progress" style="height:6px;margin:0">
					<div class="bar" style="width:<?=$__pr['pct']?>%;background:<?=$__lv['color']?>"></div>
				</div>
				<div style="font-size:10px;color:#999;margin-top:1px">距 <?=$__pr['nextName']?> 还需 <?=$__pr['next']-(int)$me->solvedCount?> 题</div>
			</div>
			<?php else: ?>
			<div style="font-size:10px;color:#999;margin-top:2px">已达最高等级</div>
			<?php endif; ?>
			<?php endif; ?>
		</a>
		<div style='text-align:center; margin-top:3px'>
			<a href='#misc/mailbox' style="text-decoration: none">
				<i class='icon-envelope'></i>
				<span class='badge badge-important' id="unread_mail_count" style="padding: 1px 4px"></span>
			</a>
			<a id="setting" href="#users/<?=$user?>/settings" style="text-decoration: none">
				<i class="icon-cog" style="margin-left: 3px"></i>
			</a>
			<a id="logout" href="javascript:void(0)" style="text-decoration: none">
				<i class="icon-off" style="margin-left: 3px"></i>
			</a>
		</div>
	</div>
<?php
	}
?>
