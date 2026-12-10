(function () {
  var lb = document.getElementById('lightbox'), lbi = lb.querySelector('img');
  document.addEventListener('click', function (e) {
    var a = e.target.closest('a.zoom');
    if (a) { e.preventDefault(); lbi.src = a.getAttribute('href'); lb.hidden = false; return; }
    if (e.target.closest('#lightbox')) { lb.hidden = true; }
  });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') lb.hidden = true; });
  var t = document.getElementById('navtoggle'), s = document.getElementById('side');
  if (t) t.addEventListener('click', function () { s.classList.toggle('open'); });
  var on = document.querySelector('.side a.on'); if (on && on.scrollIntoView) on.scrollIntoView({block: 'nearest'});
})();
