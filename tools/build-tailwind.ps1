$ErrorActionPreference = "Stop"

$root = Split-Path -Parent $MyInvocation.MyCommand.Path
$themeRoot = Resolve-Path (Join-Path $root "..")

$toolsDir = Join-Path $themeRoot "tools"
$bin = Join-Path $toolsDir "tailwindcss.exe"

$input = Join-Path $themeRoot "assets/css/tailwind-input.css"
$output = Join-Path $themeRoot "assets/css/tailwind.css"
$config = Join-Path $themeRoot "tailwind.config.js"

if (-not (Test-Path $toolsDir)) {
  New-Item -ItemType Directory -Path $toolsDir | Out-Null
}

if (-not (Test-Path $bin)) {
  Write-Host "Downloading Tailwind standalone CLI..."
  $url = "https://github.com/tailwindlabs/tailwindcss/releases/download/v3.4.17/tailwindcss-windows-x64.exe"
  Invoke-WebRequest -Uri $url -OutFile $bin
}

Write-Host "Building Tailwind (purged) -> $output"
& $bin -c $config -i $input -o $output --minify

Write-Host "Done."


