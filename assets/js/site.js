
const $=(s,c=document)=>c.querySelector(s), $$=(s,c=document)=>[...c.querySelectorAll(s)];
const mobile=$('.mobile-panel'), menuBtn=$('.menu-btn'), mobileClose=$('.mobile-close');
function toggleMenu(open){ if(!mobile) return; mobile.classList.toggle('open',open); document.body.classList.toggle('menu-open',open); menuBtn?.setAttribute('aria-expanded',String(open)); }
menuBtn?.addEventListener('click',()=>toggleMenu(true)); mobileClose?.addEventListener('click',()=>toggleMenu(false));
$$('.mobile-panel a').forEach(a=>a.addEventListener('click',()=>toggleMenu(false)));
const overlay=$('.search-overlay'), searchBtn=$('.search-btn'), closeSearch=$('.search-close'), input=$('#site-search'), results=$('.search-results');
const siteLang=(document.documentElement.lang||'pt-BR').toLowerCase();
const langKey=siteLang.startsWith('en')?'en':siteLang.startsWith('es')?'es':'pt';
const searchIndexes={
 pt:[['Home','index.html'],['Sobre o ITGS','o-itgs.html#sobre'],['Nossa História','o-itgs.html#historia'],['Como Atuamos','atuacao.html#como-atuamos'],['Desafios Institucionais','atuacao.html#desafios-institucionais'],['Desafios nos Territórios','atuacao.html#desafios-territorios'],['Pessoas e Comunidades','atuacao.html#pessoas-comunidades'],['Mapa de atuação','atuacao.html#mapa'],['Brasil','atuacao.html#brasil'],['Peru','atuacao.html#peru'],['Equador','atuacao.html#equador'],['Colômbia','atuacao.html#colombia'],['Camarões','atuacao.html#camaroes'],['Tecnologias Geo-Sociais','tecnologias.html'],['Nossa Experiência','expertise.html#experiencia'],['Expertise em Números','expertise.html#numeros'],['Governança','governanca.html'],['Publicações','conhecimento.html#publicacoes'],['Dados Abertos','conhecimento.html#dados-abertos'],['Apresente um Desafio','conecte-se.html#desafio'],['Seja um Parceiro','conecte-se.html#parceiro'],['Contato','conecte-se.html#contato']],
 en:[['Home','index.html'],['About ITGS','o-itgs.html#sobre'],['Our History','o-itgs.html#historia'],['How We Work','atuacao.html#como-atuamos'],['Institutional Challenges','atuacao.html#desafios-institucionais'],['Territorial Challenges','atuacao.html#desafios-territorios'],['People and Communities','atuacao.html#pessoas-comunidades'],['Projects Map','atuacao.html#mapa'],['Brazil','atuacao.html#brasil'],['Peru','atuacao.html#peru'],['Ecuador','atuacao.html#equador'],['Colombia','atuacao.html#colombia'],['Cameroon','atuacao.html#camaroes'],['Geo-Social Technologies','tecnologias.html'],['Our Experience','expertise.html#experiencia'],['Expertise in Numbers','expertise.html#numeros'],['Governance','governanca.html'],['Publications','conhecimento.html#publicacoes'],['Open Data','conhecimento.html#dados-abertos'],['Share a Challenge','conecte-se.html#desafio'],['Become a Partner','conecte-se.html#parceiro'],['Contact','conecte-se.html#contato']],
 es:[['Inicio','index.html'],['Sobre ITGS','o-itgs.html#sobre'],['Nuestra Historia','o-itgs.html#historia'],['Cómo Actuamos','atuacao.html#como-atuamos'],['Desafíos Institucionales','atuacao.html#desafios-institucionais'],['Desafíos en los Territorios','atuacao.html#desafios-territorios'],['Personas y Comunidades','atuacao.html#pessoas-comunidades'],['Mapa de actuación','atuacao.html#mapa'],['Brasil','atuacao.html#brasil'],['Perú','atuacao.html#peru'],['Ecuador','atuacao.html#equador'],['Colombia','atuacao.html#colombia'],['Camerún','atuacao.html#camaroes'],['Tecnologías Geo-Sociales','tecnologias.html'],['Nuestra Experiencia','expertise.html#experiencia'],['Experiencia en Cifras','expertise.html#numeros'],['Gobernanza','governanca.html'],['Publicaciones','conhecimento.html#publicacoes'],['Datos Abiertos','conhecimento.html#dados-abertos'],['Presenta un Desafío','conecte-se.html#desafio'],['Sé un Socio','conecte-se.html#parceiro'],['Contacto','conecte-se.html#contato']]
};
const index=searchIndexes[langKey];
const noResults={pt:'Nenhum resultado.',en:'No results.',es:'Sin resultados.'};
function toggleSearch(open){overlay?.classList.toggle('open',open); if(open){setTimeout(()=>input?.focus(),80); renderSearch('');}}
searchBtn?.addEventListener('click',()=>toggleSearch(true)); closeSearch?.addEventListener('click',()=>toggleSearch(false)); overlay?.addEventListener('click',e=>{if(e.target===overlay)toggleSearch(false)});
function renderSearch(q){if(!results)return; const s=q.trim().toLowerCase(); const items=index.filter(x=>!s||x[0].toLowerCase().includes(s)).slice(0,10);results.innerHTML=items.map(x=>`<a class="search-result" href="${x[1]}">${x[0]} <span style="float:right">→</span></a>`).join('')||`<div class="search-result">${noResults[langKey]}</div>`}
input?.addEventListener('input',e=>renderSearch(e.target.value));
document.addEventListener('keydown',e=>{if(e.key==='Escape'){toggleSearch(false);toggleMenu(false)}});


