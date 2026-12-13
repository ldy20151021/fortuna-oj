<link href="css/jquery.fileupload-ui.css" rel="stylesheet">

<div id="user-header" class="row-fluid">
	<div class="span6"><fieldset id="user-information">
		<legend>
			Basic Information
			<a href="#users/<?=$data->name?>/statistic" class="pull-right">
				<small><strong>Statistic</strong></small>
			</a>
		</legend>
		
		<div class="row-fluid">
			<div id="user-picture" class="span6" style="text-align:center">
				<div class="well">
					<img src="images/avatar/<?=$data->userPicture?>" alt="User Avatar" width="225" height="300" >
				</div>
				
				<?php if ($this->user->uid() == $data->uid) { ?>
				<button class="btn btn-small btn-success" id="btn_change">Change Avatar</button>
				<?php } ?>
				<?php if ($data->blogURL != '') { ?>
				<a href="<?=$data->blogURL?>" class="btn btn-small btn-info" type="button">Visit <?=html_escape($data->name)?>'s Blog</a>
				<?php } ?>
			</div>
			
			<div class="span6" style="height:339px"><dl class="dl-horizontal">
			
				<dt class="user_specificator">uid</dt>
				<dd><span class="badge badge-info"><?=$data->uid?></span></dd>
				
				<dt class="user_specificator">Username</dt>
				<dd><span class="label label-info"><?=html_escape($data->name)?></span></dd>
					
				<dt class="user_specificator">Rank</dt>
				<dd><span class="badge badge-info"><?=$data->rank?></span></dd>
						
				<dt class="user_specificator">AC Problems</dt>
				<dd><a href="#users/<?=$data->name?>/statistic">
					<span class="badge badge-info"><?=$data->acCount?></span>
				</a></dd>
				
				<dt class="user_specificator">Solved</dt>
				<dd><a href="#users/<?=$data->name?>/statistic">
					<span class="badge badge-info"><?=$data->solvedCount?></span>
				</a></dd>
				
				<dt class="user_specificator">Submit</dt>
				<dd><a href="#users/<?=$data->name?>/statistic">
					<span class="badge badge-info"><?=$data->submitCount?></span>
				</a></dd>
				
				<dt class="user_specificator">Rate</dt>
				<dd><span class="badge badge-info"><?=$data->rate . '%'?></span></dd>

				<?php if ($data->description): ?>
					<dt class="user_specificator">Description</dt>
					<dd><i><?=htmlspecialchars($data->description)?></i></dd>
				<?php endif; ?>
				
			</dl></div>
		</div>
	</fieldset></div>
	
	<div class="span5" id="chart-container" style="height:400px">
	</div>
</div>

<?php
	$__heat = isset($data->heatmap) ? $data->heatmap : array();
	$__weeks = 26;
	$__today = new DateTime();
	$__monday = clone $__today; $__monday->modify('Monday this week');
	$__start = clone $__monday; $__start->modify('-'.($__weeks - 1).' weeks');
?>
<div class="well" style="margin-top:10px">
	<div style="font-weight:600;margin-bottom:6px">近 <?=$__weeks?> 周提交活跃 · 共 <?=(int)(isset($data->heatTotal) ? $data->heatTotal : 0)?> 次提交</div>
	<div style="overflow-x:auto">
		<div style="display:grid;grid-template-rows:repeat(7,12px);grid-auto-flow:column;grid-auto-columns:12px;gap:3px;width:max-content">
		<?php for ($w = 0; $w < $__weeks; $w++):
			for ($d = 0; $d < 7; $d++):
				$__dt = clone $__start; $__dt->modify("+$w weeks +$d days");
				if ($__dt > $__today) { echo '<div></div>'; continue; }
				$__key = $__dt->format('Y-m-d');
				$__n = isset($__heat[$__key]) ? (int)$__heat[$__key] : 0;
		?>
			<div title="<?=$__key?>：<?=$__n?> 次提交" style="width:12px;height:12px;border-radius:2px;background:<?=oj_heat_color($__n)?>"></div>
		<?php endfor; endfor; ?>
		</div>
	</div>
	<div style="margin-top:6px;font-size:11px;color:#777">
		少 <span style="display:inline-block;width:10px;height:10px;background:#ebedf0;border-radius:2px"></span>
		<span style="display:inline-block;width:10px;height:10px;background:#9be9a2;border-radius:2px;margin-left:6px"></span>
		<span style="display:inline-block;width:10px;height:10px;background:#7bc96f;border-radius:2px;margin-left:6px"></span>
		<span style="display:inline-block;width:10px;height:10px;background:#55a34e;border-radius:2px;margin-left:6px"></span>
		<span style="display:inline-block;width:10px;height:10px;background:#2d7a35;border-radius:2px;margin-left:6px"></span> 多
	</div>
</div>

<div class="modal hide fade" id="modal_avatar">
	<div class="modal-header">
		<button type="button" class="close" data-dismiss="modal" aria-hidden="true">&times;</button>
		<h3>Change your profile avatar</h3>
	</div>
	
	<div class="modal-body">
		<div>
			<img id="preview" width="225px" height="300px"></img>
		</div>
		<div class="pull-right">
			<label for='avatar' class="fileinput-button btn btn-small btn-primary">
				Select Picture
				<input type="file" id="avatar" name="avatar" data-url="index.php/users/<?=$data->name?>/avatar_upload" />
			</label>
			<button id="btn_upload" class="btn btn-small btn-success">Upload</button>
		</div>
	</div>
</div>


<script src="js/jquery-ui.js"></script>
<script src="js/jquery.ui.widget.js"></script>
<script src="js/jquery.iframe-transport.js"></script>
<script src="js/jquery.fileupload.js"></script>
<!--[if gte IE 8]><script src="js/jquery.xdr-transport.js"></script><![endif]-->
<script type="text/javascript">
	$(document).ready(function(){
		$("#avatar").fileupload({
			dataType: 'json',
			add: function(e, data) {
				$.each(data.files, function(index, file) {
					var reader = new FileReader();
					reader.onload = function(e) {
						$("#preview").attr('src', e.target.result);
					}
					reader.readAsDataURL(file);
						
					$("#btn_upload").click(function() {
						data.submit();
					});
				})
			},
			done: function(e, data) {
				$("#modal_avatar").modal('hide');
				location.reload();
			}
		}),
		
		$("#btn_change").click(function() {
			$("#modal_avatar").modal()
		})
	})

	verdicts = [{
		type: 'pie',
		data: [
			[ 'Other',    <?=$data->count[-2] + $data->count[3] + $data->count[9]?> ],
			[ 'Pending',    <?=$data->count[-1]?> ],
			{
				name: 'Accepted',
				y: <?=$data->count[0]?>,
				sliced: true,
				selected: true
			},
			['PE',    <?=$data->count[1]?>],
			['WA',    <?=$data->count[2]?>],
			['OLE',    <?=$data->count[4]?>],
			['MLE',    <?=$data->count[5]?>],
			['TLE',    <?=$data->count[6]?>],
			['RE',    <?=$data->count[7]?>],
			['CE',    <?=$data->count[8]?>],
		]
	}]
			
	if ( typeof (Highcharts) == 'undefined') {
		$.getScript("js/highcharts.js", function(script, textStatus, jqXHR) {
			$.getScript("js/exporting.js", function(script, textStatus, jqXHR) {
				initialize_chart()
				render_pie('#chart-container', 'Verdicts Chart', verdicts)
			})
		})

	} else render_pie('#chart-container', 'Verdicts Chart', verdicts)
	
</script>
