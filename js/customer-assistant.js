// chat assistant: sends the question to support/assistant.php and shows the reply
(() => {
    const $ = id => document.getElementById(id);
    const {root, csrf} = window.PETSENSE;
    const panel = $('ca-panel'), log = $('ca-log'), input = $('ca-input');

    function say(who, text, links) {
        const msg = document.createElement('div');
        msg.className = 'ca-msg ca-' + who;
        msg.textContent = text; // textContent, so a reply can never inject HTML
        (links || []).forEach(([label, url]) => {
            const a = document.createElement('a');
            a.href = root + '/' + url;
            a.textContent = label;
            a.className = 'btn btn-small';
            msg.append(document.createElement('br'), a);
        });
        log.append(msg);
        log.scrollTop = log.scrollHeight;
    }
    function toggle(open) {
        panel.hidden = !open;
        $('ca-open').setAttribute('aria-expanded', open);
        if (open) {
            if (!log.children.length) say('bot', 'Hi! Ask me about your pick-up times, fees, form status or how to book a visit.');
            input.focus();
        }
    }
    async function ask(text) {
        say('me', text);
        try {
            const res = await fetch(root + '/support/assistant.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: new URLSearchParams({message: text, csrf})
            });
            const data = await res.json();
            say('bot', data.reply, data.links);
        } catch (e) {
            say('bot', 'Sorry, I could not reach the server. The FAQ page may help.', [['Open FAQ', 'support/faq.php']]);
        }
    }
    $('ca-open').onclick = () => toggle(panel.hidden);
    $('ca-close').onclick = () => toggle(false);
    $('ca-form').onsubmit = e => {
        e.preventDefault();
        const text = input.value.trim();
        if (text) { input.value = ''; ask(text); }
    };
    document.querySelectorAll('.ca-chips button').forEach(b => b.onclick = () => ask(b.textContent));
    document.addEventListener('keydown', e => { if (e.key === 'Escape' && !panel.hidden) toggle(false); });
})();
