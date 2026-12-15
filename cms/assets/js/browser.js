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
    const tiles = Array.from(list?.children || [])
    const entries = tiles.filter(tile => !tile.hasAttribute("data-gallery"))
    const folders = tiles.filter(tile => tile.hasAttribute("data-gallery"))
    return { group, list, entries, folders }
  })
  const total = groups.reduce((sum, item) => sum + item.entries.length, 0)
  const search = tools.querySelector("input[type=search]")
  const size = tools.querySelector("input[type=range]")
  const sort = tools.querySelector("[name=sort]")
  const folder = tools.querySelector("[name=folder]")
  const folders = groups.find(({ folders }) => folders.length)?.folders
  const back = folders && document.querySelector(".toolbar nav[aria-label=Breadcrumb] > span > a")
  const heading = folders && document.querySelector("main > .title")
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

  function changeFolder() {
    if (back) {
      const current = groups.find(({ group }) => group.dataset.gallery === folder.value)
      const name = current ? folder.selectedOptions[0].textContent : back.textContent
      const images = current ? current.entries.length : total
      const editing = !!current?.group.dataset.gallery
      back.parentElement.hidden = !current
      back.parentElement.nextElementSibling.textContent = name
      heading.querySelector("h1").textContent = name
      heading.querySelector("small").textContent = images + (images === 1 ? " image" : " images")
      heading.querySelector(":scope > [popovertarget=gallery]").hidden = !editing
      heading.querySelector("div [popovertarget=gallery]").hidden = editing
      for (const { group } of groups) {
        const label = group.querySelector("h3")
        if (label) label.hidden = group === current?.group
      }
    }
    filter()
  }

  function filter() {
    const term = search.value.toLowerCase().trim()
    const selected = folder?.value ?? "*"
    const overview = folders && selected === "*" && !term
    if (folders) {
      for (const tile of folders) tile.hidden = !overview
    }
    let visible = 0
    for (const { group, entries } of groups) {
      const gallery = group.dataset.gallery || ""
      const included = overview ? !gallery : selected === "*" || selected === gallery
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
    count.textContent = term || (!back && selected !== "*") ? visible + " of " + total : ""
  }

  function order() {
    const key = sort.value
    const direction = key === "desc" ? -1 : 1
    const byName = (a, b) => direction * collator.compare(title(a), title(b))
    for (const { list, entries, folders } of groups) {
      if (!list) continue
      const sorted = [...entries]
      if (key === "asc" || key === "desc") sorted.sort(byName)
      else if (key !== "order") sorted.sort((a, b) => b.dataset[key] - a.dataset[key])
      list.replaceChildren(...folders.sort(byName), ...sorted)
    }
  }

  function resize() {
    section.style.setProperty("--tile", size.value + "px")
  }

  if (back) {
    for (const tile of folders) {
      tile.querySelector("button").addEventListener("click", () => {
        folder.value = tile.dataset.gallery
        changeFolder()
        back.focus()
      })
    }
    back.addEventListener("click", event => {
      if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return
      event.preventDefault()
      const previous = folders.find(tile => tile.dataset.gallery === folder.value)
      folder.value = "*"
      search.value = ""
      changeFolder()
      if (previous) previous.querySelector("button").focus()
      else folder.focus()
    })
  }
  tools.querySelectorAll("[hidden]").forEach(control => control.hidden = false)
  size.addEventListener("input", resize)
  sort.addEventListener("change", order)
  folder?.addEventListener("change", changeFolder)
  search.addEventListener("input", filter)
  search.addEventListener("keydown", event => {
    if (event.key === "Enter") section.querySelector("ul:not([hidden]) > li:not([hidden]) > a")?.click()
  })
  function refresh() {
    changeFolder()
    resize()
    order()
  }
  refresh()
  window.addEventListener("pageshow", event => { if (event.persisted) refresh() })
}
