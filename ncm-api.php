<?php
if (!defined('NCM_REAL_IP')) { define('NCM_REAL_IP', '116.25.146.177'); }

error_reporting(0);
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: *');
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') { exit; }

$PATH = '/';
if (!empty($_SERVER['PATH_INFO'])) {
    $PATH = '/' . trim($_SERVER['PATH_INFO'], '/');
} elseif (!empty($_GET['_p'])) {
    $PATH = '/' . trim((string)$_GET['_p'], '/');
} elseif (!empty($_GET['path'])) {
    $PATH = '/' . trim((string)$_GET['path'], '/');
} elseif (!empty($_GET['route'])) {
    $PATH = '/' . trim((string)$_GET['route'], '/');
}
if ($PATH === '/' && !empty($_GET['action'])) { $PATH = '/' . trim((string)$_GET['action'], '/'); }
$PATH = preg_replace('#/+#', '/', $PATH);
$Q = $_GET;
$CK = isset($Q['cookie']) ? trim((string)$Q['cookie']) : '';
$BASE = 'http://music.163.com';
$UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';

if (!function_exists('curl_init')) {
    if (!defined('CURLOPT_RETURNTRANSFER')) define('CURLOPT_RETURNTRANSFER', 1);
    if (!defined('CURLOPT_FOLLOWLOCATION')) define('CURLOPT_FOLLOWLOCATION', 2);
    if (!defined('CURLOPT_MAXREDIRS')) define('CURLOPT_MAXREDIRS', 3);
    if (!defined('CURLOPT_CONNECTTIMEOUT')) define('CURLOPT_CONNECTTIMEOUT', 4);
    if (!defined('CURLOPT_TIMEOUT')) define('CURLOPT_TIMEOUT', 5);
    if (!defined('CURLOPT_SSL_VERIFYPEER')) define('CURLOPT_SSL_VERIFYPEER', 6);
    if (!defined('CURLOPT_SSL_VERIFYHOST')) define('CURLOPT_SSL_VERIFYHOST', 7);
    if (!defined('CURLOPT_ENCODING')) define('CURLOPT_ENCODING', 8);
    if (!defined('CURLOPT_HEADER')) define('CURLOPT_HEADER', 9);
    if (!defined('CURLOPT_USERAGENT')) define('CURLOPT_USERAGENT', 10);
    if (!defined('CURLOPT_HTTPHEADER')) define('CURLOPT_HTTPHEADER', 11);
    if (!defined('CURLOPT_POST')) define('CURLOPT_POST', 12);
    if (!defined('CURLOPT_POSTFIELDS')) define('CURLOPT_POSTFIELDS', 13);
    if (!defined('CURLOPT_NOBODY')) define('CURLOPT_NOBODY', 14);
    if (!defined('CURLOPT_REFERER')) define('CURLOPT_REFERER', 15);
    if (!defined('CURLOPT_CUSTOMREQUEST')) define('CURLOPT_CUSTOMREQUEST', 16);
    if (!defined('CURLOPT_COOKIE')) define('CURLOPT_COOKIE', 17);
    if (!defined('CURLINFO_HTTP_CODE')) define('CURLINFO_HTTP_CODE', 100);
    if (!defined('CURLINFO_REDIRECT_URL')) define('CURLINFO_REDIRECT_URL', 101);

    $GLOBALS['__SHIM_H'] = array();

    function curl_init($url = '') {
        $h = new stdClass();
        $h->url = $url; $h->opt = array(); $h->code = 0; $h->err = ''; $h->redirect = ''; $h->body = null;
        $id = count($GLOBALS['__SHIM_H']);
        $GLOBALS['__SHIM_H'][$id] = $h;
        return $id;
    }
    function curl_setopt($ch, $k, $v) { if (isset($GLOBALS['__SHIM_H'][$ch])) { $GLOBALS['__SHIM_H'][$ch]->opt[$k] = $v; } return true; }
    function curl_setopt_array($ch, $arr) { foreach ($arr as $k => $v) { curl_setopt($ch, $k, $v); } return true; }
    function curl_exec($ch) {
        if (!isset($GLOBALS['__SHIM_H'][$ch])) return false;
        $h = $GLOBALS['__SHIM_H'][$ch];
        $noBody = !empty($h->opt[CURLOPT_NOBODY]);
        $hdr = array();
        if (!empty($h->opt[CURLOPT_HTTPHEADER])) $hdr = $h->opt[CURLOPT_HTTPHEADER];
        if (!empty($h->opt[CURLOPT_USERAGENT])) $hdr[] = 'User-Agent: ' . $h->opt[CURLOPT_USERAGENT];
        if (!empty($h->opt[CURLOPT_REFERER])) $hdr[] = 'Referer: ' . $h->opt[CURLOPT_REFERER];
        if (!empty($h->opt[CURLOPT_COOKIE])) $hdr[] = 'Cookie: ' . $h->opt[CURLOPT_COOKIE];
        $hdr[] = 'Accept-Encoding: identity';
        $method = 'GET'; $content = '';
        if (!empty($h->opt[CURLOPT_POST])) { $method = 'POST'; $content = isset($h->opt[CURLOPT_POSTFIELDS]) ? $h->opt[CURLOPT_POSTFIELDS] : ''; }
        if (!empty($h->opt[CURLOPT_CUSTOMREQUEST])) $method = $h->opt[CURLOPT_CUSTOMREQUEST];
        $timeout = isset($h->opt[CURLOPT_TIMEOUT]) ? (int)$h->opt[CURLOPT_TIMEOUT] : 15;
        $opt = array('http' => array(
            'method' => $method, 'timeout' => $timeout, 'ignore_errors' => true,
            'follow_location' => !empty($h->opt[CURLOPT_FOLLOWLOCATION]) ? 1 : 0,
            'max_redirects' => isset($h->opt[CURLOPT_MAXREDIRS]) ? (int)$h->opt[CURLOPT_MAXREDIRS] : 3,
            'header' => implode("\r\n", $hdr),
        ));
        if ($content !== '') $opt['http']['content'] = $content;
        $ctx = stream_context_create($opt);
        if ($noBody) {
            $fp = @fopen($h->url, 'r', false, $ctx);
            if ($fp === false) { $h->err = 'open failed'; return false; }
            $meta = stream_get_meta_data($fp);
            $h->body = '';
            foreach ((array)$meta['wrapper_data'] as $line) {
                if (preg_match('#^HTTP/\S+\s+(\d+)#', $line, $m)) $h->code = (int)$m[1];
                if (stripos($line, 'Location:') === 0) $h->redirect = trim(substr($line, 9));
            }
            fclose($fp);
            return '';
        }
        $b = @file_get_contents($h->url, false, $ctx);
        if ($b === false) { $h->err = 'request failed'; $h->body = ''; return false; }
        $h->body = $b;
        $hr = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : (isset($http_response_header) ? $http_response_header : array());
        if (isset($hr[0]) && preg_match('#^HTTP/\S+\s+(\d+)#', $hr[0], $m)) $h->code = (int)$m[1];
        return $b;
    }
    function curl_getinfo($ch, $what = 0) {
        if (!isset($GLOBALS['__SHIM_H'][$ch])) return '';
        $h = $GLOBALS['__SHIM_H'][$ch];
        if ($what === CURLINFO_HTTP_CODE) return $h->code;
        if ($what === CURLINFO_REDIRECT_URL) return $h->redirect;
        return $h->code;
    }
    function curl_error($ch) { return isset($GLOBALS['__SHIM_H'][$ch]) ? $GLOBALS['__SHIM_H'][$ch]->err : ''; }
    function curl_errno($ch) { return curl_error($ch) === '' ? 0 : 1; }
    function curl_close($ch) { unset($GLOBALS['__SHIM_H'][$ch]); return true; }
}

if (!function_exists('mb_strtolower')) {
    function mb_strtolower($s, $enc = 'UTF-8') { return strtolower($s); }
    function mb_strtoupper($s, $enc = 'UTF-8') { return strtoupper($s); }
    function mb_strlen($s, $enc = 'UTF-8') { return preg_match_all('/./us', $s); }
    function mb_substr($s, $st, $len = null, $enc = 'UTF-8') {
        preg_match_all('/./us', $s, $m);
        $a = $m[0];
        return $len === null ? implode('', array_slice($a, $st)) : implode('', array_slice($a, $st, $len));
    }
    function mb_strpos($h, $n, $off = 0, $enc = 'UTF-8') { $p = strpos($h, $n, $off); return $p === false ? false : $p; }
    function mb_stripos($h, $n, $off = 0, $enc = 'UTF-8') { $p = stripos($h, $n, $off); return $p === false ? false : $p; }
    function mb_stristr($h, $n) { return stripos($h, $n) === false ? false : $h; }
    function mb_internal_encoding($e = null) { return 'UTF-8'; }
}

function ncm_req($url, $post, $timeout = 15) {
    global $UA, $CK;
    if (!function_exists('curl_init')) {
        $hd = "User-Agent: " . $UA . "\r\nReferer: https://music.163.com/\r\n"
            . "Accept: application/json, text/plain, */*\r\n"
            . "X-Real-IP: " . NCM_REAL_IP . "\r\nX-Forwarded-For: " . NCM_REAL_IP . "\r\n";
        if ($CK !== '') { $hd .= "Cookie: " . $CK . "\r\n"; }
        $opt = array('http' => array('method' => $post === null ? 'GET' : 'POST', 'timeout' => 15, 'ignore_errors' => true, 'header' => $hd));
        if ($post !== null) { $opt['http']['content'] = http_build_query($post); }
        $b = @file_get_contents($url, false, stream_context_create($opt));
        return $b === false ? '' : $b;
    }
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, (int)$timeout);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
    $headers = array(
        'User-Agent: ' . $UA, 'Referer: https://music.163.com/',
        'Accept: application/json, text/plain, */*',
        'X-Real-IP: ' . NCM_REAL_IP, 'X-Forwarded-For: ' . NCM_REAL_IP,
    );
    if ($CK !== '') { $headers[] = 'Cookie: ' . $CK; }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    curl_close($ch);
    return $body === false ? '' : $body;
}
function ncm_loc($url) {
    global $UA;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_NOBODY, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('User-Agent: ' . $UA, 'Referer: https://music.163.com/'));
    curl_exec($ch);
    $loc = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
    curl_close($ch);
    return $loc ? $loc : '';
}
function ncm_cache_file($key) {
    $d = __DIR__ . '/cache';
    if (!is_dir($d)) { @mkdir($d, 0777, true); }
    return $d . '/' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $key) . '.json';
}
function ncm_cache_get($key, $ttl) {
    $f = ncm_cache_file($key);
    if (!is_file($f)) return null;
    if (time() - (int)@filemtime($f) > $ttl) return null;
    $j = json_decode((string)@file_get_contents($f), true);
    return is_array($j) ? $j : null;
}
function ncm_cache_put($key, $val) {
    @file_put_contents(ncm_cache_file($key), json_encode($val, JSON_UNESCAPED_UNICODE));
}
function ncm_json($s) { $j = json_decode($s, true); return is_array($j) ? $j : null; }
function ncm_out($d) {
    $json = json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $json = str_replace('http://', 'https://', $json);
    echo $json;
    exit;
}
function ncm_id($v) { return preg_replace('/^netease_/', '', trim((string)$v)); }

if (!defined('XUB_UA')) define('XUB_UA', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0 Safari/537.36');
if (!defined('XUB_REAL_IP')) define('XUB_REAL_IP', NCM_REAL_IP);
if (!defined('XUB_MIN_SCORE')) define('XUB_MIN_SCORE', 0.55);
if (!defined('XUB_ENABLE_GD')) define('XUB_ENABLE_GD', false);
if (!defined('XUB_STATE_SKIP')) define('XUB_STATE_SKIP', false);

function xub_get($url, $headers = array(), $timeout = 8, $withHeader = false) {
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => 1, CURLOPT_FOLLOWLOCATION => 1, CURLOPT_MAXREDIRS => 3,
        CURLOPT_CONNECTTIMEOUT => $timeout, CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_SSL_VERIFYHOST => 0, CURLOPT_ENCODING => '',
        CURLOPT_HEADER => $withHeader ? 1 : 0, CURLOPT_USERAGENT => XUB_UA,
        CURLOPT_HTTPHEADER => $headers,
    ));
    $b = curl_exec($ch);
    $GLOBALS['XUB_HTTP'] = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $GLOBALS['XUB_ERR'] = curl_error($ch);
    curl_close($ch);
    return $b === false ? '' : $b;
}

