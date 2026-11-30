<link rel="icon" type="image/svg+xml" href="{{ asset('images/majra-logo.svg') }}">
<link rel="stylesheet" href="{{ asset('css/majra-weather-background.css') }}">
<script>
    try {
        const root = document.documentElement;
        root.dataset.theme = localStorage.getItem('majra-theme') === 'light' ? 'light' : 'dark';
        root.dataset.weatherMotion = localStorage.getItem('majra-weather-motion') === 'paused' ? 'paused' : 'playing';
    } catch {}

    document.addEventListener('DOMContentLoaded', () => {
        const scene = document.createElement('div');
        scene.className = 'weather-scene';
        scene.setAttribute('aria-hidden', 'true');

        const flag = document.createElement('img');
        flag.className = 'weather-flag';
        flag.src = {{ Illuminate\Support\Js::from(asset('images/jordan-flag.svg')) }};
        flag.alt = '';
        flag.width = 600;
        flag.height = 300;

        for (const layer of ['sky', 'water', 'rain', 'lightning']) {
            const element = document.createElement('span');
            element.className = 'weather-' + layer;
            scene.append(element);
        }
        scene.append(flag);
        document.body.prepend(scene);
    }, { once: true });
</script>
