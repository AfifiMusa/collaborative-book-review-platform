(() => {
 const navbar = document.getElementById('navbar');
 if (!navbar) return;
 let lastY = window.scrollY;
 window.addEventListener('scroll', () => {
   const y = window.scrollY;
   navbar.classList.toggle('nav-hidden', y > 110 && y > lastY + 3);
   if (y < lastY - 3 || y < 40) navbar.classList.remove('nav-hidden');
   lastY = y;
 }, { passive: true });
})();
