(function(){
  'use strict';
  const lang=(document.documentElement.lang||'pt').slice(0,2);
  const active=['pt','en','es'].includes(lang)?lang:'pt';
  const prefix=active==='pt'?'':'../';
  const text={
    pt:{read:'Saiba mais',source:'Ler notícia na fonte original ↗',back:'← Voltar ao blog',empty:'Nenhuma notícia encontrada.',all:'Todas',find:'Pesquisar notícias...',search:'Buscar notícia',notFound:'Notícia não encontrada.',tag:'Notícias ITGS',sourceLabel:'Fonte',noTranslation:'Conteúdo originalmente publicado em português'},
    en:{read:'Read more',source:'Read original article ↗',back:'← Back to blog',empty:'No articles found.',all:'All',find:'Search news...',search:'Search news',notFound:'Article not found.',tag:'ITGS News',sourceLabel:'Source',noTranslation:'Original content in Portuguese'},
    es:{read:'Saber más',source:'Leer noticia original ↗',back:'← Volver al blog',empty:'No se encontraron noticias.',all:'Todas',find:'Buscar noticias...',search:'Buscar noticias',notFound:'Noticia no encontrada.',tag:'Noticias ITGS',sourceLabel:'Fuente',noTranslation:'Contenido original en portugués'}
  }[active];
  const categoryNames={pt:{},en:{'Primeira infância':'Early childhood','Tecnologia':'Technology','Projetos':'Projects','Reconhecimento':'Awards','Gestão pública':'Public management','Comunicação':'Communication','Eventos':'Events','Notícias':'News'},es:{'Primeira infância':'Primera infancia','Tecnologia':'Tecnología','Projetos':'Proyectos','Reconhecimento':'Reconocimientos','Gestão pública':'Gestión pública','Comunicação':'Comunicación','Eventos':'Eventos','Notícias':'Noticias'}};
  const catLabel=s=>categoryNames[active]?.[s]||s;
  const esc=s=>String(s??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
  const safeUrl=s=>/^(https?:\/\/)/i.test(String(s||''))?s:'#';
  const localImage=s=>s&&s.startsWith('assets/')?prefix+s:safeUrl(s);
  const fmtDate=s=>{
    if(!/^\d{4}-\d{2}(-\d{2})?$/.test(s||'')) return String(s||'');
    let [year,month,day]=s.split('-').map(Number);
    let fmt=new Intl.DateTimeFormat(active==='pt'?'pt-BR':active==='es'?'es-ES':'en-US',{year:'numeric',month:'long',...(day?{day:'numeric'}:{})});
    return fmt.format(new Date(Date.UTC(year,month-1,day||1,12)));
  };
  const view=p=>{
    let chosen=p.translations?.[active];
    if(!chosen?.title) chosen=p.translations?.pt||{};
    return {title:chosen.title||'',excerpt:chosen.excerpt||'',body:chosen.body||'',hasTranslation:active==='pt'||!!p.translations?.[active]?.title};
  };
  let items=[];let shown=9;let filter='';let query='';
  const sorted=rows=>rows.sort((a,b)=>String(b.date||'').localeCompare(String(a.date||''))||String(a.slug).localeCompare(String(b.slug)));
  const validPost=p=>p&&p.status==='published'&&p.slug&&p.translations?.pt?.title&&/^https?:\/\//.test(p.sourceUrl||'');
  const fallbackMedium=(window.ITGS_MEDIUM_SEED?.posts||[]).filter(validPost);
  const seenKey=url=>{
    const normalized=String(url||'').replace(/[?#].*$/,'').replace(/\/$/,'').toLowerCase().replace(/%40/g,'@');
    // Medium post URLs can have changed titles while retaining their immutable 12-char ID.
    const id=normalized.includes('medium.com/')?normalized.match(/-([a-f0-9]{12})$/):null;
    return id?'medium:'+id[1]:normalized;
  };
  const combine=(local,remote)=>{const urls=new Set();return sorted([...local,...remote].filter(p=>{const k=seenKey(p.sourceUrl);if(urls.has(k))return false;urls.add(k);return true;}));};
  const card=p=>{
    let t=view(p);let imageSrc=p.image||p.imageFallback||'';let remoteMedium=!!(p.external&&p.image&&/^https?:\/\//i.test(p.image));let img=imageSrc?`<img class="blog-card-image" src="${esc(localImage(imageSrc))}" alt="" loading="lazy"${remoteMedium?` data-medium-image="1" data-medium-fallback="${esc(p.imageFallback||'assets/images/case-colombia-enderecamento.webp')}"`:''}>`:'<div class="blog-card-image"></div>';
    const target=p.external?` href="${esc(safeUrl(p.sourceUrl))}" target="_blank" rel="noopener noreferrer"`:` href="artigo.html?slug=${encodeURIComponent(p.slug)}"`;
    return `<article class="blog-article-card">${img}<div class="blog-card-body"><div class="blog-meta">${esc(catLabel(p.category||text.tag))} &nbsp;·&nbsp; ${esc(fmtDate(p.date))}</div><h3>${esc(t.title)}</h3><p>${esc(t.excerpt)}</p><div class="blog-card-bottom"><span class="blog-card-source">${esc(p.source||'ITGS')}</span><a class="blog-read-more"${target}>${text.read} <span aria-hidden="true">→</span></a></div></div></article>`;
  };
  // If Medium's image CDN cannot be accessed by the visitor, fall back to an ITGS illustration.
  document.addEventListener('error',e=>{const el=e.target;if(el instanceof HTMLImageElement&&el.hasAttribute('data-medium-image')){el.removeAttribute('data-medium-image');const f=el.dataset.mediumFallback||'';el.src=prefix+(f.startsWith('assets/')?f:'assets/images/case-colombia-enderecamento.webp');}},true);
  // Home's Conhecimento cards share the exact same news records, ordering and Medium feed as Blog.
  function renderHome(){
    const container=document.querySelector('[data-blog-home]');if(!container)return;
    const top=items.slice(0,3);
    if(!top.length)return; // Keep pre-rendered server-independent initial cards on failure.
    container.innerHTML=top.map(p=>{
      const t=view(p), img=p.image||p.imageFallback||'assets/images/case-colombia-enderecamento.webp';
      const isRemote=!!(p.external&&p.image&&/^https?:\/\//i.test(p.image));
      const fallback=p.imageFallback||'assets/images/case-colombia-enderecamento.webp';
      const target=p.external?` href="${esc(safeUrl(p.sourceUrl))}" target="_blank" rel="noopener noreferrer"`:` href="artigo.html?slug=${encodeURIComponent(p.slug)}"`;
      return `<article class="knowledge-feature"><div class="knowledge-thumb"><img src="${esc(localImage(img))}" alt="" loading="lazy"${isRemote?` data-medium-image="1" data-medium-fallback="${esc(fallback)}"`:''}></div><div class="knowledge-content"><div class="knowledge-meta"><span class="tag">${esc(catLabel(p.category||text.tag))}</span><span>${esc(fmtDate(p.date))}</span></div><strong>${esc(t.title)}</strong><a${target}>${text.read} →</a></div></article>`;
    }).join('');
  }
  function drawGrid(){
    const el=document.querySelector('[data-blog-grid]');if(!el)return;
    let selected=items.filter(p=>(!filter||p.category===filter)&&(!query||[view(p).title,view(p).excerpt,p.source,p.category].join(' ').toLocaleLowerCase().includes(query)));
    const visible=selected.slice(0,shown);
    el.innerHTML=visible.length?visible.map(card).join(''):`<div class="blog-no-results">${text.empty}</div>`;
    const b=document.querySelector('[data-blog-more]');if(b)b.hidden=shown>=selected.length;
    document.querySelector('[data-blog-empty]')?.remove();
    const count=document.querySelector('[data-blog-count]');if(count)count.textContent=selected.length+' '+(active==='pt'?'publicações':active==='es'?'publicaciones':'articles');
  }
  function drawFilters(){
    const wrap=document.querySelector('[data-blog-filters]');if(!wrap)return;
    const cats=[...new Set(items.map(p=>p.category).filter(Boolean))].sort((a,b)=>a.localeCompare(b,'pt'));
    wrap.innerHTML=[{key:'',label:text.all},...cats.map(c=>({key:c,label:catLabel(c)}))].map(c=>`<button type="button" class="blog-filter ${filter===c.key?'active':''}" data-filter="${esc(c.key)}" aria-pressed="${filter===c.key?'true':'false'}">${esc(c.label)}</button>`).join('');
    wrap.onclick=event=>{const btn=event.target.closest('button[data-filter]');if(!btn)return;filter=btn.getAttribute('data-filter')||'';shown=9;drawFilters();drawGrid();};
  }
  function drawArticle(){
    const root=document.querySelector('[data-blog-article]');if(!root)return;
    const slug=new URLSearchParams(location.search).get('slug');const p=items.find(p=>p.slug===slug);
    if(!p){root.innerHTML=`<a class="blog-back" href="blog.html">${text.back}</a><h2>${text.notFound}</h2>`;return;}
    let t=view(p);document.title=t.title+' — ITGS';
    const bodyHtml=t.body? t.body.split(/\n\s*\n/).map(par=>par.trim()).filter(Boolean).map(par=>`<p>${esc(par).replace(/\n/g,' ')}</p>`).join(''):'';
    const galleryLabel=active==='en'?'Event images':active==='es'?'Imágenes del evento':'Imagens do evento';
    const imageNotice=p.slug==='thierry-jean-afa-codes-enderecamento-digital-un-ggim-africa-2026'?(active==='en'?'Photos used for editorial illustration of the article.':active==='es'?'Fotos utilizadas con fines editoriales para ilustrar la noticia.':'Fotos utilizadas para ilustrar editorialmente a notícia.') : '';
    const galleryHtml=Array.isArray(p.gallery)&&p.gallery.length?`<div class="blog-article-gallery-wrap"><h3 class="blog-gallery-title">${galleryLabel}</h3><div class="blog-article-gallery">${p.gallery.map((img,idx)=>`<figure class="blog-gallery-item"><img src="${esc(localImage(img))}" alt="${esc(t.title)} ${idx+1}" loading="lazy"></figure>`).join('')}</div></div>`:'';
    const wufSlug='itgs-participa-wuf12-banoc-alertas-primeira-infancia';
    const wufRelated=p.slug===wufSlug?(()=>{
      const heading=active==='en'?'Related reading':active==='es'?'Lecturas relacionadas':'Leia também';
      const jundiai=active==='en'?'Jundiaí: Early Childhood Alerts platform with 13 alerts':active==='es'?'Jundiaí: plataforma Alertas Primera Infancia con 13 alertas':'Jundiaí recebe plataforma Alertas da Infância com 13 alertas';
      const banoc=active==='en'?'Read about BANOC in Cameroon':active==='es'?'Conoce el proyecto BANOC en Camerún':'Conheça o projeto BANOC em Camarões';
      const urban=active==='en'?'Urban95 — Governance and Sustainability (Vol. 3, Chapter 5)':active==='es'?'Urban95 — Gobernanza y sostenibilidad (vol. 3, capítulo 5)':'Urban95 — Governança e Sustentabilidade (vol. 3, capítulo 5)';
      return `<div class="blog-related-reading"><h3>${heading}</h3><a href="artigo.html?slug=jundiai-recebe-plataforma-alertas-da-infancia-com-13-alertas">${esc(jundiai)} →</a><a href="https://urban95.org.br/documents/59/VOL-3-Guia-Primeira-Infancia_digital_SAIDA_compressed.pdf#page=56" target="_blank" rel="noopener noreferrer">${esc(urban)} ↗</a><a href="https://blog.addressforall.org/delivering-the-banoc-codes-a-landmark-for-open-addressing-in-cameroun/" target="_blank" rel="noopener noreferrer">${esc(banoc)} ↗</a></div>`;
    })():'';
    root.innerHTML=`<a class="blog-back" href="blog.html">${text.back}</a><div class="blog-meta">${esc(catLabel(p.category))} · ${esc(fmtDate(p.date))}</div><h2>${esc(t.title)}</h2>${p.image?`<figure class="blog-article-figure"><img class="blog-article-cover" src="${esc(localImage(p.image))}" alt="">${imageNotice?`<figcaption>${esc(imageNotice)}</figcaption>`:''}</figure>`:''}<div class="blog-article-body"><p class="blog-lead">${esc(t.excerpt)}</p>${bodyHtml}</div>${galleryHtml}${wufRelated}<div class="blog-source-box"><span>${text.sourceLabel}: <strong>${esc(p.source||'')}</strong></span>${active!=='pt'&&!t.hasTranslation?`<span class="blog-lang-note">${text.noTranslation}</span>`:''}<a class="btn btn-green" href="${esc(safeUrl(p.sourceUrl))}" target="_blank" rel="noopener noreferrer">${text.source}</a></div>`;
  }
  function init(news){
    const localPosts=(Array.isArray(news?.posts)?news.posts:[]).filter(validPost);
    items=combine(localPosts,fallbackMedium);
    const prev=document.querySelector('[data-blog-preview-grid]');
    if(prev&&items.length){prev.innerHTML=items.slice(0,3).map(card).join('');document.querySelector('[data-blog-preview-empty]')?.remove();}
    const mediumGrid=document.querySelector('[data-blog-medium-grid]');
    if(mediumGrid){const mediumRows=sorted([...fallbackMedium]);if(mediumRows.length){mediumGrid.innerHTML=mediumRows.slice(0,9).map(card).join('');document.querySelector('[data-blog-preview-empty]')?.remove();}}
    if(document.querySelector('[data-blog-grid]')){
      const intro=document.querySelector('.blog-intro');
      if(intro){const tool=document.createElement('div');tool.className='blog-toolbar';tool.innerHTML=`<div class="blog-searchbox"><span aria-hidden="true">⌕</span><input type="search" data-blog-search placeholder="${text.find}" aria-label="${text.search}"></div><span class="blog-count" data-blog-count></span>`;intro.after(tool);}
      const cats=document.querySelector('.blog-categories');if(cats){cats.setAttribute('data-blog-filters','');cats.innerHTML='';}
      const grid=document.querySelector('[data-blog-grid]');grid.insertAdjacentHTML('afterend',`<div class="blog-more-wrap"><button type="button" class="btn btn-green" data-blog-more hidden>${active==='pt'?'Carregar mais notícias':active==='en'?'Load more articles':'Cargar más noticias'} ↓</button></div>`);
      const input=document.querySelector('[data-blog-search]');if(input)input.addEventListener('input',()=>{query=input.value.trim().toLocaleLowerCase();shown=9;drawGrid();});
      document.querySelector('[data-blog-more]').addEventListener('click',()=>{shown+=9;drawGrid();});
      drawFilters();drawGrid();
    }
    drawArticle();renderHome();
    // Medium publishes an RSS feed. Server reads it, caches and returns JSON (no client CORS dependency).
    // If unavailable, the verified Medium posts included with the ZIP continue to work normally.
    fetch(prefix+'api/medium-feed.php',{cache:'no-store'})
      .then(r=>{if(!r.ok)throw Error('medium feed unavailable');return r.json();})
      .then(data=>{if(!Array.isArray(data?.posts)||!data.posts.length)return;
        // Prefer fresh RSS metadata; keep previously selected local cover images and old articles.
        const feedPosts=data.posts.filter(validPost).map(p=>{
          const previous=fallbackMedium.find(s=>seenKey(s.sourceUrl)===seenKey(p.sourceUrl));
          return {...p,
            image:previous?.image?.startsWith('assets/')?previous.image:(p.image||previous?.image||''),
            imageFallback:previous?.imageFallback||'assets/images/case-colombia-enderecamento.webp'};
        });
        const mediumRows=combine(feedPosts,fallbackMedium);
        items=combine(localPosts,mediumRows);
        const prev=document.querySelector('[data-blog-preview-grid]');
        if(prev){prev.innerHTML=items.slice(0,3).map(card).join('');document.querySelector('[data-blog-preview-empty]')?.remove();}
        const mediumGrid=document.querySelector('[data-blog-medium-grid]');
        if(mediumGrid){mediumGrid.innerHTML=mediumRows.slice(0,9).map(card).join('');document.querySelector('[data-blog-preview-empty]')?.remove();}
        if(document.querySelector('[data-blog-grid]')){drawFilters();drawGrid();}
        drawArticle();renderHome();
      }).catch(()=>{});
  }
  // All public pages share the same data file. Changes saved by admin/blog.php show automatically.
  fetch(prefix+'assets/data/blog.json?u='+Date.now(),{cache:'no-store'}).then(r=>{if(!r.ok)throw Error('HTTP '+r.status);return r.json();}).then(init).catch(()=>{
    const fallback=window.ITGS_BLOG_DATA;
    if(fallback)init(fallback);
    else {const el=document.querySelector('[data-blog-empty]');if(el)el.innerHTML='<h3>As notícias não puderam ser carregadas.</h3><p>Atualize a página ou tente novamente mais tarde.</p>';}
  });
})();