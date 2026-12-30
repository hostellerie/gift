<?php
/** Gift 0.7.0 | sql/email.php
 * Publication-scoped guest delivery with native Geeklog accounts.
 * @package Gift
 */
defined('VERSION') || exit;
final class GiftEmail
{
    /**
     * @return string
     */
    private static function table()
    {
        global $_TABLES;
        return $_TABLES['gift_email'];
    }

    /**
     * @return bool
     */
    public static function ready()
    {
        global $_TABLES;
        return DB_getItem($_TABLES['plugins'],'pi_version',"pi_name='gift'")==='0.7.0';
    }

    /**
     * @param string|null $sql
     * @return int|false
     */
    private static function write($sql)
    {
        $result = DB_query($sql,1);
        return $result===false ? false : (int)DB_affectedRows($result);
    }

    /**
     * @param string|null $sql
     * @return array
     */
    private static function rows($sql)
    {
        $results = array();
        $q = DB_query($sql,1);
        if ($q) {
            while ($row = DB_fetchArray($q,false)) { $results[] = $row; }
        }
        return $results;
    }

    /**
     * @param string|null $email
     * @param int|null $id
     * @return array|null
     */
    private static function account($email,$id)
    {
        global $_TABLES;
        $where = $id ? 'uid='.(int)$id : 'email='.gift_sql($email);
        $rows = self::rows("SELECT uid,email,status FROM {$_TABLES['users']} WHERE uid>1 AND $where LIMIT 2");
        return count($rows)===1 && (int)$rows[0]['status']===USER_ACCOUNT_ACTIVE
            && ($id || strcasecmp($email,$rows[0]['email'])===0) ? $rows[0] : null;
    }

    /**
     * @param string|null $email
     * @param string|null $title
     * @param string|null $body
     * @return bool
     */
    private static function send($email,$title,$body)
    {
        return COM_mail($email,$title,$body);
    }

