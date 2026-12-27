PS D:\aqila-persada> $ErrorActionPreference = 'Stop'
PS D:\aqila-persada> [Console]::OutputEncoding = [Text.Encoding]::UTF8
PS D:\aqila-persada>
PS D:\aqila-persada> $bolt = [char]0x26A1
PS D:\aqila-persada> $rel = Join-Path 'resources\views\pages\settings' "${bolt}profile.blade.php"
PS D:\aqila-persada> $abs = (Resolve-Path -LiteralPath $rel).Path
PS D:\aqila-persada> $raw = [IO.File]::ReadAllText($abs, [Text.Encoding]::UTF8)
PS D:\aqila-persada> $eol = if ($raw.Contains("`r`n")) { "`r`n" } else { "`n" }
PS D:\aqila-persada> $text = $raw.Replace("`r`n", "`n")
PS D:\aqila-persada>
PS D:\aqila-persada> Write-Host "=== ISI AWAL (20 baris pertama) ==="
=== ISI AWAL (20 baris pertama) ===
PS D:\aqila-persada> ($text -split "`n" | Select-Object -First 20) | ForEach-Object { Write-Host $_ }
<?php

use App\Concerns\ProfileValidationRules;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Flux\Flux;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Component;


new class extends Component {
    use ProfileValidationRules;

    public string $name = '';
    public string $email = '';

    /**
     * Mount the component.
PS D:\aqila-persada> Write-Host "=== BARIS LAYOUT / RENDER ==="
=== BARIS LAYOUT / RENDER ===
PS D:\aqila-persada> Select-String -LiteralPath $abs -Pattern 'Layout|layout\(|function render' | ForEach-Object { Write-Host "$($_.LineNumber): $($_.Line)" }
83:     public function render()
94:     <x-pages::settings.layout :heading="__('Profile')" :subheading="__('Update your name and email address')">
134:     </x-pages::settings.layout>
PS D:\aqila-persada>
PS D:\aqila-persada> if ($text -match 'layouts(::|\.)public|#\[Layout\(|->layout\(') {
>>     Write-Host "SKIP: Udah ada definisi layout di $rel — cek output di atas dulu."
>> } else {
>>     $classRegex = [regex]'(?m)^new\s+class\s+extends\s+Component(\s*\{)'
>>     $useRegex = [regex]'(?m)^use\s+Livewire\\Component;[ \t]*$'
>>
>>     if ($classRegex.Matches($text).Count -ne 1) {
>>         throw "STOP: Pola 'new class extends Component {' ketemu $($classRegex.Matches($text).Count) kali."
>>     }
>>
>>     if ($text -notmatch 'use\s+Livewire\\Attributes\\Layout;') {
>>         if ($useRegex.Matches($text).Count -ne 1) {
>>             throw "STOP: Pola 'use Livewire\Component;' ketemu $($useRegex.Matches($text).Count) kali."
>>         }
>>         $text = $useRegex.Replace($text, "use Livewire\Attributes\Layout;`nuse Livewire\Component;", 1)
>>     }
>>
>>     $text = $classRegex.Replace($text, "new #[Layout('layouts::public')] class extends Component`$1", 1)
>>
>>     $out = if ($eol -eq "`r`n") { $text.Replace("`n", "`r`n") } else { $text }
>>     [IO.File]::WriteAllText($abs, $out, [Text.UTF8Encoding]::new($false))
>>     Write-Host "OK: Berhasil patch $rel"
>> }
OK: Berhasil patch resources\views\pages\settings\⚡profile.blade.php
PS D:\aqila-persada>
PS D:\aqila-persada> $ErrorActionPreference = 'Continue'
PS D:\aqila-persada> php artisan view:clear

   INFO  Compiled views cleared successfully.

PS D:\aqila-persada> php artisan test --filter=ProfileUpdateTest

   PASS  Tests\Feature\Settings\ProfileUpdateTest
  ✓ profile page is displayed                                                                                                                                                                            8.47s
  ✓ profile information can be updated                                                                                                                                                                   0.24s
  ✓ email is stored in lowercase so the user can still log in                                                                                                                                            0.21s
  ✓ email must be unique regardless of case                                                                                                                                                              0.16s
  ✓ email verification status is unchanged when email address is unchanged                                                                                                                               0.16s
  ✓ user can delete their account                                                                                                                                                                        0.13s
  ✓ correct password must be provided to delete account                                                                                                                                                  0.14s

  Tests:    7 passed (24 assertions)
  Duration: 10.56s

PS D:\aqila-persada>