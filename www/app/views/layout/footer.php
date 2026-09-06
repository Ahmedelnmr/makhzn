        </main>
    </div>
</div>

<!-- Core App Scripts -->
<script src="public/js/app_core.js?v=<?= time() ?>"></script>

<!-- Global Theme & Keyboard Controller -->
<script>
function toggleErpTheme() {
    const current = document.documentElement.getAttribute('data-theme') || 'dark';
    const next = current === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', next);
    localStorage.setItem('erp_theme', next);
    updateThemeIcon(next);
}

function updateThemeIcon(theme) {
    const btn = document.getElementById('erpThemeToggleBtn');
    if (btn) {
        btn.innerHTML = theme === 'dark'
            ? '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>'
            : '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="5"/><line x1="12" y1="1" x2="12" y2="3"/><line x1="12" y1="21" x2="12" y2="23"/><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"/><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"/><line x1="1" y1="12" x2="3" y2="12"/><line x1="21" y1="12" x2="23" y2="12"/></svg>';
    }
}

// Global Shortcuts
document.addEventListener('keydown', function(e) {
    // Ctrl + K -> Focus Search
    if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault();
        const searchInput = document.getElementById('erpGlobalSearch');
        if (searchInput) searchInput.focus();
    }
    // F2 -> Go to POS
    if (e.key === 'F2') {
        e.preventDefault();
        window.location.href = '?page=pos';
    }
});

// Real-time Clock
function updateErpClock() {
    const clock = document.getElementById('erpLiveClock');
    if (!clock) return;
    const now = new Date();
    const options = { weekday: 'short', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
    clock.textContent = now.toLocaleDateString('ar-EG', options);
}

// Global Screen Zoom Controller
window.erpZoom = {
    current: parseFloat(localStorage.getItem('erp_zoom_level') || '1'),
    apply: function() {
        document.body.style.zoom = this.current;
        localStorage.setItem('erp_zoom_level', this.current);
        const label = document.getElementById('erpZoomDisplayLabel');
        if (label) label.textContent = Math.round(this.current * 100) + '%';
    },
    zoomIn: function() {
        if (this.current < 1.3) {
            this.current = +(this.current + 0.05).toFixed(2);
            this.apply();
        }
    },
    zoomOut: function() {
        if (this.current > 0.75) {
            this.current = +(this.current - 0.05).toFixed(2);
            this.apply();
        }
    },
    reset: function() {
        this.current = 1;
        this.apply();
    }
};

// Global Fullscreen Controller
window.toggleErpFullscreen = function() {
    if (!document.fullscreenElement && !document.webkitFullscreenElement && !document.mozFullScreenElement && !document.msFullscreenElement) {
        const el = document.documentElement;
        if (el.requestFullscreen) {
            el.requestFullscreen().catch(err => console.log(err));
        } else if (el.webkitRequestFullscreen) {
            el.webkitRequestFullscreen();
        } else if (el.mozRequestFullScreen) {
            el.mozRequestFullScreen();
        } else if (el.msRequestFullscreen) {
            el.msRequestFullscreen();
        }
    } else {
        if (document.exitFullscreen) {
            document.exitFullscreen().catch(err => console.log(err));
        } else if (document.webkitExitFullscreen) {
            document.webkitExitFullscreen();
        } else if (document.mozCancelFullScreen) {
            document.mozCancelFullScreen();
        } else if (document.msExitFullscreen) {
            document.msExitFullscreen();
        }
    }
};

function updateErpFullscreenUI() {
    const isFull = !!(document.fullscreenElement || document.webkitFullscreenElement || document.mozFullScreenElement);
    const iconSpan = document.getElementById('erpFullscreenIcon');
    const textSpan = document.getElementById('erpFullscreenText');
    const btn = document.getElementById('erpFullscreenBtn');
    if (iconSpan && textSpan) {
        if (isFull) {
            iconSpan.innerHTML = `<svg class="erp-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3"/></svg>`;
            textSpan.textContent = 'تصغير الشاشة';
            if (btn) btn.title = 'تصغير الشاشة (Esc)';
        } else {
            iconSpan.innerHTML = `<svg class="erp-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3"/></svg>`;
            textSpan.textContent = 'ملء الشاشة';
            if (btn) btn.title = 'تكبير / ملء الشاشة (F11)';
        }
    }
}

document.addEventListener('fullscreenchange', updateErpFullscreenUI);
document.addEventListener('webkitfullscreenchange', updateFullscreenUI);

document.addEventListener('DOMContentLoaded', () => {
    const currentTheme = localStorage.getItem('erp_theme') || 'dark';
    updateThemeIcon(currentTheme);
    updateErpClock();
    setInterval(updateErpClock, 30000);
    if (window.erpZoom) window.erpZoom.apply();
});
</script>

</body>
</html>
