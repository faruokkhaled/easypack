$ErrorActionPreference = "Stop"

$themeRoot = Resolve-Path (Join-Path $PSScriptRoot "..")
$log = Join-Path $PSScriptRoot "tw_temp_build.txt"

$tmp = Join-Path $env:TEMP "tailwindcss-easypack.exe"
$url = "https://github.com/tailwindlabs/tailwindcss/releases/download/v3.4.17/tailwindcss-windows-x64.exe"

try {
  Invoke-WebRequest -Uri $url -OutFile $tmp -UseBasicParsing
  Unblock-File -Path $tmp -ErrorAction SilentlyContinue

  $config = Join-Path $themeRoot "tailwind.config.js"
  $input = Join-Path $themeRoot "assets/css/tailwind-input.css"
  $output = Join-Path $themeRoot "assets/css/tailwind-built.css"

  & $tmp -c $config -i $input -o $output --minify 2>&1 | Out-File -FilePath $log -Encoding utf8
}
catch {
  $_ | Out-File -FilePath $log -Encoding utf8
  throw
}



