// The textarea remains the submitted value and the fallback without editing commands.
function setupRichText(root) {
  if (!document.execCommand || !document.queryCommandSupported?.("bold")) return
  const textarea = root.previousElementSibling.querySelector("textarea")
  const [tools, editor, error] = root.children
  const selection = window.getSelection()
  const original = textarea.value
  const initial = editor.innerHTML
  textarea.hidden = true
  root.hidden = false
  editor.style.setProperty("--rows", textarea.rows)
  editor.ariaRequired = String(textarea.required)
  textarea.addEventListener("invalid", event => {
    event.preventDefault()
    error.hidden = false
    editor.ariaInvalid = "true"
    editor.focus()
  })
  editor.addEventListener("input", () => {
    error.hidden = true
    editor.removeAttribute("aria-invalid")
    // WebKit uses newlines in pre-wrapped text. A second trailing break holds the caret.
    const html = editor.innerHTML
    textarea.value = html === initial ? original : html.replaceAll("\n", "<br>").replace(/<br><br>$/, "<br>")
    if (!editor.textContent.trim() && html !== initial) textarea.value = ""
  })

  // Browser editing commands keep the selection and native undo history together.
  function command(name, value) {
    document.execCommand(name, false, value)
    // Some browsers omit input for formatting commands.
    editor.dispatchEvent(new Event("input", { bubbles: true }))
  }
  function link() {
    if (!editor.contains(selection.anchorNode) || !editor.contains(selection.focusNode)) return
    const anchor = selection.anchorNode.parentElement?.closest("a")
    if (anchor) selection.selectAllChildren(anchor)
    if (selection.isCollapsed) return alert("Select text to link first.")
    const url = prompt("Link URL (clear to remove)", anchor?.getAttribute("href") || "")
    if (url === null) return
    const href = url.trim()
    if (!href) return command("unlink")
    if (!/^(https?:\/\/|mailto:|\/(?!\/)|#)[^\s\p{C}\\]*$/iu.test(href)) {
      return alert("Use an http, https or mailto link, a path starting with / or a #fragment.")
    }
    command("createLink", href)
  }
  let range
  tools.addEventListener("mousedown", event => event.preventDefault())
  tools.addEventListener("click", event => {
    const button = event.target.closest("button")
    if (!button) return
    if (document.activeElement !== editor) {
      editor.focus()
      if (range) {
        selection.removeAllRanges()
        selection.addRange(range)
      }
    }
    if (button.value === "createLink") link()
    else command(button.value)
  })
  editor.addEventListener("keydown", event => {
    if (event.key === "Tab" && selection.rangeCount) range = selection.getRangeAt(0).cloneRange()
    if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === "k") {
      event.preventDefault()
      link()
    }
  })
  editor.addEventListener("beforeinput", event => {
    if (event.inputType !== "insertParagraph") return
    event.preventDefault()
    command("insertLineBreak")
  })
  editor.addEventListener("drop", event => event.preventDefault())
  editor.addEventListener("paste", event => {
    event.preventDefault()
    const text = document.createElement("span")
    text.textContent = event.clipboardData.getData("text/plain")
    command("insertHTML", text.innerHTML.replace(/\r\n?|\n/g, "<br>"))
  })
}

// Keep the named JSON textarea as the only submitted value.
function setupObject(textarea) {
  function read() {
    try {
      const value = JSON.parse(textarea.value)
      if (!value || Array.isArray(value) || typeof value !== "object") return
      const pairs = Object.entries(value)
      if (pairs.length && pairs.every(([, item]) => typeof item === "string")) return pairs
    } catch {}
  }
  if (!read()) return
  const label = textarea.parentElement
  const fields = document.createElement("fieldset")
  const button = document.createElement("button")
  button.type = "button"
  button.textContent = "JSON"
  label.after(button, fields)
  fields.ariaLabel = label.querySelector("span").title

  function build() {
    const pairs = read()
    if (!pairs) return
    const original = textarea.value
    fields.replaceChildren()
    const inputs = pairs.map(([key, value]) => {
      const part = document.createElement("label")
      const input = document.createElement("textarea")
      input.rows = value.length > 75 ? 3 : 1
      input.value = value
      const name = key === "desc" ? "Description" : key.replaceAll("_", " ")
      part.append(name.charAt(0).toUpperCase() + name.slice(1), input)
      fields.append(part)
      return [key, input]
    })
    fields.oninput = () => {
      const data = Object.fromEntries(inputs.map(([key, input]) => [key, input.value]))
      textarea.value = pairs.every(([key, value]) => data[key] === value)
        ? original : JSON.stringify(data, null, 4)
    }
    textarea.hidden = true
    fields.hidden = false
    button.ariaPressed = "false"
  }
  build()
  button.addEventListener("click", () => {
    if (textarea.hidden) {
      fields.hidden = true
      textarea.hidden = false
      button.ariaPressed = "true"
      textarea.focus()
    } else {
      build()
      fields.querySelector("textarea").focus()
    }
  })
  textarea.addEventListener("input", () => button.disabled = !read())
}

