<script>
    document.querySelectorAll('[data-theme-toggle]').forEach(b => b.addEventListener('click', () => {
        const dark = document.documentElement.classList.toggle('dark');
        localStorage.theme = dark ? 'dark' : 'light';
    }));
    function openModal(id) { document.getElementById(id).classList.add('open'); }
    function closeModal(id) { document.getElementById(id).classList.remove('open'); }
    document.addEventListener('keydown', e => { if (e.key === 'Escape') document.querySelectorAll('.modal.open').forEach(m => m.classList.remove('open')); });

    (function () {
        const box = document.getElementById('season'); if (!box) return;
        const m = new Date().getMonth();
        const kind = (m === 11 || m < 2) ? 'snow' : m < 5 ? 'petal' : m < 8 ? 'sun' : 'leaf';
        const make = () => {
            box.innerHTML = '';
            if (localStorage.season === 'off') return;
            for (let n = 0; n < 26; n++) {
                const e = document.createElement('i'), sz = 6 + Math.random() * 12;
                e.style.left = Math.random() * 100 + '%';
                e.style.animationDuration = (9 + Math.random() * 12) + 's, ' + (3 + Math.random() * 3) + 's';
                e.style.animationDelay = (-Math.random() * 20) + 's, 0s';
                e.style.fontSize = sz + 'px';
                if (kind === 'snow') { e.textContent = '\u2744'; e.style.color = '#8FB0E8'; }
                else if (kind === 'sun') { e.textContent = '\u2600'; e.style.color = '#E8B83C'; }
                else { e.style.width = sz * .7 + 'px'; e.style.height = sz + 'px'; e.style.borderRadius = '70% 30% 70% 30%'; e.style.background = kind === 'petal' ? '#F0A9C4' : '#C9874E'; }
                box.appendChild(e);
            }
        };
        make();
        document.querySelectorAll('[data-season-toggle]').forEach(b => {
            b.classList.toggle('on', localStorage.season !== 'off');
            b.addEventListener('click', () => { localStorage.season = localStorage.season === 'off' ? 'on' : 'off'; document.querySelectorAll('[data-season-toggle]').forEach(x => x.classList.toggle('on', localStorage.season !== 'off')); make(); });
        });
    })();
</script>
