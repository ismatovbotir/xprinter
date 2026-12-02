{{-- Standalone on purpose: must render even when the database or translations are down. --}}
<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">
<title>500 — Xprinter.uz</title>
<style>
  body { margin:0; min-height:100vh; display:flex; align-items:center; justify-content:center; background:#F4F8FE; color:#0A1B3D; font-family:Manrope, system-ui, sans-serif; padding:24px; }
  .box { max-width:520px; text-align:center; background:#fff; border:1px solid #E3EBF5; border-radius:20px; padding:40px 32px; box-shadow:0 16px 40px rgba(0,40,120,0.08); }
  .code { font-family:'JetBrains Mono', monospace; letter-spacing:0.15em; color:#0066FF; font-size:13px; }
  h1 { font-size:26px; letter-spacing:-0.02em; margin:10px 0 12px; }
  p { color:#2C3E5C; line-height:1.6; margin:0 0 6px; }
  a { display:inline-block; margin-top:20px; background:#0066FF; color:#fff; text-decoration:none; padding:11px 22px; border-radius:999px; font-weight:700; box-shadow:0 6px 20px rgba(0,102,255,0.3); }
</style>
</head>
<body>
  <div class="box">
    <div class="code">500</div>
    <h1>Texnik nosozlik · Техническая ошибка</h1>
    <p>Sahifani ochib bo'lmadi. Bir necha daqiqadan so'ng qayta urinib ko'ring.</p>
    <p>Не удалось открыть страницу. Попробуйте ещё раз через несколько минут.</p>
    <a href="/">Xprinter.uz</a>
  </div>
</body>
</html>
