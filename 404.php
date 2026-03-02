<?php

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$this->need('header.php');

?>
<main>
    <div class="wrap min">
        <section class="board error-page">
			<div class="post-title">
                <h2>404</h2>
				<p>你正在寻找的文章已经不见了，不妨看看其他文章？</p>
            </div>
			<ul class="archives-list">
<?php

if (!function_exists('theme_random_posts')) {
	function theme_random_posts(){
		$defaults = array(
			'xformat' => '<li class="archive-post"><a class="archive-post-title" href="{permalink}">{title}</a><span class="date">{date}</span></li>'
		);

		$db = Typecho_Db::get();
	$sql = $db -> select() -> from('table.contents')
		-> where('status = ?','publish')
		-> where('type = ?', 'post')
		-> limit(6)
		-> order(Fantasy::random_order_expression($db));
		$result = $db->fetchAll($sql);

		if (!is_array($result)) {
			return;
		}

		foreach($result as $value){
			$value = Typecho_Widget::widget('Widget_Abstract_Contents') -> filter($value);
			$permalink = isset($value['permalink']) ? $value['permalink'] : '#';
			$title = isset($value['title']) ? $value['title'] : '未命名文章';
			$created = isset($value['created']) ? (int) $value['created'] : time();
			echo str_replace(array('{permalink}', '{title}', '{date}'), array($permalink, $title, date("Y-m-d", $created)), $defaults['xformat']);
		}
	}
}

theme_random_posts();

?>
			</ul>
        </section>
    </div>
</main>

<?php $this->need('footer.php'); ?>
