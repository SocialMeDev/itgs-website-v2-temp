<?php
/**
 * Public, read-only Medium RSS integration for AddressForAll.
 * Used by assets/js/blog.js. Requires PHP HTTPS access to medium.com.
 * Updates every 6 hours; when Medium is unavailable the site uses bundled seed posts.
 */
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: public, max-age=300');
$cache = dirname(__DIR__) . '/assets/data/medium-cache.json';
$now = time();
if (is_file($cache) && $now - (int)filemtime($cache) < 21600) {
    readfile($cache); exit;
}
$feedUrl = 'https://medium.com/feed/@AddressForAll'; // Fixed URL; no user-controlled remote fetch.
$context = stream_context_create(['http'=>[
    'method'=>'GET', 'timeout'=>7, 'follow_location'=>1, 'max_redirects'=>3,
    'user_agent'=>'Mozilla/5.0 (compatible; ITGSBlogFeed/1.0; +https://www.itgs.org.br)',
    'header'=>"Accept: application/rss+xml, application/xml, text/xml\r\n"
]]);
$xml = @file_get_contents($feedUrl, false, $context);
// Fallback for hosting providers that disable allow_url_fopen but enable cURL.
if ((!is_string($xml) || stripos($xml,'<rss')===false) && function_exists('curl_init')) {
    $ch=curl_init($feedUrl);
    curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_FOLLOWLOCATION=>true,
        CURLOPT_MAXREDIRS=>3,CURLOPT_CONNECTTIMEOUT=>4,CURLOPT_TIMEOUT=>8,
        CURLOPT_USERAGENT=>'Mozilla/5.0 (compatible; ITGSBlogFeed/1.0; +https://www.itgs.org.br)',
        CURLOPT_HTTPHEADER=>['Accept: application/rss+xml, application/xml, text/xml'],
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_REDIR_PROTOCOLS=>CURLPROTO_HTTPS]);
    $fetched=curl_exec($ch);
    if($fetched!==false && curl_getinfo($ch,CURLINFO_RESPONSE_CODE)===200)$xml=$fetched;
    curl_close($ch);
}
if (!is_string($xml) || strlen($xml)>3000000 || stripos($xml,'<rss')===false) {
    if (is_file($cache)) { readfile($cache); exit; }
    http_response_code(503); echo json_encode(['posts'=>[],'source'=>'Medium temporarily unavailable']);exit;
}
function nodeText(string $xml, string $name): string {
    $tag = preg_quote($name,'~');
    if (!preg_match('~<'.$tag.'(?:\s[^>]*)?>(.*?)</'.$tag.'>~si',$xml,$m)) return '';
    $v=trim($m[1]);
    if(str_starts_with($v,'<![CDATA['))$v=substr($v,9,-3);
    return html_entity_decode($v,ENT_QUOTES | ENT_HTML5,'UTF-8');
}
function cleanText(string $s, int $max): string {
    $s = preg_replace('~<script\b[^>]*>.*?</script>~si','',$s);
    $s = preg_replace('~<style\b[^>]*>.*?</style>~si','',$s);
    $s = html_entity_decode(strip_tags($s),ENT_QUOTES|ENT_HTML5,'UTF-8');
    $s = trim(preg_replace('~\s+~u',' ',$s)??'');
    if(function_exists('mb_substr'))return mb_substr($s,0,$max,'UTF-8');
    return strlen($s)>$max?substr($s,0,$max-3).'...':$s;
}
$posts=[];
if (preg_match_all('~<item(?:\s[^>]*)?>(.*?)</item>~si',$xml,$matches)) {
    foreach(array_slice($matches[1],0,50) as $item){
        $link=trim(nodeText($item,'link'));
        if (!preg_match('~^https://(?:medium\.com|[a-z0-9-]+\.medium\.com)/~i',$link)) continue;
        $title=cleanText(nodeText($item,'title'),180);
        if (!$title)continue;
        $when=strtotime(nodeText($item,'pubDate'));
        $html=nodeText($item,'content:encoded');
        if (!$html)$html=nodeText($item,'description');
        $excerpt=cleanText($html,220);
        $image='';
        if(preg_match_all('~<img\b[^>]*?\bsrc=["\']([^"\']+)["\']~i',$html,$im)){
            foreach($im[1] as $candidate){
                $candidate=html_entity_decode($candidate,ENT_QUOTES|ENT_HTML5,'UTF-8');
                if(preg_match('~^https://(?:miro\.medium\.com|cdn-images-[0-9]+\.medium\.com)/~i',$candidate)){$image=$candidate;break;}
            }
        }
        $id=substr(hash('sha256',preg_replace('~[?#].*$~','',$link)),0,18);
        $posts[]=['id'=>'medium-'.$id,'slug'=>'medium-'.$id,
            'date'=>$when?gmdate('Y-m-d',$when):'',
            'category'=>'AddressForAll','source'=>'AddressForAll · Medium',
            'sourceUrl'=>$link,'image'=>$image,'status'=>'published','external'=>true,
            'translations'=>['pt'=>['title'=>$title,'excerpt'=>$excerpt?:'Artigo do AddressForAll publicado no Medium.']]
        ];
    }
}
if(!$posts){
    if(is_file($cache)){readfile($cache);exit;}
    http_response_code(503);echo json_encode(['posts'=>[]]);exit;
}
$payload=json_encode(['version'=>1,'source'=>$feedUrl,'updatedAt'=>gmdate('c'),'posts'=>$posts],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
if($payload===false){http_response_code(503);echo '{"posts":[]}';exit;}
// Cache write is best effort; a read-only host can still serve uncached feed data.
$tmp=$cache.'.tmp.'.getmypid();
if(@file_put_contents($tmp,$payload,LOCK_EX)!==false){@rename($tmp,$cache);} else {@unlink($tmp);}
echo $payload;
