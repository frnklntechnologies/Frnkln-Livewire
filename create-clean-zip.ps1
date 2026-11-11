<#
.SYNOPSIS
    Gera um pacote .ZIP limpo do projeto Frnkln para nova instalacao.
.DESCRIPTION
    Filtra automaticamente dependencias (vendor, node_modules), logs, sessoes,
    caches, arquivos de ambiente (.env) e arquivos temporarios/IDE.
#>

[CmdletBinding()]
param(
    [string]$OutputZipName = "frnkln-clean-install.zip"
)

# Garantir codificacao UTF-8 no console
[Console]::OutputEncoding = [System.Text.Encoding]::UTF8

$rootPath = if ($PSScriptRoot) { $PSScriptRoot } else { (Get-Location).Path }
$zipPath = Join-Path $rootPath $OutputZipName

Write-Host "======================================================" -ForegroundColor Cyan
Write-Host "   Frnkln - Gerador de Pacote para Instalacao Limpa   " -ForegroundColor Cyan
Write-Host "======================================================" -ForegroundColor Cyan
Write-Host "Diretorio raiz: $rootPath" -ForegroundColor Gray
Write-Host "Arquivo de destino: $zipPath`n" -ForegroundColor Gray

# Se ja existir um zip anterior com o mesmo nome, remove
if (Test-Path -LiteralPath $zipPath) {
    try {
        Remove-Item -LiteralPath $zipPath -Force -ErrorAction Stop
        Write-Host "[OK] Arquivo ZIP anterior removido para nova geracao." -ForegroundColor Yellow
    }
    catch {
        Write-Host "[ERRO] Nao foi possivel remover o ZIP anterior ($OutputZipName): $_" -ForegroundColor Red
        Write-Host "`nPressione qualquer tecla para sair..."
        if ([Environment]::UserInteractive) { $null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown") }
        exit 1
    }
}

# Pastas a ignorar completamente
$excludeRootDirs = [System.Collections.Generic.HashSet[string]]::new([System.StringComparer]::OrdinalIgnoreCase)
@(
    '.git',
    '.github',
    # '.agents',
    # '.claude',
    # '.gemini',
    # '.ai',
    # '.vscode',
    # '.idea',
    # '.fleet',
    # '.zed',
    '.phpunit.cache',
    'node_modules',
    'vendor'
) | ForEach-Object { [void]$excludeRootDirs.Add($_) }

# Funcao de teste para decidir se o arquivo deve ser incluido
function Should-IncludeFile {
    param(
        [string]$RelativePath,
        [string]$FileName
    )

    $normalized = $RelativePath.Replace('\', '/')

    # Nao incluir arquivos zip ou scripts utilitarios de empacotamento
    if ($normalized -like "*.zip" -or $FileName -like "create-clean-zip.*") { return $false }

    # Arquivos de ambiente: manter apenas .env.example
    # if ($FileName -match '^\.env(\..+)?$') {
    #     if ($FileName -eq '.env.example') { return $true }
    #     return $false
    # }

    # Arquivos temporarios / logs / caches
    if ($FileName -in @('.DS_Store', 'Thumbs.db', '.phpunit.result.cache', 'auth.json', 'npm-debug.log', 'yarn-error.log', 'pnpm-debug.log')) {
        return $false
    }

    # Links simbolicos ou temporarios do public
    if ($normalized -match '^public/(hot|storage)(/|$)') {
        return $false
    }

    # Inertia devtools e Pail no storage
    if ($normalized -match '^storage/(inertia-devtools|pail)(/|$)') {
        return $false
    }

    # Storage e bootstrap cache: manter apenas .gitignore e .gitkeep para preservar a estrutura de pastas
    if ($normalized -match '^(storage/(logs|framework/(cache/data|sessions|views|testing))|bootstrap/cache)/') {
        if ($FileName -in @('.gitignore', '.gitkeep')) {
            return $true
        }
        return $false
    }

    return $true
}

Write-Host "Escaneando arquivos do projeto..." -ForegroundColor Cyan

Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$stopwatch = [System.Diagnostics.Stopwatch]::StartNew()
$filesToZip = [System.Collections.Generic.List[psobject]]::new()
$dirsQueue = [System.Collections.Generic.Queue[string]]::new()
$dirsQueue.Enqueue($rootPath)

while ($dirsQueue.Count -gt 0) {
    $currentDir = $dirsQueue.Dequeue()
    $dirInfo = [System.IO.DirectoryInfo]::new($currentDir)

    try {
        $entries = $dirInfo.GetFileSystemInfos()
    }
    catch {
        Write-Warning "Nao foi possivel acessar o diretorio: $currentDir"
        continue
    }

    foreach ($entry in $entries) {
        $relPath = $entry.FullName.Substring($rootPath.Length).TrimStart('\', '/')
        $relPathNormalized = $relPath.Replace('\', '/')

        if ($entry -is [System.IO.DirectoryInfo]) {
            # Ignorar pastas excluidas na raiz
            if ($excludeRootDirs.Contains($entry.Name) -and ($currentDir -eq $rootPath)) {
                continue
            }
            # Ignorar outras pastas especificas
            if ($relPathNormalized -in @('public/hot', 'public/storage', 'storage/inertia-devtools', 'storage/pail')) {
                continue
            }
            $dirsQueue.Enqueue($entry.FullName)
        }
        else {
            if (Should-IncludeFile -RelativePath $relPath -FileName $entry.Name) {
                $filesToZip.Add([PSCustomObject]@{
                        FullPath     = $entry.FullName
                        RelativePath = $relPathNormalized
                        Size         = $entry.Length
                    })
            }
        }
    }
}

Write-Host "Total de arquivos selecionados: $($filesToZip.Count)" -ForegroundColor Green
Write-Host "Compactando arquivos para '$OutputZipName'..." -ForegroundColor Cyan

try {
    $zipArchive = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)
    
    $counter = 0
    $total = $filesToZip.Count
    $lastPercent = -1

    foreach ($file in $filesToZip) {
        $counter++
        $percent = [math]::Floor(($counter / $total) * 100)

        if ($percent -ne $lastPercent -and ($percent % 10 -eq 0 -or $percent -eq 100)) {
            Write-Progress -Activity "Criando $OutputZipName" -Status "$percent% concluido ($counter de $total)" -PercentComplete $percent
            $lastPercent = $percent
        }

        [System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
            $zipArchive,
            $file.FullPath,
            $file.RelativePath,
            [System.IO.Compression.CompressionLevel]::Optimal
        ) | Out-Null
    }

    $zipArchive.Dispose()
    Write-Progress -Activity "Criando $OutputZipName" -Completed
}
catch {
    if ($zipArchive) { $zipArchive.Dispose() }
    Write-Host "`n[ERRO] Falha ao criar arquivo ZIP: $_" -ForegroundColor Red
    Write-Host "`nPressione qualquer tecla para sair..."
    if ([Environment]::UserInteractive) { $null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown") }
    exit 1
}

$stopwatch.Stop()
$zipFileInfo = Get-Item -LiteralPath $zipPath
$zipSizeMb = [math]::Round($zipFileInfo.Length / 1MB, 2)
$elapsedSec = [math]::Round($stopwatch.Elapsed.TotalSeconds, 2)

Write-Host "`n======================================================" -ForegroundColor Green
Write-Host "   Pacote ZIP gerado com sucesso!                      " -ForegroundColor Green
Write-Host "======================================================" -ForegroundColor Green
Write-Host "Arquivo:  $($zipFileInfo.FullName)" -ForegroundColor White
Write-Host "Tamanho:  $zipSizeMb MB" -ForegroundColor White
Write-Host "Arquivos: $total arquivos" -ForegroundColor White
Write-Host "Tempo:    $elapsedSec segundos`n" -ForegroundColor White

# Pausa para manter a janela aberta caso seja executado via clique duplo
if ([Environment]::UserInteractive) {
    Write-Host "Pressione qualquer tecla para fechar..." -ForegroundColor Gray
    try {
        $null = $Host.UI.RawUI.ReadKey("NoEcho,IncludeKeyDown")
    }
    catch {}
}

