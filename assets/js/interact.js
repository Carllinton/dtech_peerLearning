// Progressive enhancement: normal POST forms still work without JavaScript.
async function handleInteractionSubmit(event) {
    const form = event.target.closest('form[data-event]');
    if (!form || !window.fetch) return;
    event.preventDefault();
    const button = form.querySelector('button');
    const group = form.closest('[data-interaction]');
    const feedback = group.querySelector('[data-feedback]');
    const data = new FormData(form);
    const action = data.get('action');
    button.disabled = true;
    feedback.textContent = '';
    try {
        const response = await fetch(form.getAttribute('action'), {method:'POST', headers:{Accept:'application/json'}, body:data});
        const result = await response.json();
        if (!result.ok) throw new Error(result.message);
        const votes = group.querySelector('[data-votes]');
        votes.dataset.count = result.upvotes;
        votes.textContent = result.upvotes + (result.upvotes === 1 ? ' upvote' : ' upvotes');
        group.querySelector('[data-verified]').hidden = !result.is_teacher_verified;
        const next = {upvote:['remove-upvote','Remove upvote'], 'remove-upvote':['upvote','Upvote'],
            verify:['unverify','Remove verification'], unverify:['verify','Verify answer']}[action];
        form.elements.action.value = next[0];
        button.textContent = next[1];
        feedback.textContent = 'Saved.';
        document.querySelectorAll('[data-author-id]').forEach(badge => {
            if (Number(badge.dataset.authorId) !== result.author_id) return;
            badge.classList.remove(badge.dataset.theme);
            badge.classList.add(result.author_theme);
            badge.dataset.theme = result.author_theme;
            badge.querySelector('.global-rank-badge').textContent = result.author_tier_title;
        });
        const queue = form.closest('[data-queue-list]');
        if (queue && result.is_teacher_verified) {
            form.closest('article').remove();
            document.querySelector('[data-queue-empty]').hidden = Boolean(queue.childElementCount);
            queue.querySelector('button')?.focus();
        }
        const list = form.closest('[data-answer-list]');
        if (list) {
            const cards = [...list.children];
            const verified = card => Number(!card.querySelector('[data-verified]').hidden);
            const count = card => Number(card.querySelector('[data-votes]').dataset.count);
            cards.sort((a,b) => verified(b)-verified(a) || count(b)-count(a)
                || Number(a.dataset.answerKey)-Number(b.dataset.answerKey));
            cards.forEach(card => list.append(card));
            button.disabled = false;
            button.focus({preventScroll:true});
        }
    } catch (error) {
        feedback.textContent = error instanceof Error && error.message ? error.message : 'Refresh to check your change.';
    } finally {
        button.disabled = false;
    }
}

// Show a pending promotion when the browser supports native dialogs.
function showPromotionDialog() {
    const modal = document.querySelector('dialog[data-promotion]');
    if (modal && typeof modal.showModal === 'function') {
        modal.showModal();
    }
}

document.addEventListener('submit', handleInteractionSubmit);
showPromotionDialog();
