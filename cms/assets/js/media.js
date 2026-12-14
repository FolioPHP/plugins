function initMedia() {
  const panel = document.querySelector(".files")
  if (!panel) return
  const folder = panel.querySelector("[name=folder]")
  const upload = document.getElementById("upload")
  const selected = () => folder && folder.value !== "*" ? folder.value : ""
  const setFolder = group => {
    if (upload.elements.gallery) upload.elements.gallery.value = group?.dataset.gallery ?? selected()
  }
  for (const button of document.querySelectorAll("main [popovertarget]")) {
    const target = button.getAttribute("popovertarget")
    if (!["upload", "image", "gallery"].includes(target)) continue
    const group = button.closest("[data-gallery]")
    button.hidden = false
    button.addEventListener("click", () => {
      if (target === "upload") return setFolder(group)
      const form = document.getElementById(target)
      const fields = form.elements
      const gallery = group?.dataset.gallery || ""
      fields.gallery.value = gallery
      if (target === "gallery") {
        const label = gallery ? "Edit gallery" : "New gallery"
        form.setAttribute("aria-label", label)
        form.querySelector("h2").textContent = label
        form.querySelector("[type=submit]").textContent = gallery ? "Rename gallery" : "Create gallery"
        form.querySelector(".references").hidden = !gallery
        fields.namedItem("name").value = gallery
        fields.archive.hidden = !gallery || !!group.querySelector("li")
      } else {
        const row = button.closest("li")
        const { filename, alt } = row.dataset
        const cover = row.hasAttribute("data-cover")
        const ext = filename.slice(filename.lastIndexOf(".")).toLowerCase()
        const replace = form.querySelector("input[type=file]")
        replace.value = ""
        replace.setCustomValidity("")
        replace.accept = [".jpg", ".jpeg"].includes(ext) ? ".jpg,.jpeg" : ext
        replace.required = cover
        replace.disabled = replace.parentElement.hidden = form.querySelector(".backup").hidden = ext === ".svg"
        replace.previousElementSibling.textContent = "Replace " + filename + (cover ? "" : " (optional)")
        fields.file.value = filename
        fields.namedItem("name").readOnly = cover
        if (fields.destination) fields.destination.disabled = cover
        fields.namedItem("name").value = filename.slice(0, filename.lastIndexOf("."))
        if (fields.destination) fields.destination.value = gallery
        fields.alt.parentElement.hidden = fields.alt.disabled = alt === undefined
        fields.alt.value = alt || ""
        fields.archive.hidden = cover
      }
    })
  }
  for (const form of document.querySelectorAll("#gallery, #image, #upload")) {
    form.addEventListener("submit", event => {
      if (document.querySelector("#editor[data-dirty]")) {
        event.preventDefault()
        alert("Save or discard field changes before managing images.")
      } else if (event.submitter?.name === "archive") {
        const name = form.elements.file?.value || form.elements.gallery.value
        if (!confirm("Archive “" + name + "”? You can recover it from storage/cms/revisions.")) event.preventDefault()
      }
    })
  }
  setupDrop(panel, (files, group) => {
    setFolder(group)
    const input = upload.querySelector("input[type=file]")
    input.files = files
    input.dispatchEvent(new Event("change"))
    upload.showPopover()
  })
}

function initUploads() {
  for (const input of document.querySelectorAll("input[type=file]")) {
    const label = input.parentElement
    const output = document.createElement("output")
    label.after(output)
    function review() {
      const files = Array.from(input.files)
      const limit = input.multiple ? 12 : 1
      const error = files.length > limit ? (input.multiple ? "Select up to 12 images." : "Choose one image.") : ""
      input.setCustomValidity(error)
      output.textContent = error || (files.length > 1 ? files.map(file => file.name).join(", ") : "")
    }
    input.addEventListener("change", review)
    setupDrop(label, files => {
      input.files = files
      review()
    })
  }
}

function setupDrop(zone, receive) {
  let target
  function clear() {
    target?.classList.remove("dropping")
    target = null
  }
  zone.addEventListener("dragover", event => {
    if (!event.dataTransfer.types.includes("Files")) return
    event.preventDefault()
    const next = event.target.closest("[data-gallery]") || zone
    if (next === target) return
    clear()
    target = next
    target.classList.add("dropping")
  })
  zone.addEventListener("dragleave", event => {
    if (!zone.contains(event.relatedTarget)) clear()
  })
  zone.addEventListener("drop", event => {
    event.preventDefault()
    const files = event.dataTransfer.files
    if (files.length) receive(files, target || zone)
    clear()
  })
}
