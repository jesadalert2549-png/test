$c = [System.IO.File]::ReadAllText('C:\xampp\htdocs\test\beluga\public\assets\css\apple.css')
$i = $c.IndexOf('.apple-nav-wrapper {')
if ($i -ge 0) {
  Write-Output $c.Substring($i, [Math]::Min(900, $c.Length - $i))
}
Write-Output "----"
$j = $c.IndexOf('.apple-search-dropdown-menu {')
if ($j -ge 0) {
  Write-Output $c.Substring($j, [Math]::Min(900, $c.Length - $j))
}
