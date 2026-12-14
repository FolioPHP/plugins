function preference(key, fallback = "") {
  try { return localStorage.getItem("folio." + key) ?? fallback } catch { return fallback }
}

function savePreference(key, value) {
  try {
    localStorage.setItem("folio." + key, value)
    return true
  } catch { return false }
}

function initPreferences(navigation) {
  const root = document.documentElement
  const switcher = document.querySelector("[data-theme-switch]")
  const system = matchMedia("(prefers-color-scheme: light)")
  const panel = document.querySelector("#preferences")
  const fields = document.querySelector("[data-field-info]")
  const defaults = { style: "default", theme: "dark", compact: false, exclusive: false, fields: false }
  const settings = { ...defaults }

  function isLight() {
    return settings.theme === "light" || (settings.theme === "system" && system.matches)
  }

  function updateSwitcher() {
    if (!switcher) return
    const light = isLight()
    switcher.title = switcher.ariaLabel = light ? "Switch to dark theme" : "Switch to light theme"
    switcher.firstElementChild.toggleAttribute("hidden", light)
    switcher.lastElementChild.toggleAttribute("hidden", !light)
  }

  function apply() {
    settings.style = applyPanelStyle(settings.style)
    root.dataset.theme = settings.theme
    root.classList.toggle("compact", settings.compact)
    updateSwitcher()
    if (fields) fields.checked = settings.fields
    navigation?.setExclusive(settings.exclusive)
    if (!panel) return
    panel.querySelector("select[name=style]").value = settings.style
    for (const input of panel.querySelectorAll("input")) {
      input.checked = input.type === "radio" ? input.value === settings[input.name] : settings[input.name]
    }
  }

  function load() {
    settings.style = preference("style", defaults.style)
    const theme = preference("theme")
    settings.theme = ["light", "system"].includes(theme) ? theme : "dark"
    for (const key of ["compact", "exclusive", "fields"]) settings[key] = preference(key) === "true"
    apply()
  }

  function change(values) {
    Object.assign(settings, values)
    apply()
    let saved = true
    for (const [key, value] of Object.entries(values)) {
      if (!savePreference(key, value)) saved = false
    }
    if (panel) panel.querySelector("[role=status]").textContent = saved
      ? "Preferences saved in this browser." : "Browser storage is unavailable. Changes are temporary."
  }

  if (switcher) {
    switcher.hidden = false
    switcher.addEventListener("click", () => change({ theme: isLight() ? "dark" : "light" }))
    system.addEventListener("change", updateSwitcher)
  }
  fields?.addEventListener("change", () => change({ fields: fields.checked }))
  if (panel) {
    panel.hidden = false
    panel.addEventListener("change", ({ target }) => {
      change({ [target.name]: target.type === "checkbox" ? target.checked : target.value })
    })
    panel.querySelector("button").addEventListener("click", () => change(defaults))
  }
  window.addEventListener("storage", event => {
    if (!event.key || event.key.startsWith("folio.")) load()
  })
  window.addEventListener("pageshow", event => { if (event.persisted) load() })
  load()
}
