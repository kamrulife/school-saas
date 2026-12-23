$ErrorActionPreference = 'SilentlyContinue'
$app = 'c:\xampp\htdocs\storage\app'
$dirs = Get-ChildItem $app -Directory -Force | Where-Object { $_.Name -like 'chrome-*' }
Write-Host ("Removing {0} chrome temp folders..." -f $dirs.Count)
foreach ($d in $dirs) {
    Remove-Item $d.FullName -Recurse -Force
    Write-Host ("  deleted " + $d.Name)
}
Remove-Item 'c:\xampp\htdocs\_size_check.ps1','c:\xampp\htdocs\_size_check2.ps1','c:\xampp\htdocs\_cleanup_chrome.ps1' -Force -ErrorAction SilentlyContinue
$left = (Get-ChildItem $app -Directory -Force | Where-Object { $_.Name -like 'chrome-*' }).Count
Write-Host ("Done. chrome folders left: {0}" -f $left)
