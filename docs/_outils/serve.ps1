# Mini serveur local pour la documentation (aucune installation requise).
# Ecoute uniquement sur localhost : rien n'est expose sur le reseau.
param([int]$Port = 8080, [string]$Root = "", [switch]$NoBrowser)
$ErrorActionPreference = 'Stop'
$here = Split-Path -Parent $MyInvocation.MyCommand.Path
if (-not $Root) { $Root = Join-Path (Split-Path -Parent $here) 'site' }
if (-not (Test-Path $Root)) { Write-Host "Dossier introuvable : $Root"; exit 1 }
$Root = (Resolve-Path $Root).Path.TrimEnd('\','/')

$mime = @{
  '.html'='text/html; charset=utf-8'; '.htm'='text/html; charset=utf-8'; '.css'='text/css; charset=utf-8'
  '.js'='text/javascript; charset=utf-8'; '.mjs'='text/javascript; charset=utf-8'; '.json'='application/json; charset=utf-8'
  '.md'='text/markdown; charset=utf-8'; '.txt'='text/plain; charset=utf-8'; '.xml'='application/xml'
  '.svg'='image/svg+xml'; '.png'='image/png'; '.jpg'='image/jpeg'; '.jpeg'='image/jpeg'; '.gif'='image/gif'
  '.webp'='image/webp'; '.avif'='image/avif'; '.ico'='image/x-icon'
  '.woff2'='font/woff2'; '.woff'='font/woff'; '.ttf'='font/ttf'; '.otf'='font/otf'
  '.mp4'='video/mp4'; '.webm'='video/webm'; '.pdf'='application/pdf'; '.wasm'='application/wasm'
}

$listener = $null
for ($p = $Port; $p -lt ($Port + 20); $p++) {
  $l = New-Object System.Net.HttpListener
  $l.Prefixes.Add("http://localhost:$p/")
  try { $l.Start(); $listener = $l; $Port = $p; break } catch { $l.Close() }
}
if (-not $listener) { Write-Host "Aucun port libre entre $Port et $($Port + 19)."; exit 1 }

$url = "http://localhost:$Port/"
Write-Host ""
Write-Host "Documentation disponible sur : $url"
Write-Host "Dossier servi : $Root"
Write-Host "Pour arreter : ferme cette fenetre (ou Ctrl+C)."
if (-not $NoBrowser) { try { Start-Process $url } catch { Write-Host "Ouvre cette adresse dans ton navigateur : $url" } }

function Send($res, [int]$code, [string]$text) {
  $b = [System.Text.Encoding]::UTF8.GetBytes($text)
  $res.StatusCode = $code; $res.ContentType = 'text/plain; charset=utf-8'
  $res.ContentLength64 = $b.Length; $res.OutputStream.Write($b, 0, $b.Length)
}

try {
  while ($listener.IsListening) {
    $ctx = $listener.GetContext(); $res = $ctx.Response
    try {
      $rel = [System.Uri]::UnescapeDataString($ctx.Request.Url.AbsolutePath).TrimStart('/')
      $path = [System.IO.Path]::GetFullPath((Join-Path $Root $rel))
      $inside = $path.Equals($Root, [System.StringComparison]::OrdinalIgnoreCase) -or
                $path.StartsWith($Root + [System.IO.Path]::DirectorySeparatorChar, [System.StringComparison]::OrdinalIgnoreCase)
      if (-not $inside) { Send $res 403 'Acces refuse'; Write-Host "403 $rel"; continue }
      if (Test-Path $path -PathType Container) { $path = Join-Path $path 'index.html' }
      if (Test-Path $path -PathType Leaf) {
        $ext = [System.IO.Path]::GetExtension($path).ToLowerInvariant()
        $type = $mime[$ext]; if (-not $type) { $type = 'application/octet-stream' }
        $bytes = [System.IO.File]::ReadAllBytes($path)
        $res.StatusCode = 200; $res.ContentType = $type
        $res.AddHeader('Cache-Control', 'no-store')
        $res.ContentLength64 = $bytes.Length; $res.OutputStream.Write($bytes, 0, $bytes.Length)
        Write-Host "200 /$rel"
      } else { Send $res 404 'Introuvable'; Write-Host "404 /$rel" }
    } catch { try { Send $res 500 'Erreur serveur' } catch {} ; Write-Host "500 $_" }
    finally { try { $res.OutputStream.Close() } catch {} }
  }
} finally { $listener.Stop(); $listener.Close() }
