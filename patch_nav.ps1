$path = 'C:\xampp\htdocs\test\beluga\public\assets\css\apple.css'
$c = [System.IO.File]::ReadAllText($path)

# 1) Enforce overflow visible + disable ribbon overlap by pushing ribbon and reserving space
$old = @"
.apple-nav-wrapper {
  position: relative;
  z-index: 1;
  width: 100%;
  background: rgba(251, 251, 253, 0.94);
  backdrop-filter: blur(20px) saturate(180%);
  -webkit-backdrop-filter: blur(20px) saturate(180%);
  padding: 10px 16px 8px;
  border-bottom: 1px solid rgba(0, 0, 0, 0.05);
}
"@

$new = @"
.apple-nav-wrapper {
  position: relative;
  z-index: 1;
  width: 100%;
  background: rgba(251, 251, 253, 0.94);
  backdrop-filter: blur(20px) saturate(180%);
  -webkit-backdrop-filter: blur(20px) saturate(180%);
  padding: 10px 16px 8px;
  border-bottom: 1px solid rgba(0, 0, 0, 0.05);
  overflow: visible;
}

/* Reserve space for open dropdown so ribbon is pushed down (no overlap) */
.apple-nav-wrapper.has-open-category-dropdown {
  padding-bottom: calc(8px + var(--category-dropdown-space, 0px)) !important;
  transition: padding-bottom 220ms cubic-bezier(.2,.75,.25,1);
}
.apple-nav-wrapper.has-open-category-dropdown .apple-category-ribbon {
  margin-top: 0 !important;
}
"@

if ($c.Contains($old)) {
  $c = $c.Replace($old, $new)
  Write-Output "PATCH 1: nav-wrapper patched OK"
}
else {
  Write-Output "PATCH 1: nav-wrapper pattern NOT FOUND"
}

# 2) Make the menu compact pill, not full-width
$menuStart = $c.IndexOf('.apple-search-dropdown-menu {')
$menuEnd = $c.IndexOf('}', $menuStart)
if ($menuStart -ge 0 -and $menuEnd -gt $menuStart) {
  $existing = $c.Substring($menuStart, $menuEnd - $menuStart + 1)
  $replaceMenu = @"
.apple-search-dropdown-menu {
  position: absolute !important;
  top: calc(100% + 8px) !important;
  left: var(--dropdown-menu-left, 0px) !important;
  width: min(320px, var(--dropdown-menu-width, 320px)) !important;
  min-width: min(260px, calc(100vw - 32px)) !important;
  max-width: min(320px, calc(100vw - 32px)) !important;
  padding: 6px !important;
  background: rgba(255, 255, 255, .96) !important;
  background-image: none !important;
  -webkit-backdrop-filter: blur(24px) saturate(180%) !important;
  backdrop-filter: blur(24px) saturate(180%) !important;
  border: 1px solid rgba(15, 23, 42, .06) !important;
  border-radius: 16px !important;
  box-shadow: 0 20px 60px rgba(15,23,42,.18), 0 4px 16px rgba(15,23,42,.08), inset 0 1px 0 rgba(255,255,255,.9) !important;
  opacity: 0 !important;
  transform: translateY(-8px) scale(.96) !important;
  pointer-events: none !important;
  transition: opacity 180ms cubic-bezier(.4, 0, .2, 1), transform 220ms cubic-bezier(.34,1.56,.64,1) !important;
  z-index: 20 !important;
  max-height: min(420px, calc(100vh - 200px)) !important;
  overflow-y: auto !important;
  scrollbar-width: thin;
}
"@
  $c = $c.Replace($existing, $replaceMenu)
  Write-Output "PATCH 2: menu patched OK"
}
else {
  Write-Output "PATCH 2: menu pattern NOT FOUND"
}

[System.IO.File]::WriteAllText($path, $c)
Write-Output "DONE"
