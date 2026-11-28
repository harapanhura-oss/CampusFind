document.addEventListener('DOMContentLoaded',()=>{
  const currentPath=window.location.pathname.replace(/\/+$/, '');
  document.querySelectorAll('.nav-menu > a').forEach(link=>{
    const linkPath=new URL(link.href).pathname.replace(/\/+$/, '');
    const isHome=currentPath.endsWith('/') || currentPath.endsWith('/index.php');
    if(linkPath===currentPath || (isHome && linkPath.endsWith('/CampusFind')) || (isHome && linkPath.endsWith('/index.php'))) {
      link.classList.add('active');
    }
  });
  const toggle=document.querySelector('.nav-toggle');
  const menu=document.querySelector('.nav-menu');
  toggle?.addEventListener('click',()=>{
    menu.classList.toggle('open');
    toggle.setAttribute('aria-expanded',menu.classList.contains('open'));
  });
  document.querySelectorAll('.toggle-password').forEach(button=>{
    button.addEventListener('click',()=>{
      const input=document.querySelector(button.dataset.target);
      if(input){
        const visible=input.type==='password';
        input.type=visible?'text':'password';
        button.setAttribute('aria-pressed',String(visible));
        button.setAttribute('aria-label',visible?'Sembunyikan password':'Tampilkan password');
        const icon=button.querySelector('i');
        if(icon){
          icon.classList.toggle('fa-eye',!visible);
          icon.classList.toggle('fa-eye-slash',visible);
        }
      }
    });
  });
  document.querySelectorAll('.tab').forEach(tab=>{
    tab.addEventListener('click',()=>{
      document.querySelectorAll('.tab,.tab-panel').forEach(el=>el.classList.remove('active'));
      tab.classList.add('active');
      document.getElementById(tab.dataset.tab)?.classList.add('active');
    });
  });
  document.querySelectorAll('.faq-question').forEach(q=>{
    q.addEventListener('click',()=>q.closest('.faq-item').classList.toggle('open'));
  });
  document.querySelectorAll('[data-preview]').forEach(input=>{
    input.addEventListener('change',()=>{
      const preview=document.querySelector(input.dataset.preview);
      if(input.files[0]&&preview){preview.src=URL.createObjectURL(input.files[0]);preview.style.display='block';}
    });
  });
<<<<<<< HEAD
  const reduceMotion=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const revealElements=document.querySelectorAll('.reveal');
  if(reduceMotion||!('IntersectionObserver' in window)||!document.querySelector('.home-page')){
    revealElements.forEach(element=>element.classList.add('visible'));
  }else{
    const revealObserver=new IntersectionObserver(entries=>{
      entries.forEach(entry=>{
        if(entry.isIntersecting){
          entry.target.classList.add('visible');
          revealObserver.unobserve(entry.target);
        }
      });
    },{threshold:.12,rootMargin:'0px 0px -24px 0px'});
    revealElements.forEach(element=>revealObserver.observe(element));
  }
=======
  document.querySelectorAll('.reveal').forEach(element=>{
    element.classList.add('visible');
  });
  const reduceMotion=window.matchMedia('(prefers-reduced-motion: reduce)').matches;
>>>>>>> dac819d9c4ad5e88e3da0030c7e9c74ac508295b
  document.querySelectorAll('[data-count]').forEach(element=>{
    const target=Number(element.dataset.count)||0;
    if(reduceMotion||target===0){element.textContent=target;return;}
    const duration=800;
    const started=performance.now();
    const update=(now)=>{
      const progress=Math.min((now-started)/duration,1);
      element.textContent=Math.round(target*(1-Math.pow(1-progress,3)));
      if(progress<1)requestAnimationFrame(update);
    };
    requestAnimationFrame(update);
  });
});
