<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>UI kit (dev)</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Readex+Pro:wght@400;500;600;700&family=Amiri:wght@400;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="font-sans">
    @php
        $tokens = ['ink', 'ink2', 'paper', 'card', 'sunk', 'line', 'line2', 'track', 'teal', 'teal-d', 'teal-t', 'teal-t2', 'teal-x', 'gold', 'gold-d', 'gold-t', 'gold-x', 'flame', 'flame-t', 'flame-x', 'em', 'em-d', 'em-t', 'em-x', 'ind', 'ind-t', 'ind-x', 'ok', 'ok-t', 'bad', 'bad-t'];
    @endphp
    <main class="mx-auto max-w-[1400px] p-4 sm:p-6">
        <h1 class="mb-1 text-[30px] font-semibold">UI kit</h1>
        <p class="mb-6 text-[14px] text-ink2">Design v2 components. Local only. Left column is the light theme, right column the derived dark theme (not in design); each shows English (LTR) and Arabic (RTL).</p>

        <h2 class="mb-3 text-[12px] font-semibold uppercase tracking-[0.06em] text-ink2">Colour tokens (light | dark)</h2>
        <div class="mb-8 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($tokens as $token)
                <div class="flex items-center gap-2 text-[12px]">
                    <span class="w-20 flex-none font-semibold">{{ $token }}</span>
                    @foreach (['light', 'dark'] as $theme)
                        <span data-theme="{{ $theme }}" class="flex flex-1 items-center gap-1.5">
                            <span class="h-6 w-6 flex-none rounded-md border border-line2" style="background: var(--{{ $token }})"></span>
                            <code data-token="{{ $token }}" class="text-ink2"></code>
                        </span>
                    @endforeach
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
            @foreach (['light' => 'Light', 'dark' => 'Dark (not in design)'] as $theme => $title)
                <div class="min-w-0">
                    <h2 class="mb-3 text-[18px] font-semibold">{{ $title }}</h2>
                    <div class="flex flex-col gap-6">
                        <div data-theme="{{ $theme }}" dir="ltr" lang="en" class="rounded-[24px] border border-line2 bg-paper p-4 text-ink sm:p-6">
                            <h2 class="mb-4 text-[22px] font-semibold">English (LTR)</h2>
                            @include('dev.ui-kit._samples', ['ar' => false])
                        </div>
                        <div data-theme="{{ $theme }}" dir="rtl" lang="ar" class="rounded-[24px] border border-line2 bg-paper p-4 text-ink sm:p-6">
                            <h2 class="mb-4 text-[22px] font-semibold">العربية <span dir="ltr" class="text-[14px] text-ink2">(RTL)</span></h2>
                            @include('dev.ui-kit._samples', ['ar' => true])
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </main>
    <script>
        document.querySelectorAll('code[data-token]').forEach(function (el) {
            el.textContent = getComputedStyle(el).getPropertyValue('--' + el.dataset.token).trim();
        });
    </script>
</body>
</html>
