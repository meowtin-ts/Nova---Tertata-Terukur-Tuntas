<div class="nova-detail-stack" data-nova-mom-detail>
    {{-- 1. INFORMASI MEETING --}}
    <section class="nova-detail-section">
        <h6 class="nova-detail-section__title" data-i18n="mom.info_section">Informasi Meeting</h6>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="mom.field_datetime">Hari / Tanggal &amp; Waktu</span>
                    <span class="nova-detail-field__value" data-mom-field="meeting_datetime">-</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="mom.field_location">Tempat / Lokasi</span>
                    <span class="nova-detail-field__value" data-mom-field="location">-</span>
                </div>
            </div>
            <div class="col-md-4">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="mom.field_topic">Topik Pembahasan</span>
                    <span class="nova-detail-field__value" data-mom-field="topic">-</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="mom.field_project">Project</span>
                    <span class="nova-detail-field__value" data-mom-field="project_name">-</span>
                </div>
            </div>
            <div class="col-md-6">
                <div class="nova-detail-field">
                    <span class="nova-detail-field__label" data-i18n="mom.field_client">Client Terkait</span>
                    <span class="nova-detail-field__value" data-mom-field="client_name">-</span>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. PESERTA --}}
    <section class="nova-detail-section">
        <h6 class="nova-detail-section__title" data-i18n="mom.field_participants">Peserta</h6>
        <div class="nova-detail-rich" data-mom-field="participants">
            <span class="text-muted">-</span>
        </div>
    </section>

    {{-- 3. HASIL PEMBAHASAN --}}
    <section class="nova-detail-section">
        <h6 class="nova-detail-section__title" data-i18n="mom.field_result">Hasil Pembahasan</h6>
        <div class="nova-detail-rich" data-mom-field="discussion_result">
            <span class="text-muted">-</span>
        </div>
    </section>

    {{-- 4. LAMPIRAN MEETING --}}
    <section class="nova-detail-section">
        <h6 class="nova-detail-section__title" data-i18n="mom.attachments_section">Lampiran Meeting</h6>
        <div class="d-flex flex-column gap-3">
            <div class="nova-detail-field">
                <span class="nova-detail-field__label" data-i18n="mom.field_note">Catatan Lampiran</span>
                <div class="nova-detail-rich mt-1" data-mom-field="note">
                    <span class="text-muted">-</span>
                </div>
            </div>
            <div class="nova-detail-field">
                <span class="nova-detail-field__label" data-i18n="mom.field_file">Lampiran File</span>
                <div class="mt-1" data-mom-field="attachments">
                    <span class="text-muted">-</span>
                </div>
            </div>
        </div>
    </section>

    {{-- 5. HAL YANG HARUS DITINDAKLANJUTI KLIEN --}}
    <section class="nova-detail-section">
        <h6 class="nova-detail-section__title" data-i18n="mom.field_client_tasks">Hal yang Harus Ditindaklanjuti Klien</h6>
        <div data-mom-field="client_tasks">
            <span class="text-muted">-</span>
        </div>
    </section>

    {{-- 6. HAL YANG HARUS DITINDAKLANJUTI KONSULTAN / DEVELOPER --}}
    <section class="nova-detail-section">
        <h6 class="nova-detail-section__title" data-i18n="mom.field_dev_tasks">Hal yang Harus Ditindaklanjuti Konsultan / Developer</h6>
        <div data-mom-field="developer_tasks">
            <span class="text-muted">-</span>
        </div>
    </section>
</div>