function xub_post($url, $body, $headers = array(), $timeout = 8) {
    $ch = curl_init($url);
    curl_setopt_array($ch, array(
        CURLOPT_RETURNTRANSFER => 1, CURLOPT_POST => 1, CURLOPT_POSTFIELDS => $body,
        CURLOPT_FOLLOWLOCATION => 1, CURLOPT_CONNECTTIMEOUT => $timeout, CURLOPT_TIMEOUT => $timeout,
        CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_SSL_VERIFYHOST => 0, CURLOPT_ENCODING => '',
        CURLOPT_USERAGENT => XUB_UA, CURLOPT_HTTPHEADER => $headers,
    ));
    $b = curl_exec($ch);
    curl_close($ch);
    return $b === false ? '' : $b;
}

function xub_clean($s) {
    $s = html_entity_decode((string)$s, ENT_QUOTES, 'UTF-8');
    $s = preg_replace('/[[:space:]]+/u', ' ', $s);
    return trim($s);
}

function xub_sim($a, $b) {
    $a = mb_strtolower(preg_replace('/[[:punct:][:space:]]+/u', '', (string)$a), 'UTF-8');
    $b = mb_strtolower(preg_replace('/[[:punct:][:space:]]+/u', '', (string)$b), 'UTF-8');
    if ($a === '' || $b === '') return 0.0;
    if ($a === $b) return 1.0;
    $la = mb_strlen($a, 'UTF-8'); $lb = mb_strlen($b, 'UTF-8');
    if (mb_strpos($a, $b) !== false || mb_strpos($b, $a) !== false) {
        $short = $la < $lb ? $la : $lb; $long = $la < $lb ? $lb : $la;
        return round(0.55 + 0.45 * ($short / $long), 3);
    }
    $ga = array(); for ($i = 0; $i + 1 < $la; $i++) { $ga[] = mb_substr($a, $i, 2, 'UTF-8'); }
    $gb = array(); for ($j = 0; $j + 1 < $lb; $j++) { $gb[] = mb_substr($b, $j, 2, 'UTF-8'); }
    if (!$ga) $ga[] = $a; if (!$gb) $gb[] = $b;
    $inter = count(array_intersect($ga, $gb));
    $union = count(array_unique(array_merge($ga, $gb)));
    return $union ? ($inter / $union) : 0.0;
}

function xub_score($tName, $tArtist, $name, $artist, $dur = 0, $tdur = 0) {
    $s1 = xub_sim($name, $tName);
    $varKeys = array('男版', '女版', 'demo', '片段', '翻唱', '伴奏', '空灵鼓', '钢琴', 'remix', 'cover', '纯音乐', '演奏', '演唱会', '现场', 'live', 'dj版', 'dj', '粤语', '国语', '日语', '英语', '粤语版', '国语版');
    foreach ($varKeys as $k) {
        if (mb_stripos((string)$name, $k) !== false && mb_stripos((string)$tName, $k) === false) { return 0.0; }
    }
    if ($s1 < 0.5) return 0.0;
    $s2 = 0.6;
    if ($artist !== '' && $tArtist !== '') {
        $s2 = xub_sim($artist, $tArtist);
        $contain = (mb_strpos($tArtist, $artist) !== false) || (mb_strpos($artist, $tArtist) !== false);
        if ($s2 < 0.45 && !$contain) return 0.0;
    }
    $exact = ($s1 >= 0.999);
    $sc = $exact ? (0.85 + $s2 * 0.15) : ($s1 * 0.60 + $s2 * 0.40);
    if ($dur > 0 && $tdur > 0) {
        $diff = $dur > $tdur ? $dur - $tdur : $tdur - $dur;
        if ($diff <= 3) $sc += 0.10;
        elseif ($diff <= 10) $sc += 0.03;
        elseif ($diff > 60) $sc -= 0.15;
    }
    if ($sc > 1.0) $sc = 1.0;
    if ($sc < 0.0) $sc = 0.0;
    return round($sc, 3);
}

function xub_state_file() {
    return defined('XUB_STATE_FILE') ? XUB_STATE_FILE : (dirname(__FILE__) . '/.ncm-src-state');
}
function xub_state_read() {
    $j = @file_get_contents(xub_state_file());
    $d = $j ? json_decode($j, true) : null;
    return is_array($d) ? $d : array();
}
function xub_mark($src, $ok) {
    $d = xub_state_read();
    $d[$src] = array('ok' => $ok ? 1 : 0, 'ts' => time());
    @file_put_contents(xub_state_file(), json_encode($d));
}
function xub_is_ok($src) {
    $d = xub_state_read();
    if (!isset($d[$src])) return true;
    if (time() - (int)$d[$src]['ts'] > 600) return true;
    return !empty($d[$src]['ok']);
}

function xub_official($id, $quality, $cookie) {
    $br = 320000;
    if ($quality === 'flac' || $quality === 'lossless') $br = 999000;
    elseif ($quality === '128k') $br = 128000;
    $h = array('X-Real-IP: ' . XUB_REAL_IP, 'X-Forwarded-For: ' . XUB_REAL_IP, 'Referer: http://music.163.com/');
    if ($cookie !== '') $h[] = 'Cookie: ' . $cookie;
    $u = 'http://music.163.com/api/song/enhance/player/url?ids=%5B' . (int)$id . '%5D&br=' . $br;
    $d = json_decode(xub_get($u, $h), true);
    if ($d && !empty($d['data'][0]['url'])) return $d['data'][0]['url'];
    return '';
}
function xub_official_info($id, $quality, $cookie) {
    $br = 320000;
    if ($quality === 'flac' || $quality === 'lossless') $br = 999000;
    elseif ($quality === '128k') $br = 128000;
    $h = array('X-Real-IP: ' . XUB_REAL_IP, 'X-Forwarded-For: ' . XUB_REAL_IP, 'Referer: http://music.163.com/');
    if ($cookie !== '') $h[] = 'Cookie: ' . $cookie;
    $u = 'http://music.163.com/api/song/enhance/player/url?ids=%5B' . (int)$id . '%5D&br=' . $br;
    $d = json_decode(xub_get($u, $h), true);
    if (!$d || empty($d['data'][0]['url'])) return array('url' => '', 'ms' => 0, 'fee' => -1);
    $it = $d['data'][0];
    return array(
        'url' => $it['url'],
        'ms'  => isset($it['time']) ? (int)$it['time'] : 0,
        'fee' => isset($it['fee']) ? (int)$it['fee'] : 0,
        'trial' => !empty($it['freeTrialInfo']),
    );
}
function xub_song_info($id) {
    $t = xub_get('http://music.163.com/api/song/detail/?ids=%5B' . (int)$id . '%5D');
    $d = json_decode($t, true);
    if (!$d || empty($d['songs'][0])) return null;
    $s = $d['songs'][0];
    $arts = array();
    if (!empty($s['artists'])) {
        foreach ($s['artists'] as $a) { if (isset($a['name'])) $arts[] = $a['name']; }
    }
    return array(
        'name'   => xub_clean(isset($s['name']) ? $s['name'] : ''),
        'artist' => xub_clean(implode('/', $arts)),
        'dur'    => isset($s['duration']) ? (int)round($s['duration'] / 1000) : 0,
        'fee'    => isset($s['fee']) ? (int)$s['fee'] : 0,
        'vip'    => (isset($s['fee']) && (int)$s['fee'] > 0),
    );
}

function xub_field($body, $key) {
    $k = chr(39) . $key . chr(39) . ':';
    $p = strpos($body, $k);
    if ($p === false) return '';
    $st = $p + strlen($k);
    $q = substr($body, $st, 1);
    if ($q === chr(39) || $q === chr(34)) {
        $e = strpos($body, $q, $st + 1);
        if ($e === false) return '';
        return xub_clean(substr($body, $st + 1, $e - $st - 1));
    }
    $e = strlen($body);
    foreach (array(',', '}') as $sep) { $x = strpos($body, $sep, $st); if ($x !== false && $x < $e) $e = $x; }
    return trim(substr($body, $st, $e - $st));
}
function xub_kuwo_search($kw, $body = null) {
    $out = array();
    $u = 'http://search.kuwo.cn/r.s?all=' . urlencode($kw)
       . '&ft=music&itemset=web_2013&client=kt&pn=0&rn=30&rformat=json&encoding=utf8';
    $t = ($body === null) ? xub_get($u) : $body;
    if ($t === '' || strpos($t, 'DC_TARGETID') === false) return $out;
    $chunks = explode(chr(39) . 'DC_TARGETID' . chr(39), $t);
    array_shift($chunks);
    foreach ($chunks as $c) {
        $rid = '';
        if (preg_match('/[0-9]{5,}/', $c, $m)) $rid = $m[0];
        $nm = xub_field($c, 'SONGNAME');
        $ar = xub_field($c, 'ARTIST');
        $du = (int)xub_field($c, 'DURATION');
        if ($rid === '' || $nm === '') continue;
        $out[] = array('rid' => $rid, 'name' => $nm, 'artist' => $ar, 'dur' => $du);
    }
    return $out;
}
function xub_kuwo_url($rid, $quality) {
    $fmt = ($quality === 'flac' || $quality === 'lossless') ? 'flac' : 'mp3';
    $u = 'http://antiserver.kuwo.cn/anti.s?type=convert_url&format=' . $fmt . '&response=url&rid=MUSIC_' . $rid;
    $t = xub_get($u, array('User-Agent: okhttp/3.10.0'));
    if (preg_match('/http[^\s]+/', $t, $m)) return trim($m[0]);
    return '';
}

function xub_bodian_devid() {
    $f = sys_get_temp_dir() . '/xub_bodian_devid';
    $v = @file_get_contents($f);
    if ($v === false || trim($v) === '') {
        $v = (string)random_int(10000000000, 99999999999);
        @file_put_contents($f, $v);
    }
    return trim($v);
}
function xub_bodian_unlock() {
    $f = sys_get_temp_dir() . '/xub_bodian_unlock';
    $ts = (int)@file_get_contents($f);
    if ($ts > 0 && time() - $ts < 1500) return true;
    $u = 'http://bd-api.kuwo.cn/api/service/advert/watch?uid=-1&token=&timestamp=1724306124436&sign=15a676d66285117ad714e8c8371691da';
    $h = array(
        'plat: ar', 'channel: aliopen', 'devid: ' . xub_bodian_devid(), 'ver: 3.9.0',
        'host: bd-api.kuwo.cn', 'qimei36: 1e9970cbcdc20a031dee9f37100017e1840e',
        'content-type: application/json; charset=utf-8',
    );
    $body = json_encode(array('type' => 5, 'subType' => 5, 'musicId' => 0, 'adToken' => ''));
    $r = xub_post($u, $body, $h, 8);
    $d = json_decode($r, true);
    if ($d && isset($d['code']) && (int)$d['code'] === 200) {
        @file_put_contents($f, (string)time());
        return true;
    }
    return false;
}
function xub_bodian_sign($str) {
    $path = parse_url($str, PHP_URL_PATH);
    $q = substr($str, strpos($str, '?') + 1);
    $chars = preg_replace('/[^a-zA-Z0-9]/', '', $q);
    $arr = str_split($chars);
    sort($arr, SORT_STRING);
    return md5('kuwotest' . implode('', $arr) . $path);
}
function xub_bodian_search($kw, $body = null) {
    $out = array();
    $u = 'http://search.kuwo.cn/r.s?&correct=1&vipver=1&stype=comprehensive&encoding=utf8'
       . '&rformat=json&mobi=1&show_copyright_off=1&searchapi=6&all=' . urlencode($kw);
    $raw = ($body === null) ? xub_get($u, array('Referer: http://www.kuwo.cn/')) : $body;
    $d = json_decode($raw, true);
    if (!$d || empty($d['content'][1]['musicpage']['abslist'])) return $out;
    foreach ($d['content'][1]['musicpage']['abslist'] as $c) {
        $rid = isset($c['MUSICRID']) ? preg_replace('/[^0-9]/', '', $c['MUSICRID']) : '';
        $nm = isset($c['SONGNAME']) ? xub_clean($c['SONGNAME']) : '';
        if ($rid === '' || $nm === '') continue;
        $out[] = array(
            'rid'    => $rid,
            'name'   => $nm,
            'artist' => isset($c['ARTIST']) ? xub_clean(str_replace('&', '/', $c['ARTIST'])) : '',
            'dur'    => isset($c['DURATION']) ? (int)$c['DURATION'] : 0,
        );
    }
    return $out;
}
function xub_bodian_url($rid, $quality) {
    if ($rid === '') return '';
    xub_bodian_unlock();
    $br = ($quality === 'flac' || $quality === 'lossless') ? '2000kflac' : '320kmp3';
    $path = '/api/play/music/v2/audioUrl';
    $str = 'http://bd-api.kuwo.cn' . $path . '?&br=' . $br . '&musicId=' . $rid;
    $str .= '&timestamp=' . (int)(microtime(true) * 1000);
    $url = $str . '&sign=' . xub_bodian_sign($str);
    $h = array(
        'plat: ar', 'channel: aliopen', 'devid: ' . xub_bodian_devid(), 'ver: 3.9.0',
        'host: bd-api.kuwo.cn', 'X-Forwarded-For: 1.0.1.114',
    );
    $d = json_decode(xub_get($url, $h, 10), true);
    if ($d && isset($d['code']) && (int)$d['code'] === 200 && !empty($d['data']['audioUrl'])) {
        $dur = isset($d['data']['duration']) ? (int)$d['data']['duration'] : 0;
        return array('url' => $d['data']['audioUrl'], 'dur' => $dur);
    }
    return '';
}
function xub_try_bodian($name, $artist, $dur, $quality) {
    $cands = xub_bodian_search(trim($name . ' ' . $artist));
    if (!$cands) return null;
    foreach (array_slice(xub_pick($cands, $name, $artist, $dur), 0, 4) as $c) {
        if ($c['score'] < XUB_MIN_SCORE) break;
        $cd = isset($c['dur']) ? (int)$c['dur'] : 0;
        if ($dur > 0 && $cd > 0 && abs($cd - $dur) > 15) continue;
        $r = xub_bodian_url($c['rid'], $quality);
        if (!$r) continue;
        return array(
            'url' => $r['url'], 'name' => $c['name'], 'artist' => $c['artist'],
            'score' => $c['score'], 'dur' => $r['dur'] ? $r['dur'] : $cd,
            'vip' => xub_cand_vip($c),
        );
    }
    return null;
}

