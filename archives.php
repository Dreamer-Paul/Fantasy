<?php

/**
 * 归档页面
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$this->need('header.php');

$archive_tree = array();
$archive_total = 0;

$db = Typecho_Db::get();
$query = $db->select()
    ->from('table.contents')
    ->where('status = ?', 'publish')
    ->where('type = ?', 'post')
    ->where('created < ?', $this->options->time)
    ->order('created', Typecho_Db::SORT_DESC);

$archive_posts = null;
if (class_exists('\\Widget\\Contents\\From')) {
    $archive_posts = \Widget\Contents\From::allocWithAlias('fantasy_archive_page', array('query' => $query));
} else if (class_exists('Widget_Contents_From')) {
    $archive_posts = Widget_Contents_From::allocWithAlias('fantasy_archive_page', array('query' => $query));
}

if ($archive_posts && $archive_posts->have()) {
    while ($archive_posts->next()) {
        $created = isset($archive_posts->created) ? (int) $archive_posts->created : 0;
        if ($created <= 0) {
            continue;
        }

        $year = date('Y', $created);
        $month = date('m', $created);

        if (!isset($archive_tree[$year])) {
            $archive_tree[$year] = array();
        }
        if (!isset($archive_tree[$year][$month])) {
            $archive_tree[$year][$month] = array();
        }

        $archive_tree[$year][$month][] = array(
            'title' => (string) $archive_posts->title,
            'permalink' => (string) $archive_posts->permalink,
            'date' => date('m-d', $created),
            'comments' => isset($archive_posts->commentsNum) ? (int) $archive_posts->commentsNum : 0
        );
        $archive_total++;
    }
}

?>
<main>
    <div class="wrap min">
        <section class="board archive-page">
            <div class="post-title">
                <h2><?php $this->title() ?></h2>
<?php if($this->authorId == $this->user->uid): ?>
                <div class="post-meta">
                    <time class="date"><?php $this->date(); ?></time>
                    <span class="comments"><?php $this->commentsNum('%d 条评论'); ?></span>
                    <span class="edit"><a href="<?php $this->options->adminUrl(); ?>write-page.php?cid=<?php echo $this->cid;?>" target="_blank">编辑</a></span>
                </div>
<?php endif; ?>
            </div>
            <article class="post-content archive-intro">
                <?php $this->content(); ?>
            </article>
<?php if ($archive_total > 0): ?>
            <div class="archive-stat">
                <p><i class="fa fa-book"></i> 共整理 <a><?php echo $archive_total; ?></a> 篇文章</p>
            </div>
<?php foreach ($archive_tree as $year => $months): ?>
            <section class="archive-year">
                <h3><i class="fa fa-calendar-o"></i><?php echo htmlspecialchars($year, ENT_QUOTES, 'UTF-8'); ?> 年 <span><?php echo count($months); ?> 个月</span></h3>
<?php foreach ($months as $month => $items): ?>
                <div class="archive-month">
                    <h4><?php echo (int) $month; ?> 月 <span><?php echo count($items); ?> 篇</span></h4>
                    <ul class="archives-list archive-list">
<?php foreach ($items as $item): ?>
                        <li>
                            <a href="<?php echo htmlspecialchars($item['permalink'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?></a>
                            <div class="archive-meta">
                                <time><?php echo htmlspecialchars($item['date'], ENT_QUOTES, 'UTF-8'); ?></time>
                                <span><?php echo (int) $item['comments']; ?> 评</span>
                            </div>
                        </li>
<?php endforeach; ?>
                    </ul>
                </div>
<?php endforeach; ?>
            </section>
<?php endforeach; ?>
<?php else: ?>
            <div class="links-empty">
                <p>还没有文章可归档，先去写下第一篇吧。</p>
            </div>
<?php endif; ?>
        </section>
        <?php $this->need('comments.php'); ?>
    </div>
</main>

<?php $this->need('footer.php'); ?>
