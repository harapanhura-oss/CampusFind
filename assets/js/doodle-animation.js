(function(){
  const form=document.querySelector('.peach-auth-card');
  if(form){
    form.addEventListener('submit',()=>{
      const button=form.querySelector('[type="submit"]');
      if(button){
        button.disabled=true;
        if(button.dataset.loadingLabel){
          button.dataset.originalText=button.textContent;
          button.textContent=button.dataset.loadingLabel;
        }
      }
    });
  }

  const error=document.querySelector('.alert-error');
  if(error&&form){
    form.classList.remove('shake');
    void form.offsetWidth;
    form.classList.add('shake');
  }
})();