// v38 — desktop mega menu mais estável
const desktopNavItems = $$('.nav-main .nav-item').filter(item => item.querySelector('.mega'));
desktopNavItems.forEach(item => {
  let closeTimer;
  const openMenu = () => {
    clearTimeout(closeTimer);
    desktopNavItems.forEach(other => { if (other !== item) other.classList.remove('menu-open'); });
    item.classList.add('menu-open');
  };
  const scheduleClose = () => {
    clearTimeout(closeTimer);
    closeTimer = setTimeout(() => item.classList.remove('menu-open'), 220);
  };
  item.addEventListener('mouseenter', openMenu);
  item.addEventListener('mouseleave', scheduleClose);
  item.querySelector('.mega')?.addEventListener('mouseenter', openMenu);
  item.querySelector('.mega')?.addEventListener('mouseleave', scheduleClose);
  item.querySelector('.nav-link')?.addEventListener('click', e => {
    if (window.matchMedia('(min-width:1121px)').matches && e.pointerType === 'touch') {
      e.preventDefault();
      item.classList.toggle('menu-open');
    }
  });
});
document.addEventListener('click', e => {
  if (!e.target.closest('.nav-main')) desktopNavItems.forEach(item => item.classList.remove('menu-open'));
});

// v49 — submenus em acordeão diretamente abaixo do link
function resetMegaAccordion(mega){
  if(!mega) return;
  mega.querySelectorAll('.mega-accordion-item').forEach(item=>item.classList.remove('is-open'));
  mega.querySelectorAll('[data-mega-accordion]').forEach(btn=>btn.setAttribute('aria-expanded','false'));
}
$$('.mega-drill').forEach(mega=>{
  mega.querySelectorAll('[data-mega-accordion]').forEach(btn=>{
    btn.addEventListener('click',e=>{
      e.preventDefault();
      e.stopPropagation();
      const item=btn.closest('.mega-accordion-item');
      const willOpen=!item.classList.contains('is-open');
      mega.querySelectorAll('.mega-accordion-item').forEach(other=>other.classList.remove('is-open'));
      mega.querySelectorAll('[data-mega-accordion]').forEach(other=>other.setAttribute('aria-expanded','false'));
      if(willOpen){
        item.classList.add('is-open');
        btn.setAttribute('aria-expanded','true');
      }
      // Evita que :focus-within mantenha o mega menu preso após tirar o mouse
      requestAnimationFrame(()=>btn.blur());
    });
  });
});
desktopNavItems.forEach(item=>{
  item.addEventListener('mouseleave',()=>setTimeout(()=>{
    item.classList.remove('menu-open');
    resetMegaAccordion(item.querySelector('.mega-drill'));
    const focused=item.querySelector(':focus');
    focused?.blur();
  },180));
});
document.addEventListener('click',e=>{
  if(!e.target.closest('.nav-main')) $$('.mega-drill').forEach(resetMegaAccordion);
});

