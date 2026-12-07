$path = 'C:\xampp\htdocs\test\beluga\public\assets\css\apple.css'
$c = [System.IO.File]::ReadAllText($path)

$old = ".apple-nav-wrapper {`r`n  position: relative;`r`n  z-index: 1;`r`n  width: 100%;"
$new = ".apple-nav-wrapper {`r`n  position: relative;`r`n  z-index: 1;`r`n  width: 100%;"

if ($c.Contains($old)) {
  # Append override rules right after the base .apple-nav-wrapper block
  $blockStart = $c.IndexOf('.apple-nav-wrapper {')
  $blockEnd = $c.IndexOf('}', $blockStart)
  $override = @"

/* Dropdown open: reserve bottom space so category ribbon is pushed down */
.apple-nav-wrapper.has-open-category-dropdown {
  padding-bottom: calc(8px + var(--category-dropdown-space, 0px)) !important;
  transition: padding-bottom 220ms cubic-bezier(.2,.75,.25,1);
}
.apple-nav-wrapper.has-open-category-dropdown .apple-category-ribbon {
  margin-top: 0 !important;
  position: relative;
  z-index: 0;
}
.apple-nav-wrapper { overflow: visible; }
"@
  $c = $c.Insert($blockEnd + 1, $override)
  [System.IO.File]::WriteAllText($path, $c)
  Write-Output "APPENDED override after .apple-nav-wrapper base"
}
else {
  Write-Output "Still not found - dumping first 200 chars of nav-wrapper"
  $idx = $c.IndexOf('.apple-nav-wrapper {')
  if ($idx -ge 0) { Write-Output $c.Substring($idx, 120) }
}
