document.addEventListener('DOMContentLoaded',()=>{
  const currentPath=window.location.pathname.replace(/\/+$/, '');
  document.querySelectorAll('.nav-menu > a').forEach(link=>{
    const linkPath=new URL(link.href).pathname.replace(/\/+$/, '');
    if(linkPath===currentPath || (currentPath.endsWith('/index.php') && linkPath.endsWith('/CampusFind'))) {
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
      if(input){input.type=input.type==='password'?'text':'password';button.classList.toggle('fa-eye-slash');}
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
});
