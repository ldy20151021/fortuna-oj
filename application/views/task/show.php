<div class="row-fluid">
	<div id="header"><?php
		$average = 0;
		if ($data->submitCount > 0) $average = number_format($data->scoreSum / $data->submitCount, 2);
		
		$IO = '';
		$src = (array)$data->filemode[2];
		$outputOnly = true; $spj = false;
		if (isset($data->filemode[4]))
			foreach ($data->filemode[4] as $executable => $property)
				if (isset($property->source))
					foreach ((array)($property->source) as $source)
						if (isset($source) && isset($src[$source]))
							$outputOnly = false;
						else
							$spj = true;
				else
					$spj = true;
		if ($outputOnly)
			$IO = '(Output Only)';
		else
		{
			$inputFile = $outputFile = '';
			if (isset($data->filemode[0]))
				foreach ($data->filemode[0] as $file => $property)
				{
					if ($inputFile) $inputFile .= '/';
					$inputFile .= $file;
				}
			if (isset($data->filemode[1]))
				foreach ($data->filemode[1] as $file => $property)
				{
					if ($outputFile) $outputFile .= '/';
					$outputFile .= $file;
				}
			if (!$inputFile && !$outputFile)
				$IO = '(Standard IO)';
			else
			{
				if (!$inputFile) $inputFile = 'None';
				if (!$outputFile) $outputFile = 'None';
				$IO = "<br />(File IO): <span style='color:red'>input:<strong>$inputFile</strong> output:<strong>$outputFile</strong></span>";
			}
		}

		echo '<div style="text-align:center">';
		echo "<h2>$data->pid. $data->title <sub>$IO</sub></h2>";
		echo '<div>';
		if (isset($data->timeLimit))
			echo lang('time_limit') . ": <span class=\"badge badge-info\">$data->timeLimit ms</span> &nbsp;";
		if (isset($data->memoryLimit))
			echo lang('memory_limit') . ": <span class=\"badge badge-info\">$data->memoryLimit KB</span> &nbsp;";
		echo lang('detailed_limit');
		$needDownload = false;
		if (isset($data->filemode[3]))
			foreach ($data->filemode[3] as $property)
				if (isset($property->download) && $property->download)
				{
					$needDownload = true;
					break;
				}
		echo "&nbsp; <a href=\"#main/limits/$data->pid\" style=\"text-align:left\">";
		echo '<span id="trigger"><i class="icon-chevron-down"></i></span></a>';
		if ($spj) echo "&nbsp;&nbsp;<span class=\"label label-important\">Special Judge</span>";
		if ($needDownload)
			echo "&nbsp;&nbsp;&nbsp; <a href='#main/showdownload/$data->pid'><strong>Downloads</strong></a>";
		echo '</div>';
	?></div>
</div>