function xub_kugou_search($kw, $body = null) {
    $out = array();
    $u = 'http://songsearch.kugou.com/song_search_v2?keyword=' . urlencode($kw) . '&page=1';
    $d = json_decode(($body === null) ? xub_get($u, array('Referer: http://www.kugou.com/')) : $body, true);
    if (!$d || empty($d['data']['lists'])) return $out;
    foreach ($d['data']['lists'] as $s) {
        if (empty($s['FileHash'])) continue;
        $out[] = array(
            'hash'   => $s['FileHash'],
            'name'   => xub_clean(isset($s['SongName']) ? $s['SongName'] : ''),
            'artist' => xub_clean(isset($s['SingerName']) ? $s['SingerName'] : ''),
            'dur'    => isset($s['Duration']) ? (int)$s['Duration'] : 0,
        );
    }
    return $out;
}
function xub_kugou_url($hash, $quality) {
    $br = ($quality === 'flac' || $quality === 'lossless') ? 'flac' : 'hq';
    $u = 'http://trackercdn.kugou.com/i/v2/?key=' . md5($hash . 'kgcloudv2') . '&hash=' . $hash
       . '&br=' . $br . '&appid=1005&pid=2&cmd=25&behavior=play';
    $d = json_decode(xub_get($u), true);
    if ($d && !empty($d['url'][0])) return $d['url'][0];
    $d2 = json_decode(xub_get('http://m.kugou.com/app/i/getSongInfo.php?cmd=playInfo&hash=' . $hash, array('User-Agent: Mozilla/5.0')), true);
    if ($d2 && !empty($d2['url'])) return $d2['url'];
    if ($d2 && !empty($d2['backup_url'][0])) return $d2['backup_url'][0];
    return '';
}

function xub_qq_search($kw, $body = null) {
    $out = array();
    $data = array('req' => array(
        'module' => 'music.search.SearchCgiService',
        'method' => 'DoSearchForQQMusicDesktop',
        'param'  => array('query' => $kw, 'num_per_page' => 20, 'page_num' => 1),
    ));
    $u = 'https://u.y.qq.com/cgi-bin/musicu.fcg?data=' . urlencode(json_encode($data));
    $d = json_decode(($body === null) ? xub_get($u, array('Referer: https://y.qq.com/')) : $body, true);
    if (!$d || empty($d['req']['data']['body']['song']['list'])) return $out;
    foreach ($d['req']['data']['body']['song']['list'] as $s) {
        $singer = array();
        if (!empty($s['singer'])) { foreach ($s['singer'] as $x) { if (isset($x['name'])) $singer[] = $x['name']; } }
        $out[] = array(
            'mid'    => isset($s['mid']) ? $s['mid'] : '',
            'media'  => isset($s['file']['media_mid']) ? $s['file']['media_mid'] : '',
            'name'   => xub_clean(isset($s['name']) ? $s['name'] : ''),
            'artist' => xub_clean(implode('/', $singer)),
            'dur'    => isset($s['interval']) ? (int)$s['interval'] : 0,
        );
    }
    return $out;
}
function xub_qq_url($mid, $media, $quality, $uin = '0') {
    if ($media === '') return '';
    $prefs = ($quality === 'flac' || $quality === 'lossless')
        ? array(array('F000', '.flac'), array('M800', '.mp3'), array('M500', '.mp3'))
        : array(array('M800', '.mp3'), array('M500', '.mp3'));
    foreach ($prefs as $p) {
        $data = array('req_0' => array(
            'module' => 'vkey.GetVkeyServer',
            'method' => 'CgiGetVkey',
            'param'  => array(
                'guid' => '7332953645', 'loginflag' => 1,
                'filename' => array($p[0] . $media . $p[1]),
                'songmid' => array($mid), 'songtype' => array(0),
                'uin' => $uin, 'platform' => '20',
            ),
        ));
        $u = 'https://u.y.qq.com/cgi-bin/musicu.fcg?data=' . urlencode(json_encode($data));
        $d = json_decode(xub_get($u, array('Referer: https://y.qq.com/')), true);
        if ($d && !empty($d['req_0']['data']['midurlinfo'][0]['purl'])) {
            return $d['req_0']['data']['sip'][0] . $d['req_0']['data']['midurlinfo'][0]['purl'];
        }
    }
    return '';
}

