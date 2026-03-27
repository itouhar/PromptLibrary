// ============================================================
// main.js — Prompt Repository Client Logic
// ============================================================

document.addEventListener('DOMContentLoaded', () => {

    // ── Auto-dismiss flash messages ──────────────────────────
    const flash = document.getElementById('flash-msg');
    if (flash) setTimeout(() => flash.remove(), 5000);

    // ── Copy-to-clipboard buttons ────────────────────────────
    document.querySelectorAll('.copy-btn').forEach(btn => {
        btn.addEventListener('click', async () => {
            const text = btn.dataset.copy || btn.closest('[data-prompt]')?.dataset.prompt;
            if (!text) return;

            try {
                await navigator.clipboard.writeText(text);
                const orig = btn.innerHTML;
                btn.innerHTML = '✓ Copied!';
                btn.classList.add('copied');
                setTimeout(() => {
                    btn.innerHTML = orig;
                    btn.classList.remove('copied');
                }, 2000);

                // Track copy count via AJAX
                const promptId = btn.dataset.promptId;
                if (promptId) {
                    fetch('/pages/prompts/copy-count.php', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `id=${encodeURIComponent(promptId)}`
                    }).catch(() => {});
                }
            } catch {
                btn.textContent = 'Failed';
                setTimeout(() => btn.textContent = '⎘ Copy', 1500);
            }
        });
    });

    // ── Category chip filter (client-side highlight) ─────────
    document.querySelectorAll('.cat-chip').forEach(chip => {
        chip.addEventListener('click', () => {
            const href = chip.dataset.href;
            if (href) window.location.href = href;
        });
    });

    // ── Textarea auto-resize ─────────────────────────────────
    document.querySelectorAll('textarea.form-control').forEach(ta => {
        const resize = () => {
            ta.style.height = 'auto';
            ta.style.height = Math.max(ta.scrollHeight, 180) + 'px';
        };
        ta.addEventListener('input', resize);
        resize();
    });

    // ── Character counter for title input ────────────────────
    const titleInput = document.getElementById('title');
    const titleCounter = document.getElementById('title-count');
    if (titleInput && titleCounter) {
        const update = () => titleCounter.textContent = titleInput.value.length;
        titleInput.addEventListener('input', update);
        update();
    }

    // ── Confirm delete prompts ───────────────────────────────
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', e => {
            if (!confirm(el.dataset.confirm)) e.preventDefault();
        });
    });

    // ── Stagger card animations ──────────────────────────────
    const cards = document.querySelectorAll('.prompt-card');
    cards.forEach((card, i) => {
        card.style.animationDelay = `${i * 0.05}s`;
        card.classList.add('fade-up');
    });

    // ── Search clear button ──────────────────────────────────
    const searchInput = document.querySelector('input[name="q"]');
    if (searchInput && searchInput.value) {
        const clear = document.createElement('button');
        clear.type = 'button';
        clear.className = 'search-clear';
        clear.innerHTML = '×';
        clear.style.cssText = 'position:absolute;right:1rem;top:50%;transform:translateY(-50%);background:none;border:none;color:var(--text-muted);font-size:1.2rem;cursor:pointer;';
        clear.onclick = () => { searchInput.value = ''; searchInput.form.submit(); };
        searchInput.parentElement.style.position = 'relative';
        searchInput.parentElement.appendChild(clear);
    }
});
