<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tanya Situs · HeritageFinder</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite('resources/css/app.css')
</head>
<body>
<main class="chat-page">
    <a class="chat-back" href="{{ route('explore') }}">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7"/><path d="M19 12H5"/></svg>
        Kembali ke pencarian
    </a>
    <h1 class="chat-title">Tanya situs warisan dunia</h1>
    <p class="chat-intro">Tanyakan jumlah atau daftar situs, atau sebutkan nama situs untuk melihat faktanya.</p>

    <section class="chat-panel" aria-labelledby="chat-panel-title">
        <header class="chat-panel__head">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/></svg>
            <h2 class="chat-panel__title" id="chat-panel-title">Ask Heritage</h2>
        </header>

        <div class="chat-panel__body">
            <div class="chat-examples" id="examples" aria-label="Contoh pertanyaan">
                <button class="chat-chip" type="button">Berapa situs alam di Indonesia?</button>
                <button class="chat-chip" type="button">Apa saja situs alam di Indonesia?</button>
                <button class="chat-chip" type="button">Kapan Borobudur ditetapkan?</button>
            </div>
            <ol class="chat-messages" id="messages" tabindex="0" aria-live="polite" aria-label="Percakapan"></ol>
        </div>

        <form class="chat-form" id="chat" action="{{ route('heritage.chat.ask') }}" method="post">
            <label class="chat-form__label" for="question">Pertanyaanmu</label>
            <div class="chat-form__row">
                <input class="chat-form__input" id="question" name="message" required maxlength="500" placeholder="Misalnya, apa kategori Borobudur?">
                <button class="chat-form__send" id="send" type="submit">
                    Kirim
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 7h10v10"/><path d="M7 17 17 7"/></svg>
                </button>
            </div>
        </form>
        <p class="chat-status" id="status" role="status"></p>
    </section>
</main>
<script>
    const form = document.getElementById('chat');
    const input = document.getElementById('question');
    const submit = document.getElementById('send');
    const statusText = document.getElementById('status');
    const messages = document.getElementById('messages');
    const examples = document.querySelectorAll('#examples button');

    function scrollToLatest() {
        messages.scrollTop = messages.scrollHeight;
    }

    function appendMessage(role, text, source) {
        const item = document.createElement('li');
        item.className = 'chat-message ' + (role === 'Kamu' ? 'chat-message--user' : 'chat-message--bot');
        item.dataset.role = role;
        const who = document.createElement('strong');
        who.className = 'chat-message__author';
        who.textContent = role;
        const body = document.createElement('p');
        body.className = 'chat-message__bubble';
        body.textContent = text;
        item.append(who, body);
        if (source) {
            const url = new URL(source.url, window.location.href);
            if (url.origin === location.origin) {
                const link = document.createElement('a');
                link.className = 'chat-chip chat-chip--action';
                link.href = url;
                link.textContent = source.label;
                item.append(link);
            }
        }
        messages.append(item);
        scrollToLatest();
    }

    // Indikator loading: tiga titik berdenyut (hanya tampilan, dihapus saat respons selesai)
    function showTyping() {
        const item = document.createElement('li');
        item.className = 'chat-typing';
        item.setAttribute('aria-hidden', 'true');
        for (let i = 0; i < 3; i++) item.append(document.createElement('span'));
        messages.append(item);
        scrollToLatest();
        return item;
    }

    examples.forEach(button => button.addEventListener('click', () => {
        input.value = button.textContent.trim();
        form.requestSubmit();
    }));

    form.addEventListener('submit', async event => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || submit.disabled) return;
        submit.disabled = true;
        examples.forEach(button => button.disabled = true);
        input.value = '';
        appendMessage('Kamu', message);
        const typing = showTyping();
        statusText.dataset.state = '';
        statusText.textContent = 'Mencari jawaban…';
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {'Content-Type': 'application/json', 'Accept': 'application/json'},
                body: JSON.stringify({message}),
            });
            const data = await response.json();
            if (!response.ok) throw new Error(data.message || 'Permintaan gagal.');
            typing.remove();
            appendMessage('Chatbot', data.answer, data.source);
            statusText.textContent = '';
        } catch (error) {
            statusText.dataset.state = 'error';
            statusText.textContent = error.message || 'Server belum dapat dihubungi.';
            if (!input.value) input.value = message;
        } finally {
            typing.remove();
            submit.disabled = false;
            examples.forEach(button => button.disabled = false);
            input.focus();
        }
    });
</script>
</body>
</html>