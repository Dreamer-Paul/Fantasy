<?php

class Fantasy {
    static function safe_get($url, $timeout = 5){
        if (!is_string($url) || $url === '') {
            return null;
        }

        $context = stream_context_create(array(
            'http' => array(
                'method' => 'GET',
                'timeout' => (int) $timeout,
                'header' => "User-Agent: FantasyTheme/1.3\r\n"
            )
        ));

        $response = @file_get_contents($url, false, $context);
        return $response === false ? null : $response;
    }

    static function option_as_array($value){
        if (is_array($value)) {
            return $value;
        }

        if ($value === null || $value === '') {
            return array();
        }

        return is_scalar($value) ? array((string) $value) : array();
    }

    // 兼容不同数据库的随机排序函数
    static function random_order_expression($db = null){
        if ($db === null) {
            $db = Typecho_Db::get();
        }

        $adapter = '';
        if (is_object($db) && method_exists($db, 'getAdapterName')) {
            $adapter = strtolower((string) $db->getAdapterName());
        }

        if ($adapter !== '') {
            if (
                strpos($adapter, 'sqlsrv') !== false ||
                strpos($adapter, 'sqlserver') !== false ||
                strpos($adapter, 'mssql') !== false ||
                strpos($adapter, 'odbc') !== false
            ) {
                return 'NEWID()';
            }

            if (
                strpos($adapter, 'mysql') !== false ||
                strpos($adapter, 'mysqli') !== false
            ) {
                return 'RAND()';
            }
        }

        // PostgreSQL / SQLite 以及默认回退
        return 'RANDOM()';
    }

    // HTTPS 转换
    static function convert_https($url){
        if (!is_string($url) || $url === '') {
            return '';
        }

        return preg_replace("/^http:/", "https:", $url);
    }

    // 追番
    static function bangumi($t){
        $uid = Typecho_Widget::widget('Widget_Options') -> bgm_user;
        $uid = $uid ? (int) $uid : 433599;
        $bgm = self::safe_get("https://api.bgm.tv/user/" . $uid . "/collection?cat=playing");
        $bgm = is_string($bgm) ? json_decode($bgm) : null;

        if(is_array($bgm) && !empty($bgm)){
            foreach($bgm as $item){
                if (!isset($item -> subject) || !is_object($item -> subject)) {
                    continue;
                }

                $subject = $item -> subject;
                $bid = isset($subject -> id) ? (int) $subject -> id : 0;
                if ($bid <= 0) {
                    continue;
                }

                $name_cn = isset($subject -> name_cn) ? trim((string) $subject -> name_cn) : '';
                $name = $name_cn !== '' ? $name_cn : (isset($subject -> name) ? (string) $subject -> name : '未命名番剧');
                $seem = isset($item -> ep_status) ? (int) $item -> ep_status : 0;
                $image_raw = isset($subject -> images -> large) ? (string) $subject -> images -> large : '';
                $image = self::convert_https($image_raw);
                $total = isset($subject -> eps_count) && (int) $subject -> eps_count > 0 ? (int) $subject -> eps_count : max($seem, 1);
                $width = (int) round(($seem / $total) * 100);
                $width = min(100, max(0, $width));
?>
                    <div class="col-6 col-m-4">
                        <a class="bangumi-item" target="_blank" href="https://bgm.tv/subject/<?php echo $bid ?>">
                            <div class="bangumi-img" style="background-image: url(<?php echo $image ?>)">
                                <div class="bangumi-status">
                                    <div class="bangumi-status-bar" style="width: <?php echo $width ?>%"></div>
                                    <p>进度：<?php echo $seem ?> / <?php echo $total ?></p>
                                </div>
                            </div>
                            <h3><?php echo $name ?></h3>
                        </a>
                    </div>
<?php
            }
        }
        else{
?>
                    <div class="col-12">
                        <p>追番数据获取失败，请检查如下细节：</p>
                        <ul>
                            <li>用户 ID 是否正确？</li>
                            <li>该用户是否在“在看”添加了番剧？</li>
                            <li>服务器能否正常连接 <code>api.bgm.tv</code> ？</li>
                        </ul>
                    </div>
<?php
        }

        unset($bid, $name, $seem, $total, $width, $subject, $item);
    }

    // 时间转换
    static function tran_time($ts, $always_relative = false){
        $ts = (int) $ts;
        $dur = time() - $ts;

        if($dur < 0){
            return $always_relative ? '刚刚' : $ts;
        }
        else if($dur < 60){
            return $dur . ' 秒前';
        }
        else if($dur < 3600){
            return floor($dur / 60) . ' 分钟前';
        }
        else if($dur < 86400){
            return floor($dur / 3600) . ' 小时前';
        }
        else if($dur < 604800){ // 七天内
            return floor($dur / 86400) . ' 天前';
        }
        else if($dur < 2592000){ // 一个月内
            return floor($dur / 604800) . " 周前";
        }
        else if($always_relative && $dur < 31536000){ // 一年内
            return floor($dur / 2592000) . " 个月前";
        }
        else if($always_relative){
            return floor($dur / 31536000) . " 年前";
        }

        else{
            return date("y.m.d", $ts);
        }
    }

    // 上次登录
    static function get_last_login(){
        $db = Typecho_Db::get();

        // 1) 优先取 uid=1 用户
        $query = $db -> select('logged')
            -> from('table.users')
            -> where('uid = ?', 1)
            -> limit(1);
        $row = $db -> fetchRow($query);

        // 2) uid=1 不存在时，回退当前用户
        if (!is_array($row) || !isset($row["logged"])) {
            $current_user = Typecho_Widget::widget('Widget_User');
            $current_uid = isset($current_user -> uid) ? (int) $current_user -> uid : 0;

            if ($current_uid > 0) {
                $query = $db -> select('logged')
                    -> from('table.users')
                    -> where('uid = ?', $current_uid)
                    -> limit(1);
                $row = $db -> fetchRow($query);
            }
        }

        // 3) 兼容当前用户无效，回退到管理员最近登录
        if (!is_array($row) || !isset($row["logged"])) {
            $query = $db -> select('logged')
                -> from('table.users')
                -> where('group = ?', 'administrator')
                -> order('logged', Typecho_Db::SORT_DESC)
                -> limit(1);
            $row = $db -> fetchRow($query);
        }

        // 4) 最后回退到全站最近登录
        if (!is_array($row) || !isset($row["logged"])) {
            $query = $db -> select('logged')
                -> from('table.users')
                -> order('logged', Typecho_Db::SORT_DESC)
                -> limit(1);
            $row = $db -> fetchRow($query);
        }

        $logged = is_array($row) && isset($row["logged"]) ? (int) $row["logged"] : 0;

        if ($logged <= 0) {
            return '未知';
        }

        return self::tran_time($logged);
    }
}
