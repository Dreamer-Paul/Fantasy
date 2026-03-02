<?php $footer_content = Fantasy::option_as_array($this -> options -> footer_content); ?>
<footer>
    <div class="wrap mid">
        <section class="foot-action">
            <div class="to-top"></div>
        </section>
        <section class="foot-widget">
            <div class="row">
                <div class="col-m-3">
                    <h3>热评文章：</h3>
                    <ul class="clear">
<?php
                        $db = Typecho_Db::get();
                        $query = $db->select()
                            ->from('table.contents')
                            ->where('status = ?', 'publish')
                            ->where('created < ?', $this->options->time)
                            ->where('type = ?', 'post')
                            ->order('commentsNum', Typecho_Db::SORT_DESC)
                            ->order('created', Typecho_Db::SORT_DESC)
                            ->limit(6);

                        $hot_posts = null;
                        if (class_exists('\\Widget\\Contents\\From')) {
                            $hot_posts = \Widget\Contents\From::allocWithAlias('fantasy_hot_posts', array('query' => $query));
                        } else if (class_exists('Widget_Contents_From')) {
                            $hot_posts = Widget_Contents_From::allocWithAlias('fantasy_hot_posts', array('query' => $query));
                        }

                        if ($hot_posts && $hot_posts->have()) {
                            while ($hot_posts->next()) {
?>
                        <li><a href="<?php $hot_posts->permalink(); ?>" target="_blank"><?php $hot_posts->title(); ?></a></li>
<?php
                            }
                        }
?>
                    </ul>
                </div>
                <div class="col-m-3">
                    <h3>随机文章：</h3>
                    <ul class="clear">
<?php
                        $random_query = $db->select()
                            ->from('table.contents')
                            ->where('status = ?', 'publish')
                            ->where('created < ?', $this->options->time)
                            ->where('type = ?', 'post')
                            ->order(Fantasy::random_order_expression($db))
                            ->limit(6);

                        $random_posts = null;
                        if (class_exists('\\Widget\\Contents\\From')) {
                            $random_posts = \Widget\Contents\From::allocWithAlias('fantasy_random_posts', array('query' => $random_query));
                        } else if (class_exists('Widget_Contents_From')) {
                            $random_posts = Widget_Contents_From::allocWithAlias('fantasy_random_posts', array('query' => $random_query));
                        }

                        if ($random_posts && $random_posts->have()) {
                            while ($random_posts->next()) {
?>
                        <li><a href="<?php $random_posts->permalink(); ?>" rel="nofollow" target="_blank"><?php $random_posts->title(); ?></a></li>
<?php
                            }
                        }
?>
                    </ul>
                </div>
                <div class="col-m-3">
                    <h3>最近评论：</h3>
                    <div class="foot-comments">
<?php
                        $comment_db = Typecho_Db::get();
                        $admin_uids = array();
                        $admin_rows = $comment_db->fetchAll(
                            $comment_db->select('uid')
                                ->from('table.users')
                                ->where('group = ?', 'administrator')
                        );
                        if (is_array($admin_rows)) {
                            foreach ($admin_rows as $admin_row) {
                                if (isset($admin_row['uid'])) {
                                    $admin_uid = (int) $admin_row['uid'];
                                    if ($admin_uid > 0) {
                                        $admin_uids[] = $admin_uid;
                                    }
                                }
                            }
                        }

                        $this -> widget('Widget_Comments_Recent', 'pageSize=20') -> to($comments);
                        $rendered_comments = 0;
?>
                        <?php while($comments -> next()): ?>
                            <?php
                                $comment_author_id = isset($comments->authorId) ? (int) $comments->authorId : 0;
                                if ($comment_author_id > 0 && in_array($comment_author_id, $admin_uids, true)) {
                                    continue;
                                }
                            ?>
                            <a href="<?php $comments -> permalink(); ?>" rel="nofollow" target="_blank"><img src="<?php echo Typecho_Common::gravatarUrl($comments -> mail, 32, 'X', 'wavatar', $this -> request -> isSecure()) ?>"/><?php $comments -> author(false); ?>：<?php $comments -> excerpt(10, '...'); ?></a>
                            <?php
                                $rendered_comments++;
                                if ($rendered_comments >= 5) {
                                    break;
                                }
                            ?>
                        <?php endwhile; ?>
                    </div>
                </div>
                <div class="col-m-3">
                    <h3>站点信息：</h3>
                    <ul class="clear">
<?php Typecho_Widget::widget('Widget_Stat')->to($stat); ?>
                        <li>文章：<?php $stat->publishedPostsNum() ?> 篇</li>
                        <li>分类：<?php $stat->categoriesNum() ?> 个</li>
                        <li>评论：<?php $stat->publishedCommentsNum() ?> 条</li>
                        <li>页面：<?php $stat->publishedPagesNum() ?> 个</li>
                        <li>上次更新：<?php echo Fantasy::tran_time($this -> modified, true) ?></li>
                        <li>上次登录：<?php echo Fantasy::get_last_login() ?></li>
                    </ul>
                </div>
            </div>
        </section>
        <section class="foot-copyright">
            <div class="row">
                <div class="col-m-6 left bottom to-center">
<?php if(in_array('verify', $footer_content, true) && $this -> options -> verify_num): ?>
                    <p><a href="http://www.miitbeian.gov.cn" rel="nofollow" target="_blank"><?php $this -> options -> verify_num() ?></a></p>
<?php endif; ?>
<?php if(in_array('link', $footer_content, true) && $this -> options -> home_social): ?>
                    <p class="foot-social"><?php $this -> options -> home_social() ?></p>
<?php endif; ?>
<?php if(in_array('time', $footer_content, true)): ?>
                    <p class="foot-date">站点已萌萌哒存活了 <a>?</a> 天 <a>?</a> 小时 <a>?</a> 分 <a>?</a> 秒</p>
<?php endif; ?>
<?php if(in_array('hitokoto', $footer_content, true)): ?>
                    <p class="foot-hitokoto">重要的是无论我们选择哪条路，都要担负起选择的责任。</p>
<?php endif; ?>
                </div>
                <div class="col-m-6 right bottom to-center">
                    <p>&copy; <?php echo date('Y') ?> <a href="<?php $this -> options -> siteUrl() ?>"><?php $this->options->title(); ?></a>. 版权所有.</p>
                    <p>Published With <a href="http://typecho.org" target="_blank" rel="nofollow">Typecho.</a> Theme By <a href="https://github.com/Dreamer-Paul/Fantasy" target="_blank" rel="nofollow">Fantasy</a>.</p>
                </div>
            </div>
        </section>
    </div>
</footer>

<script src="<?php $this->options->themeUrl('static/kico.js'); ?>"></script>
<script src="<?php $this->options->themeUrl('static/fantasy.js'); ?>"></script>
<script>var fantasy = new Fantasy_Theme({created: <?php if($this -> options -> site_created): ?>"<?php echo $this -> options -> site_created; ?>"<?php else: ?>false<?php endif; ?>});</script>
<?php $this -> options -> custom_script() ?>
<?php $this -> footer() ?>

</body>
</html>
