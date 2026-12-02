import { StrictMode } from 'react'
import { createRoot } from 'react-dom/client'
import { BrowserRouter } from 'react-router-dom'
import './index.css'
import './i18n'
import App from './App.tsx'
import { setSitekitLocaleResolver } from './sitekit-sdk/client'
import { currentLang } from './services/api'
import { seedBootData } from './lib/boot'

setSitekitLocaleResolver(currentLang)
seedBootData()

/**
 * A tab opened before a deploy still points at the old page chunks, which the deploy deleted (404).
 * Reload once to pick up the new build instead of leaving the visitor on a broken page.
 */
const CHUNK_RELOAD_KEY = 'sk:chunk-reload-at'
window.addEventListener('vite:preloadError', (event) => {
  const lastReload = Number(sessionStorage.getItem(CHUNK_RELOAD_KEY) || 0)
  if (Date.now() - lastReload < 10_000) return
  event.preventDefault()
  sessionStorage.setItem(CHUNK_RELOAD_KEY, String(Date.now()))
  window.location.reload()
})

createRoot(document.getElementById('root')!).render(
  <StrictMode>
    <BrowserRouter>
      <App />
    </BrowserRouter>
  </StrictMode>,
)
