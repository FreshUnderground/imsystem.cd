(function(){
  var t=document.getElementById('admMenuToggle'),
      s=document.getElementById('admSidebar'),
      o=document.getElementById('admOverlay');
  function closeMenu(){
    if(s) s.classList.remove('open');
    if(o) o.classList.remove('open');
    document.body.classList.remove('admin-nav-open');
  }
  function openMenu(){
    if(s) s.classList.add('open');
    if(o) o.classList.add('open');
    document.body.classList.add('admin-nav-open');
  }
  if(t&&s){
    t.addEventListener('click',function(){
      if(s.classList.contains('open')) closeMenu(); else openMenu();
    });
  }
  if(o) o.addEventListener('click', closeMenu);
  document.querySelectorAll('.admin-nav a').forEach(function(a){
    a.addEventListener('click', function(){
      if(window.innerWidth<=900) closeMenu();
    });
  });
  document.addEventListener('keydown', function(e){
    if(e.key==='Escape') closeMenu();
  });
  document.querySelectorAll('.admin-alert[data-auto]').forEach(function(el){
    setTimeout(function(){
      el.style.opacity='0';
      el.style.transition='opacity .4s';
      setTimeout(function(){ el.remove(); },400);
    },5000);
  });

  var bell = document.getElementById('admBell');
  var bellBtn = document.getElementById('admBellBtn');
  var bellPanel = document.getElementById('admBellPanel');
  function closeBell(){
    if (!bellPanel) return;
    bellPanel.hidden = true;
    if (bellBtn) bellBtn.setAttribute('aria-expanded', 'false');
  }
  if (bellBtn && bellPanel) {
    bellBtn.addEventListener('click', function(e){
      e.stopPropagation();
      var open = bellPanel.hidden;
      bellPanel.hidden = !open;
      bellBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
    document.addEventListener('click', function(e){
      if (bell && !bell.contains(e.target)) closeBell();
    });
    document.addEventListener('keydown', function(e){
      if (e.key === 'Escape') closeBell();
    });
  }
})();
document.querySelectorAll(".adm-media-picker").forEach(function (picker) {
  var input = picker.querySelector('input[type="hidden"]');
  if (!input) return;
  picker.querySelectorAll(".adm-media-item").forEach(function (btn) {
    btn.addEventListener("click", function () {
      picker.querySelectorAll(".adm-media-item").forEach(function (b) { b.classList.remove("is-selected"); });
      btn.classList.add("is-selected");
      input.value = btn.getAttribute("data-path") || "";
    });
  });
});
