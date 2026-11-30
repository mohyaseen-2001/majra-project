<link rel="icon" type="image/svg+xml" href="{{ asset('images/majra-logo.svg') }}">
<link rel="stylesheet" href="{{ asset('css/majra-weather-background.css') }}">
<script defer src="{{ asset('js/majra-weather-background.js') }}" data-flag-url="{{ asset('images/jordan-flag.svg') }}"></script>
<script>
    try {
        const root = document.documentElement;
        root.dataset.theme = localStorage.getItem('majra-theme') === 'light' ? 'light' : 'dark';
        root.dataset.weatherMotion = localStorage.getItem('majra-weather-motion') === 'paused' ? 'paused' : 'playing';
    } catch {}

</script>
