<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inicio Sesion</title>
    @livewireStyles
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="icon" type="image/webp" href="{{ asset('images/logos/labores_icono_morado.webp') }}">
</head>
<body class="bg-[#7B1FA2] min-h-screen flex flex-col items-center justify-center p-6">
    
    @livewire('login')

    @livewireScripts
</body>
</html>