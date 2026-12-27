$ErrorActionPreference = "Continue"

$projectRoot = Get-Location
$ollamaUrl   = "http://127.0.0.1:11434/api/generate"
$model       = "qwen2.5-coder:3b"
$outDir      = Join-Path $projectRoot "docs"
$outFile     = Join-Path $outDir "AI_SYSTEM_MAP.md"

New-Item -ItemType Directory -Force -Path $outDir | Out-Null

@"
# AI System Map — Hospital Management System
Generated locally by $model on $(Get-Date -Format "yyyy-MM-dd HH:mm").
Rule: Treat anything marked UNVERIFIED as missing until the actual file is inspected.

"@ | Out-File -FilePath $outFile -Encoding utf8

$targetFolders = @(
    "app\Models",
    "app\Http\Controllers",
    "app\Http\Middleware",
    "app\Services",
    "routes",
    "database\migrations",
    "database\seeders",
    "resources\views"
)

foreach ($relFolder in $targetFolders) {
    $fullFolder = Join-Path $projectRoot $relFolder
    if (-not (Test-Path $fullFolder)) { continue }

    Write-Host "Scanning $relFolder ..." -ForegroundColor Cyan

    $files = Get-ChildItem -Path $fullFolder -Recurse -File |
             Select-Object -First 60 |
             ForEach-Object { $_.FullName.Replace($projectRoot.Path + "\", "") }

    $snippets = Get-ChildItem -Path $fullFolder -Recurse -File -Include *.php,*.blade.php |
                Select-Object -First 25 |
                ForEach-Object {
                    $rel = $_.FullName.Replace($projectRoot.Path + "\", "")
                    $lines = Select-String -Path $_.FullName -Pattern "^\s*(class |public function |protected function |Route::|Schema::create|Schema::table)" |
                             Select-Object -First 20 |
                             ForEach-Object { $_.Line.Trim() }
                    if ($lines) { "### $rel`n" + ($lines -join "`n") }
                } | Out-String

    if ($snippets.Length -gt 6000) { $snippets = $snippets.Substring(0, 6000) + "`n... [TRUNCATED]" }

    $prompt = @"
You are a Lead Software Engineer documenting a Laravel Hospital Management System (HMS) for offline AI reference.

STRICT ANTI-BLUFF RULES:
- Document ONLY files, classes, methods, routes, and tables explicitly shown below.
- If anything is truncated or missing, write "UNVERIFIED — inspect file".
- Do NOT guess or invent methods, relationships, or columns.
- Be concise and scannable in Markdown.

OUTPUT FORMAT:
## $relFolder
- **Files:** (exact paths)
- **Classes / Models / Controllers:** (1-line role)
- **Methods / Routes / Tables:** (exact names shown)
- **Unverified / Notes:** (anything truncated or unclear)

FILE LIST:
$($files -join "`n")

SIGNATURES:
$snippets
"@

    $body = @{
        model   = $model
        prompt  = $prompt
        stream  = $false
        options = @{ temperature = 0.1; num_ctx = 8192 }
    } | ConvertTo-Json -Depth 4

    try {
        $resp = Invoke-RestMethod -Uri $ollamaUrl -Method Post -Body $body -ContentType "application/json" -TimeoutSec 300
        "`n`n" + $resp.response.Trim() + "`n" | Out-File -FilePath $outFile -Append -Encoding utf8
        Write-Host "Done: $relFolder" -ForegroundColor Green
    } catch {
        "`n`n## $relFolder`n- **Status:** FAILED — $($_.Exception.Message)`n" | Out-File -FilePath $outFile -Append -Encoding utf8
        Write-Host "Failed: $relFolder ($($_.Exception.Message))" -ForegroundColor Red
    }
}

Write-Host "`nAll done! Output saved to $outFile" -ForegroundColor Yellow
