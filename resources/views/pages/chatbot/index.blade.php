@extends('layouts.app')

@section('action')
    <button type="button" id="novaChatClearBtn" class="btn btn-light h-40px fs-7 fw-bold d-inline-flex align-items-center gap-2">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
        </svg>
        <span data-i18n="chatbot.clear">Bersihkan Chat</span>
    </button>
@endsection

@section('content')
<div class="row g-4">
    {{-- RIWAYAT CHAT PER AKUN (DATABASE) --}}
    <div class="col-lg-4 col-xl-3 order-2 order-lg-1 nova-chat-history-col" id="novaChatHistoryCol">
        <div class="card nova-chat-history-card h-100" id="novaChatHistoryCard">
            <div class="card-header border-0 pt-5 pb-3 d-flex align-items-center justify-content-between gap-2">
                <div class="nova-chat-history-heading">
                    <h4 class="fw-bold mb-0 fs-6" data-i18n="chatbot.history_title">Riwayat Chat</h4>
                    <div class="text-muted fs-9" data-i18n="chatbot.history_sub">Tersimpan per akun Anda</div>
                </div>
                <div class="nova-chat-history-actions d-flex align-items-center gap-2">
                    <button type="button" id="novaChatNewBtn" class="btn btn-primary btn-sm px-3 d-inline-flex align-items-center gap-1">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 5v14"/><path d="M5 12h14"/>
                        </svg>
                        <span class="nova-chat-history-new-label" data-i18n="chatbot.new_chat">Chat Baru</span>
                    </button>
                    <button
                        type="button"
                        id="novaChatHistoryToggle"
                        class="nova-chat-history-toggle d-none d-lg-inline-flex"
                        aria-expanded="true"
                        aria-controls="novaChatHistoryList"
                        aria-label="Ciutkan riwayat chat"
                        title="Ciutkan riwayat chat"
                    >
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="15 18 9 12 15 6" />
                        </svg>
                    </button>
                </div>
            </div>
            <div class="card-body pt-0 d-flex flex-column gap-2 nova-chat-history-list" id="novaChatHistoryList">
                @forelse ($serializedConversations as $conv)
                    <div class="nova-chat-history-item {{ ($activeConversation && $activeConversation->id === $conv['id']) ? 'is-active' : '' }}" data-conversation-id="{{ $conv['id'] }}">
                        <button type="button" class="nova-chat-history-item__btn js-select-conversation" data-conversation-id="{{ $conv['id'] }}" title="{{ $conv['title'] }}">
                            <span class="nova-chat-history-item__badge" aria-hidden="true">{{ $conv['initial'] }}</span>
                            <span class="nova-chat-history-item__title text-truncate">{{ $conv['title'] }}</span>
                            <span class="nova-chat-history-item__meta">{{ $conv['messages_count'] }} pesan &bull; {{ $conv['updated_human'] }}</span>
                        </button>
                        <button type="button" class="nova-chat-history-item__del js-delete-conversation" data-conversation-id="{{ $conv['id'] }}" aria-label="Hapus riwayat chat">&times;</button>
                    </div>
                @empty
                    <div class="text-center text-muted fs-8 py-5" id="novaChatHistoryEmpty" data-i18n="chatbot.history_empty">
                        Belum ada riwayat percakapan tersimpan.
                    </div>
                @endforelse
            </div>
        </div>
    </div>

    {{-- WORKSPACE UTAMA CHATBOT --}}
    <div class="col-lg-8 col-xl-9 order-1 order-lg-2 nova-chat-main-col">
        <div class="card nova-chat-shell">
            <div class="card-header d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle nova-chat-avatar-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 8V4H8"/><rect width="16" height="12" x="4" y="8" rx="2"/><path d="M2 14h2"/><path d="M20 14h2"/><path d="M15 13v2"/><path d="M9 13v2"/>
                        </svg>
                    </div>
                    <div>
                        <h3 class="fw-bold mb-0 fs-5" data-i18n="chatbot.title">Nova AI Assistant</h3>
                        <div class="text-muted fs-8">
                            <span class="d-inline-block rounded-circle me-1 nova-status-dot-online"></span>
                            <span data-i18n="chatbot.subtitle">Siap membantu pertanyaan proyek, MoM & operasional Nova</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="nova-chat-messages" id="novaChatMessages" role="log" aria-live="polite">
                @if (empty($serializedMessages))
                    <div class="nova-chat-bubble nova-chat-bubble--assistant">
                        <div class="fw-semibold mb-1">Halo, {{ $user->name }}!</div>
                        <div>Saya asisten AI Nova Support. Tanyakan apa saja tentang analisis risiko, komunikasi klien, checklist serah terima proyek, atau penyusunan dokumen operasional.</div>
                    </div>
                @endif
            </div>

            <form id="novaChatForm" class="nova-chat-composer">
                @csrf
                <div class="nova-chat-input-box">
                    <div id="novaChatAttachmentList" class="nova-chat-attachment-list d-none"></div>
                    <div class="nova-chat-input-row">
                        <label for="novaChatAttachment" class="nova-chat-attach-btn" title="Lampirkan Berkas" data-i18n-title="chatbot.attach_file">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/>
                            </svg>
                            <span class="visually-hidden" data-i18n="chatbot.attach_file">Lampirkan Berkas</span>
                        </label>
                        <button type="button" id="novaChatDbFileBtn" class="nova-chat-attach-btn" title="Pilih Berkas dari Database" data-i18n-title="chatbot.pick_db_file">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/><path d="M3 12c0 1.66 4 3 9 3s9-1.34 9-3"/>
                            </svg>
                            <span class="visually-hidden" data-i18n="chatbot.pick_db_file">Pilih Berkas dari Database</span>
                        </button>
                        <input
                            type="file"
                            id="novaChatAttachment"
                            class="d-none"
                            multiple
                            accept=".{{ implode(',.', \App\Services\DocumentTextExtractor::ALLOWED_EXTENSIONS) }}"
                        >
                        <textarea
                            id="novaChatInput"
                            rows="2"
                            class="form-control form-control-solid nova-resize-none nova-chat-input-field"
                            placeholder="Ketik pertanyaan Anda di sini... (Enter untuk kirim, Shift+Enter baris baru)"
                            data-i18n-placeholder="chatbot.input_placeholder"
                            required
                        ></textarea>
                        <button type="submit" id="novaChatSendBtn" class="btn btn-primary nova-chat-send-btn d-inline-flex align-items-center gap-2">
                            <span data-i18n="chatbot.send">Kirim</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                            </svg>
                        </button>
                    </div>
                    <div id="novaChatAttachmentInfo" class="nova-chat-attachment-error text-muted px-2 pb-2" hidden></div>
                </div>
                <div class="text-muted fs-9 mt-2" data-i18n="chatbot.attachment_hint">Maks. 5 berkas, 20 MB per berkas. Format: PDF, Word, Excel, PowerPoint, OpenDocument, TXT, CSV, MD, JSON, XML, HTML, kode, dan lainnya.</div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('pages.chatbot.scripts.script')
<div class="d-none" data-nova-page="chatbot-index" data-nova-config="{{ $chatbotConfigJson }}"></div>
@endpush
