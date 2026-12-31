$dryRun = $false
$source = "vendor/fortawesome/font-awesome/svgs-full"
$target = "resources/fontawesome"
$LogFile = "var/log/copy-fontawesome-copy.txt"

Start-Transcript -Path $LogFile
try {
    Get-ChildItem -Path $target -Recurse | Remove-Item -Recurse -Force -WhatIf:$dryRun
    Copy-Item -Path "$source\*" -Destination $target -Recurse -Force -WhatIf:$dryRun
} finally {
    Stop-Transcript
}