// v57 — troca de idioma mais responsiva
// Mantém links HTML normais (fallback) e aquece apenas o HTML das versões alternativas.
const languageLinks = $$('.lang a, .mobile-languages a');
const prefetchedLanguageUrls = new Set();
function prefetchLanguagePage(href){
  if(!href) return;
  try{
    const url = new URL(href, window.location.href);
    if(url.href === window.location.href || prefetchedLanguageUrls.has(url.href)) return;
    prefetchedLanguageUrls.add(url.href);
    const link = document.createElement('link');
    link.rel = 'prefetch';
    link.as = 'document';
    link.href = url.href;
    document.head.appendChild(link);
  }catch(_){ }
}
languageLinks.forEach(a=>{
  a.addEventListener('pointerenter',()=>prefetchLanguagePage(a.getAttribute('href')), {passive:true});
  a.addEventListener('touchstart',()=>prefetchLanguagePage(a.getAttribute('href')), {passive:true});
  a.addEventListener('click',()=>{
    // feedback imediato para o usuário enquanto a nova página começa a carregar
    a.style.opacity = '.55';
    a.setAttribute('aria-busy','true');
  });
});
if('requestIdleCallback' in window){
  requestIdleCallback(()=>languageLinks.forEach(a=>prefetchLanguagePage(a.getAttribute('href'))), {timeout:1800});
}else{
  setTimeout(()=>languageLinks.forEach(a=>prefetchLanguagePage(a.getAttribute('href'))),900);
}


// Territory section accordion
$$('.territory-accordion').forEach(acc=>{
  const items=$$('.territory-accordion-item',acc);
  const openItem=(item)=>{
    items.forEach(other=>{
      const isTarget=other===item;
      other.classList.toggle('is-open',isTarget);
      const btn=$('.territory-accordion-toggle',other);
      btn?.setAttribute('aria-expanded',String(isTarget));
    });
  };
  items.forEach(item=>{
    const btn=$('.territory-accordion-toggle',item);
    btn?.addEventListener('click',()=>{
      const alreadyOpen=item.classList.contains('is-open');
      if(alreadyOpen){
        item.classList.remove('is-open');
        btn.setAttribute('aria-expanded','false');
      }else{
        openItem(item);
      }
    });
  });
});

// Contact form: static-site mailto workflow (requires a configured email client).
document.querySelectorAll('form[data-mailto-form]').forEach(form=>{
  form.addEventListener('submit',event=>{
    event.preventDefault();
    if(!form.reportValidity()) return;
    const data=new FormData(form);
    const body=[
      `${langKey==='en'?'Name':langKey==='es'?'Nombre':'Nome'}: ${data.get('name')||''}`,
      `E-mail: ${data.get('email')||''}`,
      `${langKey==='en'?'Subject':langKey==='es'?'Asunto':'Assunto'}: ${data.get('subject')||''}`,
      '',String(data.get('message')||'')
    ].join('\n');
    const subject= `${form.dataset.subject||'Contato ITGS'} — ${data.get('subject')||''}`;
    // A mailto: link prepares the message; only the mail client can send it.
    // This static site cannot verify delivery or truthfully show a sent-success message.
    const feedback=form.querySelector('.contact-form-feedback');
    if(feedback){
      feedback.textContent=({pt:'Mensagem preparada. Confirme o envio no seu aplicativo de e-mail.',en:'Message prepared. Please confirm sending in your email application.',es:'Mensaje preparado. Confirma el envío en tu aplicación de correo.'})[langKey];
      feedback.hidden=false;
    }
    window.location.href=`mailto:contato@itgs.org.br?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
  });
});

// Home -> Expertise: abre o detalhe do projeto específico ao seguir a âncora.
(function openFeaturedProjectFromHash(){
  const openFromHash=()=>{
    const id=decodeURIComponent((window.location.hash||'').slice(1));
    if(!id.startsWith('projeto-')) return;
    const card=document.getElementById(id);
    if(!card || !card.matches('#projetos .project-card')) return;
    const disclosure=card.querySelector('details.project-disclosure');
    if(!disclosure) return;
    disclosure.open=true;
    window.requestAnimationFrame(()=>card.scrollIntoView({block:'start',behavior:'auto'}));
  };
  window.addEventListener('hashchange',openFromHash);
  openFromHash();
})();