function xub_migu_sign($obj) {
    $text = json_encode($obj);
    $password = bin2hex(random_bytes(32));
    $salt = random_bytes(8);
    $buf = ''; $prev = '';
    while (strlen($buf) < 48) { $prev = md5($prev . $password . $salt, true); $buf .= $prev; }
    $key = substr($buf, 0, 32); $iv = substr($buf, 32, 16);
    $ct = openssl_encrypt($text, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
    $data = base64_encode('Salted__' . $salt . $ct);
    $pub = "-----BEGIN PUBLIC KEY-----
MIGfMA0GCSqGSIb3DQEBAQUAA4GNADCBiQKBgQC8asrfSaoOb4je+DSmKdriQJKWVJ2oDZrs3wi5W67m3LwTB9QVR+cE3XWU21Nx+YBxS0yun8wDcjgQvYt625ZCcgin2ro/eOkNyUOTBIbuj9CvMnhUYiR61lC1f1IGbrSYYimqBVSjpifVufxtx/I3exReZosTByYp4Xwpb1+WAQIDAQAB
-----END PUBLIC KEY-----";
    $sec = '';
    if (!openssl_public_encrypt($password, $sec, $pub, OPENSSL_PKCS1_PADDING)) return array();
    return array('data' => $data, 'secKey' => base64_encode($sec));
}
function xub_migu_search($kw, $body = null) {
    $out = array();
    $u = 'http://m.music.migu.cn/migu/remoting/scr_search_tag?keyword=' . urlencode($kw) . '&type=2&rows=20&pgc=1';
    $d = json_decode(($body === null) ? xub_get($u, array('Origin: http://music.migu.cn/', 'Referer: http://music.migu.cn/')) : $body, true);
    if (!$d || empty($d['musics'])) return $out;
    foreach ($d['musics'] as $s) {
        $out[] = array(
            'cid'    => isset($s['copyrightId']) ? $s['copyrightId'] : '',
            'name'   => xub_clean(isset($s['title']) ? $s['title'] : ''),
            'artist' => xub_clean(isset($s['singerName']) ? $s['singerName'] : ''),
            'dur'    => 0,
        );
    }
    return $out;
}
function xub_migu_url($cid, $quality) {
    if ($cid === '') return '';
    $types = ($quality === 'flac' || $quality === 'lossless') ? array(3, 2, 1) : array(2, 1);
    foreach ($types as $t) {
        $sign = xub_migu_sign(array('copyrightId' => (string)$cid, 'type' => $t));
        if (!$sign) return '';
        $u = 'http://music.migu.cn/v3/api/music/audioPlayer/getPlayInfo?dataType=2&' . http_build_query($sign);
        $d = json_decode(xub_get($u, array('Origin: http://music.migu.cn/', 'Referer: http://music.migu.cn/')), true);
        if ($d && !empty($d['data']['playUrl'])) return $d['data']['playUrl'];
    }
    return '';
}

function xub_pick($cands, $name, $artist, $dur) {
    $best = array();
    foreach ($cands as $c) {
        $c['score'] = xub_score($name, $artist, $c['name'], $c['artist'], $dur, $c['dur']);
        $best[] = $c;
    }
    usort($best, function ($x, $y) { return $y['score'] < $x['score'] ? -1 : 1; });
    return $best;
}
function xub_try_kuwo($name, $artist, $dur, $quality) {
    $cands = xub_kuwo_search(trim($name . ' ' . $artist));
    if (!$cands) return null;
    foreach (array_slice(xub_pick($cands, $name, $artist, $dur), 0, 4) as $c) {
        if ($c['score'] < XUB_MIN_SCORE) break;
        $cd = isset($c['dur']) ? (int)$c['dur'] : 0;
        if ($dur > 0 && $cd > 0 && abs($cd - $dur) > 15) continue;
        $u = xub_kuwo_url($c['rid'], $quality);
        if ($u !== '') return array('url' => $u, 'name' => $c['name'], 'artist' => $c['artist'], 'score' => $c['score'], 'dur' => isset($c['dur']) ? (int)$c['dur'] : 0, 'vip' => xub_cand_vip($c));
    }
    return null;
}
function xub_try_kugou($name, $artist, $dur, $quality) {
    $cands = xub_kugou_search(trim($name . ' ' . $artist));
    if (!$cands) return null;
    foreach (array_slice(xub_pick($cands, $name, $artist, $dur), 0, 4) as $c) {
        if ($c['score'] < XUB_MIN_SCORE) break;
        $cd = isset($c['dur']) ? (int)$c['dur'] : 0;
        if ($dur > 0 && $cd > 0 && abs($cd - $dur) > 15) continue;
        $u = xub_kugou_url($c['hash'], $quality);
        if ($u !== '') return array('url' => $u, 'name' => $c['name'], 'artist' => $c['artist'], 'score' => $c['score'], 'dur' => isset($c['dur']) ? (int)$c['dur'] : 0, 'vip' => xub_cand_vip($c));
    }
    return null;
}
function xub_try_qq($name, $artist, $dur, $quality) {
    $cands = xub_qq_search(trim($name . ' ' . $artist));
    if (!$cands) return null;
    foreach (array_slice(xub_pick($cands, $name, $artist, $dur), 0, 4) as $c) {
        if ($c['score'] < XUB_MIN_SCORE) break;
        $cd = isset($c['dur']) ? (int)$c['dur'] : 0;
        if ($dur > 0 && $cd > 0 && abs($cd - $dur) > 15) continue;
        $u = xub_qq_url($c['mid'], $c['media'], $quality, defined('XUB_QQ_UIN') ? XUB_QQ_UIN : '0');
        if ($u !== '') return array('url' => $u, 'name' => $c['name'], 'artist' => $c['artist'], 'score' => $c['score'], 'dur' => isset($c['dur']) ? (int)$c['dur'] : 0, 'vip' => xub_cand_vip($c));
    }
    return null;
}
function xub_try_migu($name, $artist, $dur, $quality) {
    $cands = xub_migu_search(trim($name . ' ' . $artist));
    if (!$cands) return null;
    foreach (array_slice(xub_pick($cands, $name, $artist, $dur), 0, 4) as $c) {
        if ($c['score'] < XUB_MIN_SCORE) break;
        $cd = isset($c['dur']) ? (int)$c['dur'] : 0;
        if ($dur > 0 && $cd > 0 && abs($cd - $dur) > 15) continue;
        $u = xub_migu_url($c['cid'], $quality);
        if ($u !== '') return array('url' => $u, 'name' => $c['name'], 'artist' => $c['artist'], 'score' => $c['score'], 'dur' => isset($c['dur']) ? (int)$c['dur'] : 0, 'vip' => xub_cand_vip($c));
    }
    return null;
}

function xub_cand_vip($c) {
    $keys = array('vip','isVip','is_vip','pay','fee','privilege','pay_type','paytype','only_vip');
    foreach ($keys as $k) {
        if (!isset($c[$k])) continue;
        $v = $c[$k];
        if (is_array($v)) {
            foreach (array('pay_play','pay_down','pay_month','price_track') as $kk) {
                if (isset($v[$kk]) && (int)$v[$kk] > 0) return true;
            }
            continue;
        }
        if (is_string($v)) {
            $vv = strtolower(trim($v));
            if ($vv === '' || $vv === '0' || $vv === 'false' || $vv === 'no' || $vv === 'none') continue;
            if ($vv === '1' || $vv === 'true' || $vv === 'yes' || strpos($vv, 'vip') !== false) return true;
            continue;
        }
        if ((int)$v > 0) return true;
    }
    return false;
}

function xub_kill($pid) {
    if (function_exists('posix_kill')) { @posix_kill($pid, 9); }
    else { @exec('kill -9 ' . (int)$pid . ' 2>/dev/null'); }
}

function xub_cache_file($id, $quality) {
    $quality = (string)$quality . '.v2';
    return sys_get_temp_dir() . '/xub_url_v3_' . (int)$id . '_' . substr(md5((string)$quality), 0, 8) . '.json';
}
function xub_cache_get($id, $quality) {
    $f = xub_cache_file($id, $quality);
    if (!is_file($f)) return null;
    if (time() - @filemtime($f) > 600) return null;
    $d = json_decode((string)@file_get_contents($f), true);
    if (!$d || empty($d['url'])) return null;
    if (!empty($d['trial'])) return null;
    return $d;
}
function xub_cache_put($id, $quality, $r) {
    if (empty($r['url'])) return;
    @file_put_contents(xub_cache_file($id, $quality), json_encode($r));
}

function xub_mget($reqs, $timeout = 4) {
    $out = array();
    if (!function_exists('curl_multi_init')) {
        foreach ($reqs as $k => $r) {
            $out[$k] = xub_get($r[0], isset($r[1]) ? $r[1] : array(), $timeout);
        }
        return $out;
    }
    $mh = curl_multi_init();
    $hs = array();
    foreach ($reqs as $k => $r) {
        $ch = curl_init($r[0]);
        curl_setopt_array($ch, array(
            CURLOPT_RETURNTRANSFER => 1, CURLOPT_FOLLOWLOCATION => 1, CURLOPT_MAXREDIRS => 2,
            CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_TIMEOUT => $timeout,
            CURLOPT_SSL_VERIFYPEER => 0, CURLOPT_SSL_VERIFYHOST => 0,
            CURLOPT_ENCODING => '', CURLOPT_USERAGENT => XUB_UA,
            CURLOPT_HTTPHEADER => isset($r[1]) ? $r[1] : array(),
        ));
        curl_multi_add_handle($mh, $ch);
        $hs[$k] = $ch;
    }
    $deadline = microtime(true) + $timeout + 1;
    do {
        $st = curl_multi_exec($mh, $active);
        if ($active) { @curl_multi_select($mh, 0.2); }
    } while ($active && microtime(true) < $deadline);
    foreach ($hs as $k => $ch) {
        $out[$k] = (string)curl_multi_getcontent($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);
    }
    curl_multi_close($mh);
    return $out;
}

function xub_try_bili($name, $artist, $dur, $quality) {
    $kw = trim($name . ' ' . $artist);
    if ($kw === '') return null;
    $b = ncm_req('https://api.bilibili.com/audio/music-service-c/s?search_type=music&page=1&pagesize=30&keyword=' . rawurlencode($kw), array('Referer: https://www.bilibili.com/'));
    $j = ncm_json($b);
    if (!$j || empty($j['data']['result'])) return null;
    $best = null; $bs = 0;
    foreach ($j['data']['result'] as $it) {
        $t = isset($it['title']) ? $it['title'] : '';
        $a = isset($it['author']) ? $it['author'] : '';
        $d = isset($it['duration']) ? (int)$it['duration'] : 0;
        if ($d > 1000) $d = (int)round($d / 1000);
        $sc = xub_score($name, $artist, $dur, $t, $a, $d);
        if ($sc < XUB_MIN_SCORE) continue;
        if ($sc > $bs) { $bs = $sc; $best = $it; }
    }
    if (!$best) return null;
    $id = isset($best['id']) ? $best['id'] : '';
    $r = ncm_json(ncm_req('https://www.bilibili.com/audio/music-service-c/web/url?rivilege=2&quality=2&sid=' . $id, array('Referer: https://www.bilibili.com/')));
    if (!$r || empty($r['data']['cdns'][0])) return null;
    return array('url' => $r['data']['cdns'][0], 'dur' => (int)$dur, 'ms' => 0, 'fee' => -1);
}

function xub_bili_search($kw, $body = null) {
    $out = array();
    $u = 'https://api.bilibili.com/audio/music-service-c/s?search_type=music&page=1&pagesize=20&keyword=' . rawurlencode($kw);
    $d = json_decode(($body === null) ? xub_get($u, array('Referer: https://www.bilibili.com/')) : $body, true);
    if (!$d || empty($d['data']['result'])) return $out;
    foreach ($d['data']['result'] as $it) {
        $dur = isset($it['duration']) ? (int)$it['duration'] : 0;
        if ($dur > 1000) $dur = (int)round($dur / 1000);
        $title = isset($it['title']) ? xub_clean($it['title']) : '';
        if ($title === '') continue;
        $out[] = array(
            'sid'    => isset($it['id']) ? (string)$it['id'] : '',
            'name'   => $title,
            'artist' => isset($it['author']) ? xub_clean($it['author']) : '',
            'dur'    => $dur,
        );
    }
    return $out;
}

function xub_norm_key($name, $artist) {
    $n = mb_strtolower(preg_replace('/[\s\p{P}\p{S}]+/u', '', (string)$name), 'UTF-8');
    $a = mb_strtolower(preg_replace('/[\s\p{P}\p{S}]+/u', '', (string)$artist), 'UTF-8');
    return $n . '|' . $a;
}

function xub_multi_search($kw, $limit = 30) {
    $kw = trim((string)$kw);
    if ($kw === '') return array('songs' => array(), 'songCount' => 0);
    $eq = urlencode($kw);

    $reqs = array(
        'netease' => array('http://music.163.com/api/search/get?s=' . $eq . '&type=1&limit=' . $limit . '&offset=0'),
        'bodian'  => array('http://search.kuwo.cn/r.s?&correct=1&vipver=1&stype=comprehensive&encoding=utf8&rformat=json&mobi=1&show_copyright_off=1&searchapi=6&all=' . $eq, array('Referer: http://www.kuwo.cn/')),
        'kuwo'    => array('http://search.kuwo.cn/r.s?all=' . $eq . '&ft=music&itemset=web_2013&client=kt&pn=0&rn=30&rformat=json&encoding=utf8'),
        'kugou'   => array('http://songsearch.kugou.com/song_search_v2?keyword=' . $eq . '&page=1', array('Referer: http://www.kugou.com/')),
        'qq'      => array('https://u.y.qq.com/cgi-bin/musicu.fcg?data=' . urlencode(json_encode(array('req' => array('module' => 'music.search.SearchCgiService', 'method' => 'DoSearchForQQMusicDesktop', 'param' => array('query' => $kw, 'num_per_page' => 20, 'page_num' => 1))))), array('Referer: https://y.qq.com/')),
        'migu'    => array('http://m.music.migu.cn/migu/remoting/scr_search_tag?keyword=' . $eq . '&type=2&rows=20&pgc=1', array('Origin: http://music.migu.cn/', 'Referer: http://music.migu.cn/')),
        'bili'    => array('https://api.bilibili.com/audio/music-service-c/s?search_type=music&page=1&pagesize=20&keyword=' . $eq, array('Referer: https://www.bilibili.com/')),
    );
    $bs = xub_mget($reqs, 5);

    $songs = array();
    $seen = array();

    $ned = isset($bs['netease']) ? ncm_json($bs['netease']) : null;
    if ($ned && isset($ned['result']['songs'])) {
        foreach ($ned['result']['songs'] as $s) {
            $name = isset($s['name']) ? $s['name'] : '';
            $art = '';
            if (!empty($s['artists'])) {
                $tmp = array();
                foreach ($s['artists'] as $a) { if (!empty($a['name'])) $tmp[] = $a['name']; }
                $art = implode('/', $tmp);
            } elseif (!empty($s['album']['artists'])) {
                $tmp = array();
                foreach ($s['album']['artists'] as $a) { if (!empty($a['name'])) $tmp[] = $a['name']; }
                $art = implode('/', $tmp);
            }
            if ($name === '') continue;
            $k = xub_norm_key($name, $art);
            if (isset($seen[$k])) continue;
            $seen[$k] = true;
            $s['source']   = 'netease';
            $s['sourceId'] = isset($s['id']) ? (string)$s['id'] : '';
            $s['_artist']  = $art;
            $songs[] = $s;
        }
    }

    $conv = array(
        'bodian' => function ($c) { return array('source' => 'bodian', 'sourceId' => $c['rid'],  'name' => $c['name'], 'artist' => $c['artist'], 'dur' => (int)$c['dur']); },
        'kuwo'   => function ($c) { return array('source' => 'kuwo',   'sourceId' => $c['rid'],  'name' => $c['name'], 'artist' => $c['artist'], 'dur' => (int)$c['dur']); },
        'kugou'  => function ($c) { return array('source' => 'kugou',  'sourceId' => $c['hash'], 'name' => $c['name'], 'artist' => $c['artist'], 'dur' => (int)$c['dur']); },
        'qq'     => function ($c) { return array('source' => 'qq',     'sourceId' => $c['mid'],  'media' => isset($c['media']) ? $c['media'] : '', 'name' => $c['name'], 'artist' => $c['artist'], 'dur' => (int)$c['dur']); },
        'migu'   => function ($c) { return array('source' => 'migu',   'sourceId' => $c['cid'],  'name' => $c['name'], 'artist' => $c['artist'], 'dur' => (int)$c['dur']); },
        'bili'   => function ($c) { return array('source' => 'bili',   'sourceId' => $c['sid'],  'name' => $c['name'], 'artist' => $c['artist'], 'dur' => (int)$c['dur']); },
    );

    foreach (array('bodian', 'kuwo', 'kugou', 'qq', 'migu', 'bili') as $src) {
        $body = isset($bs[$src]) ? $bs[$src] : '';
        $list = null;
        if     ($src === 'bodian') $list = xub_bodian_search($kw, $body);
        elseif ($src === 'kuwo')   $list = xub_kuwo_search($kw, $body);
        elseif ($src === 'kugou')  $list = xub_kugou_search($kw, $body);
        elseif ($src === 'qq')     $list = xub_qq_search($kw, $body);
        elseif ($src === 'migu')   $list = xub_migu_search($kw, $body);
        elseif ($src === 'bili')   $list = xub_bili_search($kw, $body);
        if (!$list) continue;
        foreach ($list as $c) {
            if ($c['name'] === '') continue;
            $k = xub_norm_key($c['name'], $c['artist']);
            if (isset($seen[$k])) continue;
            $seen[$k] = true;
            $x = $conv[$src]($c);
            $songs[] = array(
                'id'       => 0,
                'name'     => $x['name'],
                'artists'  => array(array('id' => 0, 'name' => $x['artist'])),
                'album'    => array('id' => 0, 'name' => '', 'picUrl' => ''),
                'duration' => $x['dur'] * 1000,
                'fee'      => 0,
                'source'   => $x['source'],
                'sourceId' => $x['sourceId'],
                'media'    => isset($x['media']) ? $x['media'] : '',
                '_artist'  => $x['artist'],
            );
        }
    }

    if ($limit > 0 && count($songs) > $limit) $songs = array_slice($songs, 0, $limit);
    return array('songs' => $songs, 'songCount' => count($songs));
}

function xub_head_len($u) {
    if ($u === '') return 0;
    $ch = curl_init($u);
    curl_setopt_array($ch, array(
        CURLOPT_NOBODY => true, CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
        CURLOPT_TIMEOUT => 4, CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_USERAGENT => 'Mozilla/5.0',
    ));
    $h = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($code >= 400 || !$h) return 0;
    if (preg_match('/content-length:\s*(\d+)/i', (string)$h, $m)) return (int)$m[1];
    return 0;
}

function xub_collect($name, $artist, $dur, $quality) {
    $kw = trim($name . ' ' . $artist);
    if ($kw === '') return null;
    $pool = array();
    $eq = urlencode($kw);
    $reqs = array(
        'bodian' => array('http://search.kuwo.cn/r.s?&correct=1&vipver=1&stype=comprehensive&encoding=utf8&rformat=json&mobi=1&show_copyright_off=1&searchapi=6&all=' . $eq, array('Referer: http://www.kuwo.cn/')),
        'kuwo'  => array('http://search.kuwo.cn/r.s?all=' . $eq . '&ft=music&itemset=web_2013&client=kt&pn=0&rn=30&rformat=json&encoding=utf8'),
        'kugou' => array('http://songsearch.kugou.com/song_search_v2?keyword=' . $eq . '&page=1', array('Referer: http://www.kugou.com/')),
        'qq'    => array('https://u.y.qq.com/cgi-bin/musicu.fcg?data=' . urlencode(json_encode(array('req' => array('module' => 'music.search.SearchCgiService', 'method' => 'DoSearchForQQMusicDesktop', 'param' => array('query' => $kw, 'num_per_page' => 20, 'page_num' => 1))))), array('Referer: https://y.qq.com/')),
        'migu'  => array('http://m.music.migu.cn/migu/remoting/scr_search_tag?keyword=' . $eq . '&type=2&rows=20&pgc=1', array('Origin: http://music.migu.cn/', 'Referer: http://music.migu.cn/')),
    );
    $bs = xub_mget($reqs, 4);
    foreach (array('bodian', 'kuwo', 'kugou', 'qq', 'migu', 'bili') as $s) {
        $list = null;
        $bd = isset($bs[$s]) ? $bs[$s] : '';
        if ($s === 'bodian')     $list = xub_bodian_search($kw, $bd);
        elseif ($s === 'kuwo')   $list = xub_kuwo_search($kw, $bd);
        elseif ($s === 'kugou')  $list = xub_kugou_search($kw, $bd);
        elseif ($s === 'qq')     $list = xub_qq_search($kw, $bd);
        elseif ($s === 'migu')   $list = xub_migu_search($kw, $bd);
        if (!$list) continue;
        $picked = xub_pick($list, $name, $artist, $dur);
        $n = 0;
        foreach ($picked as $c) {
            if ($c['score'] < XUB_MIN_SCORE) break;
            $c['src'] = $s;
            $pool[] = $c;
            if (++$n >= 3) break;
        }
    }
    if (!$pool) return null;

    $hasExact = false;
    foreach ($pool as $k => $c) {
        $ex = (xub_sim($c['name'], $name) >= 0.999);
        if ($ex && $artist !== '' && $c['artist'] !== '') {
            $ca = $c['artist'];
            $ex = (xub_sim($ca, $artist) >= 0.45)
                || (mb_strpos($artist, $ca) !== false)
                || (mb_strpos($ca, $artist) !== false);
        }
        if ($ex && $dur > 0 && !empty($c['dur']) && abs((int)$c['dur'] - $dur) > 25) $ex = false;
        $pool[$k]['exact'] = $ex;
        if ($ex) $hasExact = true;
    }
    if ($hasExact) {
        $pool = array_values(array_filter($pool, function ($c) { return !empty($c['exact']); }));
    }
    usort($pool, function ($a, $b) {
        $ea = !empty($a['exact']) ? 0 : 1;
        $eb = !empty($b['exact']) ? 0 : 1;
        if ($ea !== $eb) return $ea - $eb;
        $va = xub_cand_vip($a) ? 1 : 0;
        $vb = xub_cand_vip($b) ? 1 : 0;
        if ($va !== $vb) return $vb - $va;
        $da = isset($a['dur']) ? (int)$a['dur'] : 0;
        $db = isset($b['dur']) ? (int)$b['dur'] : 0;
        if ($da !== $db) return $db - $da;
        if ($a['score'] !== $b['score']) return $a['score'] > $b['score'] ? -1 : 1;
        return 0;
    });
    $fallback = null;
    foreach (array_slice($pool, 0, 6) as $c) {
        $u = '';
        if ($c['src'] === 'bodian') {
            $br2 = xub_bodian_url($c['rid'], $quality);
            $u = is_array($br2) ? $br2['url'] : $br2;
            if (is_array($br2) && !empty($br2['dur'])) { $c['dur'] = (int)$br2['dur']; }
        }
        elseif ($c['src'] === 'kuwo')    $u = xub_kuwo_url($c['rid'], $quality);
        elseif ($c['src'] === 'kugou')   $u = xub_kugou_url($c['hash'], $quality);
        elseif ($c['src'] === 'qq')      $u = xub_qq_url(isset($c['mid']) ? $c['mid'] : '', isset($c['media']) ? $c['media'] : '', $quality);
        elseif ($c['src'] === 'migu')    $u = xub_migu_url(isset($c['cid']) ? $c['cid'] : '', $quality);
        if ($u === '') continue;
        if ($dur > 0) {
            $sz = xub_head_len($u);
            if ($sz > 0) {
                $est = (int)round($sz * 8 / 1000 / 128);
                if ($est > 0 && $est < $dur * 0.85 && $est < $dur - 10) continue;
            }
        }
        $res = array(
            'url' => $u, 'name' => $c['name'], 'artist' => $c['artist'],
            'score' => $c['score'], 'dur' => isset($c['dur']) ? (int)$c['dur'] : 0,
            'vip' => xub_cand_vip($c), 'source' => $c['src'],
        );
        $diff = ($dur > 0 && $res['dur'] > 0) ? abs($res['dur'] - $dur) : 9999;
        if ($diff <= 15) return $res;
        if ($dur > 0 && $res['dur'] > 0) { continue; }
        if ($fallback === null) $fallback = $res;
    }
    return $fallback;
}

function xub_select_best($results) {
    $best = null; $bestVip = true; $bestDur = -1; $bestMs = PHP_INT_MAX;
    foreach ($results as $r) {
        if (!$r || empty($r['url'])) continue;
        $vip = !empty($r['vip']);
        $d = isset($r['dur']) ? (int)$r['dur'] : 0;
        $ms = isset($r['ms']) ? (int)$r['ms'] : PHP_INT_MAX;
        if ($best === null) { $best=$r; $bestVip=$vip; $bestDur=$d; $bestMs=$ms; continue; }
        if ($bestVip !== $vip) {
            if ($bestVip && !$vip) { $best=$r; $bestVip=$vip; $bestDur=$d; $bestMs=$ms; }
            continue;
        }
        if ($d > $bestDur || ($d === $bestDur && $ms < $bestMs)) {
            $best=$r; $bestVip=$vip; $bestDur=$d; $bestMs=$ms;
        }
    }
    return $best;
}

function xub_parallel($name, $artist, $dur, $quality, $timeout = 6.0) {
    $srcs = xub_order();
    if (!function_exists('pcntl_fork') || count($srcs) < 2) return null;
    $dir = sys_get_temp_dir();
    $files = array(); $pids = array();
    foreach ($srcs as $i => $src) {
        $file = $dir . '/xub_' . getmypid() . '_' . $i . '.json';
        @unlink($file);
        $pid = @pcntl_fork();
        if ($pid === -1) { foreach ($pids as $p2) { xub_kill($p2); } return null; }
        if ($pid === 0) {
            $t0 = microtime(true);
            $r = null;
            if ($src === 'bodian')     $r = xub_try_bodian($name, $artist, $dur, $quality);
            elseif ($src === 'kuwo')   $r = xub_try_kuwo($name, $artist, $dur, $quality);
            elseif ($src === 'kugou')  $r = xub_try_kugou($name, $artist, $dur, $quality);
            elseif ($src === 'qq')     $r = xub_try_qq($name, $artist, $dur, $quality);
            elseif ($src === 'migu')   $r = xub_try_migu($name, $artist, $dur, $quality);
            elseif ($src === 'bili')   $r = xub_try_bili($name, $artist, $dur, $quality);
            if ($r) {
                $r['ms'] = (int)round((microtime(true) - $t0) * 1000);
                $r['source'] = $src;
                @file_put_contents($file, json_encode($r));
            }
            exit(0);
        }
        $pids[$pid] = $file;
    }
    $deadline = microtime(true) + $timeout;
    $results = array();
    while ($pids && microtime(true) < $deadline) {
        foreach ($pids as $pid => $file) {
            $st = pcntl_waitpid($pid, $status, WNOHANG);
            if ($st === $pid) {
                unset($pids[$pid]);
                if (is_file($file)) {
                    $j = json_decode(@file_get_contents($file), true);
                    @unlink($file);
                    if (is_array($j) && !empty($j['url'])) $results[] = $j;
                }
            }
        }
        usleep(40000);
    }
    foreach ($pids as $pid => $file) {
        xub_kill($pid);
        pcntl_waitpid($pid, $status);
        if (is_file($file)) {
            $j = json_decode(@file_get_contents($file), true);
            @unlink($file);
            if (is_array($j) && !empty($j['url'])) $results[] = $j;
        }
    }
    if (!$results) return null;
    return xub_select_best($results);
}

function xub_order() {
    $o = array('bodian', 'kuwo', 'kugou', 'qq', 'migu', 'bili');
    if (defined('XUB_ENABLE_GD') && XUB_ENABLE_GD) $o[] = 'gd';
    return $o;
}

function xub_resolve($id, $cookie = '', $name = '', $artist = '', $dur = 0, $quality = '', $skipOfficial = false) {
    $tried = array();

    $info = null;
    if ($id > 0 && ($name === '' || $dur <= 0)) { $info = xub_song_info($id); }
    if ($name === '' && $info) {
        $name = $info['name']; $artist = $info['artist'];
        if (!$dur) { $dur = (int)$info['dur']; }
    }
    $vip = $info && !empty($info['vip']);

    $offUrl = ''; $offMs = 0; $offFull = false;
    if ($id > 0 && !$skipOfficial) {
        $oi = xub_official_info($id, $quality, $cookie);
        if ($oi['url'] !== '' && empty($oi['trial'])) {
            $offUrl = $oi['url']; $offMs = (int)$oi['ms'];
            $offFull = ($dur > 0 && $offMs > 0 && $offMs >= $dur * 1000);
            if (!$offFull) { $tried[] = 'netease:trial'; }
        } else {
            $tried[] = $oi['url'] !== '' ? 'netease:trial' : 'netease:fail';
        }
    }

    if ($offFull && !$vip) {
        return array('url' => $offUrl, 'source' => 'netease', 'dur' => (int)round($offMs / 1000), 'tried' => $tried);
    }

    if ($name === '') {
        if ($offUrl !== '') {
            return array('url' => $offUrl, 'source' => 'netease', 'dur' => (int)round($offMs / 1000), 'tried' => $tried, 'note' => '无歌曲信息');
        }
        return array('url' => '', 'source' => '', 'tried' => $tried, 'message' => '无法获取歌曲信息');
    }

    $best = xub_collect($name, $artist, $dur, $quality);
    if ($best === null && php_sapi_name() !== 'cli-server') { $best = xub_parallel($name, $artist, $dur, $quality, 6.0); }
    if ($best === null) {
        $skipState = defined('XUB_STATE_SKIP') ? XUB_STATE_SKIP : false;
        foreach (xub_order() as $src) {
            if ($skipState && !xub_is_ok($src)) { $tried[] = $src . ':skip'; continue; }
            $r = null;
            if ($src === 'kuwo')       $r = xub_try_kuwo($name, $artist, $dur, $quality);
            elseif ($src === 'kugou')  $r = xub_try_kugou($name, $artist, $dur, $quality);
            elseif ($src === 'qq')     $r = xub_try_qq($name, $artist, $dur, $quality);
            elseif ($src === 'migu')   $r = xub_try_migu($name, $artist, $dur, $quality);
            if ($skipState) xub_mark($src, $r !== null);
            if ($r !== null) { $r['source'] = $src; $best = $r; break; }
            $tried[] = $src . ':fail';
        }
    }

    $bd = ($best && isset($best['dur'])) ? (int)$best['dur'] : 0;
    if ($best !== null && !empty($best['url'])) {
        if ($offUrl !== '' && $offMs > 0 && $bd > 0 && $offMs >= $bd * 1000) {
            return array('url' => $offUrl, 'source' => 'netease', 'dur' => (int)round($offMs / 1000), 'tried' => $tried);
        }
        $best['tried'] = $tried;
        return $best;
    }
    if ($offUrl !== '') {
        return array('url' => '', 'source' => '', 'dur' => 0, 'tried' => $tried, 'trial' => true, 'message' => '解灰失败，官方仅提供试听');
    }
    return array('url' => '', 'source' => '', 'tried' => $tried, 'message' => '所有音源均未命中');
}

function xub_probe($name = '晴天', $artist = '周杰伦') {
    $kw = trim($name . ' ' . $artist);
    $out = array();
    $out['netease'] = xub_official(186016, '', '') !== '' ? 'ok' : 'fail';
    $c = xub_kuwo_search($kw);
    $out['kuwo'] = $c ? (xub_kuwo_url($c[0]['rid'], '') !== '' ? 'ok' : 'search-ok/url-fail') : 'fail';
    $c = xub_kugou_search($kw);
    $out['kugou'] = $c ? (xub_kugou_url($c[0]['hash'], '') !== '' ? 'ok' : 'search-ok/url-fail') : 'fail';
    $c = xub_qq_search($kw);
    $out['qq'] = $c ? (xub_qq_url($c[0]['mid'], $c[0]['media'], '') !== '' ? 'ok' : 'search-ok/url-fail') : 'fail';
    $c = xub_migu_search($kw);
    $out['migu'] = $c ? (xub_migu_url($c[0]['cid'], '') !== '' ? 'ok' : 'search-ok/url-fail') : 'fail';
    $c = xub_bodian_search($kw);
    $out['bodian'] = $c ? (is_array(xub_bodian_url($c[0]['rid'], '')) ? 'ok' : 'search-ok/url-fail') : 'fail';
    $c = xub_bili_search($kw);
    $out['bili'] = $c ? 'search-ok' : 'fail';
    return $out;
}

function ncm_match_url($id) {
    global $BASE;
    $id = ncm_id($id);
    if ($id === '') { return ''; }
    $j = ncm_json(ncm_req($BASE . '/api/song/enhance/player/url?id=' . rawurlencode($id) . '&ids=' . rawurlencode('[' . $id . ']') . '&br=999000', null));
    if ($j && !empty($j['data'][0]['url'])) { return $j['data'][0]['url']; }
    $d = ncm_json(ncm_req($BASE . '/api/song/detail/?ids=' . rawurlencode('[' . $id . ']'), null));
    $name = ''; $artist = '';
    if ($d && isset($d['songs'][0])) {
        $s = $d['songs'][0];
        $name = isset($s['name']) ? $s['name'] : '';
        if (isset($s['artists'][0]['name'])) { $artist = $s['artists'][0]['name']; }
    }
    if ($name === '') { return ''; }
    $kw = rawurlencode($artist !== '' ? ($name . ' ' . $artist) : $name);
    $list = ncm_json(ncm_req('https://music-api.gdstudio.xyz/api.php?types=search&source=netease&name=' . $kw . '&count=15&pages=1', null));
    if (is_array($list)) {
        foreach ($list as $it) {
            if (!isset($it['id'])) { continue; }
            $itName = isset($it['name']) ? $it['name'] : '';
            if ($itName !== $name && strpos($itName, $name) === false) { continue; }
            $gu = ncm_json(ncm_req('https://music-api.gdstudio.xyz/api.php?types=url&source=netease&id=' . rawurlencode($it['id']) . '&br=999', null));
            if ($gu && !empty($gu['url'])) { return $gu['url']; }
        }
    }
    return '';
}

$NCM_MODULUS = '00e0b509f6259df8642dbc35662901477df22677ec152b5ff68ace615bb7b725152b3ab17a876aea8a5aa76d2e417629ec4ee341f56135fccf695280104e0312ecbda92557c93870114af6c9d05c4f7f0c3685b7a46bee255932575cce10b424d813cfe4875d3e82047b97ddef52741d546b8e289dc6935b3ece0462db0a22b8e7';
$NCM_PUBKEY = '010001';
$NCM_NONCE = '0CoJUm6Qyw8W8jud';
$NCM_IV = '0102030405060708';

function ncm_aes($text, $key) {
    global $NCM_IV;
    $d = openssl_encrypt($text, 'aes-128-cbc', $key, OPENSSL_RAW_DATA, $NCM_IV);
    return base64_encode($d);
}
function ncm_asn1len($len) {
    if ($len < 0x80) return chr($len);
    $b = '';
    while ($len > 0) { $b = chr($len & 0xFF) . $b; $len >>= 8; }
    return chr(0x80 | strlen($b)) . $b;
}
function ncm_rsa_pem($modHex, $expHex) {
    $NUL = chr(0); $NL = chr(10);
    $m = $NUL . ltrim(hex2bin($modHex), $NUL);
    $e = ltrim(hex2bin($expHex), $NUL);
    $mi = chr(2) . ncm_asn1len(strlen($m)) . $m;
    $ei = chr(2) . ncm_asn1len(strlen($e)) . $e;
    $rsa = $mi . $ei;
    $rsaDer = chr(0x30) . ncm_asn1len(strlen($rsa)) . $rsa;
    $alg = chr(0x30) . chr(0x0d) . chr(0x06) . chr(0x09)
         . chr(0x2a) . chr(0x86) . chr(0x48) . chr(0x86) . chr(0xf7)
         . chr(0x0d) . chr(0x01) . chr(0x01) . chr(0x01)
         . chr(0x05) . chr(0x00);
    $bit = chr(3) . ncm_asn1len(strlen($rsaDer) + 1) . chr(0) . $rsaDer;
    $spki = chr(0x30) . ncm_asn1len(strlen($alg) + strlen($bit)) . $alg . $bit;
    return '-----BEGIN PUBLIC KEY-----' . $NL . chunk_split(base64_encode($spki), 64, $NL) . '-----END PUBLIC KEY-----' . $NL;
}
function ncm_rsa($text) {
    global $NCM_MODULUS, $NCM_PUBKEY;
    $out = '';
    $plain = str_pad((string)$text, 128, "\0", STR_PAD_LEFT);
    if (!openssl_public_encrypt($plain, $out, ncm_rsa_pem($NCM_MODULUS, $NCM_PUBKEY), OPENSSL_NO_PADDING)) return '';
    return bin2hex($out);
}
function ncm_weapi($obj) {
    global $NCM_NONCE;
    $json = json_encode($obj, JSON_UNESCAPED_UNICODE);
    $secret = 'abcdefghijklmnop';
    $a = ncm_aes($json, $NCM_NONCE);
    $b = ncm_aes($a, $secret);
    return array('params' => $b, 'encSecKey' => ncm_rsa(strrev($secret)));
}
function ncm_weapi_post($path, $obj) {
    global $UA, $CK;
    $GLOBALS['NCM_LAST_COOKIE'] = '';
    $csrf = '1234567890abcdef1234567890abcdef';
    if ($CK !== '' && preg_match('/__csrf=([^;]+)/', $CK, $__m)) { $csrf = urldecode($__m[1]); }
    if (!isset($obj['csrf_token']) || $obj['csrf_token'] === '') { $obj['csrf_token'] = $csrf; }
    $p = ncm_weapi($obj);
    $url = 'https://music.163.com/weapi/' . ltrim($path, '/') . '?csrf_token=' . $csrf;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($p));
    $h = array(
        'User-Agent: ' . $UA, 'Referer: https://music.163.com/', 'Origin: https://music.163.com',
        'Content-Type: application/x-www-form-urlencoded',
        'X-Real-IP: ' . NCM_REAL_IP, 'X-Forwarded-For: ' . NCM_REAL_IP,
    );
    if ($CK !== '') { $h[] = 'Cookie: ' . $CK; } else { $h[] = 'Cookie: __csrf=' . bin2hex(random_bytes(8)); }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $h);
    curl_setopt($ch, CURLOPT_HEADERFUNCTION, function ($ch, $line) {
        if (stripos($line, 'Set-Cookie:') === 0) {
            $GLOBALS['NCM_LAST_COOKIE'] .= trim(substr($line, 11)) . '; ';
        }
        return strlen($line);
    });
    $body = curl_exec($ch);
    $err = curl_error($ch);
    $hc = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (($body === false || $body === null || $body === '') && ini_get('allow_url_fopen')) {
        $hdr = '';
        foreach ($h as $hh) { $hdr .= $hh . "\r\n"; }
        $ctx = stream_context_create(array('http' => array(
            'method' => 'POST', 'header' => $hdr, 'content' => http_build_query($p),
            'timeout' => 15, 'ignore_errors' => true,
        ), 'ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
        $body = @file_get_contents($url, false, $ctx);
        $err .= ' | stream';
    }
    $GLOBALS['NCM_LAST_RAW'] = 'http=' . $hc . ' err=' . $err . ' body=' . substr((string)$body, 0, 200);
    return ncm_json($body);
}

function ncm_proxy_binary($url) {
    $url = trim((string)$url);
    $url = preg_replace('#^https://#i', 'http://', $url);
    if (!preg_match('#^http://#i', $url)) { http_response_code(400); echo 'bad url'; exit; }
    $ua = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36';
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 8);
    curl_setopt($ch, CURLOPT_USERAGENT, $ua);
    curl_setopt($ch, CURLOPT_HTTPHEADER, array('Referer: https://music.163.com/'));
    $body = curl_exec($ch);
    $ct = curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
    $hc = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if (($body === false || $body === '') && ini_get('allow_url_fopen')) {
        $ctx = stream_context_create(array('http' => array('method' => 'GET', 'timeout' => 30, 'ignore_errors' => true, 'header' => "User-Agent: $ua\r\nReferer: https://music.163.com/\r\n"), 'ssl' => array('verify_peer' => false, 'verify_peer_name' => false)));
        $body = @file_get_contents($url, false, $ctx);
    }
    if ($body === false || $body === '') { http_response_code(502); echo 'upstream error'; exit; }
    if (!$ct) { $ct = 'application/octet-stream'; }
    header('Content-Type: ' . $ct);
    header('Content-Length: ' . strlen($body));
    header('Access-Control-Allow-Origin: *');
    header('Cache-Control: public, max-age=86400');
    echo $body;
    exit;
}

