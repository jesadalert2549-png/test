$path = 'C:\xampp\htdocs\test\beluga\public\assets\css\apple.css'
$c = [System.IO.File]::ReadAllText($path)

# Replace the earlier appended override block with a fixed, reliable one.
$old = @"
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

$new = @"
/* =========================================================
   Category dropdown: never overlap the ribbon
   ========================================================= */
.apple-nav-wrapper { overflow: visible !important; }
.apple-nav-wrapper .apple-category-ribbon {
  position: relative;
  z-index: 1;
  margin-top: 8px;
  transition: margin-top 200ms cubic-bezier(.2,.75,.25,1);
}
.apple-nav-wrapper.has-open-category-dropdown .apple-category-ribbon {
  margin-top: calc(8px + var(--category-dropdown-space, 0px)) !important;
}
.apple-search-dropdown-wrap { position: relative; z-index: 30 !important; }
.apple-search-dropdown-menu { z-index: 40 !important; }
"@

if ($c.Contains($old)) {
  $c = $c.Replace($old, $new)
  [System.IO.File]::WriteAllText($path, $c)
  Write-Output "REPLACED OK"
}
else {
  Write-Output "PATTERN NOT FOUND - appending new block at end"
  $c += "`r`n" + $new
  [System.IO.File]::WriteAllText($path, $c)
  Write-Output "APPENDED"
}
