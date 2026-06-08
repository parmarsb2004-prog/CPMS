# Fix garbled UTF-8 characters in index.html using string replacement
$filePath = "c:\xampp\htdocs\UVPCE\index.html"

# Read the file content
$content = Get-Content -Path $filePath -Raw -Encoding UTF8

# Define replacement map: garbled sequence -> correct character
$replacements = @{
    # Em dash: â€" -> —
    [char]0x00E2 + [char]0x0080 + [char]0x0093 = [char]0x2013  # en dash
    [char]0x00E2 + [char]0x0080 + [char]0x0094 = [char]0x2014  # em dash
}

# Let's try a simpler approach - just replace the known broken strings
$content = $content -replace '\xC3\xA2\xE2\x82\xAC\xE2\x80\x9C', [char]0x2014  # em dash

# Actually, the simplest approach: replace the literal text strings
$content = $content.Replace("â€"", "—")         # em dash
$content = $content.Replace("â€"", "–")         # en dash  
$content = $content.Replace("â€¢", "•")         # bullet
$content = $content.Replace("â†'", "→")         # right arrow
$content = $content.Replace("â­", "⭐")         # star
$content = $content.Replace("â¤ï¸", "❤️")       # red heart

# Emoji fixes - these are UTF-8 bytes misinterpreted as Windows-1252
$content = $content.Replace("ðŸŒ™", "🌙")       # crescent moon
$content = $content.Replace("ðŸŽ‰", "🎉")       # party popper
$content = $content.Replace("ðŸ'¨â€ðŸ'¼", "👨‍💼")   # man office worker
$content = $content.Replace("ðŸŽ"", "🎓")       # graduation cap
$content = $content.Replace("ðŸ¢", "🏢")        # office building
$content = $content.Replace("ðŸ¤–", "🤖")       # robot
$content = $content.Replace("ðŸ"¡", "📡")       # satellite antenna
$content = $content.Replace("ðŸ§ ", "🧠")        # brain
$content = $content.Replace("ðŸ"¥", "📥")       # inbox tray
$content = $content.Replace("ðŸ"Š", "📊")       # bar chart
$content = $content.Replace("ðŸ"±", "📱")       # mobile phone

# Write back as UTF-8
[System.IO.File]::WriteAllText($filePath, $content, [System.Text.Encoding]::UTF8)

Write-Output "All character replacements done!"

# Verify by checking a few key lines
$verifyContent = Get-Content -Path $filePath -Encoding UTF8
$titleLine = $verifyContent | Where-Object { $_ -match "<title>" } | Select-Object -First 1
Write-Output "Title: $titleLine"

$roleLine = $verifyContent | Where-Object { $_ -match "role-title" } | Select-Object -First 1
Write-Output "Role: $roleLine"