<div class="row-fluid" style="margin-top:7px">
	<div id="mainbar" class="span10">
		<div class="problem">
			<div class="span12 well"><fieldset>
				<legend><h4><?=lang('description')?></h4></legend>
				<div class="content"><?=nl2br($data->problemDescription)?></div>
			</fieldset></div>
			<div class="clearfix"></div>
			
			<div>
				<div class="span6 well"><fieldset>
					<legend><h4><?=lang('input')?></h4></legend>
					<div class="content"><?=nl2br($data->inputDescription)?></div>
				</fieldset></div>
			
				<div class="span6 well"><fieldset>
					<legend><h4><?=lang('output')?></h4></legend>
					<div class="content"><?=nl2br($data->outputDescription)?></div>
				</fieldset></div>
			</div>
			<div class="clearfix"></div>
			
			<div>
				<div class="span6 well"><fieldset>
					<legend><h4 style="margin:0"><?=lang('sample_input')?>
						<button type="button" class="btn btn-mini" style="float:right;margin-top:-4px" onclick="oj_copy_sample('sample_in', this)">复制</button>
					</h4></legend>
					<div class="content"><pre id="sample_in" style='border:none;font-size:110%'><?=nl2br(htmlspecialchars(preg_replace('#<br\s*/?>#i', "\n", (string)$data->inputSample), ENT_QUOTES)) ?></pre></div>
				</fieldset></div>
			
				<div class="span6 well"><fieldset>
					<legend><h4 style="margin:0"><?=lang('sample_output')?>
						<button type="button" class="btn btn-mini" style="float:right;margin-top:-4px" onclick="oj_copy_sample('sample_out', this)">复制</button>
					</h4></legend>
					<div class="content"><pre id="sample_out" style='border:none;font-size:110%'><?=nl2br(htmlspecialchars(preg_replace('#<br\s*/?>#i', "\n", (string)$data->outputSample), ENT_QUOTES)) ?></pre></div>
				</fieldset></div>
			</div>
			<div class="clearfix"></div>
		
			<div class="well"><fieldset>
				<legend><h4><?=lang('data_constraint')?></h4></legend>
				<div class="content"><?=nl2br($data->dataConstraint)?></div>
			</fieldset></div>
			<div class="clearfix"></div>
			
			<?php if ($data->hint != ''){ ?>
				<div class="well"><fieldset>
					<legend><h4><?=lang('hint')?></h4></legend>
					<div class="content"><?=nl2br($data->hint)?></div>
				</fieldset></div>
			<?php } ?>
		</div>
	</div>
	<div id="sidebar" class="span2">
		<div class="well" id="div_statistics"><?php
			echo '<fieldset><legend>';
			echo '<h5><em>' . lang('statistic') . '</em>';
			echo '</h5></legend>';
			echo lang('solved') . ": <a class=\"pull-right\" href=\"#main/statistic/$data->pid\"><span class=\"badge badge-info\">$data->solvedCount</span></a><br />";
			echo lang('submit') . ": <a class=\"pull-right\" href=\"#main/statistic/$data->pid\"><span class=\"badge badge-info\">$data->submitCount</span></a><br />";
			echo lang('average') . ": <a class=\"pull-right\" href=\"#main/statistic/$data->pid\"><span class=\"badge badge-info\">$average</span></a><br />";
			echo '<div style="text-align:center">';
			$disabled = ($noSubmit ? 'disabled' : '');
			echo "<button class=\"$disabled btn btn-primary\" onclick=\"window.location.href='#main/submit/$data->pid/0/$data->gid/$data->tid'\">" . lang('submit') . "</button>";
			echo '</div></section></fieldset>';
		?></div>
	</div>
</div>


<script type="text/javascript">
	$.get('index.php/main/limits/<?=$data->pid?>?simple', function(data) {
		data = '<pre>'+data+'</pre>';
		$('#trigger').popover({html: true, content: data, trigger: 'hover', placement: 'bottom'});
	});
	
	$(document).ready(function(){
		$('#trigger').click(function(){
			$('#trigger').popover('hide')
		}),
		$('#page_content').one('DOMNodeInserted', function(){
			document.title = "<?=$this->config->item('oj_title')?>";
		})
	});
	
	document.title = <?=json_encode(rtrim($data->title) . ' ' . $IO, JSON_UNESCAPED_UNICODE)?>;
</script>

<script>
window.oj_copy_sample = window.oj_copy_sample || function(id, btn){
	var el = document.getElementById(id);
	if (!el) return;
	var txt = el.innerText || el.textContent || '';
	function ok(){
		var old = btn.innerHTML;
		btn.innerHTML = '已复制';
		btn.disabled = true;
		setTimeout(function(){ btn.innerHTML = old; btn.disabled = false; }, 1200);
	}
	function fallback(){
		var ta = document.createElement('textarea');
		ta.value = txt;
		ta.style.position = 'fixed';
		ta.style.left = '-9999px';
		document.body.appendChild(ta);
		ta.select();
		var done = false;
		try { done = document.execCommand('copy'); } catch (e) { done = false; }
		document.body.removeChild(ta);
		if (done) ok(); else alert('复制失败，请手动选中复制');
	}
	if (navigator.clipboard && window.isSecureContext){
		navigator.clipboard.writeText(txt).then(ok).catch(fallback);
	} else fallback();
};
</script>

<!-- patched copy sample -->