switch ($PATH) {

case '/':
    ncm_out(array('code' => 200, 'msg' => 'XHAI NCM API', 'ver' => '1.1', 'time' => date('c')));

case '/search':
    $kw = isset($Q['keywords']) ? $Q['keywords'] : (isset($Q['s']) ? $Q['s'] : '');
    $limit = isset($Q['limit']) ? (int)$Q['limit'] : 30;
    if ($limit < 1) $limit = 30;
    if ($limit > 100) $limit = 100;
    if (trim((string)$kw) === '') {
        ncm_out(array('code' => 200, 'result' => array('songs' => array(), 'songCount' => 0)));
    }
    ncm_out(array('code' => 200, 'result' => xub_multi_search($kw, $limit)));

case '/song/detail':
    $ids = isset($Q['ids']) ? $Q['ids'] : '';
    if (is_array($ids)) $ids = implode(',', $ids);
    $list = array_values(array_filter(array_map('ncm_id', explode(',', (string)$ids)), 'strlen'));
    if (!$list) ncm_out(array('code' => 200, 'songs' => array()));
    $idsJson = '[' . implode(',', $list) . ']';
    $j = ncm_json(ncm_req($BASE . '/api/song/detail/?ids=' . rawurlencode($idsJson), null));
    if (!$j) ncm_out(array('code' => 502, 'message' => '详情获取失败'));
    ncm_out($j);

case '/song/url/v1':
case '/song/url':
    $id = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $br = isset($Q['br']) ? (int)$Q['br'] : 320;
    if ($br < 1000) $br = $br * 1000;
    $ck = isset($Q['cookie']) ? $Q['cookie'] : '';
    $lv = isset($Q['level']) ? $Q['level'] : '';
    $nm = isset($Q['name']) ? trim((string)$Q['name']) : '';
    $ar = isset($Q['artist']) ? trim((string)$Q['artist']) : '';
    $du = isset($Q['duration']) ? (int)$Q['duration'] : 0;
    $info = null;
    if ($id > 0 && ($nm === '' || $du <= 0)) { $info = xub_song_info($id); }
    $isVip = $info && !empty($info['vip']);
    if (!$du && $info && !empty($info['dur'])) { $du = (int)$info['dur']; }
    $r = xub_cache_get($id, $lv);
    if ($r !== null && $du > 0 && !empty($r['dur']) && abs((int)$r['dur'] - $du) > 30) { $r = null; }
    if ($r === null) {
        $r = xub_resolve($id, $ck, $nm, $ar, $du, $lv, $isVip);
        if (!empty($r['url'])) { xub_cache_put($id, $lv, $r); }
    }
    $url = $r['url'];
    if ($url && !empty($r['trial'])) {
        $r2 = xub_resolve($id, $ck, $nm, $ar, $du, $lv, true);
        if (!empty($r2['url']) && empty($r2['trial'])) { $r = $r2; $url = $r2['url']; xub_cache_put($id, $lv, $r); }
    }
    ncm_out(array('code' => 200, 'data' => array(array(
        'id' => (int)$id, 'url' => $url, 'br' => (int)($br / 1000), 'size' => 0,
        'level' => 'exhigh', 'freeTrialInfo' => null,
        'source' => isset($r['source']) ? $r['source'] : '',
        'dur' => isset($r['dur']) ? (int)$r['dur'] : 0,
        'tried' => isset($r['tried']) ? $r['tried'] : array(),
    ))));

case '/lyric':
    $id = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $j = ncm_json(ncm_req($BASE . '/api/song/lyric?id=' . rawurlencode($id) . '&lv=1&kv=1&tv=-1', null));
    if (!$j) ncm_out(array('code' => 200, 'lrc' => array('lyric' => ''), 'tlyric' => array('lyric' => '')));
    ncm_out($j);

case '/playlist/detail':
    $id = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $j = ncm_json(ncm_req($BASE . '/api/playlist/detail?id=' . rawurlencode($id), null));
    if (!$j) ncm_out(array('code' => 502, 'message' => '歌单获取失败'));
    if (isset($j['result']) && !isset($j['playlist'])) $j['playlist'] = $j['result'];
    $j['code'] = 200;
    ncm_out($j);

case '/search/suggest':
    $kw = isset($Q['keywords']) ? trim((string)$Q['keywords']) : (isset($Q['s']) ? trim((string)$Q['s']) : '');
    if ($kw === '') { ncm_out(array('code' => 200, 'result' => array('songs' => array(), 'artists' => array(), 'albums' => array(), 'order' => array()))); }
    $j = ncm_json(ncm_req($BASE . '/api/search/suggest/web?s=' . rawurlencode($kw), null));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '搜索建议暂不可用')); }
    ncm_out($j);

