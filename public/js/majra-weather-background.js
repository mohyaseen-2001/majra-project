(() => {
    const flagUrl = document.currentScript.dataset.flagUrl;
    const root = document.documentElement;
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const scene = document.createElement('div');
    scene.className = 'weather-scene';
    scene.setAttribute('aria-hidden', 'true');

    for (const layer of ['sky', 'water']) {
        const element = document.createElement('span');
        element.className = 'weather-' + layer;
        scene.append(element);
    }
    const storm = document.createElement('canvas');
    storm.className = 'weather-storm';
    scene.append(storm);
    document.body.prepend(scene);

    const flagImage = new Image();
    const flagTexture = document.createElement('canvas');
    flagTexture.width = 600;
    flagTexture.height = 300;
    const flagInk = flagTexture.getContext('2d');
    function addFlag(parent, className, sourceElement) {
        const mount = document.createElement('span');
        mount.className = className;
        mount.setAttribute('aria-hidden', 'true');
        const preview = document.createElement('img');
        preview.src = flagUrl;
        preview.alt = '';
        const cloth = document.createElement('canvas');
        mount.append(preview, cloth);
        if (sourceElement) sourceElement.replaceWith(mount);
        else parent.prepend(mount);
        return { mount, cloth, ctx: cloth.getContext('2d') };
    }

    const brand = document.querySelector('.admin-topbar .atlas-identity, .site-header .brand, .ops-nav .brand, .auth-brand');
    const front = addFlag(brand || document.querySelector('main') || document.body,
        brand ? 'weather-flag-badge' : 'weather-flag-badge weather-flag-standalone',
        brand?.querySelector('.jordan-flag'));
    const header = brand?.closest('.admin-topbar, .site-header, .ops-nav');
    const background = addFlag(scene, 'weather-flag');
    const flags = [front, background];
    const ctx = storm.getContext('2d');

    const random = (min, max) => min + Math.random() * (max - min);
    let width = 0;
    let height = 0;
    let drops = [];
    let time = 0;
    let lastFrame = 0;
    let raf = 0;
    let flash = null;
    let nextFlash = 1.45;
    let light = false;

    function sizeCanvas(canvas, context) {
        if (!context) return { width: 0, height: 0 };
        const { width: w, height: h } = canvas.getBoundingClientRect();
        const ratio = Math.min(window.devicePixelRatio || 1, 1.5);
        canvas.width = Math.max(1, Math.round(w * ratio));
        canvas.height = Math.max(1, Math.round(h * ratio));
        context.setTransform(ratio, 0, 0, ratio, 0, 0);
        return { width: w, height: h };
    }

    function raindrop(fromTop = false) {
        const depth = random(.25, 1);
        return {
            x: random(-45, width + 60),
            y: fromTop ? random(-height * .15, -20) : random(-80, height),
            speed: 330 + depth * 680,
            length: 8 + depth * 23,
            depth,
        };
    }

    function resize() {
        ({ width, height } = sizeCanvas(storm, ctx));
        drops = Array.from({ length: Math.max(42, Math.min(205, Math.round(width * height / 5700))) }, () => raindrop());
        for (const flag of flags) Object.assign(flag, sizeCanvas(flag.cloth, flag.ctx));
        flash = null;
        paint(0, !motionAllowed());
    }

    function drawRain(delta) {
        if (!ctx) return;
        ctx.lineCap = 'round';
        const strength = document.body.classList.contains('atlas-home') ? .53 : .39;
        for (let i = 0; i < drops.length; i++) {
            const drop = drops[i];
            drop.y += delta * drop.speed;
            drop.x -= delta * drop.speed * .26;
            if (drop.y > height + 35 || drop.x < -45) {
                drops[i] = raindrop(true);
                continue;
            }
            const amount = drop.depth * strength;
            ctx.strokeStyle = (light ? 'rgba(26,72,98,' : 'rgba(184,221,244,') + amount + ')';
            ctx.lineWidth = .45 + drop.depth * .9;
            ctx.beginPath();
            ctx.moveTo(drop.x, drop.y);
            ctx.lineTo(drop.x + drop.length * .26, drop.y - drop.length);
            ctx.stroke();
        }
    }

    function branch(x, y, length, drift, segments) {
        const points = [[x, y]];
        for (let i = 0; i < segments; i++) {
            x += drift + random(-length * .1, length * .1);
            y += length / segments * random(.65, 1.45);
            points.push([x, y]);
        }
        return points;
    }

    function makeFlash() {
        const length = Math.min(height * random(.38, .55), 410);
        const x = width * random(.20, .76);
        const main = branch(x, -12, length, -length * .026, 13);
        return {
            x, age: 0, paths: [
                main,
                branch(...main[3], length * .52, length * .038, 7),
                branch(...main[6], length * .34, -length * .053, 5),
            ],
        };
    }

    function drawLightning(delta) {
        if (!ctx) return;
        if (time >= nextFlash && !flash) {
            flash = makeFlash();
            nextFlash = time + random(6.5, 11);
        }
        if (!flash) return;
        flash.age += delta;
        if (flash.age > .56) {
            flash = null;
            return;
        }
        const visible = Math.min(1, flash.age / .13);
        const opacity = Math.max(0, 1 - (flash.age - .08) / .48);
        const glow = ctx.createRadialGradient(flash.x, 15, 2, flash.x, 15, Math.min(230, width * .4));
        glow.addColorStop(0, 'rgba(182,210,250,' + opacity * .14 + ')');
        glow.addColorStop(1, 'rgba(182,210,250,0)');
        ctx.fillStyle = glow;
        ctx.fillRect(0, 0, width, height);

        flash.paths.forEach((path, index) => {
            const revealed = Math.max(2, Math.ceil(path.length * visible));
            ctx.beginPath();
            ctx.moveTo(...path[0]);
            for (let i = 1; i < revealed; i++) ctx.lineTo(...path[i]);
            ctx.strokeStyle = (light ? 'rgba(44,84,139,' : 'rgba(208,229,255,') + opacity * (index ? .48 : .86) + ')';
            ctx.lineWidth = index ? .85 : 1.75;
            ctx.stroke();
        });
    }

    function drawFlag(flag, still) {
        const { ctx: pen, width: w, height: h } = flag;
        if (!pen || !flagInk || !flagImage.naturalWidth || !w || !h) return;
        flag.mount.classList.toggle('weather-flag-rendered', !still);
        pen.clearRect(0, 0, w, h);
        if (still) return;
        const stripCount = w > 200 ? 44 : 18;
        const sourceWidth = flagTexture.width / stripCount;
        const stripWidth = w / stripCount;
        const clothHeight = h * .79;
        for (let i = 0; i < stripCount; i++) {
            const fraction = i / stripCount;
            const wave = Math.sin(fraction * 10 - time * 5.3);
            const secondary = Math.sin(fraction * 18 - time * 8.1) * .22;
            const y = (h - clothHeight) / 2 + (wave + secondary) * h * .092 * fraction;
            const destinationWidth = Math.min(stripWidth + .65, w - i * stripWidth);
            pen.drawImage(flagTexture, i * sourceWidth, 0, sourceWidth, flagTexture.height,
                i * stripWidth, y, destinationWidth, clothHeight);
            if (wave < 0) {
                pen.fillStyle = 'rgba(0,12,24,' + -wave * .18 * fraction + ')';
                pen.fillRect(i * stripWidth, y, destinationWidth, clothHeight);
            }
        }
    }

    function paint(delta, still) {
        ctx?.clearRect(0, 0, width, height);
        if (!still) {
            drawRain(delta);
            drawLightning(delta);
        }
        for (const flag of flags) drawFlag(flag, still);
    }

    function motionAllowed() {
        return !document.hidden && !reducedMotion.matches && root.dataset.weatherMotion !== 'paused';
    }

    function tick(now) {
        if (now - lastFrame >= 31) {
            const delta = Math.min((now - lastFrame) / 1000, .06);
            time += delta;
            lastFrame = now;
            paint(delta, false);
        }
        raf = requestAnimationFrame(tick);
    }

    function syncMotion() {
        light = root.dataset.theme === 'light';
        cancelAnimationFrame(raf);
        if (motionAllowed()) {
            lastFrame = performance.now();
            raf = requestAnimationFrame(tick);
        } else {
            flash = null;
            paint(0, true);
        }
    }

    function placeHeaderFlag() {
        if (!header) return;
        const position = root.dir === 'ltr' ? header : brand;
        if (front.mount.parentElement === position) return;

        if (position === header) header.append(front.mount);
        else brand.prepend(front.mount);

        Object.assign(front, sizeCanvas(front.cloth, front.ctx));
        drawFlag(front, !motionAllowed());
    }

    flagImage.addEventListener('load', () => {
        flagInk?.drawImage(flagImage, 0, 0, flagTexture.width, flagTexture.height);
        resize();
    }, { once: true });
    flagImage.src = flagUrl;
    placeHeaderFlag();
    resize();
    syncMotion();
    new MutationObserver(placeHeaderFlag).observe(root, { attributes: true, attributeFilter: ['dir'] });
    new MutationObserver(syncMotion).observe(root, { attributes: true, attributeFilter: ['data-theme', 'data-weather-motion'] });
    window.addEventListener('resize', resize);
    document.addEventListener('visibilitychange', syncMotion);
    reducedMotion.addEventListener('change', syncMotion);
})();
