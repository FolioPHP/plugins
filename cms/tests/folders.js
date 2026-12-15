window.addEventListener("pageshow", () => {
  const result = document.createElement("h1")
  document.querySelector("main").prepend(result)
  function check(condition, message) {
    if (!condition) throw new Error(message)
  }
  try {
    const panel = document.querySelector(".files")
    const title = document.querySelector("main > .title")
    const heading = title.querySelector("h1")
    const rename = title.querySelector(":scope > [popovertarget=gallery]")
    const create = title.querySelector("div [popovertarget=gallery]")
    const gallery = document.getElementById("gallery")
    const grid = panel.querySelector('section[data-gallery=""] > ul')
    const crumbs = document.querySelector('nav[aria-label=Breadcrumb]')
    const back = crumbs.querySelector("a")
    const search = panel.querySelector("input[type=search]")
    const sort = panel.querySelector("[name=sort]")
    const photos = grid.querySelector('[data-gallery="photos"]')
    const visible = () => panel.querySelector("section:not([hidden])")
    check(!photos.hidden && grid.querySelector("li[data-filename]") && visible().dataset.gallery === "", "Expected folders and direct images")
    sort.value = "desc"
    sort.dispatchEvent(new Event("change"))
    check(grid.firstElementChild === photos, "Folder sort order")
    photos.querySelector("strong").click()
    check(photos.hidden && visible().dataset.gallery === "photos" && document.activeElement === back, "Opening a folder")
    check(crumbs.lastElementChild.textContent === "photos" && back.textContent === "Images", "Missing folder breadcrumb")
    check(heading.textContent === "photos" && title.querySelector("small").textContent === "1 image", "Wrong folder heading")
    check(visible().querySelector("h3").hidden && create.hidden && !rename.hidden, "Duplicate folder controls")
    const preview = visible().querySelector("li a").firstElementChild
    check(getComputedStyle(preview).aspectRatio === "1 / 1" || getComputedStyle(preview).aspectRatio === "1", "Expected square previews")
    search.value = "missing"
    search.dispatchEvent(new Event("input"))
    rename.click()
    check(gallery.elements.gallery.value === "photos" && gallery.elements.archive.hidden, "Wrong folder to rename")
    gallery.hidePopover()
    title.querySelector("[popovertarget=upload]").click()
    const upload = document.getElementById("upload")
    check(upload.elements.gallery.value === "photos", "Wrong upload destination")
    upload.hidePopover()
    back.click()
    check(document.activeElement === photos.querySelector("button") && !photos.hidden, "Returning to the folder grid")
    check(crumbs.lastElementChild.textContent === "Images" && back.parentElement.hidden, "Root breadcrumb")
    check(heading.textContent === "Images" && title.querySelector("small").textContent === "2 images", "Library heading did not reset")
    check(rename.hidden && !create.hidden, "Library controls did not reset")
    create.click()
    check(!gallery.elements.gallery.value && !gallery.elements.namedItem("name").value, "New folder reused previous selection")
    gallery.hidePopover()
    const folder = panel.querySelector("[name=folder]")
    folder.value = "empty"
    folder.dispatchEvent(new Event("change"))
    check(crumbs.lastElementChild.textContent === "empty" && heading.textContent === "empty", "Folder selector left a stale heading")
    rename.click()
    check(gallery.elements.gallery.value === "empty" && !gallery.elements.archive.hidden, "Empty folder archive unavailable")
    gallery.hidePopover()
    back.click()
    const transfer = new DataTransfer()
    transfer.items.add(new File(["test"], "test.png", { type: "image/png" }))
    grid.querySelector('[data-gallery="empty"] svg').dispatchEvent(new DragEvent("drop", { bubbles: true, dataTransfer: transfer }))
    check(upload.elements.gallery.value === "empty", "Wrong drop destination")
    upload.hidePopover()
    panel.querySelector("[value=list]").checked = true
    grid.querySelector('[data-gallery="empty"] button').click()
    check(visible().querySelector("button[popovertarget=upload]") && !visible().querySelector("li"), "Missing empty folder")
    back.click()
    search.value = "cover"
    search.dispatchEvent(new Event("input"))
    check(photos.hidden && visible().dataset.gallery === "photos", "Search inside folders")
    check(!visible().querySelector("h3").hidden, "Missing folder label in global search")
    search.value = ""
    search.dispatchEvent(new Event("input"))
    check(!photos.hidden, "Folder list missing after search")
    result.textContent = "Folder checks passed"
    result.dataset.passed = "true"
  } catch (error) {
    result.textContent = error.message
    throw error
  }
}, { once: true })