function initCover(input) {
  const status = document.getElementById("cover-status")
  const { total, covered, matches } = JSON.parse(status.dataset.counts)
  function update() {
    const value = input.value.trim()
    const name = value.replace(/^\d+_/, "")
    let error = ""
    if (value && !name) error = "Add a name after the ordering prefix."
    else if (/[^a-zA-Z0-9_-]/.test(value)) error = "Use letters, numbers, hyphens or underscores without a file extension."
    input.setCustomValidity(error)
    const match = name && Object.hasOwn(matches, name) ? matches[name] : null
    const count = match?.count ?? 0
    const lost = covered - (match?.retained ?? 0)
    const messages = []
    if (name && total) messages.push(`${count} of ${total} ${total === 1 ? "entry matches" : "entries match"}.`)
    if (lost) {
      messages.push(lost === 1 ? "1 entry will lose its designated cover." : `${lost} entries will lose their designated covers.`)
      messages.push("Existing files will stay in place.")
    } else if (name && count < total) {
      messages.push("Unmatched entries use the first available image.")
    }
    status.classList.toggle("warning", !!error || lost > 0 || (!!name && count < total))
    status.textContent = error || messages.join(" ")
  }
  input.addEventListener("input", update)
  window.addEventListener("pageshow", update)
  update()
}

function initSiteSettings(form) {
  const languages = form.querySelector(".languages")
  const rows = languages.querySelectorAll("div")
  const dev = form.querySelector("[name=dev_mode][type=checkbox]")
  function confirm(input, needed) {
    input.closest("label").hidden = !needed
    input.required = needed
    if (!needed) input.checked = false
  }
  function refresh(event) {
    let changed = languages.dataset.default !== form.elements.default_lang.value
    for (const row of rows) {
      const radio = row.querySelector("[type=radio]")
      const enabled = row.querySelector("[type=checkbox]")
      if (event?.target === radio) enabled.checked = true
      enabled.setCustomValidity(radio.checked && !enabled.checked ? "Choose another default language first." : "")
      row.querySelector("code").textContent = radio.checked ? "/" : "/" + radio.value
      if (!enabled.checked) changed = true
    }
    confirm(form.elements.confirm_languages, changed)
    confirm(form.elements.confirm_disable, !dev.checked)
  }
  form.addEventListener("input", refresh)
  window.addEventListener("pageshow", refresh)
  refresh()
}

function initEditor() {
  const form = document.getElementById("editor")
  if (!form) return
  if (form.classList.contains("site-settings")) initSiteSettings(form)
  if (form.elements.cover) initCover(form.elements.cover)
  form.querySelectorAll("textarea.json").forEach(setupObject)
  form.querySelectorAll(".richtext").forEach(setupRichText)
  const output = document.querySelector("output[form=editor]")
  const discard = document.querySelector("[data-discard]")
  const inputs = [...form.elements].filter(input => input.name && input.type !== "hidden")
  const value = input => ["checkbox", "radio"].includes(input.type) ? input.checked : input.value
  const original = new Map(inputs.map(input => [input, value(input)]))
  const invalid = !!document.querySelector("main > [data-editor-error]")
  const warn = event => {
    event.preventDefault()
    event.returnValue = true
  }
  const update = () => {
    let dirty = invalid
    for (const input of inputs) {
      const changed = value(input) !== original.get(input)
      input.closest("label").classList.toggle("changed", changed)
      if (changed) dirty = true
    }
    form.toggleAttribute("data-dirty", dirty)
    discard.hidden = !dirty
    const status = dirty ? "Unsaved changes" : ""
    if (output.textContent !== status) output.textContent = status
    window[dirty ? "addEventListener" : "removeEventListener"]("beforeunload", warn)
    if (dirty) document.querySelector("main > [role=status]")?.remove()
  }
  update()
  form.addEventListener("input", update)
  form.addEventListener("submit", () => window.removeEventListener("beforeunload", warn))
  discard.addEventListener("click", () => window.removeEventListener("beforeunload", warn))
  window.addEventListener("pageshow", update)
  document.addEventListener("keydown", event => {
    if (!(event.metaKey || event.ctrlKey) || event.key.toLowerCase() !== "s") return
    event.preventDefault()
    if (!document.querySelector(":popover-open, dialog[open]")) form.requestSubmit()
  })
}

function initCreation() {
  const parent = document.querySelector("#page select[name=parent]")
  for (const button of document.querySelectorAll("button[popovertarget=page]")) {
    button.hidden = false
    button.addEventListener("click", () => { parent.value = button.dataset.parent || "" })
  }
  for (const form of document.querySelectorAll("form[popover]")) {
    form.addEventListener("submit", event => {
      if (document.querySelector("#editor[data-dirty]")) {
        event.preventDefault()
        alert("Save or discard your changes first.")
      } else if (event.submitter?.name === "archive") {
        const name = form.elements.file?.value || form.elements.gallery.value
        if (!confirm("Archive “" + name + "”? You can recover it from storage/cms/revisions.")) event.preventDefault()
      }
    })
    form.addEventListener("toggle", () => {
      if (form.matches(":popover-open")) {
        const first = form.querySelector("label input:not([type=file]), label select, label textarea")
        const field = first || form.querySelector("input[type=file]")
        field?.focus()
      }
    })
    const upload = form.id === "upload" && new URLSearchParams(location.search).has("upload")
    if (form.querySelector("[role=alert]") || upload) form.showPopover()
    const { title, slug } = form.elements
    if (!title || !slug) continue
    let edited = !!slug.value
    slug.addEventListener("input", () => edited = !!slug.value)
    title.addEventListener("input", () => {
      if (edited) return
      slug.value = title.value.normalize("NFKD").toLowerCase().replace(/\p{M}/gu, "")
        .replace(/ß/g, "ss").replace(/[^a-z0-9]+/g, "-").slice(0, 80).replace(/^-|-$/g, "")
    })
  }
}
