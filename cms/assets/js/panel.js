if (document.getElementById("navigation")) {
  initPreferences(initNavigation())
  initSearch()
  initEditor()
  initCreation()
  initThumbnails()
  initPreview()
  initBrowser()
  initMedia()
  initUploads()
} else {
  initPreferences()
}
