<?php

/**
 * 友情链接
 *
 * @package custom
 */

if (!defined('__TYPECHO_ROOT_DIR__')) exit;

$this->need('header.php');

$links_grouped = array();

try {
    $db = Typecho_Db::get();
    $query = $db->select()
        ->from('table.links')
        ->order('table.links.sort', Typecho_Db::SORT_ASC)
        ->order('table.links.order', Typecho_Db::SORT_ASC)
        ->order('table.links.lid', Typecho_Db::SORT_ASC);
    $rows = $db->fetchAll($query);

    if (is_array($rows)) {
        foreach ($rows as $row) {
            $state = isset($row['state']) ? (int) $row['state'] : 1;
            if ($state !== 1) {
                continue;
            }

            $name = isset($row['name']) ? trim((string) $row['name']) : '';
            $url = isset($row['url']) ? trim((string) $row['url']) : '';

            if ($name === '' || $url === '') {
                continue;
            }

            if (!preg_match('/^https?:\\/\\//i', $url)) {
                $url = 'https://' . ltrim($url, '/');
            }

            if (!filter_var($url, FILTER_VALIDATE_URL)) {
                continue;
            }

            $sort = isset($row['sort']) ? trim((string) $row['sort']) : '';
            if ($sort === '') {
                $sort = '友情链接';
            }

            $description = isset($row['description']) ? trim((string) $row['description']) : '';
            if ($description === '') {
                $description = '这个朋友还没有留下站点简介。';
            }

            $image = isset($row['image']) ? trim((string) $row['image']) : '';
            $image = Fantasy::convert_https($image);

            if (!isset($links_grouped[$sort])) {
                $links_grouped[$sort] = array();
            }

            $links_grouped[$sort][] = array(
                'name' => $name,
                'url' => $url,
                'description' => $description,
                'image' => $image
            );
        }
    }
} catch (Throwable $e) {
    $links_grouped = array();
}

?>
<main>
    <div class="wrap min">
        <section class="board">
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
            <article class="post-content links-intro">
                <?php $this->content(); ?>
            </article>
<?php if (!empty($links_grouped)): ?>
<?php foreach ($links_grouped as $group_name => $group_links): ?>
            <section class="links-group">
                <h3><i class="fa fa-heart-o"></i><?php echo htmlspecialchars($group_name, ENT_QUOTES, 'UTF-8'); ?></h3>
                <div class="row">
<?php foreach ($group_links as $link): ?>
                    <div class="col-6 col-m-4">
                        <a class="friend-card" href="<?php echo htmlspecialchars($link['url'], ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener nofollow external">
                            <div class="friend-avatar">
<?php if ($link['image'] !== ''): ?>
                                <img src="<?php echo htmlspecialchars($link['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($link['name'], ENT_QUOTES, 'UTF-8'); ?>">
<?php else: ?>
                                <span><i class="fa fa-link"></i></span>
<?php endif; ?>
                            </div>
                            <div class="friend-info">
                                <p class="friend-name"><?php echo htmlspecialchars($link['name'], ENT_QUOTES, 'UTF-8'); ?></p>
                                <p class="friend-desc"><?php echo htmlspecialchars($link['description'], ENT_QUOTES, 'UTF-8'); ?></p>
                            </div>
                        </a>
                    </div>
<?php endforeach; ?>
                </div>
            </section>
<?php endforeach; ?>
<?php else: ?>
            <div class="links-empty">
                <p>暂无友链数据，请先安装/启用 Links 插件并添加友链。</p>
            </div>
<?php endif; ?>
        </section>
        <?php $this->need('comments.php'); ?>
    </div>
</main>

<?php $this->need('footer.php'); ?>
