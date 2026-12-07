$path = 'C:\xampp\htdocs\test\beluga\public\assets\js\beluga.js'
$c = [System.IO.File]::ReadAllText($path)

$old = @"
      // Push the ribbon down so the menu never overlaps it.
      // Measure the ribbon's natural top by temporarily removing the current offset.
      window.requestAnimationFrame(function () {
        if (!dropdown.classList.contains('is-open')) return;
        var previousSpace = parseFloat(nav.style.getPropertyValue('--category-dropdown-space')) || 0;
        nav.style.setProperty('--category-dropdown-space', '0px');
        // Force reflow so the ribbon returns to its natural position.
        void ribbon.offsetHeight;
        var naturalRibbonTop = ribbon.getBoundingClientRect().top;
        var menuRect = menu.getBoundingClientRect();
        var neededSpace = Math.max(0, Math.ceil(menuRect.bottom + 12 - naturalRibbonTop));
        nav.style.setProperty('--category-dropdown-space', (neededSpace || previousSpace) + 'px');
      });
"@

$new = @"
      // Push the ribbon down so the menu never overlaps it.
      window.requestAnimationFrame(function () {
        if (!dropdown.classList.contains('is-open')) return;
        var menuRect = menu.getBoundingClientRect();
        // Ribbon's natural top = its current top minus whatever offset we already applied.
        var currentSpace = parseFloat(nav.style.getPropertyValue('--category-dropdown-space')) || 0;
        var ribbonRect = ribbon.getBoundingClientRect();
        var naturalRibbonTop = ribbonRect.top - currentSpace;
        var neededSpace = Math.max(0, Math.ceil(menuRect.bottom + 12 - naturalRibbonTop));
        nav.style.setProperty('--category-dropdown-space', neededSpace + 'px');
      });
"@

if ($c.Contains($old)) {
  $c = $c.Replace($old, $new)
  [System.IO.File]::WriteAllText($path, $c)
  Write-Output "JS REPLACED OK"
}
else {
  Write-Output "JS PATTERN NOT FOUND"
}