case '/search/hot':
    $j = ncm_json(ncm_req($BASE . '/api/search/hot?type=1111', null));
    if (!$j) ncm_out(array('code' => 200, 'result' => array('hots' => array())));
    ncm_out($j);

case '/personalized':
    $limit = isset($Q['limit']) ? (int)$Q['limit'] : 12;
    $ckey = 'personalized_' . $limit;
    $hit = ncm_cache_get($ckey, 600);
    if ($hit !== null) { ncm_out(array('code' => 200, 'result' => $hit)); }
    $j = ncm_json(ncm_req($BASE . '/api/personalized/playlist?limit=' . $limit, null, 6));
    if ($j && isset($j['result']) && is_array($j['result']) && count($j['result'])) {
        ncm_cache_put($ckey, $j['result']);
        ncm_out(array('code' => 200, 'result' => $j['result']));
    }
    $j2 = ncm_json(ncm_req($BASE . '/api/toplist/detail', null, 6));
    $out = array();
    if ($j2 && isset($j2['list']) && is_array($j2['list'])) {
        foreach ($j2['list'] as $it) {
            $out[] = array(
                'id' => isset($it['id']) ? $it['id'] : 0,
                'name' => isset($it['name']) ? $it['name'] : '',
                'picUrl' => isset($it['coverImgUrl']) ? $it['coverImgUrl'] : '',
                'playCount' => isset($it['playCount']) ? $it['playCount'] : 0,
                'trackCount' => isset($it['trackCount']) ? $it['trackCount'] : 0,
            );
        }
    }
    ncm_out(array('code' => 200, 'result' => array_slice($out, 0, $limit)));

