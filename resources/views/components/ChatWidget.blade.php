{{-- resources/views/components/ChatWidget.blade.php --}}
<div x-data="{
    open: new URLSearchParams(window.location.search).get('ask') === '1',
    inputMessage: '',
    isLoading: false,
    errorMessage: '',
    messages: [],
    examples: [
        'Berapa situs alam di Indonesia?',
        'Apa saja situs alam di Indonesia?',
        'Kapan Borobudur ditetapkan?'
    ],
    init() {
        this.$watch('open', value => {
            if (value) {
                this.$nextTick(() => {
                    this.scrollToBottom();
                    if (this.$refs.chatInput) {
                        this.$refs.chatInput.focus();
                    }
                });
            }
        });
    },
    scrollToBottom() {
        if (this.$refs.messagesContainer) {
            this.$refs.messagesContainer.scrollTop = this.$refs.messagesContainer.scrollHeight;
        }
    },
    useExample(text) {
        this.inputMessage = text;
        this.sendMessage();
    },
    async sendMessage() {
        const text = this.inputMessage.trim();
        if (!text || this.isLoading) return;

        this.errorMessage = '';
        this.messages.push({
            role: 'user',
            text: text,
            source: null
        });
        this.inputMessage = '';
        this.isLoading = true;

        this.$nextTick(() => this.scrollToBottom());

        try {
            const response = await fetch('{{ route('heritage.chat.ask') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: JSON.stringify({ message: text })
            });

            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.message || 'Permintaan gagal diproses.');
            }

            this.messages.push({
                role: 'bot',
                text: data.answer || 'Tidak ada jawaban yang ditemukan.',
                source: data.source || null
            });
        } catch (err) {
            this.errorMessage = err.message || 'Server belum dapat dihubungi.';
        } finally {
            this.isLoading = false;
            this.$nextTick(() => {
                this.scrollToBottom();
                if (this.$refs.chatInput) {
                    this.$refs.chatInput.focus();
                }
            });
        }
    }
}"
class="fixed bottom-6 right-6 z-50 flex flex-col items-end"
@keydown.escape.window="open = false">

    {{-- Chat Popup Dialog Box --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-300 transform"
         x-transition:enter-start="opacity-0 translate-y-4 scale-95"
         x-transition:enter-end="opacity-100 translate-y-0 scale-100"
         x-transition:leave="transition ease-in duration-200 transform"
         x-transition:leave-start="opacity-100 translate-y-0 scale-100"
         x-transition:leave-end="opacity-0 translate-y-4 scale-95"
         class="fixed inset-x-4 bottom-20 top-20 sm:static sm:inset-auto sm:mb-3 w-auto sm:w-[400px] sm:h-[580px] bg-white border border-gray-200 rounded-3xl shadow-2xl flex flex-col overflow-hidden">

        {{-- Header --}}
        <header class="relative px-5 py-3.5 bg-gray-950 text-white flex items-center justify-center flex-shrink-0 border-b border-gray-800">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
                </svg>
                <h3 class="text-sm font-extrabold tracking-wider uppercase text-white">Ask Heritage</h3>
            </div>

            {{-- Minimize / Close Button in Header --}}
            <button type="button"
                    @click="open = false"
                    class="absolute right-4 w-7 h-7 rounded-full bg-white/10 hover:bg-white/20 text-gray-300 hover:text-white flex items-center justify-center transition-colors focus:outline-none"
                    aria-label="Tutup Chat">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </button>
        </header>

        {{-- Chat Body: Messages & Examples --}}
        <div x-ref="messagesContainer"
            data-lenis-prevent
            class="min-h-0 flex-1 overflow-y-auto overscroll-contain p-4 space-y-4 bg-gray-50/50 text-xs">

            {{-- Intro Greeting (Shown when no messages yet) --}}
            <template x-if="messages.length === 0">
                <div class="space-y-3 pt-2">
                    <div class="p-3.5 bg-white border border-gray-200 rounded-2xl shadow-sm text-gray-700 leading-relaxed">
                        <p class="font-bold text-gray-950 mb-1">Halo! 👋</p>
                        <p>Tanyakan jumlah atau daftar situs warisan dunia, atau sebutkan nama situs untuk melihat faktanya secara langsung dari Knowledge Graph.</p>
                    </div>

                    <div>
                        <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block mb-2 px-1">Contoh Pertanyaan:</span>
                        <div class="flex flex-col gap-1.5">
                            <template x-for="(ex, idx) in examples" :key="idx">
                                <button type="button"
                                        @click="useExample(ex)"
                                        :disabled="isLoading"
                                        class="text-left px-3 py-2 bg-white hover:bg-gray-100 border border-gray-200 hover:border-gray-950 text-gray-700 hover:text-gray-950 rounded-xl transition-all shadow-2xs font-medium focus:outline-none">
                                    <span x-text="ex"></span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </template>

            {{-- Message History --}}
            <template x-for="(msg, index) in messages" :key="index">
                <div :class="msg.role === 'user' ? 'flex flex-col items-end' : 'flex flex-col items-start'">
                    <span class="text-[10px] font-bold text-gray-400 mb-1 px-1"
                          x-text="msg.role === 'user' ? 'Kamu' : 'HeritageBot'"></span>
                    <div :class="msg.role === 'user'
                            ? 'bg-gray-950 text-white rounded-2xl rounded-tr-xs'
                            : 'bg-white text-gray-900 border border-gray-200 rounded-2xl rounded-tl-xs shadow-sm'"
                        class="w-fit max-w-[85%] px-3.5 py-2.5 text-left text-xs leading-relaxed">
                        <p class="m-0 whitespace-pre-wrap break-words" x-text="msg.text"></p>
                    </div>

                    {{-- Source link chip if available --}}
                    <template x-if="msg.source && msg.source.url">
                        <a :href="msg.source.url"
                           class="inline-flex items-center gap-1.5 mt-1.5 px-3 py-1 bg-white border border-gray-300 hover:border-gray-950 rounded-full text-[11px] font-semibold text-gray-800 hover:text-gray-950 transition-colors shadow-2xs">
                            <span x-text="msg.source.label || 'Lihat Detail'"></span>
                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M7 7h10v10"/><path d="M7 17 17 7"/></svg>
                        </a>
                    </template>
                </div>
            </template>

            {{-- Loading Indicator (Typing bubble) --}}
            <template x-if="isLoading">
                <div class="flex flex-col items-start">
                    <span class="text-[10px] font-bold text-gray-400 mb-1 px-1">HeritageBot</span>
                    <div class="p-3 bg-white border border-gray-200 rounded-2xl rounded-tl-xs shadow-sm flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-gray-400 animate-bounce"></span>
                        <span class="w-2 h-2 rounded-full bg-gray-400 animate-bounce [animation-delay:0.2s]"></span>
                        <span class="w-2 h-2 rounded-full bg-gray-400 animate-bounce [animation-delay:0.4s]"></span>
                    </div>
                </div>
            </template>

            {{-- Error Message Alert --}}
            <template x-if="errorMessage">
                <div class="p-3 bg-red-50 border border-red-200 rounded-xl text-red-700 text-[11px]">
                    <span x-text="errorMessage"></span>
                </div>
            </template>
        </div>

        {{-- Input Form --}}
        <form @submit.prevent="sendMessage()" class="p-3 bg-white border-t border-gray-200 flex-shrink-0">
            <div class="flex items-center gap-2">
                <input type="text"
                       x-ref="chatInput"
                       x-model="inputMessage"
                       :disabled="isLoading"
                       placeholder="Tanya situs, contoh: Borobudur..."
                       class="flex-1 h-10 px-3.5 bg-gray-50 border border-gray-200 rounded-full text-xs font-medium text-gray-950 placeholder-gray-400 focus:outline-none focus:border-gray-950 focus:bg-white transition-all">

                <button type="submit"
                        :disabled="isLoading || !inputMessage.trim()"
                        class="h-10 px-4 bg-gray-950 hover:bg-gray-800 disabled:opacity-40 disabled:hover:bg-gray-950 text-white rounded-full text-xs font-bold flex items-center justify-center gap-1.5 transition-colors focus:outline-none shadow-sm"
                        aria-label="Kirim Pesan">
                    <span>Kirim</span>
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M7 7h10v10"/>
                        <path d="M7 17 17 7"/>
                    </svg>
                </button>
            </div>
        </form>
    </div>

    {{-- Floating Action Button (FAB) --}}
    <button type="button"
            @click="open = !open"
            :class="open ? 'w-12 h-12 rounded-full p-0 justify-center' : 'h-12 px-5 rounded-full justify-center gap-2.5'"
            class="bg-gray-950 hover:bg-gray-800 text-white border border-white/60 shadow-xl hover:shadow-2xl flex items-center transition-all duration-300 ease-out focus:outline-none focus:ring-2 focus:ring-gray-950 focus:ring-offset-2 select-none group"
            :aria-label="open ? 'Tutup Chat' : 'Buka Chat Heritage'">

        {{-- Icon & Label Saat Tertutup --}}
        <template x-if="!open">
            <div class="flex items-center gap-2">
                <svg class="w-4 h-4 text-white group-hover:scale-110 transition-transform" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M7.9 20A9 9 0 1 0 4 16.1L2 22Z"/>
                </svg>
                <span class="text-xs font-extrabold uppercase tracking-wider text-white">Ask Heritage</span>
            </div>
        </template>

        {{-- Icon Saat Terbuka (Tutup ✕) --}}
        <template x-if="open">
            <div class="flex items-center justify-center">
                <svg class="w-5 h-5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                </svg>
            </div>
        </template>
    </button>
</div>
