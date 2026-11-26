<?php
/** ITGS - painel de publicação de notícias (PHP 8.0+); requires .blog-config.php. */
declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '0');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, private');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: https:; style-src 'self' 'unsafe-inline'; script-src 'self' 'unsafe-inline'; connect-src 'self'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
$secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
session_name('itgs_blog_admin');
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>$secure,'httponly'=>true,'samesite'=>'Strict']);
session_start();
$configPath=__DIR__.'/.blog-config.php';
$config=is_file($configPath)?require $configPath:[];
$hash=(string)($config['password_hash']??'');
$enabled=$hash!=='';
$dataPath=dirname(__DIR__).'/assets/data/blog.json';
$uploadsPath=dirname(__DIR__).'/assets/images/blog/uploads';
if(!isset($_SESSION['csrf']))$_SESSION['csrf']=bin2hex(random_bytes(32));
function respond(int $status,array $data): never {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);exit;}
function cutText(string $s,int $max): string { return function_exists('mb_substr') ? mb_substr($s,0,$max,'UTF-8') : implode('',array_slice(preg_split('//u',$s,-1,PREG_SPLIT_NO_EMPTY)?:[],0,$max)); }
function posted(): bool {return $_SERVER['REQUEST_METHOD']==='POST';}
function authed(): bool {return isset($_SESSION['logged'])&&$_SESSION['logged']===true;}
function csrf_ok(): bool {return hash_equals($_SESSION['csrf'],(string)($_POST['csrf']??$_SERVER['HTTP_X_CSRF_TOKEN']??''));}
if(posted()){
 $action=(string)($_POST['action']??'');
 if($action==='login'){
   $_SESSION['tries']=$_SESSION['tries']??0;
   $_SESSION['lastTry']=$_SESSION['lastTry']??0;
   if($_SESSION['tries']>=7 && time()-$_SESSION['lastTry']<900){$_SESSION['login_error']='Muitas tentativas. Aguarde 15 minutos.';header('Location: blog.php');exit;}
   if($enabled && password_verify((string)($_POST['password']??''),$hash)){
     session_regenerate_id(true);$_SESSION['logged']=true;$_SESSION['tries']=0;$_SESSION['csrf']=bin2hex(random_bytes(32));
   }else{$_SESSION['tries']++;$_SESSION['lastTry']=time();$_SESSION['login_error']='Senha incorreta.';}
   header('Location: blog.php');exit;
 }
 if($action==='logout'){if(csrf_ok()) {$_SESSION=[];session_destroy();} header('Location: blog.php');exit;}
 if(!authed())respond(401,['error'=>'Acesso não autorizado.']);
 if(!csrf_ok())respond(403,['error'=>'Sessão expirada. Atualize a página e faça login novamente.']);
 if($action==='upload'){
   if(empty($_FILES['image'])||$_FILES['image']['error']!==UPLOAD_ERR_OK)respond(422,['error'=>'Falha ao receber a imagem.']);
   $f=$_FILES['image'];if($f['size']>4*1024*1024)respond(422,['error'=>'A imagem deve ter no máximo 4 MB.']);
   $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
   $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
   if(!isset($allowed[$mime])||!@getimagesize($f['tmp_name']))respond(422,['error'=>'Use uma imagem válida JPG, PNG ou WebP.']);
   if(!is_dir($uploadsPath)&&!mkdir($uploadsPath,0755,true))respond(500,['error'=>'Não foi possível criar a pasta de imagens.']);
   $file='noticia-'.bin2hex(random_bytes(10)).'.'.$allowed[$mime];
   if(!move_uploaded_file($f['tmp_name'],$uploadsPath.'/'.$file))respond(500,['error'=>'Sem permissão para salvar a imagem.']);
   @chmod($uploadsPath.'/'.$file,0644);
   respond(200,['image'=>'assets/images/blog/uploads/'.$file]);
 }
 if($action==='save'){
   $body=file_get_contents('php://input');
   // Fallback JSON sent through a form field for compatibility.
   $raw=(string)($_POST['payload']??'');
   if(strlen($raw)>2*1024*1024)respond(413,['error'=>'Conteúdo muito grande.']);
   $payload=json_decode($raw,true);
   if(!is_array($payload)||!isset($payload['posts'])||!is_array($payload['posts']))respond(422,['error'=>'Lista de notícias inválida.']);
   if(count($payload['posts'])>300)respond(422,['error'=>'Máximo de 300 notícias.']);
   $clean=[];$slugs=[];
   foreach($payload['posts'] as $p){
     if(!is_array($p))continue;
     $slug=(string)($p['slug']??'');
     if(!preg_match('/^[a-z0-9][a-z0-9-]{0,179}$/',$slug))respond(422,['error'=>'Identificador da notícia inválido.']);
     if(isset($slugs[$slug]))respond(422,['error'=>'Existem notícias com identificadores duplicados.']);
     $slugs[$slug]=true;
     $status=($p['status']??'draft')==='published'?'published':'draft';
     $date=(string)($p['date']??'');
     if(!preg_match('/^\d{4}-\d{2}(-\d{2})?$/',$date))respond(422,['error'=>'Data inválida em '.$slug.'. Use AAAA-MM ou AAAA-MM-DD.']);
     $url=trim((string)($p['sourceUrl']??''));
     if($url!=='' && (!filter_var($url,FILTER_VALIDATE_URL)||!in_array(strtolower((string)parse_url($url,PHP_URL_SCHEME)),['https','http'],true)))respond(422,['error'=>'URL inválida em '.$slug]);
     $trans=[];
     foreach(['pt','en','es'] as $lc){$t=$p['translations'][$lc]??[];$trans[$lc]=['title'=>cutText(trim((string)($t['title']??'')),220),'excerpt'=>cutText(trim((string)($t['excerpt']??'')),900),'body'=>cutText(trim((string)($t['body']??'')),12000)];}
     if($trans['pt']['title']==='')respond(422,['error'=>'Informe o título em português para '.$slug]);
     if($status==='published'&&($url===''||$trans['pt']['excerpt']===''))respond(422,['error'=>'Para publicar, informe resumo e link de origem em '.$slug]);
     $image=trim((string)($p['image']??''));
     if($image!==''&&!preg_match('~^assets/images/blog/[a-zA-Z0-9_./-]+\.(?:svg|jpg|jpeg|png|webp)$~',$image))respond(422,['error'=>'Imagem inválida em '.$slug]);
     // Preserve existing optional gallery images; don't erase them when editing another post.
     $gallery=[];
     if(isset($p['gallery']) && is_array($p['gallery'])){
       foreach(array_slice($p['gallery'],0,12) as $item){
         if(!is_string($item) || !preg_match('~^assets/images/blog/[a-zA-Z0-9_./-]+\.(?:jpg|jpeg|png|webp)$~',$item))continue;
         if(!in_array($item,$gallery,true))$gallery[]=$item;
       }
     }
     $entry=['id'=>$slug,'slug'=>$slug,'date'=>$date,'category'=>cutText(trim((string)($p['category']??'')),85),'source'=>cutText(trim((string)($p['source']??'')),140),'sourceUrl'=>$url,'image'=>$image,'status'=>$status,'translations'=>$trans,'editorialNote'=>cutText(trim((string)($p['editorialNote']??'')),400)];
     if($gallery)$entry['gallery']=$gallery;
     $clean[]=$entry;
   }
   $out=json_encode(['version'=>1,'updatedAt'=>date('c'),'posts'=>$clean],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES);
   if(!$out)respond(500,['error'=>'Falha na serialização.']);
   $tmp=$dataPath.'.'.bin2hex(random_bytes(5)).'.tmp';
   if(file_put_contents($tmp,$out,LOCK_EX)===false)respond(500,['error'=>'Sem permissão para salvar assets/data/blog.json. Verifique as permissões da hospedagem.']);
   if(!@rename($tmp,$dataPath)){@unlink($tmp);respond(500,['error'=>'Não foi possível atualizar o arquivo de notícias.']);}
   @chmod($dataPath,0644);respond(200,['ok'=>true,'saved'=>count($clean)]);
 }
 if($action==='password'){
   $current=(string)($_POST['current']??'');$new=(string)($_POST['new']??'');
   if(!password_verify($current,$hash))respond(403,['error'=>'Senha atual incorreta.']);
   if(strlen($new)<14)respond(422,['error'=>'A nova senha precisa ter pelo menos 14 caracteres.']);
   $next='<?php return '.var_export(['password_hash'=>password_hash($new,PASSWORD_DEFAULT)],true).";\n";
   if(file_put_contents($configPath,$next,LOCK_EX)===false)respond(500,['error'=>'Sem permissão para alterar a senha.']);
   @chmod($configPath,0600);
   respond(200,['ok'=>true]);
 }
 respond(400,['error'=>'Ação inválida.']);
}
$csrf=htmlspecialchars((string)$_SESSION['csrf'],ENT_QUOTES,'UTF-8');
?>
<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Gerenciar Blog · ITGS</title><style>
:root{--navy:#143c5c;--green:#238651;--line:#d9e7ed;--sub:#718699;--bg:#f4f8fb;--white:white}*{box-sizing:border-box}body{margin:0;background:var(--bg);font:15px/1.5 system-ui,-apple-system,'Segoe UI',sans-serif;color:var(--navy)}button,input,textarea,select{font:inherit}button{cursor:pointer}a{color:var(--green)}.panel{background:var(--white);border:1px solid var(--line);border-radius:16px;box-shadow:0 9px 32px rgba(23,61,89,.045)}.auth{max-width:430px;margin:13vh auto;padding:35px}.auth h1{margin:12px 0}.auth p{color:var(--sub)}.auth input{width:100%;padding:13px;margin:10px 0 15px;border-radius:9px;border:1px solid var(--line)}.btn{background:var(--green);border:0;border-radius:10px;color:#fff;padding:11px 17px;font-weight:700}.btn.ghost{background:white;border:1px solid var(--line);color:var(--navy)}.btn.secondary{background:#e7f3ec;color:#176b3c}.btn.danger{background:#fff1f1;color:#ae3340;border:1px solid #ffd6d6}button:disabled{opacity:.4;cursor:not-allowed}.alert{color:#9c2438;background:#fff3f3;padding:12px;border-radius:8px;margin:10px 0}.admin-header{display:flex;align-items:center;justify-content:space-between;gap:14px;background:#fff;border-bottom:1px solid var(--line);padding:15px clamp(18px,4vw,55px)}.admin-header h1{font-size:20px;margin:0}.brand-mini{color:var(--green);font-size:11px;font-weight:800;letter-spacing:2px}.admin-actions{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.admin-layout{display:grid;grid-template-columns:295px minmax(0,1fr);gap:20px;margin:26px auto;padding:0 20px;max-width:1380px}.sidebar{padding:18px;align-self:start;position:sticky;top:16px}.sidebar h2{margin:0 0 10px;font-size:17px}.sidebar-search{width:100%;border:1px solid var(--line);padding:11px;border-radius:9px;margin-bottom:12px}.sidebar-list{max-height:calc(100vh - 245px);overflow:auto}.post-list-item{display:block;width:100%;text-align:left;padding:12px 10px;border:0;border-radius:10px;background:transparent;border-bottom:1px solid #edf3f6}.post-list-item.selected{background:#edf7f1;border-bottom-color:transparent}.post-list-item strong{display:block;font-size:13px;line-height:1.35}.post-list-item small{color:var(--sub)}.tiny-pill{font-size:10px;background:#e9eef1;color:#64778b;border-radius:6px;padding:3px 5px;margin-left:4px}.tiny-pill.published{background:#e6f7ec;color:#1e7f4a}.editor{padding:clamp(20px,3vw,36px)}.editor h2{margin:0 0 5px;font-size:25px}.editor-desc{color:var(--sub);margin:0 0 23px}.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.field{display:flex;flex-direction:column;gap:5px}.field.full{grid-column:1/-1}.field label{font-weight:700;font-size:12px}.field input,.field textarea,.field select{width:100%;border:1px solid var(--line);border-radius:9px;padding:11px 12px;color:var(--navy);background:white;outline-color:#228450}.field textarea{resize:vertical;min-height:100px}.editor-tabs{display:flex;gap:8px;border-bottom:1px solid var(--line);padding:0 0 12px;margin:22px 0 19px}.tab{padding:8px 15px;border-radius:7px;border:0;background:#edf3f6;color:var(--sub);font-weight:700}.tab.active{background:#dff3e8;color:#167343}.editor-footer{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin:22px 0 0}.checkline{display:flex;align-items:center;gap:10px;font-weight:750}.checkline input{width:17px;height:17px}.editor-image{width:100%;aspect-ratio:16/9;background:#eaf3f6;object-fit:cover;border-radius:13px;max-width:430px;border:1px solid var(--line);margin:10px 0}.message{color:#157841;margin:10px 0;font-weight:700}.tip{background:#eff6fa;color:#42647a;border-radius:10px;padding:12px;font-size:12px;margin:13px 0}.tip.warn{background:#fff7e7;color:#735621}.modal{border:1px solid var(--line);border-radius:16px;padding:28px;max-width:400px;width:95%}.modal::backdrop{background:rgba(9,28,45,.45)}.modal label{display:block;font-size:12px;font-weight:700;margin:10px 0 5px}.modal input{width:100%;padding:10px;border:1px solid var(--line);border-radius:9px}.modal-menu{display:flex;justify-content:end;gap:8px;margin-top:18px}@media(max-width:900px){.admin-layout{grid-template-columns:1fr}.sidebar{position:static}.sidebar-list{max-height:230px}.admin-header{flex-wrap:wrap}}@media(max-width:560px){.form-grid{grid-template-columns:1fr}.editor{padding:16px}.admin-header{padding:12px}.admin-actions .btn{font-size:12px;padding:8px 10px}}
</style></head><body>
<?php if(!$enabled): ?>
<div class="auth panel"><span class="brand-mini">ITGS · BLOG</span><h1>Configuração necessária</h1><p>Para proteger o painel, crie o arquivo <code>admin/.blog-config.php</code> com o hash da senha. Consulte <code>LEIA-ME-BLOG.txt</code> no ZIP. A edição pública permanece bloqueada até a configuração.</p></div>
<?php elseif(!authed()): $error=$_SESSION['login_error']??'';unset($_SESSION['login_error']); ?>
<form class="auth panel" method="post"><span class="brand-mini">ITGS · BLOG</span><h1>Gerenciar notícias</h1><p>Entre para publicar, atualizar e organizar as notícias exibidas automaticamente no site.</p><?php if($error): ?><div class="alert"><?=htmlspecialchars($error,ENT_QUOTES)?></div><?php endif;?><input type="hidden" name="action" value="login"><label for="password">Senha do administrador</label><input type="password" id="password" name="password" required autocomplete="current-password"><button class="btn" style="width:100%">Entrar no painel</button><p style="font-size:12px;margin-top:18px">Painel reservado aos responsáveis pelo conteúdo do ITGS.</p></form>
<?php else: ?>
<header class="admin-header"><div><div class="brand-mini">ITGS · GERENCIAMENTO</div><h1>Notícias e artigos</h1></div><div class="admin-actions"><a href="../blog.html" target="_blank" rel="noopener">Ver blog ↗</a><button class="btn ghost" id="passBtn">Alterar senha</button><button class="btn secondary" id="newBtn">+ Nova notícia</button><button class="btn" id="saveBtn">Salvar alterações</button><form method="post" style="margin:0"><input type="hidden" name="action" value="logout"><input type="hidden" name="csrf" value="<?=$csrf?>"><button class="btn ghost">Sair</button></form></div></header>
<main class="admin-layout"><aside class="panel sidebar"><h2>Publicações <span id="total" class="tiny-pill"></span></h2><input class="sidebar-search" id="listSearch" type="search" placeholder="Buscar notícias..." aria-label="Buscar publicações"><div class="sidebar-list" id="sidebarList"></div></aside>
<section class="panel editor"><h2 id="editorTitle">Editar publicação</h2><p class="editor-desc">Salve para atualizar o Blog ITGS e a Home. Os artigos do Medium do AddressForAll são importados automaticamente e não precisam ser cadastrados aqui.</p><div id="message" role="status"></div>
<div class="form-grid"><div class="field"><label for="date">Data da notícia *</label><input id="date" placeholder="2023-06-20 ou 2023-06" required></div><div class="field"><label for="category">Categoria</label><input id="category" placeholder="Projetos, Tecnologia..."></div><div class="field full"><label for="source">Veículo / fonte</label><input id="source" placeholder="Prefeitura de Jundiaí"></div><div class="field full"><label for="sourceUrl">Link da fonte original *</label><input id="sourceUrl" type="url" placeholder="https://..."></div><div class="field full"><label for="image">Imagem de capa</label><input id="image" placeholder="assets/images/blog/minha-imagem.jpg"><div style="display:flex;gap:12px;align-items:center;flex-wrap:wrap"><input type="file" id="imageFile" accept=".png,.jpg,.jpeg,.webp,image/*" style="max-width:245px"><button type="button" class="btn ghost" id="uploadBtn">Enviar imagem</button></div><img id="imagePreview" class="editor-image" alt="Prévia da capa" style="display:none"><small>Imagens próprias, com autorização de uso, são recomendadas para notícias.</small></div></div>
<div class="editor-tabs" role="tablist"><button type="button" class="tab active" data-tab="pt">Português</button><button type="button" class="tab" data-tab="en">English</button><button type="button" class="tab" data-tab="es">Español</button></div>
<div class="form-grid"><div class="field full"><label for="postTitle">Título da notícia *</label><input id="postTitle" maxlength="220" placeholder="Chamada da publicação"></div><div class="field full"><label for="excerpt">Pequeno texto / resumo *</label><textarea id="excerpt" maxlength="900" rows="5" placeholder="Escreva um resumo original da notícia, sem copiar integralmente a matéria."></textarea></div><div class="field full"><label for="postBody">Texto do artigo (opcional)</label><textarea id="postBody" maxlength="12000" rows="10" placeholder="Escreva o conteúdo do artigo. Separe os parágrafos com uma linha em branco."></textarea><small>Este texto será exibido na página interna do artigo, abaixo do resumo, antes do link para a fonte original.</small></div><div class="field full"><label for="editorialNote">Nota interna (não aparece no site)</label><textarea id="editorialNote" rows="2" maxlength="400"></textarea></div></div>
<div class="tip">Nos idiomas inglês e espanhol, caso o título não seja preenchido, a notícia aparece em português. O link <strong>Saiba mais</strong> abre a página da notícia dentro do ITGS, com acesso à fonte original.</div>
<div class="tip warn">Notícias em rascunho não aparecem no site. Confira a data, a fonte e a permissão de uso das imagens antes de publicar.</div>
<div class="editor-footer"><label class="checkline"><input type="checkbox" id="published"> Publicar no site</label><button type="button" class="btn danger" id="deleteBtn">Excluir esta notícia</button></div></section></main>
<dialog class="modal" id="passwordDialog"><h2>Alterar senha</h2><form id="passwordForm"><label>Senha atual</label><input type="password" name="current" required><label>Nova senha (14 caracteres ou mais)</label><input type="password" name="new" minlength="14" required><p id="passMessage" role="status"></p><div class="modal-menu"><button type="button" class="btn ghost" id="closePass">Cancelar</button><button type="submit" class="btn">Atualizar senha</button></div></form></dialog>
<script>
(() => {
'use strict';
const csrf=<?=json_encode($_SESSION['csrf'])?>,base='../',get=id=>document.getElementById(id);
let posts=[],selected='',currentLang='pt';let dirty=false;
const fields=['date','category','source','sourceUrl','image','editorialNote'];
const dom=Object.fromEntries(fields.map(f=>[f,get(f)]));
const blank=()=>({id:'',slug:'',date:new Date().toISOString().slice(0,10),category:'Primeira infância',source:'',sourceUrl:'',image:'',status:'draft',translations:{pt:{title:'',excerpt:'',body:''},en:{title:'',excerpt:'',body:''},es:{title:'',excerpt:'',body:''}},editorialNote:''});
const norm=s=>String(s||'').normalize('NFD').replace(/[\u0300-\u036f]/g,'').toLowerCase().replace(/[^a-z0-9]+/g,'-').replace(/^-|-$/g,'').slice(0,70)||'noticia';
const title=p=>p.translations?.pt?.title||'(sem título)';
const selectedPost=()=>posts.find(p=>p.slug===selected);
function notify(message,error=false){get('message').textContent=message;get('message').className=error?'alert':'message';}
function saveFields(){const p=selectedPost();if(!p)return;fields.forEach(f=>p[f]=dom[f].value);p.status=get('published').checked?'published':'draft';p.translations[currentLang]={title:get('postTitle').value,excerpt:get('excerpt').value,body:get('postBody').value};}
function show(p){selected=p.slug;fields.forEach(f=>dom[f].value=p[f]||'');get('published').checked=p.status==='published';setLang('pt',false);updateImage();get('editorTitle').textContent=p.id?'Editar publicação':'Nova notícia';list();notify('');}
function setLang(lang,persist=true){if(persist&&currentLang!==lang)saveFields();currentLang=lang;const p=selectedPost();get('postTitle').value=p?.translations?.[lang]?.title||'';get('excerpt').value=p?.translations?.[lang]?.excerpt||'';get('postBody').value=p?.translations?.[lang]?.body||'';document.querySelectorAll('[data-tab]').forEach(b=>{b.classList.toggle('active',b.dataset.tab===lang);b.setAttribute('aria-selected',b.dataset.tab===lang?'true':'false');});}
function updateImage(){const src=get('image').value.trim();const pic=get('imagePreview');if(src){pic.src=src.startsWith('assets/')?base+src:src;pic.style.display='block';pic.onerror=()=>pic.style.display='none';}else{pic.removeAttribute('src');pic.style.display='none';}}
function list(){const q=get('listSearch').value.toLowerCase().trim();get('total').textContent=posts.length;get('sidebarList').innerHTML='';posts.filter(p=>title(p).toLowerCase().includes(q)||p.category.toLowerCase().includes(q)).sort((a,b)=>String(b.date).localeCompare(String(a.date))).forEach(p=>{let b=document.createElement('button');b.className='post-list-item'+(p.slug===selected?' selected':'');b.type='button';let strong=document.createElement('strong');strong.textContent=title(p);let small=document.createElement('small');small.textContent=p.date+' · '+p.category;let tag=document.createElement('span');tag.className='tiny-pill '+(p.status==='published'?'published':'');tag.textContent=p.status==='published'?'publicada':'rascunho';b.append(strong,small,tag);b.addEventListener('click',()=>{saveFields();show(p);});get('sidebarList').append(b);});}
const api=async(data)=>{const fd=new FormData();Object.entries(data).forEach(([k,v])=>fd.append(k,v));fd.append('csrf',csrf);const r=await fetch('blog.php',{method:'POST',body:fd,credentials:'same-origin'});const ans=await r.json();if(!r.ok)throw Error(ans.error||'Não foi possível salvar.');return ans;};
async function start(){try{const r=await fetch('../assets/data/blog.json?v='+Date.now(),{cache:'no-store'});if(!r.ok)throw Error('HTTP '+r.status);const news=await r.json();posts=news.posts||[];if(posts.length)show(posts[0]);else add();}catch(err){notify('Falha ao carregar as notícias: '+err.message,true);}}
function add(){saveFields();const p=blank();p.slug='novo-'+Math.random().toString(36).slice(2,12);posts.unshift(p);show(p);get('postTitle').focus();}
get('newBtn').addEventListener('click',add);
get('deleteBtn').addEventListener('click',()=>{let p=selectedPost();if(!p)return;if(confirm('Excluir definitivamente "'+title(p)+'"?')){posts=posts.filter(e=>e!==p);posts.length?show(posts[0]):add();notify('Clique em Salvar alterações para confirmar a exclusão.');}});
get('listSearch').addEventListener('input',list);
get('image').addEventListener('input',updateImage);
document.querySelectorAll('[data-tab]').forEach(b=>b.addEventListener('click',()=>setLang(b.dataset.tab)));
get('saveBtn').addEventListener('click',async()=>{saveFields();const p=selectedPost();if(p&&!p.id&&p.translations.pt.title){const slug=norm(p.translations.pt.title);let candidate=slug,n=2;while(posts.some(z=>z!==p&&z.slug===candidate))candidate=slug+'-'+n++;p.slug=candidate;p.id=candidate;selected=candidate;}
 for(const item of posts){if(!item.id)item.id=item.slug;if(item.status==='published'&&(!item.sourceUrl||!item.translations.pt.title||!item.translations.pt.excerpt)){notify('Preencha título, resumo e link de origem para publicar "'+title(item)+'".',true);return;}}
 get('saveBtn').disabled=true;try{let ans=await api({action:'save',payload:JSON.stringify({posts})});notify('✓ '+ans.saved+' notícias salvas. O blog público e Conhecimento já usarão os novos dados.');list();}catch(err){notify(err.message,true);}finally{get('saveBtn').disabled=false;}
});
get('uploadBtn').addEventListener('click',async()=>{let f=get('imageFile').files[0];if(!f){notify('Escolha uma imagem antes do envio.',true);return;}try{let ans=await api({action:'upload',image:f});get('image').value=ans.image;updateImage();notify('Imagem enviada. Clique em Salvar alterações para associá-la à notícia.');}catch(err){notify(err.message,true);}});
get('passBtn').addEventListener('click',()=>get('passwordDialog').showModal());get('closePass').addEventListener('click',()=>get('passwordDialog').close());
get('passwordForm').addEventListener('submit',async(e)=>{e.preventDefault();let f=new FormData(e.currentTarget);try{await api({action:'password',current:f.get('current'),new:f.get('new')});get('passMessage').textContent='Senha alterada!';setTimeout(()=>get('passwordDialog').close(),800);}catch(err){get('passMessage').textContent=err.message;}});
start();
})();
</script>
<?php endif; ?>
</body></html>
