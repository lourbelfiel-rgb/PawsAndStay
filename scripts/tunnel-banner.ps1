# Reads cloudflared's log from stdin and prints the public URL once it appears.
$shown = $false
while ($null -ne ($line = [Console]::In.ReadLine())) {
    if (-not $shown -and $line -match 'https://[a-z0-9-]+\.trycloudflare\.com' -and $Matches[0] -ne 'https://api.trycloudflare.com') {
        $shown = $true
        $url = $Matches[0]
        try { Set-Clipboard -Value $url } catch { }
        Write-Host ''
        Write-Host '  Your site is live. Open this link on your phone:' -ForegroundColor Green
        Write-Host ''
        Write-Host "    $url" -ForegroundColor Cyan
        Write-Host ''
        Write-Host '  (copied to your clipboard; the link changes every time you run this)' -ForegroundColor Gray
        Write-Host '  Anyone with the link can reach the site, including /admin.' -ForegroundColor Yellow
        Write-Host '  Close this window or press Ctrl+C to stop sharing.' -ForegroundColor Gray
        Write-Host ''
    }
    elseif ($line -match '\bERR\b') {
        Write-Host $line -ForegroundColor Yellow
    }
}
