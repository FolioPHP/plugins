function initNavigation() {
  const nav = document.getElementById("navigation")
  const groups = [...nav.querySelectorAll("details")]
  const links = [...nav.querySelectorAll("a")]
  const current = nav.querySelector("a[aria-current]")
  const collapse = nav.querySelector("header button")
  let exclusive = false
  let opened = []
  try {
    const stored = JSON.parse(sessionStorage.getItem("folio.branches"))
    if (Array.isArray(stored)) opened = stored
  } catch {}

  function remember() {
    const expanded = groups.filter(group => group.open).map(group => group.dataset.branch)
    collapse.hidden = !expanded.length
    try { sessionStorage.setItem("folio.branches", JSON.stringify(expanded)) } catch {}
  }

  function reveal(node) {
    for (const group of groups) {
      if (node && group.contains(node)) group.open = true
      else if (exclusive) group.open = !!node && group.previousElementSibling === node
    }
  }

  function setExclusive(enabled) {
    if (exclusive === enabled) return
    exclusive = enabled
    if (!enabled) return
    reveal(current)
    remember()
  }

  for (const group of groups) {
    group.open = opened.includes(group.dataset.branch)
    group.addEventListener("toggle", () => {
      if (exclusive && group.open) {
        for (const other of groups) {
          if (!group.contains(other) && !other.contains(group)) other.open = false
        }
      }
      remember()
    })
  }
  collapse.addEventListener("click", () => {
    groups.forEach(group => group.open = false)
    remember()
    nav.querySelector("summary").focus()
  })
  const created = new URLSearchParams(location.search).get("done")
  if (["page", "entry", "template", "type"].includes(created)) reveal(current)
  remember()
  nav.addEventListener("click", event => {
    const link = event.target.closest("a")
    if (!link || event.metaKey || event.ctrlKey || event.shiftKey) return
    reveal(links.find(a => a.href === link.href))
    remember()
  })
  function showCurrent() {
    if (!current || current.closest("details:not([open])") || !current.getClientRects().length) return
    const diff = current.getBoundingClientRect().bottom - nav.getBoundingClientRect().bottom
    if (diff > 0) nav.scrollTop += diff + 8
  }
  window.addEventListener("pageshow", showCurrent)
  document.querySelector("aside header input").addEventListener("change", showCurrent)
  return { setExclusive }
}

function initSearch() {
  const sidebar = document.querySelector("body > aside")
  const browse = sidebar.querySelector("header input")
  const input = sidebar.querySelector("input[type=search]")
  const nav = sidebar.querySelector("nav")
  const results = nav.querySelector(":scope > ul")
  const count = nav.querySelector("output")
  const links = [...nav.querySelectorAll("a")].map(link => {
    const name = link.querySelector("span")?.textContent || link.textContent.trim()
    const branch = link.closest("details")
    const context = branch?.previousElementSibling?.querySelector("span")?.textContent
      || branch?.dataset.label || "Site"
    return { link, context, text: [name, link.title, context].join(" ").toLowerCase() }
  })
  input.parentElement.hidden = false
  function filter() {
    const term = input.value.trim().toLowerCase()
    results.replaceChildren()
    results.hidden = count.hidden = !term
    nav.scrollTop = 0
    if (!term) return
    for (const { link, context, text } of links) {
      if (!text.includes(term)) continue
      const row = document.createElement("li")
      const result = link.cloneNode(true)
      result.querySelectorAll("small").forEach(small => small.remove())
      const detail = document.createElement("small")
      detail.textContent = context
      result.append(detail)
      row.append(result)
      results.append(row)
    }
    const total = results.childElementCount
    count.textContent = total ? total + (total === 1 ? " result" : " results") : "No matching content"
  }
  input.addEventListener("input", filter)
  window.addEventListener("pageshow", () => { if (input.value) filter() })
  sidebar.addEventListener("keydown", event => {
    if (event.target !== input && !results.contains(event.target)) return
    if (event.key === "Enter" && event.target === input && !event.isComposing) results.querySelector("a")?.click()
    if (event.key !== "ArrowDown" && event.key !== "ArrowUp") return
    event.preventDefault()
    const options = [input, ...results.querySelectorAll("a")]
    const offset = event.key === "ArrowDown" ? 1 : -1
    options[(options.indexOf(event.target) + offset + options.length) % options.length].focus()
  })
  document.addEventListener("keydown", event => {
    if (document.querySelector(":popover-open, dialog[open]")) return
    if (event.key === "Escape" && input.value && sidebar.contains(event.target)) {
      event.preventDefault()
      input.value = ""
      filter()
      input.focus()
    } else if (event.key === "Escape" && browse.checked && browse.getClientRects().length) {
      browse.checked = false
      browse.focus()
    }
    if (event.key !== "/" || event.metaKey || event.ctrlKey || event.target.isContentEditable || event.target.matches("input, textarea, select")) return
    event.preventDefault()
    if (browse.getClientRects().length) browse.checked = true
    input.focus()
    input.select()
  })
}