    /**
     * @param array $ctx
     * @param string|null $file
     * @param int|null $uid
     * @param callable $claim
     * @return void
     */
    private static function deliver($ctx,$file,$uid,$claim)
    {
        global $_CONF;
        $path = gift_private_file(gift_resource_directory(),$_CONF['path_html'],$file);
        $handle = $path ? @fopen($path,'rb') : false;
        if (!$handle) { return; }
        $claim();
        gift_record_retrieval($ctx['options'],$ctx['offer'],$uid,time());
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($path).'"');
        header('X-Content-Type-Options: nosniff');
        fpassthru($handle);
        fclose($handle);
        exit;
    }

    // Short-lived grants and throttle buckets never store raw tokens, IPs or email addresses.
    /**
     * @return string
     */
    public static function ddl()
    {
        return "CREATE TABLE IF NOT EXISTS ".self::table()." (
            k CHAR(64) PRIMARY KEY, expires BIGINT NOT NULL DEFAULT 0, hits INT NOT NULL DEFAULT 0,
            uid BIGINT UNSIGNED NOT NULL DEFAULT 0, binding CHAR(64) NOT NULL DEFAULT '',
            day_key CHAR(10) NOT NULL DEFAULT '', cid BIGINT UNSIGNED NOT NULL DEFAULT 0,
            pid BIGINT UNSIGNED NOT NULL DEFAULT 0, requests BIGINT NOT NULL DEFAULT 0,
            sent BIGINT NOT NULL DEFAULT 0, redeemed BIGINT NOT NULL DEFAULT 0,
            deliveries BIGINT NOT NULL DEFAULT 0, KEY expiry(expires), KEY period(day_key)
        ) ENGINE=InnoDB";
    }

    /**
     * @return void
     */
    public static function prune()
    {
        self::write("DELETE FROM ".self::table()." WHERE expires>0 AND expires<".time()." LIMIT 500");
    }

    /**
     * @param string|null $value
     * @param int|null $limit
     * @param int|null $seconds
     * @return bool
     */
    private static function rate($value, $limit, $seconds)
    {
        $slot = floor(time() / $seconds);
        $key = hash('sha256', $slot.':'.$value);
        $end = (int)(($slot + 1) * $seconds);
        $table = self::table();
        if (!self::write("INSERT INTO $table (k,expires,hits) VALUES ('$key',$end,1)
            ON DUPLICATE KEY UPDATE hits=hits+1")) {
            return false;
        }
        $rows = self::rows("SELECT hits FROM $table WHERE k='$key'");
        return isset($rows[0]['hits']) && $rows[0]['hits'] <= $limit;
    }

    /**
     * @param array $ctx
     * @param string|null $day
     * @param string|null $metric
     * @return void
     */
    private static function countEvent($ctx, $day, $metric)
    {
        if (!$ctx['measure'] || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $day)) {
            return;
        }
        $cid = (int)$ctx['cid'];
        $pid = (int)$ctx['pid'];
        $key = hash('sha256', "stats:$day:$cid:$pid");
        self::write("INSERT INTO ".self::table()." (k,day_key,cid,pid,$metric)
            VALUES ('$key','$day',$cid,$pid,1) ON DUPLICATE KEY UPDATE $metric=$metric+1");
    }

    /**
     * @param array $ctx
     * @param string|null $email
     * @return string
     */
    private static function binding($ctx, $email)
    {
        return hash('sha256',serialize(array($ctx['url'],$ctx['cid'],$ctx['pid'],$ctx['files'],strtolower($email))));
    }

    /**
     * @param array $ctx
     * @param string|null $email
     * @return void
     */
    private static function request($ctx, $email)
    {
        self::prune();
        $email = trim($email);
        if (strlen($email)>254 || !filter_var($email,FILTER_VALIDATE_EMAIL)
            || !self::rate('ip:'.$_SERVER['REMOTE_ADDR'],10,900)
            || !self::rate('email:'.strtolower($email),1,300)) {
            return;
        }
        $day = $ctx['measure'] ? $ctx['day'] : '';
        self::countEvent($ctx,$day,'requests');
        $account = self::account($email,0);
        if (!$account || !self::rate('member:'.$account['uid'],3,3600)
            || !self::rate('site',60,3600)) {
            return;
        }
        if (function_exists('random_bytes')) {
            $bytes = random_bytes(32);
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            $bytes = openssl_random_pseudo_bytes(32,$strong);
            if (!$strong || strlen($bytes)!==32) { return; }
        } else {
            return;
        }
        $token = bin2hex($bytes);
        $key = hash('sha256',$token);
        $end = time()+1800;
        $uid = (int)$account['uid'];
        $binding = self::binding($ctx,$account['email']);
        $table = self::table();
        if (self::write("INSERT INTO $table (k,expires,uid,binding,day_key)
            VALUES ('$key',$end,$uid,'$binding','$day')") !== 1) {
            return;
        }
        $url = $ctx['url'].(strpos($ctx['url'],'?')===false?'?':'&').'gift_pass='.$token;
        $title = $ctx['fr'] ? 'Votre lien de téléchargement' : 'Your download link';
        $body = $ctx['fr'] ? "Votre cadeau est disponible pendant 30 minutes.\n$url\n\nSi vous n’avez rien demandé, ignorez cet email."
            : "Your gift is available for 30 minutes.\n$url\n\nIgnore this message if you did not request it.";
        if (self::send($account['email'],$title,$body)) {
            self::countEvent($ctx,$day,'sent');
        } else {
            self::write("DELETE FROM $table WHERE k='$key'");
        }
    }

    /**
     * @param string|null $url
     * @param bool $fr
     * @return string
     */
    public static function form($url,$fr)
    {
        $label = $fr ? 'Déjà membre ? Indiquez votre adresse email. Aucun mot de passe nécessaire.' : 'Already a member? Enter your email. No password needed.';
        $button = $fr ? 'Recevoir mon lien de téléchargement' : 'Email my download link';
        return '<form class="gift-email" method="post" action="'.htmlspecialchars($url,ENT_QUOTES,'UTF-8').'"><label>'.$label
            .'<br><input type="email" name="gift_email" required maxlength="254" autocomplete="email"></label> '
            .'<button class="gift-button gift-button--primary" type="submit">'.$button.'</button></form>';
    }

    /**
     * @param array $ctx
     * @param string|null $html
     * @param int|null $status
     * @return void
     */
    private static function page($ctx,$html,$status=200)
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=UTF-8');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
        $url = htmlspecialchars($ctx['url'],ENT_QUOTES,'UTF-8');
        echo '<!doctype html><html lang="'.($ctx['fr']?'fr':'en').'"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<title>Gift</title><style>body{margin:10vh auto;padding:1rem;max-width:32rem;font:1.15rem/1.6 system-ui;color:#183747}button{background:#14665b;color:white;border:none;padding:1rem;border-radius:.5rem;font:inherit;cursor:pointer;margin:.4rem 0}</style>'
            .'<main><h1>'.($ctx['fr']?'Votre cadeau':'Your gift').'</h1>'.$html.'<p><a href="'.$url.'">'.($ctx['fr']?'Retour au cadeau':'Back to gift').'</a></p></main></html>';
        exit;
    }

    /**
     * @param array $ctx
     * @return void
     */
    public static function handle($ctx)
    {
        $fr = $ctx['fr'];
        $post = $_SERVER['REQUEST_METHOD']==='POST';
        header('Cache-Control: private, no-store');
        header('Referrer-Policy: no-referrer');
        $enabled = $ctx['enabled'] && $ctx['pid'] && $ctx['cid'] && $ctx['files'] && strpos($ctx['url'],'https://')===0;
        if ($enabled && $post && isset($_POST['gift_email']) && is_string($_POST['gift_email'])) {
            if ((isset($_SERVER['HTTP_SEC_FETCH_SITE']) && $_SERVER['HTTP_SEC_FETCH_SITE']==='same-origin')
                || (isset($_SERVER['HTTP_ORIGIN']) && rtrim($_SERVER['HTTP_ORIGIN'],'/').'/'
                === 'https://'.parse_url($ctx['url'],PHP_URL_HOST).(parse_url($ctx['url'],PHP_URL_PORT)?':'.parse_url($ctx['url'],PHP_URL_PORT):'').'/')) {
                self::request($ctx,$_POST['gift_email']);
            }
            self::page($ctx,$fr ? 'Si votre adresse correspond à un compte actif, vous recevrez un lien valable 30 minutes. Vérifiez aussi vos indésirables.'
                : 'If your email matches an active account, you will receive a link valid for 30 minutes. Check your spam folder too.');
        }
        $token = $post ? (isset($_POST['gift_pass'])?$_POST['gift_pass']:'') : (isset($_GET['gift_pass'])?$_GET['gift_pass']:'');
        if ($enabled && is_string($token) && preg_match('/^[a-f0-9]{64}$/D',$token)) {
            $key = hash('sha256',$token);
            $table = self::table();
            $rows = self::rows("SELECT uid,binding,day_key FROM $table WHERE k='$key' AND uid>0 AND expires>".time());
            if ($rows) {
                $row = $rows[0];
                $account = self::account('',(int)$row['uid']);
                if ($account && hash_equals($row['binding'],self::binding($ctx,$account['email']))) {
                    $html = '';
                    foreach (array_values($ctx['files']) as $index=>$file) {
                        $claim = hash('sha256',"claim:$key:$index");
                        if ($post && isset($_POST['gift_item']) && $_POST['gift_item']===(string)$index) {
                            self::deliver($ctx,$file,(int)$row['uid'],function () use ($ctx,$row,$table,$key,$claim) {
                                if (self::write("INSERT IGNORE INTO $table (k,expires) SELECT '$claim',expires FROM $table
                                    WHERE k='$key' AND expires>".time()) !== 1) {
                                    self::expired($ctx);
                                }
                                if (self::write("UPDATE $table SET hits=1 WHERE k='$key' AND hits=0")===1) {
                                    self::countEvent($ctx,$row['day_key'],'redeemed');
                                }
                                self::countEvent($ctx,$row['day_key'],'deliveries');
                            });
                            break;
                        }
                        if (!$post && !self::rows("SELECT k FROM $table WHERE k='$claim'")) {
                            $html .= '<form method="post" action="'.htmlspecialchars($ctx['url'],ENT_QUOTES,'UTF-8').'">'
                                .'<input type="hidden" name="gift_pass" value="'.$token.'"><button name="gift_item" value="'.$index.'">'
                                .($fr?'Télécharger mon cadeau':'Download my gift').(count($ctx['files'])>1?' '.($index+1):'').'</button></form>';
                        }
                    }
                    if (!$post && $html!=='') { self::page($ctx,$html); }
                }
            }
        }
        self::expired($ctx);
    }

    /**
     * @param array $ctx
     * @return void
     */
    private static function expired($ctx)
    {
        self::page($ctx,$ctx['fr']?'Lien expiré, déjà utilisé ou indisponible. Demandez un nouveau lien.':'Expired, used or unavailable link. Request a new one.',403);
    }

    /**
     * @param bool $fr
     * @param string|null $from
     * @param string|null $to
     * @param array $labels
     * @param int|null $campaign
     * @param int|null $publication
     * @return void
     */
    public static function report($fr,$from,$to,$labels,$campaign=null,$publication=null)
    {
        $where = "uid=0 AND expires=0 AND day_key<>''";
        foreach (array('>='=>$from,'<='=>$to) as $op=>$date) {
            if ($date && preg_match('/^\d{4}-\d{2}-\d{2}$/D',$date)) { $where .= " AND day_key $op '$date'"; }
        }
        if ($campaign!==null) { $where .= ' AND cid='.(int)$campaign; }
        if ($publication!==null) { $where .= ' AND pid='.(int)$publication; }
        $rows = self::rows("SELECT pid,SUM(requests) AS n,SUM(sent) AS s,SUM(redeemed) AS r,SUM(deliveries) AS d FROM "
            .self::table()." WHERE $where GROUP BY pid ORDER BY pid");
        if (!$rows) { return; }
        echo '<h3>'.($fr?'Liens par email · date de la demande':'Email links · request date').'</h3><table><tr>';
        foreach ($fr?array('Publication','Demandes','Envois acceptés','Liens utilisés','Fichiers servis','Utilisés / demandes')
            :array('Publication','Requests','Accepted sends','Links used','Files served','Used / requests') as $label) {
            echo '<th>'.$label.'</th>';
        }
        echo '</tr>';
        foreach ($rows as $r) {
            $id = (int)$r['pid'];
            echo '<tr><td>'.htmlspecialchars(isset($labels[$id])?$labels[$id]:'#'.$id,ENT_QUOTES,'UTF-8').'</td>';
            foreach (array('n','s','r','d') as $k) { echo '<td>'.(int)$r[$k].'</td>'; }
            echo '<td>'.($r['n']?round(100*$r['r']/$r['n'],1).'%':'—').'</td></tr>';
        }
        echo '</table>';
    }
}
