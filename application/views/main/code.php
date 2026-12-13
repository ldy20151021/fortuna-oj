<link rel="stylesheet" href="application/third_party/highlight/styles/xcode.css">
<script src="application/third_party/highlight/highlight.pack.js"></script>

<button class="btn btn-small" onclick="javascript:history.back()">Return</button>
<?php if (!empty($pid)): ?>
<a class="btn btn-small" href="#main/show/<?=$pid?>" onclick="return load_page('main/show/<?=$pid?>')">题目 <?=$pid?></a>
<?php endif; ?>
<a class="btn btn-small" href="#main/result/<?=$sid?>" onclick="return load_page('main/result/<?=$sid?>')">判题结果 #<?=$sid?></a>

<div class="well" style="padding:6px 10px;margin:6px 0">
	<span class="muted" style="font-size:12px">与另一次提交对比：</span>
	<input id="cmp_sid" type="text" placeholder="提交编号 SID" style="width:130px;margin:0 6px" />
	<button class="btn btn-mini" onclick="oj_compare(<?=(int)$sid?>)">对比代码</button>
</div>
<script>
function oj_compare(sidA){
	var b = $.trim($('#cmp_sid').val());
	if (!b){ alert('请输入要对比的提交编号 SID'); return; }
	load_page('main/compare/' + sidA + '/' + b);
}
</script>

<?php foreach ($data as $name => $content): ?>
	<div class="well">
		<div class="alert alert-info span12">
			<strong><?=$name?></strong>
			<span class="pull-right">
				<a href="javascript:;" onclick="oj_copy_code('code<?=$name?>', this)" style="margin-right:10px">复制代码</a>
				<a id="down<?=$name?>" href='index.php/main/codedownload/<?=$sid?>/<?=$name?>' target='_blank'>
					Download
					<i class='icon-download-alt'></i>
				</a>
			</span>
		</div>
		<?php if ($content !== null): ?>
			<div class="code"><pre><code id="code<?=$name?>"></code></pre></div>
			<script type="text/javascript">
				function oj_copy_code(cid, el){
					var node = document.getElementById(cid);
					var txt = node ? node.innerText : '';
					var done = function(){ var o = el.innerHTML; el.innerHTML = '已复制'; setTimeout(function(){ el.innerHTML = o; }, 1200); };
					if (navigator.clipboard && navigator.clipboard.writeText){
						navigator.clipboard.writeText(txt).then(done, function(){ oj_copy_fb(txt, done); });
					} else oj_copy_fb(txt, done);
				}
				function oj_copy_fb(txt, cb){
					var ta = document.createElement('textarea'); ta.value = txt; ta.style.position = 'fixed'; ta.style.opacity = '0';
					document.body.appendChild(ta); ta.select();
					try { document.execCommand('copy'); } catch(e) {}
					document.body.removeChild(ta); cb();
				}
				var code = <?=json_encode($content)?>;
				var res = hljs.highlightAuto(code, ['delphi', 'c', 'cpp']);
				//console.log(res);
				$("#code<?=$name?>").html(res.value);
				switch (res.language)
				{
					case "delphi":
						$("#down<?=$name?>").attr("href",$("#down<?=$name?>").attr("href")+"?ext=pas");
						break;
					case "c":
						$("#down<?=$name?>").attr("href",$("#down<?=$name?>").attr("href")+"?ext=c");
						break;
					case "cpp":
						$("#down<?=$name?>").attr("href",$("#down<?=$name?>").attr("href")+"?ext=cpp");
						break;
				}
			</script>
		<?php else: ?>
			<i>Oops, I can't load such a large file.</i>
		<?php endif; ?>
	</div>
<?php endforeach; ?>

<!--<script type="text/javascript">
	hljs.initHighlightingOnLoad();
	
	$(document).ready(function() {
		$('.src').each(function(i, e) {hljs.highlightBlock(e)});
	});
</script>-->
