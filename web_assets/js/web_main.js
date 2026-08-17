function toggleNav(){
  const links = document.querySelector('.nav-links');
  if(!links) return;
  links.classList.toggle('open');
}

// Close mobile nav on outside click
document.addEventListener('click', function(e){
  const links = document.querySelector('.nav-links');
  const toggle = e.target.closest('.nav-toggle');
  const inside = e.target.closest('.nav-links');
  if(!links) return;
  if(!inside && !toggle && links.classList.contains('open')){
    links.classList.remove('open');
  }
});

// Ensure nav closes on resize above breakpoint
window.addEventListener('resize', function(){
  const links = document.querySelector('.nav-links');
  if(window.innerWidth > 900 && links) links.classList.remove('open');
});
