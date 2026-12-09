# DEMO tooling for `php artisan lisan:seed-lesson-demo` (local only, never production).
# Speaks a list of lines with the Windows OneCore voices and saves one WAV file per line.
#
# Usage: powershell -NoProfile -ExecutionPolicy Bypass -File windows-tts.ps1 <jobs.json>
# jobs.json (UTF-8): [{"text": "...", "voice": "Zira", "rate": 1.0, "out": "C:/.../01.wav"}, ...]
# "voice" matches a voice whose display name contains it (e.g. "Zira", "Naayf") or whose language starts with it (e.g. "ar-SA").
param([Parameter(Mandatory = $true)][string]$JobsFile)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.Runtime.WindowsRuntime
$null = [Windows.Media.SpeechSynthesis.SpeechSynthesizer, Windows.Media.SpeechSynthesis, ContentType = WindowsRuntime]
$null = [Windows.Storage.Streams.DataReader, Windows.Storage.Streams, ContentType = WindowsRuntime]

$asTask = [System.WindowsRuntimeSystemExtensions].GetMethods() |
    Where-Object { $_.Name -eq 'AsTask' -and $_.GetParameters().Count -eq 1 -and $_.GetParameters()[0].ParameterType.Name -eq 'IAsyncOperation`1' } |
    Select-Object -First 1

function Wait-Operation($operation, [Type]$resultType) {
    $task = $asTask.MakeGenericMethod($resultType).Invoke($null, @($operation))
    $task.Wait()
    return $task.Result
}

function Find-Voice([string]$wanted) {
    $all = [Windows.Media.SpeechSynthesis.SpeechSynthesizer]::AllVoices
    $match = $all | Where-Object { $_.DisplayName -like "*$wanted*" } | Select-Object -First 1
    if (-not $match) { $match = $all | Where-Object { $_.Language -like "$wanted*" } | Select-Object -First 1 }
    if (-not $match) { throw "No Windows voice matches '$wanted'." }
    return $match
}

$jobs = [IO.File]::ReadAllText($JobsFile, [Text.Encoding]::UTF8) | ConvertFrom-Json
$synth = New-Object Windows.Media.SpeechSynthesis.SpeechSynthesizer
$voices = @{}

foreach ($job in $jobs) {
    if (-not $voices.ContainsKey($job.voice)) { $voices[$job.voice] = Find-Voice $job.voice }
    $synth.Voice = $voices[$job.voice]
    $synth.Options.SpeakingRate = [double]$job.rate

    $stream = Wait-Operation ($synth.SynthesizeTextToStreamAsync([string]$job.text)) ([Windows.Media.SpeechSynthesis.SpeechSynthesisStream])
    $reader = New-Object Windows.Storage.Streams.DataReader($stream.GetInputStreamAt(0))
    $size = [uint32]$stream.Size
    $null = Wait-Operation ($reader.LoadAsync($size)) ([uint32])
    $bytes = New-Object byte[] $size
    $reader.ReadBytes($bytes)
    [IO.File]::WriteAllBytes([string]$job.out, $bytes)
}

Write-Output "spoke $($jobs.Count) lines"
