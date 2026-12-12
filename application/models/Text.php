<?php

class Text extends CI_Model
{
	private function _safe_url($u, $kind)
	{
		$u = trim((string)$u);
		$u = preg_replace('/\s+/', '', $u);
		$low = strtolower($u);
		// 相对路径 / 页内锚点 始终放行
		$relative = (substr($low, 0, 1) === '/' || substr($low, 0, 1) === '#' || substr($low, 0, 1) === '?' || strpos($low, 'images/') === 0 || strpos($low, 'application/') === 0);
		if ($kind === 'img') {
			$ok = $relative || preg_match('#^https?://#', $low) || preg_match('#^data:image/#', $low);
		} else {
			$ok = $relative || preg_match('#^https?://#', $low) || preg_match('#^mailto:#', $low);
		}
		// 拦截 javascript:/vbscript:/data: 等危险协议
		if (!$ok) return '#';
		return htmlspecialchars($u, ENT_QUOTES, 'UTF-8');
	}

	private function _safe_color($c)
	{
		$c = trim((string)$c);
		if (preg_match('/^#[0-9a-fA-F]{3,8}$/', $c)) return htmlspecialchars($c, ENT_QUOTES, 'UTF-8');
		if (preg_match('/^[a-zA-Z]+$/', $c)) return htmlspecialchars($c, ENT_QUOTES, 'UTF-8');
		return 'inherit';
	}

	function bb2html($bbtext)
	{
		$bbtext = htmlentities($bbtext);

		$bbtags = array(
				'[heading1]' => '<h1>','[/heading1]' => '</h1>',
				'[heading2]' => '<h2>','[/heading2]' => '</h2>',
				'[heading3]' => '<h3>','[/heading3]' => '</h3>',
				'[h1]' => '<h1>','[/h1]' => '</h1>',
				'[h2]' => '<h2>','[/h2]' => '</h2>',
				'[h3]' => '<h3>','[/h3]' => '</h3>',

				'[paragraph]' => '<p>','[/paragraph]' => '</p>',
				'[para]' => '<p>','[/para]' => '</p>',
				'[p]' => '<p>','[/p]' => '</p>',
				'[left]' => '<p style="text-align:left;">','[/left]' => '</p>',
				'[right]' => '<p style="text-align:right;">','[/right]' => '</p>',
				'[center]' => '<p style="text-align:center;">','[/center]' => '</p>',
				'[justify]' => '<p style="text-align:justify;">','[/justify]' => '</p>',

				'[bold]' => '<span style="font-weight:bold;">','[/bold]' => '</span>',
				'[italic]' => '<span style="font-weight:bold;">','[/italic]' => '</span>',
				'[underline]' => '<span style="text-decoration:underline;">','[/underline]' => '</span>',
				'[b]' => '<span style="font-weight:bold;">','[/b]' => '</span>',
				'[i]' => '<span style="font-style:italic;">','[/i]' => '</span>',
				'[u]' => '<span style="text-decoration:underline;">','[/u]' => '</span>',
				'[break]' => '<br>',
				'[br]' => '<br>',
				'[newline]' => '<br>',
				'[nl]' => '<br>',

				'[unordered_list]' => '<ul>','[/unordered_list]' => '</ul>',
				'[list]' => '<ul>','[/list]' => '</ul>',
				'[ul]' => '<ul>','[/ul]' => '</ul>',

				'[ordered_list]' => '<ol>','[/ordered_list]' => '</ol>',
				'[ol]' => '<ol>','[/ol]' => '</ol>',
				'[list_item]' => '<li>','[/list_item]' => '</li>',
				'[li]' => '<li>','[/li]' => '</li>',

				'[*]' => '<li>','[/*]' => '</li>',
				'[code]' => '<code>','[/code]' => '</code>',
				'[preformatted]' => '<pre>','[/preformatted]' => '</pre>',
				'[pre]' => '<pre>','[/pre]' => '</pre>',

				'[quote]' => '<blockquote>','[/quote]' => '</blockquote>',

				'&amp;#91;' => '[', '&amp;#93;' => ']'
		);

		// 链接 / 图片 / 颜色：协议白名单 + 属性转义，拦截 javascript:/vbscript:/data:
		$bbtext = preg_replace_callback('/\[url\](.*?)\[\/url\]/is', function($m){
			$u = $this->_safe_url($m[1], 'url');
			return '<a href="'.$u.'" rel="noopener noreferrer">'.$m[1].'</a>';
		}, $bbtext);
		$bbtext = preg_replace_callback('/\[url=(.*?)\](.*?)\[\/url\]/is', function($m){
			$u = $this->_safe_url($m[1], 'url');
			return '<a href="'.$u.'" rel="noopener noreferrer">'.$m[2].'</a>';
		}, $bbtext);
		$bbtext = preg_replace_callback('/\[email=(.*?)\](.*?)\[\/email\]/is', function($m){
			$e = htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8');
			return '<a href="mailto:'.$e.'">'.$m[2].'</a>';
		}, $bbtext);
		$bbtext = preg_replace_callback('/\[mail=(.*?)\](.*?)\[\/mail\]/is', function($m){
			$e = htmlspecialchars($m[1], ENT_QUOTES, 'UTF-8');
			return '<a href="mailto:'.$e.'">'.$m[2].'</a>';
		}, $bbtext);
		$bbtext = preg_replace_callback('/\[img\](.*?)\[\/img\]/is', function($m){
			$s = $this->_safe_url($m[1], 'img');
			return '<img src="'.$s.'" alt=" " />';
		}, $bbtext);
		$bbtext = preg_replace_callback('/\[image\](.*?)\[\/image\]/is', function($m){
			$s = $this->_safe_url($m[1], 'img');
			return '<img src="'.$s.'" alt=" " />';
		}, $bbtext);
		$bbtext = preg_replace_callback('/\[image_left\](.*?)\[\/image_left\]/is', function($m){
			$s = $this->_safe_url($m[1], 'img');
			return '<img src="'.$s.'" alt=" " class="img_left" />';
		}, $bbtext);
		$bbtext = preg_replace_callback('/\[image_right\](.*?)\[\/image_right\]/is', function($m){
			$s = $this->_safe_url($m[1], 'img');
			return '<img src="'.$s.'" alt=" " class="img_right" />';
		}, $bbtext);
		$bbtext = preg_replace('/\[list=1\](.*?)\[\/list\]/is', '<ol>$1</ol>', $bbtext);
		$bbtext = preg_replace_callback('/\[color=(.*?)\](.*?)\[\/color\]/is', function($m){
			$c = $this->_safe_color($m[1]);
			return '<span style="color:'.$c.'">'.$m[2].'</span>';
		}, $bbtext);

		$bbtext = str_ireplace(array_keys($bbtags), array_values($bbtags), $bbtext);
		return $bbtext;
	}
}
