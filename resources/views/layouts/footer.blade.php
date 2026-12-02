<footer class="nova-footer" role="contentinfo">
    <div class="nova-footer__legal">
        <span class="nova-footer__copyright" data-i18n="footer.copyright">
            &copy; 2026 Nova. All rights reserved.
        </span>

        <nav class="nova-footer__links" aria-label="Legal">
            <a
                href="#terms-of-service"
                class="nova-footer__link"
                data-nova-legal="terms"
                data-i18n="footer.terms"
            >Terms of Service</a>
            <a
                href="#privacy-policy"
                class="nova-footer__link"
                data-nova-legal="privacy"
                data-i18n="footer.privacy"
            >Privacy Policy</a>
        </nav>
    </div>
</footer>

@push('modals')
<div class="modal fade" id="novaLegalModal" tabindex="-1" aria-labelledby="novaLegalModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold" id="novaLegalModalTitle">Terms of Service</h5>
                <button type="button" class="btn btn-icon btn-sm btn-light" data-bs-dismiss="modal" aria-label="Tutup" data-i18n-aria="common.close">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                    </svg>
                </button>
            </div>
            <div class="modal-body pt-3 pb-4">
                <p id="novaLegalModalBody" class="mb-0 text-secondary fs-6 lh-base"></p>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-primary btn-sm" data-bs-dismiss="modal" data-i18n="common.close">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endpush
