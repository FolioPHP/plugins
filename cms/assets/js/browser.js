function initThumbnails() {
  for (const image of document.querySelectorAll(".files img, .collection img")) {
    function fallback() {
      const note = document.createElement("span")
      note.className = "unavailable"
      note.textContent = "Preview unavailable"
      image.replaceWith(note)
    }
    if (image.complete && !image.naturalWidth) fallback()
    else image.addEventListener("error", fallback, { once: true })
  }
}

function initPreview() {
  const dialog = document.querySelector("dialog")
  if (!dialog) return
  const image = dialog.querySelector("img")
  const caption = dialog.querySelector("span")
  const zoom = dialog.querySelector("[value=zoom]")
  const original = dialog.querySelector("a")
  const error = dialog.querySelector("p")
  image.addEventListener("error", () => {
    error.hidden = false
    image.hidden = true
    zoom.disabled = true
  })
  let links, index
  function toggleZoom() {
    const active = zoom.ariaPressed !== "true"
    zoom.ariaPressed = String(active)
    if (active) {
      const frame = image.parentElement
      frame.scrollTo((image.width - frame.clientWidth) / 2, (image.height - frame.clientHeight) / 2)
    }
  }
  function show(step) {
    index = (index + step + links.length) % links.length
    const link = links[index]
    const { filename, alt } = link.parentElement.dataset
    image.alt = alt || filename
    zoom.ariaPressed = "false"
    error.hidden = true
    zoom.disabled = false
    image.hidden = false
    original.href = link.href
    image.src = link.href
    caption.textContent = filename + "  ·  " + link.querySelector("small").textContent + "  ·  " + (index + 1) + " / " + links.length
  }
  document.querySelector(".files")?.addEventListener("click", event => {
    const link = event.target.closest("li > a")
    if (!link || event.metaKey || event.ctrlKey || event.shiftKey) return
    event.preventDefault()
    links = [...link.closest("ul").querySelectorAll("li:not([hidden]) > a")]
    index = links.indexOf(link)
    dialog.querySelectorAll('button[value="1"], button[value="-1"]').forEach(button => button.hidden = links.length < 2)
    show(0)
    dialog.showModal()
  })
  dialog.addEventListener("click", event => {
    const button = event.target.closest("button")
    if (button?.value === "close" || event.target === dialog) dialog.close()
    else if (button === zoom || event.target === image) toggleZoom()
    else if (button) show(Number(button.value))
  })
  dialog.addEventListener("keydown", event => {
    if (zoom.ariaPressed === "true") return
    if (event.key === "ArrowLeft") show(-1)
    if (event.key === "ArrowRight") show(1)
  })
}

// Collections and image folders use the same controls. Sort within each folder.
function initBrowser() {
  const tools = document.querySelector(".browser-tools")
  if (!tools) return
  const section = tools.parentElement
  const groups = [...section.querySelectorAll(":scope > ul, :scope > [data-gallery]")].map(group => {
    const list = group.matches("ul") ? group : group.querySelector("ul")
    return { group, list, entries: [...(list?.children || [])] }
  })
  const total = groups.reduce((sum, item) => sum + item.entries.length, 0)
  const search = tools.querySelector("input[type=search]")
  const size = tools.querySelector("input[type=range]")
  const sort = tools.querySelector("[name=sort]")
  const folder = tools.querySelector("[name=folder]")
  const count = tools.querySelector("output")
  const empty = section.querySelector(":scope > p")
  const views = tools.querySelector("fieldset")
  const prefix = section.matches(".collection") ? "" : section.closest(".workspace") ? "editor." : "images."
  if (preference(prefix + "view") === "list") views.querySelector("[value=list]").checked = true
  size.value = preference(prefix + "size", size.value)
  views.addEventListener("change", event => savePreference(prefix + "view", event.target.value))
  size.addEventListener("change", () => savePreference(prefix + "size", size.value))
  const title = entry => entry.querySelector("strong").textContent
  const collator = new Intl.Collator(undefined, { numeric: true, sensitivity: "base" })

  function filter() {
    const term = search.value.toLowerCase().trim()
    let visible = 0
    for (const { group, entries } of groups) {
      const gallery = group.dataset.gallery || ""
      const included = !folder || folder.value === "*" || folder.value === gallery
      const matchesGroup = gallery.toLowerCase().includes(term)
      let matches = 0
      for (const entry of entries) {
        const text = title(entry) + " " + (entry.dataset.alt || "")
        entry.hidden = !included || !(matchesGroup || text.toLowerCase().includes(term))
        if (!entry.hidden) matches++
      }
      group.hidden = !included || (!matchesGroup && !matches)
      visible += matches
    }
    empty.hidden = groups.some(({ group }) => !group.hidden)
    count.textContent = term || (folder && folder.value !== "*") ? visible + " of " + total : ""
  }

  function order() {
    const key = sort.value
    for (const { list, entries } of groups) {
      if (!list) continue
      const sorted = [...entries]
      if (key === "asc" || key === "desc") {
        const direction = key === "asc" ? 1 : -1
        sorted.sort((a, b) => direction * collator.compare(title(a), title(b)))
      } else if (key !== "order") sorted.sort((a, b) => b.dataset[key] - a.dataset[key])
      list.replaceChildren(...sorted)
    }
  }

  function resize() {
    section.style.setProperty("--tile", size.value + "px")
  }

  tools.querySelectorAll("[hidden]").forEach(control => control.hidden = false)
  size.addEventListener("input", resize)
  sort.addEventListener("change", order)
  folder?.addEventListener("change", filter)
  search.addEventListener("input", filter)
  search.addEventListener("keydown", event => {
    if (event.key === "Enter") section.querySelector("ul:not([hidden]) > li:not([hidden]) > a")?.click()
  })
  window.addEventListener("pageshow", () => {
    filter()
    resize()
    order()
  })
}
