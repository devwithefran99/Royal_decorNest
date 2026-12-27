// Kept out of the React bundle (so in public/, not src/): the percentage must move while the bundle downloads.
// Runs the preloader, then resolves window.__rdReady so main.jsx mounts the app
// just as the curtains open (so the hero's own intro animation is seen).
;(function () {
  var el = document.getElementById('rdp')
  var root = document.documentElement
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches
  var seen = false
  try { seen = sessionStorage.getItem('rd-preloaded') === '1' } catch {}
  // Full show on the first visit of a session, a short one on later reloads.
  var MIN = reduce ? 300 : seen ? 900 : 2000
  var MAX = 6000
  var start = performance.now()
  var loaded = false
  var resolveReady
  window.__rdReady = new Promise(function (r) { resolveReady = r })
  root.classList.add('rdp-lock')

  // Warm the cache for the first hero image so it does not pop in after the reveal.
  if (location.pathname === '/') new Image().src = '/Image/' + encodeURIComponent('Crystal Gold Candleholder Trio.webp')

  var fill = el.querySelector('.rdp-fill')
  var pct = el.querySelector('.rdp-pct')
  var shown = 0
  function tick(now) {
    var t = Math.min((now - start) / MIN, 1)
    var eased = 1 - Math.pow(1 - t, 3)
    // Hold at 92% until the page has really loaded.
    var target = loaded && t >= 1 ? 100 : Math.min(eased * 100, 92)
    shown += (target - shown) * 0.12
    if (target === 100 && 100 - shown < 0.6) shown = 100
    fill.style.transform = 'scaleX(' + shown / 100 + ')'
    pct.textContent = Math.round(shown) + '%'
    if (shown === 100 || now - start > MAX) return finish()
    requestAnimationFrame(tick)
  }
  requestAnimationFrame(tick)

  if (document.readyState === 'complete') loaded = true
  else window.addEventListener('load', function () { loaded = true })

  var done = false
  function finish() {
    if (done) return
    done = true
    try { sessionStorage.setItem('rd-preloaded', '1') } catch {}
    el.classList.add('out')
    setTimeout(function () {
      resolveReady()
      el.classList.add('open')
      root.classList.remove('rdp-lock')
    }, reduce ? 150 : 650)
    setTimeout(function () { el.remove() }, reduce ? 700 : 1800)
  }
})()
