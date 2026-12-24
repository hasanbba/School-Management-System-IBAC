/**
 * Fades page blocks in as they scroll into view, staggered a little.
 * Call it with the element that holds the page after each route change.
 */
const SELECTOR = '.card, [class$="-panel"], .metric-card, [class$="-table-frame"], [class*="-stat"], .dashboard-hero'

export function revealIn(root) {
  if (!root || typeof IntersectionObserver === 'undefined') return () => {}
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return () => {}
  const items = [...root.querySelectorAll(SELECTOR)].filter(el => !el.closest('.rv') && !el.parentElement?.closest(SELECTOR))
  const observer = new IntersectionObserver((entries) => {
    for (const entry of entries) {
      if (!entry.isIntersecting) continue
      entry.target.classList.add('rv-in')
      observer.unobserve(entry.target)
    }
  }, { rootMargin: '0px 0px -8% 0px' })
  items.slice(0, 40).forEach((el, i) => {
    el.classList.add('rv')
    el.style.setProperty('--rv-delay', `${Math.min(i, 8) * 45}ms`)
    observer.observe(el)
  })
  const safety = setTimeout(() => items.forEach(el => el.classList.add('rv-in')), 1500)
  return () => { clearTimeout(safety); observer.disconnect() }
}
