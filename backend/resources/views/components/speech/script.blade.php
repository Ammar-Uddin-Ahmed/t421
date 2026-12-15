{{-- Browser helpers for speech practice: recording with MediaRecorder, uploads with the CSRF token, and read-aloud with
     speechSynthesis (F-116). Read-aloud uses only voices installed on this device (localService), so the phrase text is
     not sent to an online voice service. Quran text is never read aloud by a computer voice. --}}
@once
<script>
window.LisanVoice = window.LisanVoice || {
    csrf: @js(csrf_token()),
    supported() { return !! (navigator.mediaDevices && navigator.mediaDevices.getUserMedia && window.MediaRecorder); },
    async start() {
        const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        const mime = ['audio/webm;codecs=opus', 'audio/webm', 'audio/mp4', 'audio/ogg'].find((t) => MediaRecorder.isTypeSupported(t)) || '';
        const recorder = new MediaRecorder(stream, mime ? { mimeType: mime } : undefined);
        const chunks = [];
        recorder.ondataavailable = (e) => { if (e.data && e.data.size) { chunks.push(e.data); } };
        recorder.start();
        const started = Date.now();
        return {
            stream,
            stop: () => new Promise((resolve) => {
                recorder.onstop = () => {
                    stream.getTracks().forEach((t) => t.stop());
                    const type = (recorder.mimeType || mime || 'audio/webm').split(';')[0];
                    resolve({ blob: new Blob(chunks, { type }), type, ms: Date.now() - started });
                };
                recorder.stop();
            }),
        };
    },
    extension(type) { return type.includes('mp4') ? 'm4a' : (type.includes('ogg') ? 'ogg' : 'webm'); },
    async post(url, form) {
        const res = await fetch(url, { method: 'POST', body: form, credentials: 'same-origin', headers: { 'X-CSRF-TOKEN': this.csrf, 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        const json = await res.json().catch(() => ({}));
        if (! res.ok) {
            const first = json.errors ? Object.values(json.errors)[0] : null;
            throw new Error((first && first[0]) || json.message || @js(__('Something went wrong. Please try again.')));
        }
        return json;
    },
    async get(url) {
        const res = await fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
        const json = await res.json().catch(() => ({}));
        if (! res.ok) { throw new Error(json.message || @js(__('Something went wrong. Please try again.'))); }
        return json;
    },
    voice(lang) {
        if (! ('speechSynthesis' in window)) { return null; }
        return window.speechSynthesis.getVoices().find((v) => v.localService && v.lang && v.lang.toLowerCase().startsWith(lang)) || null;
    },
    canSpeak(lang) { return this.voice(lang) !== null; },
    speak(text, lang, options = {}) {
        const voice = this.voice(lang);
        if (! voice) { return Promise.resolve(false); }
        window.speechSynthesis.cancel();
        const u = new SpeechSynthesisUtterance(text);
        u.voice = voice; u.lang = voice.lang; u.rate = options.rate || 0.9; u.pitch = options.pitch || 1;
        return new Promise((resolve) => { u.onend = () => resolve(true); u.onerror = () => resolve(false); window.speechSynthesis.speak(u); });
    },
};
if ('speechSynthesis' in window) { window.speechSynthesis.getVoices(); }
</script>
@endonce
