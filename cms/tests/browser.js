window.addEventListener("load", () => {
  const check = (condition, message) => {
    if (!condition) throw new Error(message)
  }
  const input = (field, value) => {
    field.value = value
    field.dispatchEvent(new Event("input", { bubbles: true }))
  }
  const result = document.createElement("h1")
  document.querySelector("main").prepend(result)
  try {
    const heading = document.querySelector(".title > h1")
    const original = document.querySelector('style[data-style][media="all"]')?.dataset.style
    const sample = document.createElement("style")
    sample.dataset.style = "test-only"
    sample.media = "not all"
    sample.textContent = "h1 { font-size: 51px; }"
    document.head.append(sample)
    applyPanelStyle("default")
    const size = getComputedStyle(heading).fontSize
    applyPanelStyle("test-only")
    check(getComputedStyle(heading).fontSize === "51px", "Style did not override the panel")
    check(applyPanelStyle("missing!") === "default" && getComputedStyle(heading).fontSize === size, "Style did not reset")
    sample.remove()
    applyPanelStyle(original)

    const search = document.querySelector("aside input[type=search]")
    input(search, "fonts")
    check(document.querySelector("#navigation > ul a")?.href.includes("target=fonts"), "Missing font library")
    search.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true }))
    check(search.value === "", "Escape did not clear sidebar search")
    const assets = document.getElementById("assets")
    document.querySelector("button[popovertarget=assets]").click()
    check(assets.matches(":popover-open") && assets.offsetHeight <= assets.firstElementChild.offsetHeight * 3,
      "Asset shortcuts did not open together")
    assets.hidePopover()
    input(search, "roses")
    check(document.querySelector("#navigation > ul a")?.href.includes("roses"), "Nested page search failed")
    input(search, "")

    const editor = document.getElementById("editor")
    const json = editor.querySelector("textarea.json")
    const title = editor.querySelector("fieldset textarea:not([name])")
    const discard = document.querySelector("[data-discard]")
    check(title.value === "Floral" && json.hidden, "Missing JSON editor")
    input(title, "Abstract")
    check(JSON.parse(json.value).title === "Abstract", "JSON source out of sync")
    check(editor.hasAttribute("data-dirty") && !discard.hidden, "Edit went unnoticed")

    const upload = document.getElementById("upload")
    const submit = () => upload.dispatchEvent(new Event("submit", { cancelable: true }))
    window.alert = () => {}
    check(!submit(), "Upload allowed while editing")
    input(title, "Floral")
    check(!editor.hasAttribute("data-dirty") && discard.hidden && submit(), "Undo did not restore clean state")

    const boxes = editor.querySelectorAll(".richtext")
    const area = boxes[0].querySelector("[contenteditable]")
    const source = boxes[0].previousElementSibling.querySelector("textarea")
    const selection = getSelection()
    check(boxes.length === 2 && source.hidden && !boxes[0].hidden, "Missing content editors or formatted metadata")
    check(boxes[1].querySelector("em").textContent === "Roses", "Stored markup lost")
    area.focus()
    selection.selectAllChildren(area)
    const bold = boxes[0].querySelector("[value=bold]")
    bold.click()
    check(area.querySelector("b, strong") && new FormData(editor).get(source.name) === area.innerHTML, "Bold did not sync")
    bold.click()
    check(!editor.hasAttribute("data-dirty") && source.value === "Floral & green", "Original source changed")
    selection.selectAllChildren(area)
    area.dispatchEvent(new KeyboardEvent("keydown", { key: "Tab" }))
    const italic = boxes[0].querySelector("[value=italic]")
    italic.focus()
    italic.click()
    check(area.querySelector("i, em")?.textContent === "Floral & green", "Keyboard selection lost")
    italic.click()
    selection.selectAllChildren(area)
    const prompt = window.prompt
    window.prompt = () => "/work"
    const link = boxes[0].querySelector("[value=createLink]")
    link.click()
    check(area.querySelector("a")?.getAttribute("href") === "/work", "Link did not apply")
    selection.collapse(area.querySelector("a").firstChild, 1)
    window.prompt = () => ""
    link.click()
    window.prompt = prompt
    check(!area.querySelector("a"), "Link did not clear")
    selection.collapse(area.firstChild, 3)
    area.dispatchEvent(new InputEvent("beforeinput", { inputType: "insertParagraph", cancelable: true }))
    check(source.value.startsWith("Flo<br>ral"), "Line break lost")
    const paste = new Event("paste", { cancelable: true })
    paste.clipboardData = { getData: () => "<b>plain</b>\nnext" }
    area.dispatchEvent(paste)
    check(source.value.includes("&lt;b&gt;plain&lt;/b&gt;<br>next"), "Paste kept markup or lost line break")
    check(boxes[1].querySelector("em").textContent === "Roses", "Changed a different editor")
    area.textContent = "Floral & green"
    area.dispatchEvent(new Event("input", { bubbles: true }))
    document.querySelector('[data-gallery] button[popovertarget=image]').click()
    check(document.querySelector('#image input[name=file]').value === "icon.svg", "Wrong image selected")

    result.textContent = "Browser checks passed"
    result.dataset.passed = "true"
  } catch (error) {
    result.textContent = error.message
    throw error
  }
})
