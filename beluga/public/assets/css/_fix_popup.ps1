$path = 'C:\xampp\htdocs\test\beluga\public\assets\css\beluga.css'
$content = [System.IO.File]::ReadAllText($path)

# Pattern ของ rule ที่ต้องแก้ (ใช้ CRLF)
$old = "#authModalDialog.popup {`r`n  width: min(360px, calc(100vw - 32px));`r`n  max-width: 360px;`r`n  max-height: calc(100vh - 32px);"
$new = "#authModalDialog.popup {`r`n  width: min(360px, calc(100vw - 32px)) !important;`r`n  max-width: 360px !important;`r`n  flex: 0 1 auto;`r`n  max-height: calc(100vh - 32px);"

if ($content.Contains($old)) {
  $content = $content.Replace($old, $new)
  [System.IO.File]::WriteAllText($path, $content)
  Write-Output "REPLACED OK"
}
else {
  Write-Output "PATTERN NOT FOUND"
  $idx = $content.IndexOf('#authModalDialog.popup {')
  Write-Output ("Index: {0}" -f $idx)
  if ($idx -ge 0) {
    Write-Output "Context:"
    Write-Output $content.Substring($idx, 250)
  }
}
