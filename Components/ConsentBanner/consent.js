// Consent state for third-party content, stored in a first-party cookie.
// Registered in assets/main.js before Alpine.start(), so components rendered
// anywhere on the page can use consentGate.

const COOKIE_NAME = 'cbf_consent'
const MAX_AGE = 60 * 60 * 24 * 180 // ask again after 6 months
export const UPDATED_EVENT = 'cbf-consent-updated'
export const OPEN_EVENT = 'cbf-consent-open'

// Version lives on the banner element, so gates can read it before the banner initialises
function currentVersion () {
  const el = document.querySelector('[data-consent-version]')
  return el ? Number(el.dataset.consentVersion) : 1
}

export function readConsent () {
  const entry = document.cookie.split('; ').find((row) => row.startsWith(`${COOKIE_NAME}=`))
  if (!entry) return null

  try {
    const data = JSON.parse(decodeURIComponent(entry.slice(COOKIE_NAME.length + 1)))
    return data.v === currentVersion() ? data : null
  } catch (e) {
    return null
  }
}

export function hasConsent (category) {
  return readConsent()?.c?.[category] === true
}

export function saveConsent (categories) {
  const data = { v: currentVersion(), t: new Date().toISOString(), c: categories }
  const secure = window.location.protocol === 'https:' ? '; Secure' : ''
  document.cookie = `${COOKIE_NAME}=${encodeURIComponent(JSON.stringify(data))}; Max-Age=${MAX_AGE}; Path=/; SameSite=Lax${secure}`
  window.dispatchEvent(new CustomEvent(UPDATED_EVENT, { detail: data }))
}

export default function registerConsent (Alpine) {
  Alpine.data('consentBanner', (categories = []) => ({
    open: false,
    expanded: false,
    choices: {},

    init () {
      const saved = readConsent()
      this.syncChoices(saved)
      this.open = !saved
    },

    syncChoices (saved) {
      this.choices = Object.fromEntries(categories.map((category) => [category, saved?.c?.[category] === true]))
    },

    acceptAll () {
      this.save(Object.fromEntries(categories.map((category) => [category, true])))
    },

    rejectAll () {
      this.save(Object.fromEntries(categories.map((category) => [category, false])))
    },

    saveSelection () {
      this.save({ ...this.choices })
    },

    save (choices) {
      saveConsent(choices)
      this.choices = choices
      this.open = false
      this.expanded = false
    },

    // Reopened from the footer link or a placeholder: show the detailed view
    show () {
      this.syncChoices(readConsent())
      this.expanded = true
      this.open = true
      this.$nextTick(() => this.$refs.title.focus())
    }
  }))

  Alpine.data('consentGate', (category = 'external') => ({
    granted: hasConsent(category),

    sync () {
      this.granted = hasConsent(category)
    },

    allow () {
      saveConsent({ ...(readConsent()?.c ?? {}), [category]: true })
    },

    openSettings () {
      window.dispatchEvent(new CustomEvent(OPEN_EVENT))
    }
  }))
}
