# Exports every slide as slide-<n>.jpg (1600 px wide) with the PowerPoint installed on this PC.
param([Parameter(Mandatory)][string]$Source, [Parameter(Mandatory)][string]$Target)
$ErrorActionPreference = 'Stop'
# PowerPoint has one instance per user: never quit a window the user has open.
$sudahBuka = [bool](Get-Process POWERPNT -ErrorAction SilentlyContinue)
$app = New-Object -ComObject PowerPoint.Application
$keamanan = $app.AutomationSecurity
$pres = $null
try {
    $app.AutomationSecurity = 3   # macros off
    $pres = $app.Presentations.Open($Source, -1, 0, 0)   # read-only, no window
    $tinggi = [int](1600 * $pres.PageSetup.SlideHeight / $pres.PageSetup.SlideWidth)
    foreach ($s in $pres.Slides) { $s.Export((Join-Path $Target "slide-$($s.SlideIndex).jpg"), 'JPG', 1600, $tinggi) }
} finally {
    if ($pres) { $pres.Close() }
    $app.AutomationSecurity = $keamanan
    if (-not $sudahBuka -and $app.Presentations.Count -eq 0) { $app.Quit() }
    [void][Runtime.InteropServices.Marshal]::ReleaseComObject($app)
}