case '/top/song':
    $lim = isset($Q['limit']) ? (int)$Q['limit'] : 100;
    if ($lim < 1) { $lim = 100; }
    $tracks = ncm_cache_get('top_song_all', 600);
    if ($tracks === null) {
        $j = ncm_json(ncm_req($BASE . '/api/playlist/detail?id=3778678', null, 8));
        $tracks = array();
        if ($j) {
            if (isset($j['result']['tracks'])) $tracks = $j['result']['tracks'];
            elseif (isset($j['playlist']['tracks'])) $tracks = $j['playlist']['tracks'];
        }
        if ($tracks) { ncm_cache_put('top_song_all', $tracks); }
    }
    if ($lim > 0 && count($tracks) > $lim) { $tracks = array_slice($tracks, 0, $lim); }
    ncm_out(array('code' => 200, 'data' => $tracks));

case '/toplist':
    $j = ncm_json(ncm_req($BASE . '/api/toplist/detail', null));
    if (!$j) ncm_out(array('code' => 502, 'message' => '榜单获取失败'));
    ncm_out($j);

case '/personalized/newsong':
    $limit = isset($Q['limit']) ? (int)$Q['limit'] : 12;
    $j = ncm_json(ncm_req($BASE . '/api/personalized/newsong?limit=' . $limit, null));
    if (!$j) ncm_out(array('code' => 200, 'result' => array()));
    ncm_out($j);

case '/song/url/match':
    $id = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $ck = isset($Q['cookie']) ? $Q['cookie'] : '';
    $nm = isset($Q['name']) ? trim((string)$Q['name']) : '';
    $ar = isset($Q['artist']) ? trim((string)$Q['artist']) : '';
    $du = isset($Q['duration']) ? (int)$Q['duration'] : 0;
    $r = xub_resolve($id, $ck, $nm, $ar, $du, isset($Q['level']) ? $Q['level'] : '');
    if (!empty($r['url']) && !empty($r['trial'])) {
        $r2 = xub_resolve($id, $ck, $nm, $ar, $du, '', true);
        if (!empty($r2['url']) && empty($r2['trial'])) { $r = $r2; }
    }
    ncm_out(array('code' => 200, 'data' => $r['url']));

case '/debug/url':
    $id = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $ck = isset($Q['cookie']) ? $Q['cookie'] : '';
    $nm = isset($Q['name']) ? trim((string)$Q['name']) : '';
    $ar = isset($Q['artist']) ? trim((string)$Q['artist']) : '';
    $du = isset($Q['duration']) ? (int)$Q['duration'] : 0;
    $r = xub_resolve($id, $ck, $nm, $ar, $du, 'exhigh', false);
    ncm_out(array('code' => 200, 'debug' => array(
        'curl' => function_exists('curl_init'),
        'ssl' => function_exists('openssl_open'),
        'result' => $r,
    )));

case '/unblock/probe':
    ncm_out(array('code' => 200, 'sources' => xub_probe(isset($Q['name']) ? $Q['name'] : '晴天', isset($Q['artist']) ? $Q['artist'] : '周杰伦')));

case '/login/qr/key':
    $j = ncm_weapi_post('login/qrcode/unikey', array('type' => 1));
    if (!$j || !isset($j['unikey'])) { ncm_out(array('code' => 502, 'message' => '二维码获取失败，请稍后重试')); }
    ncm_out(array('code' => 200, 'data' => array('code' => 200, 'unikey' => $j['unikey'])));

case '/login/qr/create':
    $key = isset($Q['key']) ? $Q['key'] : '';
    ncm_out(array('code' => 200, 'data' => array('code' => 200, 'qrurl' => 'https://music.163.com/login?codekey=' . $key)));

case '/login/qr/check':
    $key = isset($Q['key']) ? $Q['key'] : '';
    $j = ncm_weapi_post('login/qrcode/client/login', array('key' => $key, 'type' => 1));
    if (!$j) { ncm_out(array('code' => 800, 'message' => '等待扫码')); }
    $out = array('code' => isset($j['code']) ? (int)$j['code'] : 800);
    if (isset($j['message'])) { $out['message'] = $j['message']; }
    $ckc = isset($GLOBALS['NCM_LAST_COOKIE']) ? $GLOBALS['NCM_LAST_COOKIE'] : '';
    if ($ckc !== '' && isset($j['code']) && (int)$j['code'] === 803) { $out['cookie'] = $ckc; }
    ncm_out($out);

case '/login/cellphone':
    $q = array('phone' => isset($Q['phone']) ? $Q['phone'] : '', 'countrycode' => 86, 'rememberLogin' => 'true');
    if (!empty($Q['password'])) { $q['password'] = $Q['password']; }
    if (!empty($Q['captcha'])) { $q['captcha'] = $Q['captcha']; }
    $j = ncm_weapi_post('login/cellphone', $q);
    if (!$j) { ncm_out(array('code' => 502, 'message' => '登录失败，请稍后重试')); }
    $ckc = isset($GLOBALS['NCM_LAST_COOKIE']) ? $GLOBALS['NCM_LAST_COOKIE'] : '';
    if ($ckc !== '' && !isset($j['cookie'])) { $j['cookie'] = $ckc; }
    ncm_out($j);

case '/captcha/sent':
    $j = ncm_weapi_post('sms/captcha/sent', array('cellphone' => isset($Q['phone']) ? $Q['phone'] : '', 'ctcode' => 86));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '发送失败')); }
    ncm_out($j);

case '/login':
    $j = ncm_weapi_post('login', array('username' => isset($Q['username']) ? $Q['username'] : '', 'password' => isset($Q['password']) ? $Q['password'] : '', 'rememberLogin' => 'true'));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '登录失败')); }
    $ckc = isset($GLOBALS['NCM_LAST_COOKIE']) ? $GLOBALS['NCM_LAST_COOKIE'] : '';
    if ($ckc !== '' && !isset($j['cookie'])) { $j['cookie'] = $ckc; }
    ncm_out($j);

case '/login/status':
    if ($CK === '') { ncm_out(array('data' => array('code' => 301, 'account' => null, 'profile' => null))); }
    $j = ncm_json(ncm_req($BASE . '/api/nuser/account/get', null));
    if (!$j) { ncm_out(array('data' => array('code' => 301, 'account' => null, 'profile' => null))); }
    ncm_out(array('data' => array(
        'code' => 200,
        'account' => isset($j['account']) ? $j['account'] : null,
        'profile' => isset($j['profile']) ? $j['profile'] : null,
    )));

case '/user/playlist':
    $uid = isset($Q['uid']) ? (int)$Q['uid'] : 0;
    if ($CK === '') { ncm_out(array('code' => 301, 'message' => '未检测到网易云登录凭证，请先在「我的」里登录网易云')); }
    if (!$uid) { ncm_out(array('code' => 301, 'message' => '缺少 uid')); }
    $j = ncm_json(ncm_req($BASE . '/api/user/playlist?uid=' . $uid . '&limit=100&offset=0', null));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '歌单获取失败')); }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/cloudsearch':
    $kw = isset($Q['keywords']) ? (string)$Q['keywords'] : (isset($Q['s']) ? (string)$Q['s'] : '');
    $type = isset($Q['type']) ? (int)$Q['type'] : 1;
    $limit = isset($Q['limit']) ? (int)$Q['limit'] : 30;
    $offset = isset($Q['offset']) ? (int)$Q['offset'] : 0;
    if ($kw === '') { ncm_out(array('code' => 200, 'result' => array())); }
    if ($limit < 1) $limit = 30;
    if ($limit > 100) $limit = 100;

    if ($type === 1 && $offset === 0) {
        $agg = xub_multi_search($kw, $limit);
        ncm_out(array('code' => 200, 'result' => array(
            'songs'     => $agg['songs'],
            'songCount' => $agg['songCount'],
            'playlists' => array(),
            'mvs'       => array(),
            'djRadios'  => array(),
        )));
    }

    $j = ncm_json(ncm_req($BASE . '/api/search/get?s=' . rawurlencode($kw) . '&type=' . $type . '&limit=' . $limit . '&offset=' . $offset, null));
    if (!$j || (empty($j['result']) && empty($j['songs']))) {
        $w = ncm_weapi_post('cloudsearch/get/web', array(
            's' => $kw, 'type' => $type, 'limit' => $limit, 'offset' => $offset, 'total' => 'true'
        ));
        if ($w && isset($w['result'])) { $j = $w; }
    }
    if ($j && !isset($j['result']['songs']) && isset($j['result'])) {
        $r = $j['result'];
        $j['result'] = array(
            'songs'     => isset($r['songs']) ? $r['songs'] : array(),
            'playlists' => isset($r['playlists']) ? $r['playlists'] : array(),
            'mvs'       => isset($r['mvs']) ? $r['mvs'] : array(),
            'djRadios'  => isset($r['djRadios']) ? $r['djRadios'] : (isset($r['djradios']) ? $r['djradios'] : array()),
        );
    }
    if (!$j) { ncm_out(array('code' => 200, 'result' => array('songs' => array(), 'playlists' => array(), 'mvs' => array(), 'djRadios' => array()))); }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/audio/proxy':
    ncm_proxy_binary(isset($Q['url']) ? $Q['url'] : '');
    break;

case '/comment/send':
    $id = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $content = isset($Q['content']) ? trim((string)$Q['content']) : '';
    $pid = preg_replace('/\D/', '', isset($Q['parentCommentId']) ? (string)$Q['parentCommentId'] : '');
    if (!$id || $content === '') { ncm_out(array('code' => 400, 'message' => '评论内容不能为空')); }
    if (mb_strlen($content, 'UTF-8') > 140) { $content = mb_substr($content, 0, 140, 'UTF-8'); }
    if ($CK === '' || strpos($CK, 'MUSIC_U=') === false) {
        ncm_out(array('code' => 401, 'message' => '请先绑定并登录网易云账号'));
    }
    $data = array('threadId' => 'R_SO_4_' . $id, 'content' => $content);
    if ($pid) { $data['commentId'] = $pid; }
    $j = ncm_weapi_post($pid ? 'resource/comments/reply' : 'resource/comments/add', $data);
    if (!$j) { ncm_out(array('code' => 502, 'message' => '评论发送失败，请稍后重试')); }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/comment/floor':
    $id = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $pid = preg_replace('/\D/', '', isset($Q['parentCommentId']) ? (string)$Q['parentCommentId'] : '');
    $limit = isset($Q['limit']) ? (int)$Q['limit'] : 30;
    if ($limit < 1) { $limit = 30; }
    if ($limit > 100) { $limit = 100; }
    $time = isset($Q['time']) && $Q['time'] !== '' ? (int)$Q['time'] : -1;
    if (!$id || !$pid) {
        ncm_out(array('code' => 200, 'message' => '参数不完整', 'data' => array('ownerComment' => null, 'comments' => array(), 'hasMore' => false, 'totalCount' => 0, 'time' => -1)));
    }
    $j = ncm_weapi_post('resource/comment/floor/get', array(
        'parentCommentId' => (string)$pid, 'threadId' => 'R_SO_4_' . $id, 'time' => $time, 'limit' => $limit
    ));
    if (!$j && $time !== -1) {
        $j = ncm_weapi_post('resource/comment/floor/get', array(
            'parentCommentId' => (string)$pid, 'threadId' => 'R_SO_4_' . $id, 'time' => -1, 'limit' => $limit
        ));
    }
    if (!$j) {
        ncm_out(array('code' => 200, 'data' => array('ownerComment' => null, 'comments' => array(), 'hasMore' => false, 'totalCount' => 0, 'time' => -1)));
    }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/comment/music':
    $id = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $limit = isset($Q['limit']) ? (int)$Q['limit'] : 20;
    $offset = isset($Q['offset']) ? (int)$Q['offset'] : 0;
    if (!$id) { ncm_out(array('code' => 200, 'total' => 0, 'hotComments' => array(), 'comments' => array())); }
    $j = ncm_json(ncm_req($BASE . '/api/v1/resource/comments/R_SO_4_' . $id . '?limit=' . $limit . '&offset=' . $offset, null));
    if (!$j) {
        $j = ncm_weapi_post('v1/resource/comments/R_SO_4_' . $id, array(
            'rid' => 'R_SO_4_' . $id, 'limit' => $limit, 'offset' => $offset, 'csrf_token' => ''
        ));
    }
    if (!$j) { ncm_out(array('code' => 200, 'total' => 0, 'hotComments' => array(), 'comments' => array())); }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/mv/search':
    $kw = isset($Q['keywords']) ? (string)$Q['keywords'] : '';
    $limit = isset($Q['limit']) ? (int)$Q['limit'] : 20;
    if ($kw === '') { ncm_out(array('code' => 200, 'result' => array('mvs' => array()))); }
    $u = $BASE . '/api/search/get?s=' . rawurlencode($kw) . '&type=1004&limit=' . $limit . '&offset=0';
    $j = ncm_json(ncm_req($u, null));
    if (!$j || empty($j['result'])) {
        $j = ncm_json(ncm_req($BASE . '/api/cloudsearch/pc?s=' . rawurlencode($kw) . '&type=1004&limit=' . $limit . '&offset=0', null));
    }
    if (!$j) { ncm_out(array('code' => 200, 'result' => array('mvs' => array()))); }
    ncm_out($j);

case '/mv/detail':
    $mvid = isset($Q['mvid']) ? (string)$Q['mvid'] : (isset($Q['id']) ? (string)$Q['id'] : '');
    $j = ncm_json(ncm_req($BASE . '/api/mv/detail?mvid=' . rawurlencode($mvid), null));
    if (!$j) { ncm_out(array('code' => 502, 'message' => 'MV 信息获取失败')); }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/mv/url':
    $mvid = isset($Q['id']) ? (string)$Q['id'] : (isset($Q['mvid']) ? (string)$Q['mvid'] : '');
    $r = isset($Q['r']) ? (int)$Q['r'] : 1080;
    $j = ncm_json(ncm_req($BASE . '/api/song/enhance/play/mv/url?id=' . rawurlencode($mvid) . '&r=' . $r, null));
    if (!$j || (empty($j['data']['url']) && empty($j['url']))) {
        $j = ncm_json(ncm_req($BASE . '/api/mv/url?id=' . rawurlencode($mvid) . '&r=' . $r, null));
    }
    if (!$j) { ncm_out(array('code' => 502, 'message' => 'MV 地址获取失败')); }
    if (isset($j['data']['url']) && $j['data']['url'] !== '') { $j['url'] = $j['data']['url']; }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/dj/sublist':
    if ($CK === '') { ncm_out(array('code' => 301, 'message' => '未登录', 'djRadios' => array())); }
    $limit = isset($Q['limit']) ? (int)$Q['limit'] : 100;
    $offset = isset($Q['offset']) ? (int)$Q['offset'] : 0;
    $j = ncm_json(ncm_req($BASE . '/api/djradio/get/subed?limit=' . $limit . '&offset=' . $offset, null));
    if (!$j) { $j = ncm_json(ncm_req($BASE . '/api/dj/program/mySub?limit=' . $limit . '&offset=' . $offset, null)); }
    if (!$j) { ncm_out(array('code' => 200, 'djRadios' => array())); }
    if (!isset($j['code'])) { $j['code'] = 200; }
    if (!isset($j['djRadios'])) {
        $arr = array();
        if (isset($j['djRadios'])) $arr = $j['djRadios'];
        elseif (isset($j['data']) && isset($j['data']['djRadios'])) $arr = $j['data']['djRadios'];
        elseif (isset($j['list'])) $arr = $j['list'];
        $j['djRadios'] = $arr;
    }
    ncm_out($j);

case '/dj/detail':
    $rid = isset($Q['rid']) ? (string)$Q['rid'] : (isset($Q['id']) ? (string)$Q['id'] : '');
    $j = ncm_json(ncm_req($BASE . '/api/djradio/v2/get?ids=' . rawurlencode('[' . $rid . ']'), null));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '播客信息获取失败')); }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/dj/program':
    $rid = isset($Q['rid']) ? (string)$Q['rid'] : (isset($Q['id']) ? (string)$Q['id'] : '');
    $limit = isset($Q['limit']) ? (int)$Q['limit'] : 30;
    $offset = isset($Q['offset']) ? (int)$Q['offset'] : 0;
    $j = ncm_json(ncm_req($BASE . '/api/dj/program/byradio?radioId=' . rawurlencode($rid) . '&limit=' . $limit . '&offset=' . $offset, null));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '节目列表获取失败')); }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/playlist/create':
    $name = isset($Q['name']) ? (string)$Q['name'] : '新歌单';
    $j = ncm_weapi_post('playlist/create', array('name' => $name, 'csrf_token' => ''));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '创建失败，请稍后重试')); }
    ncm_out($j);

case '/playlist/delete':
    $pid = ncm_id(isset($Q['id']) ? $Q['id'] : (isset($Q['pid']) ? $Q['pid'] : ''));
    $j = ncm_weapi_post('playlist/delete', array('pid' => $pid, 'csrf_token' => ''));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '删除失败，请稍后重试')); }
    ncm_out($j);

case '/playlist/tracks':
    $pid = ncm_id(isset($Q['pid']) ? $Q['pid'] : '');
    $op = isset($Q['op']) ? (string)$Q['op'] : 'add';
    $tracks = isset($Q['tracks']) ? (string)$Q['tracks'] : (isset($Q['ids']) ? (string)$Q['ids'] : '');
    $arr = array_values(array_filter(array_map('ncm_id', explode(',', $tracks)), 'strlen'));
    if (!$pid || !$arr) { ncm_out(array('code' => 400, 'message' => '参数不完整')); }
    $j = ncm_weapi_post('playlist/manipulate/tracks', array(
        'op' => $op === 'del' ? 'del' : 'add',
        'pid' => $pid, 'trackIds' => '[' . implode(',', $arr) . ']', 'csrf_token' => ''
    ));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '操作失败，请稍后重试')); }
    ncm_out($j);

case '/playlist/subscribe':
    $pid = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $op = isset($Q['t']) ? (int)$Q['t'] : 1;
    $j = ncm_weapi_post('playlist/subscribe', array('id' => $pid, 't' => $op ? 1 : 0, 'csrf_token' => ''));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '操作失败')); }
    ncm_out($j);

case '/song/like':
    $id = ncm_id(isset($Q['id']) ? $Q['id'] : '');
    $like = isset($Q['like']) ? (int)$Q['like'] : 1;
    $j = ncm_weapi_post('song/like', array('trackId' => $id, 'like' => $like ? 'true' : 'false', 'csrf_token' => ''));
    if (!$j) { ncm_out(array('code' => 502, 'message' => '操作失败')); }
    ncm_out($j);

case '/audio/match':
    $dur = isset($Q['duration']) ? (int)$Q['duration'] : 3;
    $fp = isset($Q['audioFP']) ? (string)$Q['audioFP'] : '';
    if ($fp === '' && isset($_POST['audioFP'])) { $fp = (string)$_POST['audioFP']; }
    if ($fp === '') { ncm_out(array('code' => 400, 'message' => '缺少音频指纹')); }
    $fpQ = str_replace(array('+', '/'), array('-', '_'), $fp);
    $sid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000, mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff), mt_rand(0, 0xffff), mt_rand(0, 0xffff));
    $post2 = http_build_query(array(
        'sessionId' => $sid, 'algorithmCode' => 'shazam_v2', 'duration' => $dur,
        'rawdata' => $fp, 'times' => 2, 'decrypt' => 1
    ));
    $ch2 = curl_init('http://interface.music.163.com/api/music/audio/match');
    curl_setopt($ch2, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch2, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch2, CURLOPT_POST, 1);
    curl_setopt($ch2, CURLOPT_POSTFIELDS, $post2);
    curl_setopt($ch2, CURLOPT_HTTPHEADER, array(
        'User-Agent: ' . $UA, 'Referer: https://music.163.com/',
        'Origin: chrome-extension://pgphbbekcgpfaekhcbjamjjkegcclhhd',
        'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
        'X-Real-IP: ' . NCM_REAL_IP, 'X-Forwarded-For: ' . NCM_REAL_IP
    ));
    $body2 = curl_exec($ch2);
    curl_close($ch2);
    $j2 = ncm_json($body2);
    if ($j2 && isset($j2['data']['result']) && count($j2['data']['result']) > 0) {
        if (!isset($j2['code'])) { $j2['code'] = 200; }
        ncm_out($j2);
    }
    $ch = curl_init('http://music.163.com/api/music/audio/match?duration=' . $dur . '&audioFP=' . rawurlencode($fpQ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, '');
    $h = array(
        'User-Agent: ' . $UA, 'Referer: https://music.163.com/',
        'Content-Type: application/x-www-form-urlencoded',
        'X-Real-IP: ' . NCM_REAL_IP, 'X-Forwarded-For: ' . NCM_REAL_IP,
    );
    if ($CK !== '') { $h[] = 'Cookie: ' . $CK; }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $h);
    $body = curl_exec($ch);
    curl_close($ch);
    $j = ncm_json($body);
    if (!$j) { ncm_out(array('code' => 502, 'message' => '识曲服务暂不可用')); }
    if (!isset($j['code'])) { $j['code'] = 200; }
    ncm_out($j);

case '/banner':
    $j = ncm_json(ncm_req($BASE . '/api/v2/banner/get?clientType=pc', null));
    if (!$j) { ncm_out(array('code' => 200, 'banners' => array())); }
    ncm_out($j);

default:
    ncm_out(array('code' => 404, 'message' => 'Not Found: ' . $PATH));
}
